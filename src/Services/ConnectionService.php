<?php
/**
 * Connection wizard SDK.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\Support\Audit;
use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Target modules supply records via zunnesco_domains/connection_records.
 */
class ConnectionService {

	/**
	 * @var Store
	 */
	private $store;

	/**
	 * @var DnsService
	 */
	private $dns;

	/**
	 * @param Store      $store Store.
	 * @param DnsService $dns   DNS.
	 */
	public function __construct( Store $store, DnsService $dns ) {
		$this->store = $store;
		$this->dns   = $dns;
	}

	/**
	 * @param array $args Args.
	 * @return array
	 */
	public function create( array $args ) {
		$domain_id   = isset( $args['domain_id'] ) ? (int) $args['domain_id'] : 0;
		$target_type = isset( $args['target_type'] ) ? sanitize_text_field( $args['target_type'] ) : '';
		$target_id   = isset( $args['target_id'] ) ? sanitize_text_field( (string) $args['target_id'] ) : '';

		/**
		 * Required DNS records for a connection target.
		 *
		 * @since 1.0.0
		 *
		 * @param array  $records Records.
		 * @param array  $args    Args.
		 */
		$records = apply_filters( 'zunnesco_domains/connection_records', array(), $args );
		if ( ! is_array( $records ) ) {
			$records = array();
		}

		$id = $this->store->insert(
			$this->store->table( 'zn_domains_connections' ),
			array(
				'domain_id'     => $domain_id,
				'target_type'   => $target_type,
				'target_id'     => $target_id,
				'status'        => $records ? 'records_ready' : 'pending',
				'records_json'  => wp_json_encode( $records ),
				'created_at'    => $this->store->now(),
				'updated_at'    => $this->store->now(),
			)
		);

		if ( $records && $domain_id ) {
			$merged = array_merge( $this->dns->records( $domain_id ), $records );
			$this->dns->publish( $domain_id, $merged, 'connection:' . $target_type );
		}

		( new Audit( $this->store ) )->log( $domain_id, 'connection.create', array( 'target_type' => $target_type, 'target_id' => $target_id ) );

		return array(
			'id'          => $id,
			'domain_id'   => $domain_id,
			'target_type' => $target_type,
			'target_id'   => $target_id,
			'records'     => $records,
			'status'      => $records ? 'records_ready' : 'pending',
		);
	}

	/**
	 * @param int $domain_id Domain.
	 * @return array
	 */
	public function for_domain( $domain_id ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_connections' );
		return $this->store->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE domain_id = %d ORDER BY id DESC", (int) $domain_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/**
	 * @return array
	 */
	public function all() {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_connections' );
		return $this->store->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 100" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
}
