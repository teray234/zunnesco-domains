<?php
/**
 * Global facade wrapping the plugin singleton.
 *
 * @package Zunnesco\Domains
 */

use Zunnesco\Domains\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * zunnesco_domains()->connections()->create( ... )
 */
class ZunnescoDomains {

	/**
	 * @var self|null
	 */
	private static $instance;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * @return Plugin
	 */
	public function plugin() {
		return Plugin::instance();
	}

	/**
	 * @return \Zunnesco\Domains\Services\ConnectionService
	 */
	public function connections() {
		return $this->plugin()->connections();
	}

	/**
	 * @return \Zunnesco\Domains\Services\SearchService
	 */
	public function search() {
		return $this->plugin()->search();
	}

	/**
	 * @return \Zunnesco\Domains\Services\DomainService
	 */
	public function domains() {
		return $this->plugin()->domains();
	}

	/**
	 * @return \Zunnesco\Domains\Services\DnsService
	 */
	public function dns() {
		return $this->plugin()->dns();
	}
}
