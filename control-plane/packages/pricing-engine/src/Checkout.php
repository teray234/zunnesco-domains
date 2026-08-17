<?php
/**
 * Commerce payment authorization helpers.
 *
 * @package Zunnesco\Domains\Pricing
 */

namespace Zunnesco\Domains\Pricing;

/**
 * Authorize then registrar then capture. Void on registrar failure.
 */
class Checkout {

	/**
	 * @param object|null $commerce Commerce facade.
	 * @param array       $order    Order payload.
	 * @param callable    $submit   Registrar submit.
	 * @return array
	 */
	public static function authorize_submit_capture( $commerce, array $order, $submit ) {
		$auth = null;

		if ( $commerce && method_exists( $commerce, 'authorize' ) ) {
			$auth = $commerce->authorize( $order );
			if ( empty( $auth['ok'] ) ) {
				return array(
					'ok'            => false,
					'code'          => 'PAYMENT_AUTHORIZATION_FAILED',
					'captured'      => false,
					'voided'        => false,
					'authorization' => $auth,
				);
			}
		}

		$result = call_user_func( $submit, $order );

		if ( empty( $result['ok'] ) ) {
			$voided = false;
			if ( $commerce && $auth && method_exists( $commerce, 'void' ) ) {
				$commerce->void( $auth );
				$voided = true;
			} elseif ( $commerce && $auth && method_exists( $commerce, 'refund' ) ) {
				$commerce->refund( $auth );
				$voided = true;
			}

			return array(
				'ok'            => false,
				'code'          => isset( $result['code'] ) ? $result['code'] : 'REGISTRAR_FAILED',
				'captured'      => false,
				'voided'        => $voided,
				'registrar'     => $result,
				'authorization' => $auth,
			);
		}

		$captured = false;
		if ( $commerce && $auth && method_exists( $commerce, 'capture' ) ) {
			$commerce->capture( $auth );
			$captured = true;
		}

		return array(
			'ok'            => true,
			'captured'      => $captured,
			'voided'        => false,
			'registrar'     => $result,
			'authorization' => $auth,
		);
	}
}
