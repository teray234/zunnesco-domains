<?php
/**
 * AI suggestion guard. Never buys a domain.
 *
 * @package Zunnesco\Domains\Schema
 */

namespace Zunnesco\Domains\Schema;

/**
 * Suggestions are not trademark clearance or live availability.
 */
class AiGuard {

	/**
	 * @param bool $router_present Whether zunnesco_ai() exists.
	 * @return array
	 */
	public static function suggestions_allowed( $router_present ) {
		if ( ! $router_present ) {
			return array(
				'ok'     => false,
				'code'   => 'AI_UNAVAILABLE',
				'status' => 501,
				'note'   => 'AI suggestions require zunnesco_ai(). They are not trademark clearance and not live availability.',
			);
		}

		return array(
			'ok'   => true,
			'note' => 'Suggestions are names only. Live registrar verification is required before claiming availability. Not legal advice.',
		);
	}

	/**
	 * Mutating operations require explicit confirmation.
	 *
	 * @param string $action     Action.
	 * @param bool   $confirmed  Confirmation flag.
	 * @return array
	 */
	public static function may_mutate( $action, $confirmed ) {
		$blocked = array( 'register', 'purchase', 'buy', 'transfer', 'delete', 'nameserver', 'nameservers' );
		$action  = strtolower( (string) $action );

		if ( in_array( $action, $blocked, true ) && ! $confirmed ) {
			return array(
				'ok'     => false,
				'code'   => 'CONFIRMATION_REQUIRED',
				'action' => $action,
				'note'   => 'AI must not initiate purchases, transfers, deletions, or nameserver changes without explicit confirmation.',
			);
		}

		return array(
			'ok'     => true,
			'action' => $action,
		);
	}
}
