<?php
/**
 * Signed HMAC client for the Laravel control plane.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Support;

use Zunnesco\Domains\Plugin;
use Zunnesco\Domains\Schema\Hmac;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses sandbox adapters when URL+key are not set.
 */
class ControlPlaneClient {

	/**
	 * @param string $method Method.
	 * @param string $path   Path like /api/v1/domains/search.
	 * @param array  $body   JSON body.
	 * @param array  $query  Query.
	 * @param string $idem   Idempotency key.
	 * @return array
	 */
	public function request( $method, $path, array $body = array(), array $query = array(), $idem = '' ) {
		$plugin = Plugin::instance();
		if ( ! $plugin->uses_control_plane() ) {
			return array(
				'ok'      => false,
				'code'    => 'SANDBOX_LOCAL',
				'sandbox' => true,
			);
		}

		$settings = $plugin->settings();
		$url      = rtrim( (string) $settings['control_plane_url'], '/' ) . $path;
		if ( $query ) {
			$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $query );
		}

		$raw       = $body ? wp_json_encode( $body ) : '';
		$timestamp = (string) time();
		$sig       = Hmac::sign( $settings['control_plane_key'], $timestamp, $method, $path, $raw );

		$headers = array(
			'Content-Type'     => 'application/json',
			'Accept'           => 'application/json',
			'X-Zndo-Timestamp' => $timestamp,
			'X-Zndo-Key'       => 'wp-client',
			'X-Zndo-Signature' => $sig,
		);
		if ( $idem ) {
			$headers['Idempotency-Key'] = $idem;
		}

		$args = array(
			'timeout' => 20,
			'headers' => $headers,
			'method'  => strtoupper( $method ),
		);
		if ( $raw ) {
			$args['body'] = $raw;
		}

		$response = wp_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'      => false,
				'code'    => 'NETWORK_ERROR',
				'message' => $response->get_error_message(),
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}
		$data['ok']     = $status >= 200 && $status < 300;
		$data['status'] = $status;
		return $data;
	}
}
