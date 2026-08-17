<?php
/**
 * Fully working sandbox registrar. No live API.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar\Adapters;

use Zunnesco\Domains\Pricing\Money;
use Zunnesco\Domains\Pricing\PriceSnapshot;
use Zunnesco\Domains\Registrar\Availability;
use Zunnesco\Domains\Registrar\Capability;
use Zunnesco\Domains\Registrar\RegistrarAdapter;
use Zunnesco\Domains\Schema\DomainName;

/**
 * Local demo registrar. Results are labeled as not live registrar state.
 */
class SandboxAdapter implements RegistrarAdapter {

	const SOURCE = 'sandbox';

	/**
	 * Sample TLD flags until a live registrar syncs them.
	 *
	 * @var array
	 */
	private $tlds;

	/**
	 * Fixture availability by FQDN.
	 *
	 * @var array
	 */
	private $fixtures;

	/**
	 * Registered objects keyed by external id.
	 *
	 * @var array
	 */
	private $objects = array();

	/**
	 * Idempotency store.
	 *
	 * @var array
	 */
	private $idempotency = array();

	/**
	 * @param array $tlds     Optional TLD map.
	 * @param array $fixtures Optional availability fixtures.
	 */
	public function __construct( array $tlds = array(), array $fixtures = array() ) {
		$this->tlds     = $tlds ? $tlds : self::sample_tlds();
		$this->fixtures = $fixtures ? $fixtures : self::sample_fixtures();
	}

	/**
	 * Sample catalog. Prices are examples until synced from a live registrar.
	 *
	 * @return array
	 */
	public static function sample_tlds() {
		$flags = array(
			Capability::REGISTER,
			Capability::TRANSFER_IN,
			Capability::TRANSFER_OUT,
			Capability::RENEW,
			Capability::AUTO_RENEW,
			Capability::LOCK,
			Capability::AUTH_CODE,
			Capability::CONTACTS,
			Capability::PRIVACY,
			Capability::NAMESERVERS,
			Capability::PREMIUM,
		);

		return array(
			'com' => array(
				'supported' => true,
				'flags'     => array_merge( $flags, array( Capability::DNSSEC ) ),
				'prices'    => array(
					'currency'          => 'USD',
					'create_minor'      => 899,
					'renew_minor'       => 1299,
					'transfer_minor'    => 899,
					'premium_renew'     => false,
					'sample_until_sync' => true,
				),
			),
			'io'  => array(
				'supported' => true,
				'flags'     => $flags,
				'prices'    => array(
					'currency'          => 'USD',
					'create_minor'      => 3999,
					'renew_minor'       => 4999,
					'transfer_minor'    => 3999,
					'premium_renew'     => false,
					'sample_until_sync' => true,
				),
			),
			'app' => array(
				'supported' => true,
				'flags'     => array_merge( $flags, array( Capability::DNSSEC ) ),
				'prices'    => array(
					'currency'          => 'USD',
					'create_minor'      => 1499,
					'renew_minor'       => 1899,
					'transfer_minor'    => 1499,
					'premium_renew'     => false,
					'sample_until_sync' => true,
				),
			),
			'net' => array(
				'supported' => true,
				'flags'     => $flags,
				'prices'    => array(
					'currency'          => 'USD',
					'create_minor'      => 999,
					'renew_minor'       => 1399,
					'transfer_minor'    => 999,
					'premium_renew'     => false,
					'sample_until_sync' => true,
				),
			),
		);
	}

