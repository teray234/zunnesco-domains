<?php
/**
 * DNS zone editor with version snapshots and rollback.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\DnsProvider\ZoneEditor;
use Zunnesco\Domains\Support\Audit;
use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Snapshot before publish. Templates preview additions/updates/conflicts/removals.
 */
class DnsService {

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
	 * @param int $domain_id Domain.
	 * @return array
	 */
	public function records( $domain_id ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_dns_records' );
		$rows  = $this->store->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE domain_id = %d ORDER BY type, name", (int) $domain_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$out   = array();
		foreach ( $rows as $row ) {
			$out[] = array(
				'id'       => (int) $row->id,
				'type'     => $row->type,
				'name'     => $row->name,
				'value'    => $row->value,
				'ttl'      => (int) $row->ttl,
				'priority' => null !== $row->priority ? (int) $row->priority : null,
			);
		}
		return $out;
	}

	/**
	 * @param int    $domain_id Domain.
	 * @param array  $desired   Desired records.
	 * @param string $note      Note.
	 * @return array
	 */
	public function publish( $domain_id, array $desired, $note = '' ) {
		$current = $this->records( $domain_id );
		$preview = ZoneEditor::diff( $current, $desired );
		if ( $preview['conflicts'] ) {
			return array(
				'ok'      => false,
				'code'    => 'CONFLICTS',
				'preview' => $preview,
			);
		}

		foreach ( $desired as $record ) {
			$check = ZoneEditor::validate_record( $record );
			if ( empty( $check['ok'] ) ) {
				return array(
					'ok'     => false,
					'code'   => 'INVALID_RECORDS',
					'errors' => $check['errors'],
					'preview'=> $preview,
				);
			}
		}

		$this->snapshot( $domain_id, $current, $note ? $note : 'pre-publish' );
		$this->replace_records( $domain_id, $desired );

		( new Audit( $this->store ) )->log( $domain_id, 'dns.changed', array( 'preview' => $preview ) );

		/**
		 * Fires after DNS records change.
		 *
		 * @since 1.0.0
		 *
		 * @param int   $domain_id Domain.
		 * @param array $desired   Records.
		 * @param array $preview   Diff.
		 */
		do_action( 'zunnesco_domains/dns.changed', $domain_id, $desired, $preview );

		return array(
			'ok'      => true,
			'preview' => $preview,
			'records' => $this->records( $domain_id ),
			'warning' => ZoneEditor::dnssec_warning(),
		);
	}

	/**
	 * Preview a template against the current zone.
	 *
	 * @param int    $domain_id Domain.
	 * @param string $template  Template.
	 * @param array  $ctx       Context.
	 * @return array
	 */
	public function preview_template( $domain_id, $template, array $ctx = array() ) {
		$records = ZoneEditor::template( $template, $ctx );
		$merged  = array_merge( $this->records( $domain_id ), $records );
		return array(
			'template' => $template,
			'records'  => $records,
			'preview'  => ZoneEditor::diff( $this->records( $domain_id ), $merged ),
		);
	}

	/**
	 * @param int $domain_id Domain.
	 * @param int $version   Version.
	 * @return array
	 */
	public function rollback( $domain_id, $version ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_dns_versions' );
		$row   = $this->store->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE domain_id = %d AND version = %d", (int) $domain_id, (int) $version ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( ! $row ) {
			return array( 'ok' => false, 'code' => 'VERSION_NOT_FOUND' );
		}

		$records = json_decode( $row->records_json, true );
		if ( ! is_array( $records ) ) {
			$records = array();
		}

		$this->snapshot( $domain_id, $this->records( $domain_id ), 'pre-rollback' );
		$this->replace_records( $domain_id, $records );

		do_action( 'zunnesco_domains/dns.changed', $domain_id, $records, array( 'rollback' => (int) $version ) );

		return array(
			'ok'      => true,
			'version' => (int) $version,
			'records' => $this->records( $domain_id ),
		);
	}

	/**
	 * @param int $domain_id Domain.
	 * @return array
	 */
	public function versions( $domain_id ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_dns_versions' );
		return $this->store->get_results( $wpdb->prepare( "SELECT id, version, note, created_at FROM {$table} WHERE domain_id = %d ORDER BY version DESC", (int) $domain_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/**
	 * @param int    $domain_id Domain.
	 * @param array  $records   Records.
	 * @param string $note      Note.
	 */
	public function snapshot( $domain_id, array $records, $note = '' ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_dns_versions' );
		$max   = $this->store->get_row( $wpdb->prepare( "SELECT MAX(version) AS v FROM {$table} WHERE domain_id = %d", (int) $domain_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$next  = $max && $max->v ? ( (int) $max->v + 1 ) : 1;
		$this->store->insert(
			$table,
			array(
				'domain_id'     => (int) $domain_id,
				'version'       => $next,
				'records_json'  => wp_json_encode( $records ),
				'note'          => substr( (string) $note, 0, 191 ),
				'created_at'    => $this->store->now(),
			)
		);
	}

	/**
	 * @param int   $domain_id Domain.
	 * @param array $records   Records.
	 */
	private function replace_records( $domain_id, array $records ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_dns_records' );
		$wpdb->delete( $table, array( 'domain_id' => (int) $domain_id ) );
		foreach ( $records as $record ) {
			$check = ZoneEditor::validate_record( $record );
			$row   = $check['record'];
			$this->store->insert(
				$table,
				array(
					'domain_id'  => (int) $domain_id,
					'type'       => $row['type'],
					'name'       => $row['name'],
					'value'      => $row['value'],
					'ttl'        => $row['ttl'],
					'priority'   => $row['priority'],
					'created_at' => $this->store->now(),
				)
			);
		}
	}
}
