<?php
/**
 * REST API.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\REST;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use Zunnesco\Domains\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * /wp-json/zunnesco-domains/v1/*
 */
class RestController {

	const NAMESPACE = 'zunnesco-domains/v1';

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
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Routes.
	 */
	public function routes() {
		register_rest_route(
			self::NAMESPACE,
			'/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'search' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/portfolio',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'portfolio' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/dns/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'dns_get' ),
					'permission_callback' => array( $this, 'can_dns' ),
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( $this, 'dns_put' ),
					'permission_callback' => array( $this, 'can_dns' ),
				),
			)
		);
	}

	/**
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'zunnesco_domains_manage' ) || current_user_can( 'manage_options' );
	}

	/**
	 * @return bool
	 */
	public function can_dns() {
		return current_user_can( 'zunnesco_domains_dns' ) || $this->can_manage();
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function search( WP_REST_Request $request ) {
		$q = (string) $request->get_param( 'q' );
		return new WP_REST_Response( $this->plugin->search()->search( $q ), 200 );
	}

	/**
	 * @return WP_REST_Response
	 */
	public function portfolio() {
		$rows = array();
		foreach ( $this->plugin->domains()->all() as $domain ) {
			$rows[] = array(
				'id'     => (int) $domain->id,
				'fqdn'   => $domain->fqdn,
				'status' => $domain->status,
				'health' => $this->plugin->domains()->health( $domain ),
				'sandbox'=> (bool) $domain->sandbox,
			);
		}
		return new WP_REST_Response( array( 'domains' => $rows ), 200 );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function dns_get( WP_REST_Request $request ) {
		$id     = (int) $request->get_param( 'id' );
		$domain = $this->plugin->domains()->find( $id );
		if ( ! $domain ) {
			return new WP_Error( 'zndo_not_found', __( 'Domain not found.', 'zunnesco-domains' ), array( 'status' => 404 ) );
		}
		return new WP_REST_Response(
			array(
				'domain'   => $domain->fqdn,
				'records'  => $this->plugin->dns()->records( $id ),
				'versions' => $this->plugin->dns()->versions( $id ),
			),
			200
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function dns_put( WP_REST_Request $request ) {
		$id      = (int) $request->get_param( 'id' );
		$domain  = $this->plugin->domains()->find( $id );
		if ( ! $domain ) {
			return new WP_Error( 'zndo_not_found', __( 'Domain not found.', 'zunnesco-domains' ), array( 'status' => 404 ) );
		}
		$body    = $request->get_json_params();
		$records = isset( $body['records'] ) && is_array( $body['records'] ) ? $body['records'] : array();
		$result  = $this->plugin->dns()->publish( $id, $records, 'rest' );
		return new WP_REST_Response( $result, ! empty( $result['ok'] ) ? 200 : 422 );
	}
}
