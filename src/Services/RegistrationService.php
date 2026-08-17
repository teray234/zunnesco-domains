<?php
/**
 * Registration: Commerce authorize then registrar then capture.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\Plugin;
use Zunnesco\Domains\Pricing\Checkout;
use Zunnesco\Domains\Registrar\Adapters\SandboxAdapter;
use Zunnesco\Domains\Schema\DomainName;
use Zunnesco\Domains\Support\Audit;
use Zunnesco\Domains\Support\ControlPlaneClient;
use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Does not claim ownership until the registrar result confirms it.
 */
class RegistrationService {

	/**
	 * @var Store
	 */
	private $store;

	/**
	 * @var ControlPlaneClient
	 */
	private $plane;

	/**
	 * @var DomainService
	 */
	private $domains;

	/**
	 * @param Store              $store   Store.
	 * @param ControlPlaneClient $plane   Plane.
	 * @param DomainService      $domains Domains.
	 */
	public function __construct( Store $store, ControlPlaneClient $plane, DomainService $domains ) {
		$this->store   = $store;
		$this->plane   = $plane;
		$this->domains = $domains;
	}

	/**
	 * @param array $request Request.
	 * @return array
	 */
	public function register( array $request ) {
		$fqdn = DomainName::normalize( isset( $request['fqdn'] ) ? $request['fqdn'] : '' );
		$key  = isset( $request['idempotency_key'] ) ? (string) $request['idempotency_key'] : '';
		if ( '' === $key ) {
			$key = function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : bin2hex( random_bytes( 16 ) );
		}

		/**
		 * Whether this FQDN may be registered.
		 *
		 * @since 1.0.0
		 *
		 * @param bool   $allowed Allowed.
		 * @param string $fqdn    FQDN.
		 * @param array  $request Request.
		 */
		$allowed = apply_filters( 'zunnesco_domains/can_register', true, $fqdn, $request );
		if ( ! $allowed ) {
			return array(
				'ok'     => false,
				'code'   => 'FORBIDDEN',
				'owned'  => false,
				'fqdn'   => $fqdn,
			);
		}

		$existing = $this->find_order( $key );
		if ( $existing ) {
			return json_decode( $existing->retail_snapshot, true ) ? array(
				'ok'     => 'registered' === $existing->status,
				'status' => $existing->status,
				'replay' => true,
				'order'  => $existing,
			) : array(
				'ok'     => 'registered' === $existing->status,
				'status' => $existing->status,
				'replay' => true,
			);
		}

		$plugin  = Plugin::instance();
		$adapter = new SandboxAdapter();
		$search  = $adapter->search( $fqdn );
		$row     = isset( $search['results'][0] ) ? $search['results'][0] : array();
		$prices  = isset( $row['prices'] ) && is_array( $row['prices'] ) ? $row['prices'] : array();

		/**
		 * Retail price snapshot override.
		 *
		 * @since 1.0.0
		 *
		 * @param array  $prices Prices.
		 * @param string $fqdn   FQDN.
		 */
		$retail = apply_filters( 'zunnesco_domains/retail_price', $prices, $fqdn );
		if ( is_array( $retail ) && $retail ) {
			$prices = $retail;
		}

		$order_id = $this->store->insert(
			$this->store->table( 'zn_domains_orders' ),
			array(
				'domain_id'        => 0,
				'fqdn'             => $fqdn,
				'type'             => 'register',
				'status'           => 'pending_payment',
				'idempotency_key'  => $key,
				'cost_snapshot'    => wp_json_encode( $prices ),
				'retail_snapshot'  => wp_json_encode( $prices ),
				'commerce_ref'     => '',
				'captured'         => 0,
				'created_at'       => $this->store->now(),
				'updated_at'       => $this->store->now(),
			)
		);

		$commerce = function_exists( 'zunnesco_commerce' ) ? zunnesco_commerce() : null;
		$payload  = array_merge(
			$request,
			array(
				'fqdn'            => $fqdn,
				'idempotency_key' => $key,
				'prices'          => $prices,
			)
		);

		$submit = function ( $order ) use ( $plugin, $adapter ) {
			if ( $plugin->uses_control_plane() ) {
				return $this->plane->request( 'POST', '/api/v1/domains/register', $order, array(), $order['idempotency_key'] );
			}
			return $adapter->register( $order );
		};

		if ( $commerce ) {
			$flow = Checkout::authorize_submit_capture( $commerce, $payload, $submit );
			if ( empty( $flow['ok'] ) ) {
				$this->store->update(
					$this->store->table( 'zn_domains_orders' ),
					array(
						'status'     => 'failed',
						'captured'   => 0,
						'updated_at' => $this->store->now(),
					),
					array( 'id' => $order_id )
				);
				return $flow;
			}
			$reg = $flow['registrar'];
			$this->complete( $order_id, $fqdn, $reg, $prices, ! empty( $flow['captured'] ), $request );
			return $flow;
		}

		$this->store->update(
			$this->store->table( 'zn_domains_orders' ),
			array(
				'status'     => 'pending_payment',
				'updated_at' => $this->store->now(),
			),
			array( 'id' => $order_id )
		);

		if ( ! empty( $request['complete_sandbox'] ) || empty( $request['wait_for_payment'] ) ) {
			$reg = call_user_func( $submit, $payload );
			if ( empty( $reg['ok'] ) ) {
				$this->store->update(
					$this->store->table( 'zn_domains_orders' ),
					array(
						'status'     => 'failed',
						'captured'   => 0,
						'updated_at' => $this->store->now(),
					),
					array( 'id' => $order_id )
				);
				return $reg;
			}
			$this->complete( $order_id, $fqdn, $reg, $prices, false, $request );
			return $reg;
		}

		return array(
			'ok'      => true,
			'status'  => 'pending_payment',
			'owned'   => false,
			'order_id'=> $order_id,
			'fqdn'    => $fqdn,
			'note'    => 'Payment pending. Domain is not owned until registrar confirmation.',
		);
	}

