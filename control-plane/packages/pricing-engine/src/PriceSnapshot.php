<?php
/**
 * First-year vs renewal price snapshot on every order.
 *
 * @package Zunnesco\Domains\Pricing
 */

namespace Zunnesco\Domains\Pricing;

/**
 * Cost and retail captured together.
 */
class PriceSnapshot {

	/**
	 * @param array $create Create/first-year money.
	 * @param array $renew  Renewal money.
	 * @param array $extra  Extra fields.
	 * @return array
	 */
	public static function make( array $create, array $renew, array $extra = array() ) {
		$cost_create  = isset( $extra['cost_create'] ) ? $extra['cost_create'] : $create;
		$cost_renew   = isset( $extra['cost_renew'] ) ? $extra['cost_renew'] : $renew;
		$retail_create = isset( $extra['retail_create'] ) ? $extra['retail_create'] : $create;
		$retail_renew  = isset( $extra['retail_renew'] ) ? $extra['retail_renew'] : $renew;

		$margin_create = Money::margin_minor( $retail_create, $cost_create );
		$margin_renew  = Money::margin_minor( $retail_renew, $cost_renew );

		$negative = ( $margin_create < 0 || $margin_renew < 0 );
		$approved = ! empty( $extra['negative_margin_approved'] );

		$snapshot = array(
			'first_year'                => $retail_create,
			'renewal'                   => $retail_renew,
			'cost_first_year'           => $cost_create,
			'cost_renewal'              => $cost_renew,
			'premium_renewal'           => ! empty( $extra['premium_renewal'] ),
			'sample_until_sync'         => ! empty( $extra['sample_until_sync'] ),
			'negative_margin'           => $negative,
			'negative_margin_approved'  => $approved,
			'can_auto_sell'             => ! $negative || $approved,
			'captured_at'               => gmdate( 'c' ),
		);

		if ( isset( $extra['transfer'] ) ) {
			$snapshot['transfer'] = $extra['transfer'];
		}
		if ( isset( $extra['status'] ) ) {
			$snapshot['status'] = $extra['status'];
		}

		return $snapshot;
	}

	/**
	 * Apply retail override filter payload.
	 *
	 * @param array $snapshot Snapshot.
	 * @param array $retail   Retail first-year/renewal.
	 * @return array
	 */
	public static function with_retail( array $snapshot, array $retail ) {
		if ( isset( $retail['first_year'] ) ) {
			$snapshot['first_year'] = $retail['first_year'];
		}
		if ( isset( $retail['renewal'] ) ) {
			$snapshot['renewal'] = $retail['renewal'];
		}

		$snapshot['negative_margin'] = Money::margin_minor( $snapshot['first_year'], $snapshot['cost_first_year'] ) < 0
			|| Money::margin_minor( $snapshot['renewal'], $snapshot['cost_renewal'] ) < 0;
		$snapshot['can_auto_sell']   = ! $snapshot['negative_margin'] || ! empty( $snapshot['negative_margin_approved'] );

		return $snapshot;
	}
}
