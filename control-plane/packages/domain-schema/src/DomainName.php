<?php
/**
 * Domain name parsing. Never invents TLD support.
 *
 * @package Zunnesco\Domains\Schema
 */

namespace Zunnesco\Domains\Schema;

/**
 * Label + TLD helpers.
 */
class DomainName {

	/**
	 * @param string $fqdn FQDN.
	 * @return string
	 */
	public static function normalize( $fqdn ) {
		$fqdn = strtolower( trim( (string) $fqdn ) );
		$fqdn = preg_replace( '/\s+/', '', $fqdn );
		$fqdn = rtrim( $fqdn, '.' );
		return $fqdn;
	}

	/**
	 * @param string $fqdn FQDN.
	 * @return string
	 */
	public static function tld( $fqdn ) {
		$fqdn = self::normalize( $fqdn );
		$pos  = strrpos( $fqdn, '.' );
		if ( false === $pos ) {
			return '';
		}
		return substr( $fqdn, $pos + 1 );
	}

	/**
	 * @param string $fqdn FQDN.
	 * @return string
	 */
	public static function label( $fqdn ) {
		$fqdn = self::normalize( $fqdn );
		$pos  = strrpos( $fqdn, '.' );
		if ( false === $pos ) {
			return $fqdn;
		}
		return substr( $fqdn, 0, $pos );
	}

	/**
	 * @param mixed $query Query.
	 * @return array
	 */
	public static function parse_query( $query ) {
		if ( is_array( $query ) ) {
			$label = isset( $query['label'] ) ? self::normalize( $query['label'] ) : '';
			$tlds  = isset( $query['tlds'] ) && is_array( $query['tlds'] ) ? $query['tlds'] : array();
			if ( isset( $query['fqdn'] ) && $query['fqdn'] ) {
				$fqdn  = self::normalize( $query['fqdn'] );
				$label = self::label( $fqdn );
				$tlds  = array( self::tld( $fqdn ) );
			}
			return array(
				'label' => $label,
				'tlds'  => array_values( array_filter( array_map( 'strtolower', $tlds ) ) ),
			);
		}

		$raw = self::normalize( $query );
		if ( false !== strpos( $raw, '.' ) ) {
			return array(
				'label' => self::label( $raw ),
				'tlds'  => array( self::tld( $raw ) ),
			);
		}

		return array(
			'label' => $raw,
			'tlds'  => array(),
		);
	}
}
