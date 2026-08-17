<?php
/**
 * Admin UI.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Admin;

use Zunnesco\Domains\Activator;
use Zunnesco\Domains\Plugin;
use Zunnesco\Domains\Schema\AiGuard;
use Zunnesco\Domains\Schema\Secrets;
use Zunnesco\Domains\Services\ContactService;
use Zunnesco\Domains\Services\Cron;
use Zunnesco\Domains\Support\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portfolio, search, transfers, renewals, DNS, connections, settings.
 */
class Admin {

	const CAP          = 'zunnesco_domains_manage';
	const CAP_DNS      = 'zunnesco_domains_dns';
	const CAP_TRANSFER = 'zunnesco_domains_transfer';

	/**
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . ZNDO_PLUGIN_BASENAME, array( $this, 'links' ) );
		add_action( 'admin_notices', array( $this, 'sandbox_notice' ) );
	}

	/**
	 * Menu.
	 */
	public function menu() {
		$cap = $this->cap();
		add_menu_page( __( 'Domains', 'zunnesco-domains' ), __( 'Domains', 'zunnesco-domains' ), $cap, 'zndo-domains', array( $this, 'render_portfolio' ), 'dashicons-admin-site-alt3', 58 );
		add_submenu_page( 'zndo-domains', __( 'Portfolio', 'zunnesco-domains' ), __( 'Portfolio', 'zunnesco-domains' ), $cap, 'zndo-domains', array( $this, 'render_portfolio' ) );
		add_submenu_page( 'zndo-domains', __( 'Search', 'zunnesco-domains' ), __( 'Search', 'zunnesco-domains' ), $cap, 'zndo-search', array( $this, 'render_search' ) );
		add_submenu_page( 'zndo-domains', __( 'Transfers', 'zunnesco-domains' ), __( 'Transfers', 'zunnesco-domains' ), $this->transfer_cap(), 'zndo-transfers', array( $this, 'render_transfers' ) );
		add_submenu_page( 'zndo-domains', __( 'Renewals', 'zunnesco-domains' ), __( 'Renewals', 'zunnesco-domains' ), $cap, 'zndo-renewals', array( $this, 'render_renewals' ) );
		add_submenu_page( 'zndo-domains', __( 'DNS', 'zunnesco-domains' ), __( 'DNS', 'zunnesco-domains' ), $this->dns_cap(), 'zndo-dns', array( $this, 'render_dns' ) );
		add_submenu_page( 'zndo-domains', __( 'Connections', 'zunnesco-domains' ), __( 'Connections', 'zunnesco-domains' ), $cap, 'zndo-connections', array( $this, 'render_connections' ) );
		add_submenu_page( 'zndo-domains', __( 'Settings', 'zunnesco-domains' ), __( 'Settings', 'zunnesco-domains' ), $cap, 'zndo-settings', array( $this, 'render_settings' ) );
	}

	/**
	 * @param array $links Links.
	 * @return array
	 */
	public function links( array $links ) {
		$links['open'] = '<a href="' . esc_url( admin_url( 'admin.php?page=zndo-domains' ) ) . '">' . esc_html__( 'Open', 'zunnesco-domains' ) . '</a>';
		return $links;
	}

