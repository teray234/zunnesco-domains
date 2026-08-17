<?php
/**
 * Plugin Name: Zunnesco Domains
 * Plugin URI:  https://github.com/teray234/zunnesco-domains
 * Description: Search, register, connect, renew, secure, and resell customer domains from one automated platform.
 * Version:     1.0.0
 * Author:      zunnesco-dev
 * Author URI:  https://github.com/zunnesco-dev
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: zunnesco-domains
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Zunnesco\Domains
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZNDO_VERSION', '1.0.0' );
define( 'ZNDO_DB_VERSION', '1.0.0' );
define( 'ZNDO_EDITION', 'core' );
define( 'ZNDO_PLUGIN_FILE', __FILE__ );
define( 'ZNDO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ZNDO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ZNDO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

if ( ! defined( 'ZNDO_CONTROL_PLANE_URL' ) ) {
	define( 'ZNDO_CONTROL_PLANE_URL', '' );
}

if ( ! defined( 'ZNDO_CONTROL_PLANE_KEY' ) ) {
	define( 'ZNDO_CONTROL_PLANE_KEY', '' );
}

require_once ZNDO_PLUGIN_DIR . 'src/Autoloader.php';
require_once ZNDO_PLUGIN_DIR . 'src/ZunnescoDomains.php';

\Zunnesco\Domains\Autoloader::register();

register_activation_hook( ZNDO_PLUGIN_FILE, array( \Zunnesco\Domains\Activator::class, 'activate' ) );
register_deactivation_hook( ZNDO_PLUGIN_FILE, array( \Zunnesco\Domains\Deactivator::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\Zunnesco\Domains\Plugin::instance()->register();
	}
);

/**
 * Site-wide domains facade.
 *
 * @return \ZunnescoDomains
 */
function zunnesco_domains() {
	return \ZunnescoDomains::instance();
}
