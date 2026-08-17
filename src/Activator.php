<?php
/**
 * Activation: tables, caps, settings, cron.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installs sandbox tables used when Laravel is absent.
 */
class Activator {

	/**
	 * Activate.
	 */
	public static function activate() {
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		self::install_tables();
		self::add_capabilities();
		add_option( 'zndo_settings', self::default_settings() );
		add_option( 'zndo_db_version', ZNDO_DB_VERSION );
		self::schedule_cron();
	}

	/**
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'control_plane_url' => defined( 'ZNDO_CONTROL_PLANE_URL' ) ? ZNDO_CONTROL_PLANE_URL : '',
			'control_plane_key' => defined( 'ZNDO_CONTROL_PLANE_KEY' ) ? ZNDO_CONTROL_PLANE_KEY : '',
			'default_tlds'      => array( 'com', 'io', 'app', 'net' ),
			'currency'          => 'USD',
			'notify_email'      => '',
			'sandbox_notice'    => true,
		);
	}

	/**
	 * Capabilities.
	 */
	public static function add_capabilities() {
		$role = get_role( 'administrator' );
		if ( $role ) {
			$role->add_cap( 'zunnesco_domains_manage' );
			$role->add_cap( 'zunnesco_domains_dns' );
			$role->add_cap( 'zunnesco_domains_transfer' );
		}
	}

	/**
	 * Reminder cron.
	 */
	public static function schedule_cron() {
		if ( ! wp_next_scheduled( 'zndo_renewal_reminders' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'zndo_renewal_reminders' );
		}
	}

	/**
	 * Custom tables.
	 */
	public static function install_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$p       = $wpdb->prefix;

		dbDelta(
			"CREATE TABLE {$p}zn_domains (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				fqdn varchar(255) NOT NULL,
				tld varchar(64) NOT NULL DEFAULT '',
				status varchar(32) NOT NULL DEFAULT 'pending',
				registrar varchar(64) NOT NULL DEFAULT 'sandbox',
				dns_provider varchar(64) NOT NULL DEFAULT 'local',
				external_id varchar(128) NOT NULL DEFAULT '',
				client_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				locked tinyint(1) NOT NULL DEFAULT 1,
				auto_renew tinyint(1) NOT NULL DEFAULT 1,
				ssl_status varchar(32) NOT NULL DEFAULT 'pending',
				ssl_dns_challenge longtext NULL,
				expires_at datetime NULL,
				created_at_evidence datetime NULL,
				expires_at_evidence datetime NULL,
				grace_until datetime NULL,
				redemption_until datetime NULL,
				price_snapshot longtext NULL,
				health_json longtext NULL,
				sandbox tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY fqdn (fqdn),
				KEY status (status),
				KEY client_user_id (client_user_id),
				KEY expires_at (expires_at)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p}zn_domains_contacts (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				domain_id bigint(20) unsigned NOT NULL DEFAULT 0,
				role varchar(32) NOT NULL DEFAULT 'registrant',
				name varchar(191) NOT NULL DEFAULT '',
				org varchar(191) NOT NULL DEFAULT '',
				email varchar(191) NOT NULL DEFAULT '',
				phone varchar(64) NOT NULL DEFAULT '',
				address1 varchar(191) NOT NULL DEFAULT '',
				city varchar(128) NOT NULL DEFAULT '',
				region varchar(128) NOT NULL DEFAULT '',
				postal varchar(32) NOT NULL DEFAULT '',
				country varchar(2) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY domain_id (domain_id),
				KEY role (role)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p}zn_domains_dns_records (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				domain_id bigint(20) unsigned NOT NULL,
				type varchar(16) NOT NULL,
				name varchar(255) NOT NULL,
				value text NOT NULL,
				ttl int(11) NOT NULL DEFAULT 3600,
				priority int(11) NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY domain_id (domain_id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p}zn_domains_dns_versions (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				domain_id bigint(20) unsigned NOT NULL,
				version int(11) NOT NULL DEFAULT 1,
				records_json longtext NULL,
				note varchar(191) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY domain_version (domain_id, version),
				KEY domain_id (domain_id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p}zn_domains_connections (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				domain_id bigint(20) unsigned NOT NULL,
				target_type varchar(128) NOT NULL,
				target_id varchar(128) NOT NULL DEFAULT '',
				status varchar(32) NOT NULL DEFAULT 'pending',
				records_json longtext NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY domain_id (domain_id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p}zn_domains_orders (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				domain_id bigint(20) unsigned NOT NULL DEFAULT 0,
				fqdn varchar(255) NOT NULL DEFAULT '',
				type varchar(32) NOT NULL DEFAULT 'register',
				status varchar(32) NOT NULL DEFAULT 'pending_payment',
				idempotency_key varchar(128) NOT NULL DEFAULT '',
				cost_snapshot longtext NULL,
				retail_snapshot longtext NULL,
				commerce_ref varchar(128) NOT NULL DEFAULT '',
				captured tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY idempotency_key (idempotency_key),
				KEY fqdn (fqdn),
				KEY status (status)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p}zn_domains_transfers (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				domain_id bigint(20) unsigned NOT NULL DEFAULT 0,
				fqdn varchar(255) NOT NULL,
				direction varchar(16) NOT NULL DEFAULT 'in',
				status varchar(32) NOT NULL DEFAULT 'pending',
				auth_code_enc longtext NULL,
				auth_code_vault varchar(191) NOT NULL DEFAULT '',
				notified tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY fqdn (fqdn),
				KEY direction (direction)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p}zn_domains_audit_log (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				domain_id bigint(20) unsigned NOT NULL DEFAULT 0,
				actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
				event varchar(64) NOT NULL,
				meta_json longtext NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY domain_id (domain_id),
				KEY event (event)
			) {$charset};"
		);

		update_option( 'zndo_db_version', ZNDO_DB_VERSION );
	}
}