	/**
	 * Sandbox banner.
	 */
	public function sandbox_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'zndo-' ) ) {
			return;
		}
		if ( $this->plugin->uses_control_plane() ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		esc_html_e( 'Zunnesco Domains is running in sandbox/demo mode. Results are not live registrar state. Point this site at the Laravel control plane to use signed live APIs.', 'zunnesco-domains' );
		echo '</p></div>';
	}

	/**
	 * @param string $hook Hook.
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'zndo-' ) ) {
			return;
		}
		wp_enqueue_style( 'zndo-admin', ZNDO_PLUGIN_URL . 'assets/admin/admin.css', array(), ZNDO_VERSION );
		wp_enqueue_script( 'zndo-admin', ZNDO_PLUGIN_URL . 'assets/admin/admin.js', array(), ZNDO_VERSION, true );
	}

	/**
	 * Form posts.
	 */
	public function handle() {
		if ( ! current_user_can( $this->cap() ) ) {
			return;
		}

		if ( isset( $_POST['zndo_search'] ) ) {
			check_admin_referer( 'zndo_search' );
			$q = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
			wp_safe_redirect( add_query_arg( array( 'page' => 'zndo-search', 'q' => $q ), admin_url( 'admin.php' ) ) );
			exit;
		}

		if ( isset( $_POST['zndo_register'] ) ) {
			check_admin_referer( 'zndo_register' );
			$fqdn = isset( $_POST['fqdn'] ) ? sanitize_text_field( wp_unslash( $_POST['fqdn'] ) ) : '';
			$res  = $this->plugin->registration()->register(
				array(
					'fqdn'             => $fqdn,
					'auto_renew'       => ! empty( $_POST['auto_renew'] ),
					'client_user_id'   => isset( $_POST['client_user_id'] ) ? absint( $_POST['client_user_id'] ) : 0,
					'complete_sandbox' => true,
				)
			);
			$flag = ! empty( $res['ok'] ) && ! empty( $res['owned'] ) ? 'registered' : 'register-failed';
			wp_safe_redirect( add_query_arg( array( 'page' => 'zndo-search', 'zndo' => $flag, 'fqdn' => $fqdn ), admin_url( 'admin.php' ) ) );
			exit;
		}

		if ( isset( $_POST['zndo_lock'] ) ) {
			check_admin_referer( 'zndo_lock' );
			$id     = isset( $_POST['domain_id'] ) ? absint( $_POST['domain_id'] ) : 0;
			$domain = $this->plugin->domains()->find( $id );
			if ( $domain ) {
				$this->plugin->domains()->save(
					array(
						'id'     => $id,
						'fqdn'   => $domain->fqdn,
						'tld'    => $domain->tld,
						'status' => $domain->status,
						'locked' => empty( $domain->locked ) ? 1 : 0,
					)
				);
				( new Audit( $this->plugin->store() ) )->log( $id, 'lock', array( 'locked' => empty( $domain->locked ) ) );
			}
			$this->go( 'zndo-domains', 'locked' );
		}

		if ( isset( $_POST['zndo_assign'] ) ) {
			check_admin_referer( 'zndo_assign' );
			$id     = absint( $_POST['domain_id'] ?? 0 );
			$domain = $this->plugin->domains()->find( $id );
			if ( $domain ) {
				$this->plugin->domains()->save(
					array(
						'id'             => $id,
						'fqdn'           => $domain->fqdn,
						'tld'            => $domain->tld,
						'status'         => $domain->status,
						'client_user_id' => absint( $_POST['client_user_id'] ?? 0 ),
					)
				);
			}
			$this->go( 'zndo-domains', 'assigned' );
		}

		if ( isset( $_POST['zndo_renew'] ) ) {
			check_admin_referer( 'zndo_renew' );
			( new Cron( $this->plugin ) )->renew( absint( $_POST['domain_id'] ?? 0 ), array( 'auto_renew' => ! empty( $_POST['auto_renew'] ) ) );
			$this->go( 'zndo-renewals', 'renewed' );
		}

		if ( isset( $_POST['zndo_auto_renew'] ) ) {
			check_admin_referer( 'zndo_renew' );
			$id     = absint( $_POST['domain_id'] ?? 0 );
			$domain = $this->plugin->domains()->find( $id );
			if ( $domain ) {
				$this->plugin->domains()->save(
					array(
						'id'         => $id,
						'fqdn'       => $domain->fqdn,
						'tld'        => $domain->tld,
						'status'     => $domain->status,
						'auto_renew' => ! empty( $_POST['auto_renew'] ) ? 1 : 0,
					)
				);
			}
			$this->go( 'zndo-renewals', 'saved' );
		}

		if ( isset( $_POST['zndo_transfer'] ) && current_user_can( $this->transfer_cap() ) ) {
			check_admin_referer( 'zndo_transfer' );
			$this->plugin->transfers()->start(
				array(
					'fqdn'         => sanitize_text_field( wp_unslash( $_POST['fqdn'] ?? '' ) ),
					'direction'    => sanitize_key( wp_unslash( $_POST['direction'] ?? 'in' ) ),
					'auth_code'    => sanitize_text_field( wp_unslash( $_POST['auth_code'] ?? '' ) ),
					'reauth'       => ! empty( $_POST['reauth'] ),
					'ownership_ok' => ! empty( $_POST['ownership_ok'] ),
					'domain_id'    => absint( $_POST['domain_id'] ?? 0 ),
				)
			);
			$this->go( 'zndo-transfers', 'transfer-saved' );
		}

		if ( isset( $_POST['zndo_dns_publish'] ) && current_user_can( $this->dns_cap() ) ) {
			check_admin_referer( 'zndo_dns' );
			$domain_id = absint( $_POST['domain_id'] ?? 0 );
			$raw       = isset( $_POST['records'] ) ? wp_unslash( $_POST['records'] ) : '';
			$desired   = $this->parse_records( $raw );
			$impact    = ! empty( $_POST['impact_preview'] );
			if ( ! $impact && count( $desired ) > 20 ) {
				$this->go( 'zndo-dns', 'impact-required', array( 'domain' => $domain_id ) );
			}
			$this->plugin->dns()->publish( $domain_id, $desired, 'admin' );
			$this->go( 'zndo-dns', 'dns-saved', array( 'domain' => $domain_id ) );
		}

		if ( isset( $_POST['zndo_dns_rollback'] ) && current_user_can( $this->dns_cap() ) ) {
			check_admin_referer( 'zndo_dns' );
			$domain_id = absint( $_POST['domain_id'] ?? 0 );
			$this->plugin->dns()->rollback( $domain_id, absint( $_POST['version'] ?? 0 ) );
			$this->go( 'zndo-dns', 'rolled-back', array( 'domain' => $domain_id ) );
		}

		if ( isset( $_POST['zndo_dns_template'] ) && current_user_can( $this->dns_cap() ) ) {
			check_admin_referer( 'zndo_dns' );
			$domain_id = absint( $_POST['domain_id'] ?? 0 );
			$preview   = $this->plugin->dns()->preview_template( $domain_id, sanitize_key( wp_unslash( $_POST['template'] ?? '' ) ) );
			set_transient( 'zndo_dns_preview_' . get_current_user_id(), $preview, 60 );
			$this->go( 'zndo-dns', 'preview', array( 'domain' => $domain_id ) );
		}

		if ( isset( $_POST['zndo_connect'] ) ) {
			check_admin_referer( 'zndo_connect' );
			$this->plugin->connections()->create(
				array(
					'domain_id'   => absint( $_POST['domain_id'] ?? 0 ),
					'target_type' => sanitize_text_field( wp_unslash( $_POST['target_type'] ?? '' ) ),
					'target_id'   => sanitize_text_field( wp_unslash( $_POST['target_id'] ?? '' ) ),
				)
			);
			$this->go( 'zndo-connections', 'connected' );
		}

		if ( isset( $_POST['zndo_contact'] ) ) {
			check_admin_referer( 'zndo_contact' );
			( new ContactService( $this->plugin->store() ) )->save(
				array(
					'domain_id' => absint( $_POST['domain_id'] ?? 0 ),
					'role'      => sanitize_key( wp_unslash( $_POST['role'] ?? 'registrant' ) ),
					'name'      => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
					'email'     => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
					'org'       => sanitize_text_field( wp_unslash( $_POST['org'] ?? '' ) ),
					'country'   => sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ),
				)
			);
			$this->go( 'zndo-domains', 'contact-saved' );
		}

		if ( isset( $_POST['zndo_ai'] ) ) {
			check_admin_referer( 'zndo_ai' );
			$guard = AiGuard::suggestions_allowed( function_exists( 'zunnesco_ai' ) );
			$mutate = AiGuard::may_mutate( sanitize_key( wp_unslash( $_POST['ai_action'] ?? 'suggest' ) ), ! empty( $_POST['confirmed'] ) );
			set_transient( 'zndo_ai_' . get_current_user_id(), array( 'suggest' => $guard, 'mutate' => $mutate ), 60 );
			$this->go( 'zndo-search', 'ai' );
		}

		if ( isset( $_POST['zndo_save_settings'] ) ) {
			check_admin_referer( 'zndo_settings' );
			$current = wp_parse_args( get_option( 'zndo_settings', array() ), Activator::default_settings() );
			$current['control_plane_url'] = isset( $_POST['control_plane_url'] ) ? esc_url_raw( wp_unslash( $_POST['control_plane_url'] ) ) : '';
			$key = isset( $_POST['control_plane_key'] ) ? sanitize_text_field( wp_unslash( $_POST['control_plane_key'] ) ) : '';
			if ( '' !== $key && '*****' !== $key ) {
				if ( function_exists( 'zunnesco_vault' ) ) {
					$vault = zunnesco_vault();
					if ( $vault && method_exists( $vault, 'put' ) ) {
						$current['control_plane_key_vault'] = $vault->put( 'zndo_control_plane_key', $key );
						$current['control_plane_key']       = '';
					} else {
						$current['control_plane_key'] = $key;
					}
				} else {
					$current['control_plane_key'] = $key;
				}
			}
			$current['notify_email'] = isset( $_POST['notify_email'] ) ? sanitize_email( wp_unslash( $_POST['notify_email'] ) ) : '';
			$current['currency']     = isset( $_POST['currency'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['currency'] ) ) ) : 'USD';
			update_option( 'zndo_settings', $current );
			$this->go( 'zndo-settings', 'saved' );
		}
	}

	public function render_portfolio() {
		$filters = array(
			'status'         => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
			'q'              => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
			'client_user_id' => isset( $_GET['client'] ) ? absint( $_GET['client'] ) : 0,
		);
		$this->render(
			'portfolio',
			array(
				'domains' => $this->plugin->domains()->all( $filters ),
				'filters' => $filters,
				'audit'   => ( new Audit( $this->plugin->store() ) )->recent( 20 ),
			)
		);
	}

	public function render_search() {
		$q       = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$results = $q ? $this->plugin->search()->search( $q ) : array( 'results' => array() );
		$ai      = get_transient( 'zndo_ai_' . get_current_user_id() );
		$this->render(
			'search',
			array(
				'q'       => $q,
				'results' => $results,
				'ai'      => is_array( $ai ) ? $ai : null,
			)
		);
	}

	public function render_transfers() {
		$this->render( 'transfers', array( 'transfers' => $this->plugin->transfers()->all() ) );
	}

	public function render_renewals() {
		$this->render( 'renewals', array( 'domains' => $this->plugin->domains()->all() ) );
	}

	public function render_dns() {
		$id     = isset( $_GET['domain'] ) ? absint( $_GET['domain'] ) : 0;
		$domain = $id ? $this->plugin->domains()->find( $id ) : null;
		$preview = get_transient( 'zndo_dns_preview_' . get_current_user_id() );
		$this->render(
			'dns',
			array(
				'domains'  => $this->plugin->domains()->all(),
				'domain'   => $domain,
				'records'  => $domain ? $this->plugin->dns()->records( (int) $domain->id ) : array(),
				'versions' => $domain ? $this->plugin->dns()->versions( (int) $domain->id ) : array(),
				'preview'  => is_array( $preview ) ? $preview : null,
			)
		);
	}

	public function render_connections() {
		$this->render(
			'connections',
			array(
				'domains'     => $this->plugin->domains()->all(),
				'connections' => $this->plugin->connections()->all(),
			)
		);
	}

	public function render_settings() {
		$settings = $this->plugin->settings();
		if ( ! empty( $settings['control_plane_key'] ) ) {
			$settings['control_plane_key_mask'] = Secrets::mask_secret( $settings['control_plane_key'] );
		} else {
			$settings['control_plane_key_mask'] = '';
		}
		$this->render( 'settings', array( 'settings' => $settings ) );
	}

	/**
	 * @param string $template Template.
	 * @param array  $data     Data.
	 */
	private function render( $template, array $data ) {
		if ( ! current_user_can( $this->cap() ) ) {
			return;
		}
		extract( $data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		include ZNDO_PLUGIN_DIR . 'src/Admin/views/header.php';
		include ZNDO_PLUGIN_DIR . 'src/Admin/views/' . $template . '.php';
	}

	/**
	 * @param string $raw Raw lines type name value ttl [priority].
	 * @return array
	 */
	private function parse_records( $raw ) {
		$out   = array();
		$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line || '#' === $line[0] ) {
				continue;
			}
			$parts = preg_split( '/\s+/', $line, 5 );
			if ( count( $parts ) < 3 ) {
				continue;
			}
			$out[] = array(
				'type'     => $parts[0],
				'name'     => $parts[1],
				'value'    => $parts[2],
				'ttl'      => isset( $parts[3] ) ? (int) $parts[3] : 3600,
				'priority' => isset( $parts[4] ) ? (int) $parts[4] : null,
			);
		}
		return $out;
	}

	private function cap() {
		return current_user_can( self::CAP ) ? self::CAP : 'manage_options';
	}

	private function dns_cap() {
		return current_user_can( self::CAP_DNS ) ? self::CAP_DNS : $this->cap();
	}

	private function transfer_cap() {
		return current_user_can( self::CAP_TRANSFER ) ? self::CAP_TRANSFER : $this->cap();
	}

	/**
	 * @param string $page Page.
	 * @param string $flag Flag.
	 * @param array  $extra Extra.
	 */
	private function go( $page, $flag, array $extra = array() ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => $page, 'zndo' => $flag ), $extra ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
