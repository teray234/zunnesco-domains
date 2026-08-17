<?php
/**
 * Portfolio rows.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Local domain records.
 */
class DomainService {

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
	 * @param array $filters Filters.
	 * @return array
	 */
	public function all( array $filters = array() ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains' );
		$sql   = "SELECT * FROM {$table} WHERE 1=1";
		$args  = array();

		if ( ! empty( $filters['status'] ) ) {
			$sql   .= ' AND status = %s';
			$args[] = sanitize_key( $filters['status'] );
		}
		if ( ! empty( $filters['client_user_id'] ) ) {
			$sql   .= ' AND client_user_id = %d';
			$args[] = (int) $filters['client_user_id'];
		}
		if ( ! empty( $filters['q'] ) ) {
			$sql   .= ' AND fqdn LIKE %s';
			$args[] = '%' . $wpdb->esc_like( $filters['q'] ) . '%';
		}

		$sql .= ' ORDER BY fqdn ASC';
		if ( $args ) {
			$sql = $wpdb->prepare( $sql, $args ); // phpcs:ignore WordPress.DB.PreparedSQL
		}

		return $this->store->get_results( $sql );
	}

	/**
	 * @param int $id Id.
	 * @return object|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains' );
		return $this->store->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/**
	 * @param string $fqdn FQDN.
	 * @return object|null
	 */
	public function find_fqdn( $fqdn ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains' );
		return $this->store->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE fqdn = %s", $fqdn ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/**
	 * @param array $data Data.
	 * @return int
	 */
	public function save( array $data ) {
		$now  = $this->store->now();
		$row  = array(
			'fqdn'                 => isset( $data['fqdn'] ) ? $data['fqdn'] : '',
			'tld'                  => isset( $data['tld'] ) ? $data['tld'] : '',
			'status'               => isset( $data['status'] ) ? $data['status'] : 'pending',
			'registrar'            => isset( $data['registrar'] ) ? $data['registrar'] : 'sandbox',
			'dns_provider'         => isset( $data['dns_provider'] ) ? $data['dns_provider'] : 'local',
			'external_id'          => isset( $data['external_id'] ) ? $data['external_id'] : '',
			'client_user_id'       => isset( $data['client_user_id'] ) ? (int) $data['client_user_id'] : 0,
			'locked'               => isset( $data['locked'] ) ? (int) $data['locked'] : 1,
			'auto_renew'           => isset( $data['auto_renew'] ) ? (int) $data['auto_renew'] : 1,
			'ssl_status'           => isset( $data['ssl_status'] ) ? $data['ssl_status'] : 'pending',
			'ssl_dns_challenge'    => isset( $data['ssl_dns_challenge'] ) ? $data['ssl_dns_challenge'] : '',
			'expires_at'           => isset( $data['expires_at'] ) ? $data['expires_at'] : null,
			'created_at_evidence'  => isset( $data['created_at_evidence'] ) ? $data['created_at_evidence'] : null,
			'expires_at_evidence'  => isset( $data['expires_at_evidence'] ) ? $data['expires_at_evidence'] : null,
			'grace_until'          => isset( $data['grace_until'] ) ? $data['grace_until'] : null,
			'redemption_until'     => isset( $data['redemption_until'] ) ? $data['redemption_until'] : null,
			'price_snapshot'       => isset( $data['price_snapshot'] ) ? ( is_string( $data['price_snapshot'] ) ? $data['price_snapshot'] : wp_json_encode( $data['price_snapshot'] ) ) : null,
			'health_json'          => isset( $data['health_json'] ) ? ( is_string( $data['health_json'] ) ? $data['health_json'] : wp_json_encode( $data['health_json'] ) ) : null,
			'sandbox'              => isset( $data['sandbox'] ) ? (int) $data['sandbox'] : 1,
			'updated_at'           => $now,
		);

		if ( ! empty( $data['id'] ) ) {
			$this->store->update( $this->store->table( 'zn_domains' ), $row, array( 'id' => (int) $data['id'] ) );
			return (int) $data['id'];
		}

		$row['created_at'] = $now;
		return $this->store->insert( $this->store->table( 'zn_domains' ), $row );
	}

	/**
	 * Separate health dimensions. Not one score.
	 *
	 * @param object $domain Domain.
	 * @return array
	 */
	public function health( $domain ) {
		$exp = 0;
		if ( ! empty( $domain->expires_at_evidence ) ) {
			$days = ( strtotime( $domain->expires_at_evidence . ' UTC' ) - time() ) / DAY_IN_SECONDS;
			$exp  = (int) max( 0, min( 100, $days ) );
		} elseif ( ! empty( $domain->expires_at ) ) {
			$days = ( strtotime( $domain->expires_at . ' UTC' ) - time() ) / DAY_IN_SECONDS;
			$exp  = (int) max( 0, min( 100, $days ) );
		}

		$lock = ! empty( $domain->locked ) ? 100 : 20;
		$ssl  = 'active' === $domain->ssl_status ? 100 : ( 'pending' === $domain->ssl_status ? 40 : 10 );

		return array(
			'expiration' => $exp,
			'lock'       => $lock,
			'dns'        => 70,
			'ssl'        => $ssl,
			'note'       => 'Health dimensions are separate numbers. Hosting owns certificate install.',
		);
	}

	/**
	 * SSL coordination stub.
	 *
	 * @param int $id Domain id.
	 * @return array
	 */
	public function ssl( $id ) {
		$domain = $this->find( $id );
		if ( ! $domain ) {
			return array( 'ok' => false, 'code' => 'NOT_FOUND' );
		}

		$challenge = array(
			'type'  => 'dns-01',
			'name'  => '_acme-challenge',
			'value' => 'pending-hosting',
			'note'  => 'Zunnesco Hosting owns certificate install. Domains only coordinates DNS challenge fields.',
		);

		$this->save(
			array(
				'id'                 => (int) $id,
				'fqdn'               => $domain->fqdn,
				'tld'                => $domain->tld,
				'status'             => $domain->status,
				'ssl_status'         => $domain->ssl_status ? $domain->ssl_status : 'pending',
				'ssl_dns_challenge'  => wp_json_encode( $challenge ),
			)
		);

		return array(
			'ok'         => true,
			'status'     => $domain->ssl_status ? $domain->ssl_status : 'pending',
			'challenge'  => $challenge,
		);
	}
}
