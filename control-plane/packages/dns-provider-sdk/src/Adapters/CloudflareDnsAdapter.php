<?php
/**
 * Cloudflare DNS stub. Honest capabilities.
 *
 * @package Zunnesco\Domains\DnsProvider
 */

namespace Zunnesco\Domains\DnsProvider\Adapters;

use Zunnesco\Domains\DnsProvider\DnsProviderAdapter;
use Zunnesco\Domains\Registrar\Capability;

/**
 * DNS at Cloudflare can be used while the domain is registered elsewhere.
 */
class CloudflareDnsAdapter implements DnsProviderAdapter {

	/**
	 * @var string
	 */
	private $token;

	/**
	 * @param string $token Token.
	 */
	public function __construct( $token = '' ) {
		$this->token = (string) $token;
	}

	/**
	 * {@inheritdoc}
	 */
	public function capabilities( $tld ) {
		$tld = Capability::normalize_tld( $tld );
		if ( '' === $this->token ) {
			return array(
				'tld'        => $tld,
				'supported'  => false,
				'result'     => 'unsupported',
				'flags'      => array(),
				'source'     => 'cloudflare_dns',
				'code'       => 'NOT_CONFIGURED',
				'note'       => 'Cloudflare DNS is not configured. Capabilities are not assumed. Registrar remains a separate model.',
				'checked_at' => gmdate( 'c' ),
			);
		}

		return array(
			'tld'        => $tld,
			'supported'  => true,
			'result'     => 'supported',
			'flags'      => array( 'zone_edit', 'dnssec_staged' ),
			'source'     => 'cloudflare_dns',
			'live'       => false,
			'note'       => 'Cloudflare DNS stub. Live zone calls are not executed in Core.',
			'checked_at' => gmdate( 'c' ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_zone( $zone ) {
		return $this->stub( 'get_zone', $zone );
	}

	/**
	 * {@inheritdoc}
	 */
	public function publish( $zone, array $records ) {
		unset( $records );
		return $this->stub( 'publish', $zone );
	}

	/**
	 * {@inheritdoc}
	 */
	public function nameservers( $zone ) {
		return $this->stub( 'nameservers', $zone );
	}

	/**
	 * @param string $op   Op.
	 * @param string $zone Zone.
	 * @return array
	 */
	private function stub( $op, $zone ) {
		return array(
			'ok'     => false,
			'code'   => 'NOT_CONFIGURED',
			'status' => 'unsupported',
			'op'     => $op,
			'zone'   => $zone,
			'note'   => 'Cloudflare DNS stub. No fake success.',
		);
	}
}
