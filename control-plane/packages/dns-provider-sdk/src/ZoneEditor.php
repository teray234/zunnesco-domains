<?php
/**
 * DNS record validation, templates, and versioning helpers.
 *
 * @package Zunnesco\Domains\DnsProvider
 */

namespace Zunnesco\Domains\DnsProvider;

/**
 * Syntax checks and template previews.
 */
class ZoneEditor {

	/**
	 * Allowed types in Core.
	 *
	 * @return string[]
	 */
	public static function types() {
		return array( 'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'SRV', 'CAA' );
	}

	/**
	 * @param array $record Record.
	 * @return array
	 */
	public static function validate_record( array $record ) {
		$type  = strtoupper( isset( $record['type'] ) ? (string) $record['type'] : '' );
		$name  = isset( $record['name'] ) ? (string) $record['name'] : '';
		$value = isset( $record['value'] ) ? (string) $record['value'] : '';
		$ttl   = isset( $record['ttl'] ) ? (int) $record['ttl'] : 3600;
		$errors = array();

		if ( ! in_array( $type, self::types(), true ) ) {
			$errors[] = 'Unsupported record type.';
		}
		if ( '' === $name ) {
			$errors[] = 'Record name is required.';
		}
		if ( '' === $value ) {
			$errors[] = 'Record value is required.';
		}
		if ( $ttl < 60 ) {
			$errors[] = 'TTL must be at least 60 seconds.';
		}

		if ( 'A' === $type && $value && ! filter_var( $value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$errors[] = 'A records require an IPv4 address.';
		}
		if ( 'AAAA' === $type && $value && ! filter_var( $value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$errors[] = 'AAAA records require an IPv6 address.';
		}
		if ( 'CNAME' === $type && ( '@' === $name || '' === $name || '.' === $name ) ) {
			$errors[] = 'CNAME on the zone apex is unsafe.';
		}
		if ( 'MX' === $type && ( ! isset( $record['priority'] ) || (int) $record['priority'] < 0 ) ) {
			$errors[] = 'MX records require a priority.';
		}

		return array(
			'ok'     => empty( $errors ),
			'errors' => $errors,
			'record' => array(
				'type'     => $type,
				'name'     => $name,
				'value'    => $value,
				'ttl'      => $ttl,
				'priority' => isset( $record['priority'] ) ? (int) $record['priority'] : null,
			),
		);
	}

	/**
	 * @param array $current Current records.
	 * @param array $desired Desired records.
	 * @return array
	 */
	public static function diff( array $current, array $desired ) {
		$cur_map = array();
		foreach ( $current as $row ) {
			$cur_map[ self::key( $row ) ] = $row;
		}
		$des_map = array();
		foreach ( $desired as $row ) {
			$des_map[ self::key( $row ) ] = $row;
		}

		$additions = array();
		$updates   = array();
		$removals  = array();
		$conflicts = array();
		$warnings  = array();

		foreach ( $des_map as $key => $row ) {
			if ( ! isset( $cur_map[ $key ] ) ) {
				$additions[] = $row;
				if ( 'MX' === strtoupper( isset( $row['type'] ) ? $row['type'] : '' ) ) {
					$warnings[] = 'MX change/removal can interrupt email.';
				}
				continue;
			}
			if ( self::payload( $cur_map[ $key ] ) !== self::payload( $row ) ) {
				$updates[] = array(
					'from' => $cur_map[ $key ],
					'to'   => $row,
				);
				if ( 'MX' === strtoupper( isset( $row['type'] ) ? $row['type'] : '' ) ) {
					$warnings[] = 'MX change/removal can interrupt email.';
				}
			}
		}

		foreach ( $cur_map as $key => $row ) {
			if ( ! isset( $des_map[ $key ] ) ) {
				$removals[] = $row;
				if ( 'MX' === strtoupper( isset( $row['type'] ) ? $row['type'] : '' ) ) {
					$warnings[] = 'MX change/removal can interrupt email.';
				}
				if ( self::looks_like_verification( $row ) ) {
					$warnings[] = 'This looks like a domain-verification record. Removing it can break ownership proofs.';
				}
			}
		}

		$by_name = array();
		foreach ( $desired as $row ) {
			$n = isset( $row['name'] ) ? $row['name'] : '';
			$t = strtoupper( isset( $row['type'] ) ? $row['type'] : '' );
			$by_name[ $n ][] = $t;
		}
		foreach ( $by_name as $n => $types ) {
			if ( in_array( 'CNAME', $types, true ) && count( array_unique( $types ) ) > 1 ) {
				$conflicts[] = 'CNAME cannot coexist with other types on ' . $n;
			}
		}

		return array(
			'additions' => $additions,
			'updates'   => $updates,
			'removals'  => $removals,
			'conflicts' => $conflicts,
			'warnings'  => $warnings,
		);
	}

	/**
	 * Built-in templates.
	 *
	 * @param string $name Template.
	 * @param array  $ctx  Context (apex IP, mail host, verification token).
	 * @return array
	 */
	public static function template( $name, array $ctx = array() ) {
		$ip    = isset( $ctx['ip'] ) ? $ctx['ip'] : '192.0.2.10';
		$mail  = isset( $ctx['mail'] ) ? $ctx['mail'] : 'mail.example.com';
		$token = isset( $ctx['verification'] ) ? $ctx['verification'] : 'verify-token';

		if ( 'wordpress-hosting' === $name ) {
			return array(
				array( 'type' => 'A', 'name' => '@', 'value' => $ip, 'ttl' => 3600 ),
				array( 'type' => 'CNAME', 'name' => 'www', 'value' => '@', 'ttl' => 3600 ),
			);
		}
		if ( 'email' === $name ) {
			return array(
				array( 'type' => 'MX', 'name' => '@', 'value' => $mail, 'ttl' => 3600, 'priority' => 10 ),
				array( 'type' => 'TXT', 'name' => '@', 'value' => 'v=spf1 mx -all', 'ttl' => 3600 ),
			);
		}
		if ( 'verification' === $name ) {
			return array(
				array( 'type' => 'TXT', 'name' => '@', 'value' => $token, 'ttl' => 300 ),
			);
		}

		return array();
	}

	/**
	 * DNSSEC staged change warning.
	 *
	 * @return string
	 */
	public static function dnssec_warning() {
		return 'Broken DNSSEC can make the domain unreachable. Changes must be staged and validated before publish.';
	}

	/**
	 * @param array $record Record.
	 * @return string
	 */
	public static function key( array $record ) {
		$type = strtoupper( isset( $record['type'] ) ? $record['type'] : '' );
		$name = isset( $record['name'] ) ? $record['name'] : '';
		$pri  = isset( $record['priority'] ) ? (string) (int) $record['priority'] : '';
		return $type . '|' . $name . '|' . $pri;
	}

	/**
	 * @param array $record Record.
	 * @return string
	 */
	private static function payload( array $record ) {
		return strtoupper( isset( $record['type'] ) ? $record['type'] : '' ) . '|' .
			( isset( $record['name'] ) ? $record['name'] : '' ) . '|' .
			( isset( $record['value'] ) ? $record['value'] : '' ) . '|' .
			( isset( $record['ttl'] ) ? (string) (int) $record['ttl'] : '' ) . '|' .
			( isset( $record['priority'] ) ? (string) (int) $record['priority'] : '' );
	}

	/**
	 * @param array $record Record.
	 * @return bool
	 */
	private static function looks_like_verification( array $record ) {
		$value = strtolower( isset( $record['value'] ) ? $record['value'] : '' );
		$name  = strtolower( isset( $record['name'] ) ? $record['name'] : '' );
		return false !== strpos( $value, 'verify' )
			|| false !== strpos( $name, '_acme-challenge' )
			|| 0 === strpos( $value, 'google-site-verification' )
			|| false !== strpos( $value, 'verification' );
	}
}
