<?php
/**
 * Audit log. Secrets are redacted.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Support;

use Zunnesco\Domains\Schema\Secrets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Append-only events.
 */
class Audit {

	/**
	 * @var Store
	 */
	private $store;

	/**
	 * @param Store $store Store.
	 */
	public function __construct( Store $store ) {
		$this->store = $store;
	}

	/**
	 * @param int    $domain_id Domain.
	 * @param string $event     Event.
	 * @param array  $meta      Meta.
	 */
	public function log( $domain_id, $event, array $meta = array() ) {
		$actor = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$this->store->insert(
			$this->store->table( 'zn_domains_audit_log' ),
			array(
				'domain_id'  => (int) $domain_id,
				'actor_id'   => $actor,
				'event'      => substr( (string) $event, 0, 64 ),
				'meta_json'  => wp_json_encode( Secrets::redact( $meta ) ),
				'created_at' => $this->store->now(),
			)
		);
	}

	/**
	 * @param int $limit Limit.
	 * @return array
	 */
	public function recent( $limit = 50 ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_audit_log' );
		$limit = max( 1, (int) $limit );
		return $this->store->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
}
