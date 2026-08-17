<?php
/**
 * DNS provider contract. Separate from registrar.
 *
 * @package Zunnesco\Domains\DnsProvider
 */

namespace Zunnesco\Domains\DnsProvider;

/**
 * Zone operations. Registrar and DNS provider are independent models.
 */
interface DnsProviderAdapter {

	/**
	 * @param string $tld TLD.
	 * @return array
	 */
	public function capabilities( $tld );

	/**
	 * @param string $zone Zone name.
	 * @return array
	 */
	public function get_zone( $zone );

	/**
	 * @param string $zone    Zone.
	 * @param array  $records Records.
	 * @return array
	 */
	public function publish( $zone, array $records );

	/**
	 * @param string $zone Zone.
	 * @return array
	 */
	public function nameservers( $zone );
}
