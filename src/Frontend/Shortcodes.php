<?php
/**
 * Public shortcodes.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Frontend;

use Zunnesco\Domains\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [zunnesco_domains_portfolio] and [zunnesco_domain_search]
 */
class Shortcodes {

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
		add_shortcode( 'zunnesco_domains_portfolio', array( $this, 'portfolio' ) );
		add_shortcode( 'zunnesco_domain_search', array( $this, 'search' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Assets.
	 */
	public function assets() {
		wp_enqueue_style( 'zndo-frontend', ZNDO_PLUGIN_URL . 'assets/frontend/frontend.css', array(), ZNDO_VERSION );
	}

	/**
	 * @return string
	 */
	public function portfolio() {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Log in to view your domains.', 'zunnesco-domains' ) . '</p>';
		}

		$user    = get_current_user_id();
		$domains = $this->plugin->domains()->all( array( 'client_user_id' => $user ) );
		if ( current_user_can( 'zunnesco_domains_manage' ) && isset( $_GET['all'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$domains = $this->plugin->domains()->all();
		}

		ob_start();
		echo '<div class="zndo-portfolio">';
		if ( ! $this->plugin->uses_control_plane() ) {
			echo '<p class="zndo-sandbox">' . esc_html__( 'Sandbox portfolio — not live registrar state.', 'zunnesco-domains' ) . '</p>';
		}
		echo '<ul>';
		foreach ( $domains as $domain ) {
			$health = $this->plugin->domains()->health( $domain );
			echo '<li><strong>' . esc_html( $domain->fqdn ) . '</strong> — ' . esc_html( $domain->status );
			echo ' <small>' . esc_html( sprintf( 'exp %d · lock %d · DNS %d · SSL %d', $health['expiration'], $health['lock'], $health['dns'], $health['ssl'] ) ) . '</small></li>';
		}
		echo '</ul></div>';
		return (string) ob_get_clean();
	}

	/**
	 * @param array|string $atts Atts.
	 * @return string
	 */
	public function search( $atts ) {
		unset( $atts );
		$q       = isset( $_GET['zndo_q'] ) ? sanitize_text_field( wp_unslash( $_GET['zndo_q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$results = $q ? $this->plugin->search()->search( $q ) : array( 'results' => array() );

		ob_start();
		echo '<form class="zndo-search" method="get">';
		echo '<input type="search" name="zndo_q" value="' . esc_attr( $q ) . '" />';
		echo '<button type="submit">' . esc_html__( 'Search domains', 'zunnesco-domains' ) . '</button>';
		echo '</form>';
		if ( ! empty( $results['sandbox'] ) ) {
			echo '<p class="zndo-sandbox">' . esc_html__( 'Sandbox availability — not live registrar state.', 'zunnesco-domains' ) . '</p>';
		}
		echo '<ul class="zndo-results">';
		$rows = isset( $results['results'] ) ? $results['results'] : array();
		foreach ( $rows as $row ) {
			echo '<li>' . esc_html( $row['fqdn'] . ' — ' . $row['status'] ) . '</li>';
		}
		echo '</ul>';
		return (string) ob_get_clean();
	}
}
