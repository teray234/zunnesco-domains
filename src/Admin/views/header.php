<?php
/**
 * Shared admin header.
 *
 * @package Zunnesco\Domains
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$flag = isset( $_GET['zndo'] ) ? sanitize_key( wp_unslash( $_GET['zndo'] ) ) : '';
?>
<div class="wrap zndo-wrap">
	<h1><?php esc_html_e( 'Zunnesco Domains', 'zunnesco-domains' ); ?></h1>
	<?php if ( $flag ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( ucfirst( str_replace( '-', ' ', $flag ) ) ); ?></p></div>
	<?php endif; ?>
