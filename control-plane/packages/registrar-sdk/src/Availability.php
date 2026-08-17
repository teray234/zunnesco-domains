<?php
/**
 * Availability result helpers. Status is never invented.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar;

/**
 * Canonical availability statuses.
 */
class Availability {

	const AVAILABLE              = 'available';
	const REGISTERED             = 'registered';
	const PREMIUM                = 'premium';
	const AFTERMARKET            = 'aftermarket';
	const RESERVED               = 'reserved';
	const UNSUPPORTED            = 'unsupported';
	const UNKNOWN                = 'unknown';
	const RATE_LIMITED           = 'rate_limited';
	const REQUIRES_MANUAL_REVIEW = 'requires_manual_review';

	/**
	 * @return string[]
	 */
	public static function statuses() {
		return array(
			self::AVAILABLE,
			self::REGISTERED,
			self::PREMIUM,
			self::AFTERMARKET,
			self::RESERVED,
			self::UNSUPPORTED,
			self::UNKNOWN,
			self::RATE_LIMITED,
			self::REQUIRES_MANUAL_REVIEW,
		);
	}

	/**
	 * Build a result row. Ownership is never implied from reserved/unknown.
	 *
	 * @param string $fqdn   Fully qualified domain.
	 * @param string $status Status.
	 * @param array  $extra  Extra fields.
	 * @return array
	 */
	public static function result( $fqdn, $status, array $extra = array() ) {
		$base = array(
			'fqdn'             => strtolower( (string) $fqdn ),
			'status'           => $status,
			'owned'            => false,
			'prices'           => isset( $extra['prices'] ) ? $extra['prices'] : null,
			'checked_at'       => isset( $extra['checked_at'] ) ? $extra['checked_at'] : gmdate( 'c' ),
			'registrar_source' => isset( $extra['registrar_source'] ) ? $extra['registrar_source'] : 'unknown',
			'live'             => ! empty( $extra['live'] ),
			'sandbox'          => ! empty( $extra['sandbox'] ),
			'note'             => isset( $extra['note'] ) ? $extra['note'] : '',
		);

		unset( $extra['prices'], $extra['checked_at'], $extra['registrar_source'], $extra['live'], $extra['sandbox'], $extra['note'] );

		return array_merge( $base, $extra );
	}
}