	/**
	 * @return array
	 */
	public static function sample_fixtures() {
		return array(
			'taken.com'        => Availability::REGISTERED,
			'premium.com'      => Availability::PREMIUM,
			'aftermarket.com'  => Availability::AFTERMARKET,
			'reserved.com'     => Availability::RESERVED,
			'unknown.com'      => Availability::UNKNOWN,
			'ratelimited.com'  => Availability::RATE_LIMITED,
			'review.com'       => Availability::REQUIRES_MANUAL_REVIEW,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function capabilities( $tld ) {
		$tld = Capability::normalize_tld( $tld );
		if ( '' === $tld || ! isset( $this->tlds[ $tld ] ) || empty( $this->tlds[ $tld ]['supported'] ) ) {
			return Capability::unsupported( $tld );
		}

		$row = $this->tlds[ $tld ];

		return array(
			'tld'         => $tld,
			'supported'   => true,
			'result'      => 'supported',
			'flags'       => isset( $row['flags'] ) ? $row['flags'] : array(),
			'prices'      => isset( $row['prices'] ) ? $row['prices'] : null,
			'checked_at'  => gmdate( 'c' ),
			'source'      => self::SOURCE,
			'sandbox'     => true,
			'live'        => false,
			'note'        => 'Sandbox capabilities. Not live registrar state.',
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function search( $query ) {
		$parsed = DomainName::parse_query( $query );
		$label  = $parsed['label'];
		$tlds   = $parsed['tlds'];

		if ( ! $tlds ) {
			$tlds = array_keys( $this->tlds );
		}

		$results = array();
		foreach ( $tlds as $tld ) {
			$caps = $this->capabilities( $tld );
			$fqdn = $label . '.' . Capability::normalize_tld( $tld );

			if ( empty( $caps['supported'] ) ) {
				$results[] = Availability::result(
					$fqdn,
					Availability::UNSUPPORTED,
					array(
						'registrar_source' => self::SOURCE,
						'sandbox'          => true,
						'live'             => false,
						'note'             => 'Unsupported TLD. Availability is not claimed.',
					)
				);
				continue;
			}

			$status = isset( $this->fixtures[ $fqdn ] ) ? $this->fixtures[ $fqdn ] : Availability::AVAILABLE;
			$prices = $this->prices_for( $tld, $status );

			$results[] = Availability::result(
				$fqdn,
				$status,
				array(
					'prices'           => $prices,
					'registrar_source' => self::SOURCE,
					'sandbox'          => true,
					'live'             => false,
					'owned'            => false,
					'note'             => 'Sandbox availability. Not live registrar state.',
					'dimensions'       => \Zunnesco\Domains\Schema\Scoring::dimensions( $fqdn, $prices ),
				)
			);
		}

		return array(
			'ok'      => true,
			'query'   => $parsed,
			'results' => $results,
			'sandbox' => true,
			'live'    => false,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function register( $request ) {
		$request = is_array( $request ) ? $request : array();
		$key     = isset( $request['idempotency_key'] ) ? (string) $request['idempotency_key'] : '';
		if ( '' === $key ) {
			return array(
				'ok'     => false,
				'code'   => 'IDEMPOTENCY_REQUIRED',
				'status' => 'failed',
				'owned'  => false,
			);
		}

		if ( isset( $this->idempotency[ $key ] ) ) {
			return $this->idempotency[ $key ];
		}

		$fqdn = isset( $request['fqdn'] ) ? DomainName::normalize( $request['fqdn'] ) : '';
		$tld  = DomainName::tld( $fqdn );
		$caps = $this->capabilities( $tld );

		if ( empty( $caps['supported'] ) || ! in_array( Capability::REGISTER, $caps['flags'], true ) ) {
			$result = array(
				'ok'     => false,
				'code'   => 'UNSUPPORTED_TLD',
				'status' => 'unsupported',
				'owned'  => false,
				'fqdn'   => $fqdn,
			);
			$this->idempotency[ $key ] = $result;
			return $result;
		}

		$search = $this->search( $fqdn );
		$row    = isset( $search['results'][0] ) ? $search['results'][0] : array();
		if ( empty( $row ) || Availability::AVAILABLE !== $row['status'] ) {
			$result = array(
				'ok'     => false,
				'code'   => 'NOT_AVAILABLE',
				'status' => isset( $row['status'] ) ? $row['status'] : Availability::UNKNOWN,
				'owned'  => false,
				'fqdn'   => $fqdn,
				'result' => $row,
			);
			$this->idempotency[ $key ] = $result;
			return $result;
		}

		if ( ! empty( $request['force_fail'] ) ) {
			$result = array(
				'ok'     => false,
				'code'   => 'REGISTRAR_REJECTED',
				'status' => 'failed',
				'owned'  => false,
				'fqdn'   => $fqdn,
			);
			$this->idempotency[ $key ] = $result;
			return $result;
		}

		$created = gmdate( 'c' );
		$expiry  = gmdate( 'c', strtotime( '+1 year' ) );
		$ext     = 'sbx_' . substr( sha1( $key . '|' . $fqdn ), 0, 16 );
		$prices  = $this->prices_for( $tld, Availability::AVAILABLE );

		$object = array(
			'ok'                   => true,
			'code'                 => 'REGISTERED',
			'status'               => 'registered',
			'owned'                => true,
			'fqdn'                 => $fqdn,
			'external_id'          => $ext,
			'locked'               => true,
			'auto_renew'           => ! empty( $request['auto_renew'] ),
			'created_at'           => $created,
			'expires_at'           => $expiry,
			'registrar_created_at' => $created,
			'registrar_expires_at' => $expiry,
			'grace_until'          => null,
			'redemption_until'     => null,
			'price_snapshot'       => $prices,
			'sandbox'              => true,
			'live'                 => false,
			'note'                 => 'Sandbox registration. Not live registrar state.',
		);

		$this->objects[ $ext ]     = $object;
		$this->fixtures[ $fqdn ]   = Availability::REGISTERED;
		$this->idempotency[ $key ] = $object;

		return $object;
	}

	/**
	 * {@inheritdoc}
	 */
	public function transfer( $request ) {
		$request = is_array( $request ) ? $request : array();
		$key     = isset( $request['idempotency_key'] ) ? (string) $request['idempotency_key'] : '';
		if ( '' === $key ) {
			return array(
				'ok'     => false,
				'code'   => 'IDEMPOTENCY_REQUIRED',
				'status' => 'failed',
			);
		}

		if ( isset( $this->idempotency[ $key ] ) ) {
			return $this->idempotency[ $key ];
		}

		$fqdn = isset( $request['fqdn'] ) ? DomainName::normalize( $request['fqdn'] ) : '';
		$tld  = DomainName::tld( $fqdn );
		$caps = $this->capabilities( $tld );
		$dir  = isset( $request['direction'] ) ? $request['direction'] : 'in';

		$flag = 'in' === $dir ? Capability::TRANSFER_IN : Capability::TRANSFER_OUT;
		if ( empty( $caps['supported'] ) || ! in_array( $flag, $caps['flags'], true ) ) {
			$result = array(
				'ok'     => false,
				'code'   => 'UNSUPPORTED_TLD',
				'status' => 'unsupported',
				'fqdn'   => $fqdn,
			);
			$this->idempotency[ $key ] = $result;
			return $result;
		}

		$result = array(
			'ok'              => true,
			'code'            => 'TRANSFER_PENDING',
			'status'          => 'pending',
			'fqdn'            => $fqdn,
			'direction'       => $dir,
			'external_id'     => 'sbx_xfer_' . substr( sha1( $key ), 0, 12 ),
			'sandbox'         => true,
			'live'            => false,
			'auth_code_set'   => ! empty( $request['auth_code'] ),
			'note'            => 'Sandbox transfer. Not live registrar state. No artificial transfer barriers.',
		);
		$this->idempotency[ $key ] = $result;
		return $result;
	}

	/**
	 * {@inheritdoc}
	 */
	public function renew( $request ) {
		$request = is_array( $request ) ? $request : array();
		$key     = isset( $request['idempotency_key'] ) ? (string) $request['idempotency_key'] : '';
		if ( '' === $key ) {
			return array(
				'ok'     => false,
				'code'   => 'IDEMPOTENCY_REQUIRED',
				'status' => 'failed',
			);
		}

		if ( isset( $this->idempotency[ $key ] ) ) {
			return $this->idempotency[ $key ];
		}

		$ext  = isset( $request['external_id'] ) ? (string) $request['external_id'] : '';
		$sync = $ext ? $this->synchronize( $ext ) : array();
		if ( empty( $sync['ok'] ) ) {
			$result = array(
				'ok'     => false,
				'code'   => 'NOT_FOUND',
				'status' => 'failed',
			);
			$this->idempotency[ $key ] = $result;
			return $result;
		}

		$years  = isset( $request['years'] ) ? max( 1, (int) $request['years'] ) : 1;
		$expiry = gmdate( 'c', strtotime( '+' . $years . ' year', strtotime( $sync['registrar_expires_at'] ) ) );
		$this->objects[ $ext ]['registrar_expires_at'] = $expiry;
		$this->objects[ $ext ]['expires_at']           = $expiry;

		$result = array(
			'ok'                   => true,
			'code'                 => 'RENEWED',
			'status'               => 'renewed',
			'external_id'          => $ext,
			'fqdn'                 => $sync['fqdn'],
			'registrar_expires_at' => $expiry,
			'grace_until'          => null,
			'redemption_until'     => null,
			'price_snapshot'       => $this->prices_for( DomainName::tld( $sync['fqdn'] ), Availability::REGISTERED ),
			'sandbox'              => true,
			'live'                 => false,
		);
		$this->idempotency[ $key ] = $result;
		return $result;
	}

	/**
	 * {@inheritdoc}
	 */
	public function synchronize( $external_id ) {
		$external_id = (string) $external_id;
		if ( ! isset( $this->objects[ $external_id ] ) ) {
			return array(
				'ok'     => false,
				'code'   => 'NOT_FOUND',
				'status' => 'unknown',
				'owned'  => false,
			);
		}

		$row = $this->objects[ $external_id ];
		$row['grace_until']      = null;
		$row['redemption_until'] = null;
		$row['synced_at']        = gmdate( 'c' );
		return $row;
	}

	/**
	 * {@inheritdoc}
	 */
	public function normalizeWebhook( array $payload ) {
		return array(
			'ok'          => true,
			'event'       => isset( $payload['event'] ) ? (string) $payload['event'] : 'unknown',
			'external_id' => isset( $payload['external_id'] ) ? (string) $payload['external_id'] : '',
			'fqdn'        => isset( $payload['fqdn'] ) ? DomainName::normalize( $payload['fqdn'] ) : '',
			'sandbox'     => true,
		);
	}

	/**
	 * Toggle lock locally.
	 *
	 * @param string $external_id Id.
	 * @param bool   $locked      Lock.
	 * @return array
	 */
	public function set_lock( $external_id, $locked ) {
		$sync = $this->synchronize( $external_id );
		if ( empty( $sync['ok'] ) ) {
			return $sync;
		}
		$this->objects[ $external_id ]['locked'] = (bool) $locked;
		return $this->synchronize( $external_id );
	}

	/**
	 * @param string $tld    TLD.
	 * @param string $status Availability status.
	 * @return array
	 */
	private function prices_for( $tld, $status ) {
		$caps = $this->capabilities( $tld );
		$raw  = isset( $caps['prices'] ) && is_array( $caps['prices'] ) ? $caps['prices'] : array();
		$cur  = isset( $raw['currency'] ) ? $raw['currency'] : 'USD';

		$create = isset( $raw['create_minor'] ) ? (int) $raw['create_minor'] : 0;
		$renew  = isset( $raw['renew_minor'] ) ? (int) $raw['renew_minor'] : 0;
		if ( Availability::PREMIUM === $status ) {
			$create = $create * 12;
			$renew  = $renew * 8;
		}

		return PriceSnapshot::make(
			Money::of( $create, $cur ),
			Money::of( $renew, $cur ),
			array(
				'transfer'              => Money::of( isset( $raw['transfer_minor'] ) ? (int) $raw['transfer_minor'] : $create, $cur ),
				'premium_renewal'       => Availability::PREMIUM === $status,
				'sample_until_sync'     => true,
				'status'                => $status,
			)
		);
	}
}
