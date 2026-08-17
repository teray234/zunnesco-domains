<?php
/**
 * Domain lifecycle events.
 *
 * @package Zunnesco\Domains\Events
 */

namespace Zunnesco\Domains\Events;

/**
 * Canonical event names for audit and integrations.
 */
class DomainEvents {

	const LOADED     = 'zunnesco_domains/loaded';
	const REGISTERED = 'zunnesco_domains/registered';
	const RENEWED    = 'zunnesco_domains/renewed';
	const DNS_CHANGED = 'zunnesco_domains/dns.changed';
	const TRANSFERRED = 'zunnesco_domains/transferred';
	const LOCKED     = 'zunnesco_domains/locked';

	/**
	 * @return string[]
	 */
	public static function all() {
		return array(
			self::LOADED,
			self::REGISTERED,
			self::RENEWED,
			self::DNS_CHANGED,
			self::TRANSFERRED,
			self::LOCKED,
		);
	}
}
