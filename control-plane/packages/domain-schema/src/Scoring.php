<?php
/**
 * Transparent scoring dimensions. Never a single unexplained score.
 *
 * @package Zunnesco\Domains\Schema
 */

namespace Zunnesco\Domains\Schema;

/**
 * Separate numeric dimensions only.
 */
class Scoring {

	/**
	 * @param string     $fqdn   FQDN.
	 * @param array|null $prices Price snapshot.
	 * @return array
	 */
	public static function dimensions( $fqdn, $prices = null ) {
		$label = DomainName::label( $fqdn );
		$tld   = DomainName::tld( $fqdn );
		$len   = strlen( $label );

		$length = 100;
		if ( $len > 12 ) {
			$length = max( 10, 100 - ( ( $len - 12 ) * 6 ) );
		} elseif ( $len < 4 ) {
			$length = 90;
		}

		$spelling = preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $label ) ? 80 : 40;
		if ( preg_match( '/[0-9]/', $label ) ) {
			$spelling -= 15;
		}
		if ( substr_count( $label, '-' ) > 1 ) {
			$spelling -= 20;
		}
		$spelling = max( 0, min( 100, $spelling ) );

		$common  = array( 'com' => 90, 'net' => 70, 'io' => 75, 'app' => 72 );
		$tld_fit = isset( $common[ $tld ] ) ? $common[ $tld ] : 40;

		$renew_cost = 50;
		if ( is_array( $prices ) && isset( $prices['renewal']['minor'] ) ) {
			$minor = (int) $prices['renewal']['minor'];
			if ( $minor <= 1500 ) {
				$renew_cost = 85;
			} elseif ( $minor <= 4000 ) {
				$renew_cost = 60;
			} else {
				$renew_cost = 30;
			}
			if ( ! empty( $prices['premium_renewal'] ) ) {
				$renew_cost = min( $renew_cost, 25 );
			}
		}

		return array(
			'length'       => $length,
			'spelling'     => $spelling,
			'tld_fit'      => $tld_fit,
			'renewal_cost' => $renew_cost,
			'note'         => 'Dimensions are separate. There is no combined unexplained score.',
		);
	}
}
