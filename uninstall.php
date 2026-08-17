<?php
/**
 * Uninstall cleanup.
 *
 * @package Zunnesco\Domains
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$tables = array(
	'zn_domains_audit_log',
	'zn_domains_transfers',
	'zn_domains_orders',
	'zn_domains_connections',
	'zn_domains_dns_versions',
	'zn_domains_dns_records',
	'zn_domains_contacts',
	'zn_domains',
);

foreach ( $tables as $table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . $table ); // phpcs:ignore WordPress.DB.PreparedSQL
}

delete_option( 'zndo_settings' );
delete_option( 'zndo_db_version' );
delete_site_option( 'zndo_settings' );
delete_site_option( 'zndo_db_version' );

$role = get_role( 'administrator' );
if ( $role ) {
	$role->remove_cap( 'zunnesco_domains_manage' );
	$role->remove_cap( 'zunnesco_domains_dns' );
	$role->remove_cap( 'zunnesco_domains_transfer' );
}
