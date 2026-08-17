<?php
/**
 * Encrypt secrets. Vault reference if available, else OpenSSL.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Support;

use Zunnesco\Domains\Schema\Secrets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Auth codes and registrar credentials.
 */
class Crypto {

	/**
	 * Store a secret. Returns vault ref or encrypted blob.
	 *
	 * @param string $plain Plaintext.
	 * @param string $label Label.
	 * @return array
	 */
	public function store( $plain, $label = 'auth_code' ) {
		$plain = (string) $plain;
		if ( function_exists( 'zunnesco_vault' ) ) {
			$vault = zunnesco_vault();
			if ( $vault && method_exists( $vault, 'put' ) ) {
				$ref = $vault->put( $label, $plain );
				return array(
					'kind'  => 'vault',
					'ref'   => is_string( $ref ) ? $ref : (string) $ref,
					'enc'   => '',
					'mask'  => Secrets::mask_auth_code( $plain ),
				);
			}
		}

		return array(
			'kind' => 'encrypted',
			'ref'  => '',
			'enc'  => $this->encrypt( $plain ),
			'mask' => Secrets::mask_auth_code( $plain ),
		);
	}

	/**
	 * @param array $stored Stored payload.
	 * @return string
	 */
	public function reveal( array $stored ) {
		if ( isset( $stored['kind'] ) && 'vault' === $stored['kind'] && function_exists( 'zunnesco_vault' ) ) {
			$vault = zunnesco_vault();
			if ( $vault && method_exists( $vault, 'get' ) ) {
				return (string) $vault->get( $stored['ref'] );
			}
		}

		return $this->decrypt( isset( $stored['enc'] ) ? $stored['enc'] : '' );
	}

	/**
	 * @param string $plain Plain.
	 * @return string
	 */
	public function encrypt( $plain ) {
		$key    = $this->key();
		$iv     = random_bytes( 16 );
		$cipher = openssl_encrypt( (string) $plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
		return base64_encode( $iv . $cipher );
	}

	/**
	 * @param string $blob Blob.
	 * @return string
	 */
	public function decrypt( $blob ) {
		$raw = base64_decode( (string) $blob, true );
		if ( false === $raw || strlen( $raw ) < 17 ) {
			return '';
		}
		$iv     = substr( $raw, 0, 16 );
		$cipher = substr( $raw, 16 );
		$out    = openssl_decrypt( $cipher, 'AES-256-CBC', $this->key(), OPENSSL_RAW_DATA, $iv );
		return false === $out ? '' : $out;
	}

	/**
	 * @return string
	 */
	private function key() {
		$seed = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'zndo-local-key';
		return hash( 'sha256', $seed . '|zndo', true );
	}
}
