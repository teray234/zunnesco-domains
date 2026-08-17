<?php
/**
 * Capability flags returned by capabilities($tld).
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar;

/**
 * Honest capability keys. Absence means unknown, not supported.
 */
class Capability {

	const REGISTER            = 'register';
	const TRANSFER_IN         = 'transfer_in';
	const TRANSFER_OUT        = 'transfer_out';
	const RENEW               = 'renew';
	const AUTO_RENEW          = 'auto_renew';
	const LOCK                = 'lock';
	const AUTH_CODE           = 'auth_code';
	const CONTACTS            = 'contacts';
	const PRIVACY             = 'privacy';
	const DNSSEC              = 'dnssec';
	const NAMESERVERS         = 'nameservers';
	const PREMIUM             = 'premium';
	const IDN                 = 'idn';
	const REDEMPTION_EVIDENCE = 'redemption_evidence';
	const GRACE_EVIDENCE      = 'grace_evidence';

	/**
	 * Empty capability set for an unsupported TLD.
	 *
	 * @param string $tld TLD.
	 * @return array
	 */
	public static function unsupported( $tld ) {
		return array(
			'tld'         => self::normalize_tld( $tld ),
			'supported'   => false,
			'result'      => 'unsupported',
			'flags'       => array(),
			'checked_at'  => gmdate( 'c' ),
			'source'      => 'capabilities',
			'note'        => 'This TLD is not advertised as supported until capabilities() confirms it.',
		);
	}

	/**
	 * @param string $tld TLD.
	 * @return string
	 */
	public static function normalize_tld( $tld ) {
		$tld = strtolower( trim( (string) $tld ) );
		$tld = ltrim( $tld, '.' );
		return $tld;
	}
}
