<?php
/**
 * Auth-code masking for logs and UI.
 *
 * @package Zunnesco\Domains\Schema
 */

namespace Zunnesco\Domains\Schema;

/**
 * Never log a full auth code.
 */
class Secrets {

	/**
	 * @param string $code Auth code.
	 * @return string
	 */
	public static function mask_auth_code( $code ) {
		$code = (string) $code;
		$len  = strlen( $code );
		if ( $len <= 4 ) {
			return str_repeat( '*', $len );
		}
		return str_repeat( '*', $len - 4 ) . substr( $code, -4 );
	}

	/**
	 * @param string $secret Credential.
	 * @return string
	 */
	public static function mask_secret( $secret ) {
		$secret = (string) $secret;
		if ( '' === $secret ) {
			return '';
		}
		return '****' . substr( $secret, -2 );
	}

	/**
	 * Recursively strip secrets from an array before audit logging.
	 *
	 * @param mixed $data Data.
	 * @return mixed
	 */
	public static function redact( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		$out = array();
		foreach ( $data as $key => $value ) {
			$k = strtolower( (string) $key );
			if ( in_array( $k, array( 'auth_code', 'authcode', 'epp_code', 'password', 'api_key', 'secret', 'private_key', 'token' ), true ) ) {
				$out[ $key ] = is_string( $value ) ? self::mask_auth_code( $value ) : '****';
				continue;
			}
			$out[ $key ] = self::redact( $value );
		}

		return $out;
	}
}