	/**
	 * @param int    $order_id Order.
	 * @param string $fqdn     FQDN.
	 * @param array  $reg      Registrar result.
	 * @param array  $prices   Snapshot.
	 * @param bool   $captured Captured.
	 * @param array  $request  Request.
	 */
	private function complete( $order_id, $fqdn, array $reg, array $prices, $captured, array $request ) {
		$expires = isset( $reg['registrar_expires_at'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $reg['registrar_expires_at'] ) ) : null;
		$created = isset( $reg['registrar_created_at'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $reg['registrar_created_at'] ) ) : null;

		$domain_id = $this->domains->save(
			array(
				'fqdn'                => $fqdn,
				'tld'                 => DomainName::tld( $fqdn ),
				'status'              => 'registered',
				'registrar'           => 'sandbox',
				'dns_provider'        => 'local',
				'external_id'         => isset( $reg['external_id'] ) ? $reg['external_id'] : '',
				'client_user_id'      => isset( $request['client_user_id'] ) ? (int) $request['client_user_id'] : 0,
				'locked'              => 1,
				'auto_renew'          => ! empty( $request['auto_renew'] ) ? 1 : 0,
				'expires_at'          => $expires,
				'created_at_evidence' => $created,
				'expires_at_evidence' => $expires,
				'grace_until'         => null,
				'redemption_until'    => null,
				'price_snapshot'      => $prices,
				'sandbox'             => 1,
			)
		);

		$this->store->update(
			$this->store->table( 'zn_domains_orders' ),
			array(
				'domain_id'  => $domain_id,
				'status'     => 'registered',
				'captured'   => $captured ? 1 : 0,
				'updated_at' => $this->store->now(),
			),
			array( 'id' => $order_id )
		);

		( new Audit( $this->store ) )->log( $domain_id, 'registered', array( 'fqdn' => $fqdn, 'external_id' => isset( $reg['external_id'] ) ? $reg['external_id'] : '' ) );

		/**
		 * Fires after a registrar-confirmed registration.
		 *
		 * @since 1.0.0
		 *
		 * @param int   $domain_id Domain id.
		 * @param array $reg       Registrar result.
		 */
		do_action( 'zunnesco_domains/registered', $domain_id, $reg );
	}

	/**
	 * @param string $key Key.
	 * @return object|null
	 */
	private function find_order( $key ) {
		global $wpdb;
		$table = $this->store->table( 'zn_domains_orders' );
		return $this->store->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE idempotency_key = %s", $key ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
}
