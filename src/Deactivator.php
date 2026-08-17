<?php
/**
 * Deactivation.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears cron. Tables remain until uninstall.
 */
class Deactivator {

	/**
	 * Deactivate.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'zndo_renewal_reminders' );
	}
}
