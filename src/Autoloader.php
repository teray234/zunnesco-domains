<?php
/**
 * PSR-4 autoloader for Zunnesco\Domains and shared packages.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maps plugin and package classes.
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a namespaced class file.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function load( $class ) {
		$maps = array(
			'Zunnesco\\Domains\\Registrar\\'   => ZNDO_PLUGIN_DIR . 'control-plane/packages/registrar-sdk/src/',
			'Zunnesco\\Domains\\DnsProvider\\' => ZNDO_PLUGIN_DIR . 'control-plane/packages/dns-provider-sdk/src/',
			'Zunnesco\\Domains\\Schema\\'      => ZNDO_PLUGIN_DIR . 'control-plane/packages/domain-schema/src/',
			'Zunnesco\\Domains\\Pricing\\'     => ZNDO_PLUGIN_DIR . 'control-plane/packages/pricing-engine/src/',
			'Zunnesco\\Domains\\Events\\'      => ZNDO_PLUGIN_DIR . 'control-plane/packages/domain-events/src/',
			'Zunnesco\\Domains\\'              => ZNDO_PLUGIN_DIR . 'src/',
		);

		foreach ( $maps as $prefix => $base ) {
			if ( 0 !== strpos( $class, $prefix ) ) {
				continue;
			}

			$relative = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) );
			$path     = $base . $relative . '.php';

			if ( is_readable( $path ) ) {
				require_once $path;
				return;
			}
		}
	}
}
