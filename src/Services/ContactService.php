<?php
/**
 * Contact profiles.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registrant / admin / tech / billing.
 */
class ContactService {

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
	 * @param array $data Data.
	 * @return int
	 */
	public function save( array $data ) {
		$now = $this->store->now();
		$row = array(
			'domain_id'  => isset( $data['domain_id'] ) ? (int) $data['domain_id'] : 0,
			'role'       => isset( $data['role'] ) ? sanitize_key( $data['role'] ) : 'registrant',
			'name'       => isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '',
			'org'        => isset( $data['org'] ) ? sanitize_text_field( $data['org'] ) : '',
			'email'      => isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '',
			'phone'      => isset( $data['phone'] ) ? sanitize_text_field( $data['phone'] ) : '',
			'address1'   => isset( $data['address1'] ) ? sanitize_text_field( $data['address1'] ) : '',
			'city'       => isset( $data['city'] ) ? sanitize_text_field( $data['city'] ) : '',
			'region'     => isset( $data['region'] ) ? sanitize_text_field( $data['region'] ) : '',
			'postal'     => isset( $data['postal'] ) ? sanitize_text_field( $data['postal'] ) : '',
			'country'    => isset( $data['country'] ) ? strtoupper( substr( sanitize_text_field( $data['country'] ), 0, 2 ) ) : '',
			'updated_at' => $now,
		);

		if ( ! empty( $data['id'] ) ) {
			$this->store->update( $this->store->table( 'zn_domains_contacts' ), $row, array( 'id' => (int) $data['id'] ) );
			return (int) $data['id'];
		}

		$row['created_at'] = $now;
		return $this->store->insert( $this->store->table( 'zn_domains_contacts' ), $row );
	}

	/**
	 * @param int $domain_id Domain.
	 * @return array
	 */
	public function for_domain( $domain_id ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_contacts' );
		return $this->store->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE domain_id = %d ORDER BY role", (int) $domain_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/**
	 * @return array
	 */
	public function profiles() {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_contacts' );
		return $this->store->get_results( "SELECT * FROM {$table} WHERE domain_id = 0 ORDER BY name" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
}
