<?php
/**
 * HMAC request signing for the control plane.
 *
 * @package Zunnesco\Domains\Schema
 */

namespace Zunnesco\Domains\Schema;

/**
 * Timestamp + key HMAC. Not a public open API.
 */
class Hmac {

	/**
	 * @param string $secret    Shared secret.
	 * @param string $timestamp Unix timestamp string.
	 * @param string $method    HTTP method.
	 * @param string $path      Path beginning with /.
	 * @param string $body      Raw body.
	 * @return string
	 */
	public static function sign( $secret, $timestamp, $method, $path, $body = '' ) {
		$payload = (string) $timestamp . "\n" . strtoupper( (string) $method ) . "\n" . (string) $path . "\n" . hash( 'sha256', (string) $body );
		return hash_hmac( 'sha256', $payload, (string) $secret );
	}

	/**
	 * @param string $secret    Secret.
	 * @param string $timestamp Timestamp.
	 * @param string $method    Method.
	 * @param string $path      Path.
	 * @param string $body      Body.
	 * @param string $provided  Signature.
	 * @param int    $now       Current unix time.
	 * @param int    $skew      Allowed skew seconds.
	 * @return bool
	 */
	public static function verify( $secret, $timestamp, $method, $path, $body, $provided, $now = 0, $skew = 300 ) {
		$now = $now ? (int) $now : time();
		$ts  = (int) $timestamp;
		if ( abs( $now - $ts ) > $skew ) {
			return false;
		}

		$expected = self::sign( $secret, (string) $ts, $method, $path, $body );
		return hash_equals( $expected, (string) $provided );
	}
}
