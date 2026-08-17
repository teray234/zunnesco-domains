<?php
/**
 * Plugin container.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains;

use Zunnesco\Domains\Admin\Admin;
use Zunnesco\Domains\Frontend\Shortcodes;
use Zunnesco\Domains\REST\RestController;
use Zunnesco\Domains\Services\ConnectionService;
use Zunnesco\Domains\Services\Cron;
use Zunnesco\Domains\Services\DnsService;
use Zunnesco\Domains\Services\DomainService;
use Zunnesco\Domains\Services\RegistrationService;
use Zunnesco\Domains\Services\SearchService;
use Zunnesco\Domains\Services\TransferService;
use Zunnesco\Domains\Support\ControlPlaneClient;
use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots admin, REST, shortcodes, and cron.
 */
class Plugin {

	/**
	 * @var self|null
	 */
	private static $instance;

	/**
	 * @var Store
	 */
	private $store;

	/**
	 * @var SearchService
	 */
	private $search;

	/**
	 * @var DomainService
	 */
	private $domains;

	/**
	 * @var DnsService
	 */
	private $dns;

	/**
	 * @var ConnectionService
	 */
	private $connections;

	/**
	 * @var RegistrationService
	 */
	private $registration;

	/**
	 * @var TransferService
	 */
	private $transfers;

	/**
	 * @var ControlPlaneClient
	 */
	private $plane;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		$this->store        = new Store();
		$this->plane        = new ControlPlaneClient();
		$this->search       = new SearchService( $this->plane );
		$this->domains      = new DomainService( $this->store );
		$this->dns          = new DnsService( $this->store );
		$this->connections  = new ConnectionService( $this->store, $this->dns );
		$this->registration = new RegistrationService( $this->store, $this->plane, $this->domains );
		$this->transfers    = new TransferService( $this->store, $this->plane );
	}

	/**
	 * Register hooks.
	 */
	public function register() {
		load_plugin_textdomain( 'zunnesco-domains', false, dirname( ZNDO_PLUGIN_BASENAME ) . '/languages' );

		( new Admin( $this ) )->register();
		( new RestController( $this ) )->register();
		( new Shortcodes( $this ) )->register();
		( new Cron( $this ) )->register();

		add_action( 'init', array( $this, 'maybe_upgrade' ) );

		/**
		 * Fires after Zunnesco Domains is ready.
		 *
		 * @since 1.0.0
		 *
		 * @param Plugin $plugin Plugin.
		 */
		do_action( 'zunnesco_domains/loaded', $this );
	}

	/**
	 * Schema upgrades.
	 */
	public function maybe_upgrade() {
		if ( get_option( 'zndo_db_version' ) !== ZNDO_DB_VERSION ) {
			Activator::install_tables();
		}

		$settings = get_option( 'zndo_settings', array() );
		$merged   = wp_parse_args( is_array( $settings ) ? $settings : array(), Activator::default_settings() );
		if ( $merged !== $settings ) {
			update_option( 'zndo_settings', $merged );
		}

		Activator::schedule_cron();
	}

	/**
	 * @return array
	 */
	public function settings() {
		$saved = get_option( 'zndo_settings', array() );
		$base  = wp_parse_args( is_array( $saved ) ? $saved : array(), Activator::default_settings() );
		if ( defined( 'ZNDO_CONTROL_PLANE_URL' ) && ZNDO_CONTROL_PLANE_URL ) {
			$base['control_plane_url'] = ZNDO_CONTROL_PLANE_URL;
		}
		if ( defined( 'ZNDO_CONTROL_PLANE_KEY' ) && ZNDO_CONTROL_PLANE_KEY ) {
			$base['control_plane_key'] = ZNDO_CONTROL_PLANE_KEY;
		}
		return $base;
	}

	/**
	 * Whether signed control-plane calls are configured.
	 *
	 * @return bool
	 */
	public function uses_control_plane() {
		$s = $this->settings();
		return '' !== trim( (string) $s['control_plane_url'] ) && '' !== trim( (string) $s['control_plane_key'] );
	}

	public function store() {
		return $this->store;
	}

	public function search() {
		return $this->search;
	}

	public function domains() {
		return $this->domains;
	}

	public function dns() {
		return $this->dns;
	}

	public function connections() {
		return $this->connections;
	}

	public function registration() {
		return $this->registration;
	}

	public function transfers() {
		return $this->transfers;
	}

	public function plane() {
		return $this->plane;
	}
}
