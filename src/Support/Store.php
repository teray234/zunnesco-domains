<?php
/**
 * Thin wpdb helper.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Table names use zn_domains_* to avoid collisions.
 */
class Store {

	/**
	 * @param string $suffix Table suffix after prefix.
	 * @return string
	 */
	public function table( $suffix ) {
		global $wpdb;
		return $wpdb->prefix . $suffix;
	}

	/**
	 * @param string $sql SQL.
	 * @return array
	 */
	public function get_results( $sql ) {
		global $wpdb;
		$rows = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * @param string $sql SQL.
	 * @return object|null
	 */
	public function get_row( $sql ) {
		global $wpdb;
		$row = $wpdb->get_row( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL
		return $row ? $row : null;
	}

	/**
	 * @param string $table Table.
	 * @param array  $data  Data.
	 * @return int
	 */
	public function insert( $table, array $data ) {
		global $wpdb;
		$wpdb->insert( $table, $data );
		return (int) $wpdb->insert_id;
	}

	/**
	 * @param string $table Table.
	 * @param array  $data  Data.
	 * @param array  $where Where.
	 * @return bool
	 */
	public function update( $table, array $data, array $where ) {
		global $wpdb;
		return false !== $wpdb->update( $table, $data, $where );
	}

	/**
	 * @param string $table Table.
	 * @param array  $where Where.
	 * @return bool
	 */
	public function delete( $table, array $where ) {
		global $wpdb;
		return false !== $wpdb->delete( $table, $where );
	}

	/**
	 * @return string
	 */
	public function now() {
		return gmdate( 'Y-m-d H:i:s' );
	}
}
