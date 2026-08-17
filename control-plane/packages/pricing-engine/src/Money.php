<?php
/**
 * Money in integer minor units + ISO currency.
 *
 * @package Zunnesco\Domains\Pricing
 */

namespace Zunnesco\Domains\Pricing;

/**
 * Never use floats for money.
 */
class Money {

	/**
	 * @param int    $minor    Minor units.
	 * @param string $currency ISO 4217.
	 * @return array
	 */
	public static function of( $minor, $currency = 'USD' ) {
		return array(
			'minor'    => (int) $minor,
			'currency' => strtoupper( (string) $currency ),
		);
	}

	/**
	 * @param array $a Money.
	 * @param array $b Money.
	 * @return int
	 */
	public static function margin_minor( array $a, array $b ) {
		if ( ( $a['currency'] ?? '' ) !== ( $b['currency'] ?? '' ) ) {
			return 0;
		}
		return (int) $a['minor'] - (int) $b['minor'];
	}
}
