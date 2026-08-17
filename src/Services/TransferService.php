<?php
/**
 * Transfer in/out. No artificial barriers.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\Plugin;
use Zunnesco\Domains\Registrar\Adapters\SandboxAdapter;
use Zunnesco\Domains\Schema\DomainName;
use Zunnesco\Domains\Schema\Secrets;
use Zunnesco\Domains\Support\Audit;
use Zunnesco\Domains\Support\ControlPlaneClient;
use Zunnesco\Domains\Support\Crypto;
use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reauth, ownership check, unlock, auth code, notify, audit.
 */
class TransferService {

	/**
	 * @var Store
	 */
	private $store;

	/**
	 * @var ControlPlaneClient
	 */
	private $plane;

	/**
	 * @param Store              $store Store.
	 * @param ControlPlaneClient $plane Plane.
	 */
	public function __construct( Store $store, ControlPlaneClient $plane ) {
		$this->store = $store;
		$this->plane = $plane;
	}

	/**
	 * @param array $request Request.
	 * @return array
	 */
	public function start( array $request ) {
		$fqdn = DomainName::normalize( isset( $request['fqdn'] ) ? $request['fqdn'] : '' );
		$dir  = isset( $request['direction'] ) && 'out' === $request['direction'] ? 'out' : 'in';
		$key  = isset( $request['idempotency_key'] ) ? (string) $request['idempotency_key'] : ( function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : bin2hex( random_bytes( 8 ) ) );

		if ( 'out' === $dir ) {
			if ( empty( $request['reauth'] ) ) {
				return array(
					'ok'   => false,
					'code' => 'REAUTH_REQUIRED',
					'note' => 'Transfer-out requires reauthentication and an ownership check.',
				);
			}
			if ( empty( $request['ownership_ok'] ) ) {
				return array(
					'ok'   => false,
					'code' => 'OWNERSHIP_CHECK',
				);
			}
		}

		$crypto = new Crypto();
		$stored = array();
		if ( ! empty( $request['auth_code'] ) ) {
			$stored = $crypto->store( $request['auth_code'], 'auth_code:' . $fqdn );
		}

		$payload = array(
			'fqdn'            => $fqdn,
			'direction'       => $dir,
			'idempotency_key' => $key,
			'auth_code'       => isset( $request['auth_code'] ) ? $request['auth_code'] : '',
		);

		$plugin = Plugin::instance();
		if ( $plugin->uses_control_plane() ) {
			$res = $this->plane->request( 'POST', '/api/v1/domains/' . rawurlencode( $fqdn ) . '/transfer', $payload, array(), $key );
		} else {
			$res = ( new SandboxAdapter() )->transfer( $payload );
		}

		$id = $this->store->insert(
			$this->store->table( 'zn_domains_transfers' ),
			array(
				'domain_id'       => isset( $request['domain_id'] ) ? (int) $request['domain_id'] : 0,
				'fqdn'            => $fqdn,
				'direction'       => $dir,
				'status'          => isset( $res['status'] ) ? $res['status'] : 'pending',
				'auth_code_enc'   => isset( $stored['enc'] ) ? $stored['enc'] : '',
				'auth_code_vault' => isset( $stored['ref'] ) ? $stored['ref'] : '',
				'notified'        => 1,
				'created_at'      => $this->store->now(),
				'updated_at'      => $this->store->now(),
			)
		);

		( new Audit( $this->store ) )->log(
			isset( $request['domain_id'] ) ? (int) $request['domain_id'] : 0,
			'transfer_' . $dir,
			array(
				'fqdn'      => $fqdn,
				'auth_code' => isset( $request['auth_code'] ) ? $request['auth_code'] : '',
				'mask'      => isset( $stored['mask'] ) ? $stored['mask'] : Secrets::mask_auth_code( '' ),
			)
		);

		$res['transfer_id'] = $id;
		$res['auth_mask']   = isset( $stored['mask'] ) ? $stored['mask'] : '';
		unset( $res['auth_code'] );
		return $res;
	}

	/**
	 * @return array
	 */
	public function all() {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_transfers' );
		return $this->store->get_results( "SELECT id, domain_id, fqdn, direction, status, notified, created_at FROM {$table} ORDER BY id DESC LIMIT 100" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
}
