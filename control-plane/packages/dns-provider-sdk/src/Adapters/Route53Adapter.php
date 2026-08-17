<?php
/**
 * Amazon Route 53 DNS stub.
 *
 * @package Zunnesco\Domains\DnsProvider
 */

namespace Zunnesco\Domains\DnsProvider\Adapters;

use Zunnesco\Domains\DnsProvider\DnsProviderAdapter;
use Zunnesco\Domains\Registrar\Capability;

/**
 * Honest capabilities. No fake success.
 */
class Route53Adapter implements DnsProviderAdapter {

	/**
	 * @var string
	 */
	private $key;

	/**
	 * @var string
	 */
	private $secret;

	/**
	 * @param string $key    Key.
	 * @param string $secret Secret.
	 */
	public function __construct( $key = '', $secret = '' ) {
		$this->key    = (string) $key;
		$this->secret = (string) $secret;
	}

	/**
	 * {@inheritdoc}
	 */
	public function capabilities( $tld ) {
		$tld = Capability::normalize_tld( $tld );
		if ( '' === $this->key || '' === $this->secret ) {
			return array(
				'tld'        => $tld,
				'supported'  => false,
				'result'     => 'unsupported',
				'flags'      => array(),
				'source'     => 'route53',
				'code'       => 'NOT_CONFIGURED',
				'note'       => 'Route 53 is not configured. Capabilities are not assumed.',
				'checked_at' => gmdate( 'c' ),
			);
		}

		return array(
			'tld'        => $tld,
			'supported'  => true,
			'result'     => 'supported',
			'flags'      => array( 'zone_edit' ),
			'source'     => 'route53',
			'live'       => false,
			'note'       => 'Route 53 stub. Live calls are not executed in Core.',
			'checked_at' => gmdate( 'c' ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_zone( $zone ) {
		return array(
			'ok'     => false,
			'code'   => 'NOT_CONFIGURED',
			'zone'   => $zone,
			'note'   => 'Route 53 stub. No fake success.',
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function publish( $zone, array $records ) {
		unset( $records );
		return $this->get_zone( $zone );
	}

	/**
	 * {@inheritdoc}
	 */
	public function nameservers( $zone ) {
		return $this->get_zone( $zone );
	}
}
