<?php
/**
 * Settings / credentials.
 *
 * @package Zunnesco\Domains
 *
 * @var array $settings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="description"><?php esc_html_e( 'When ZNDO_CONTROL_PLANE_URL and ZNDO_CONTROL_PLANE_KEY (or the fields below) are set, this plugin sends signed HMAC requests to Laravel. Otherwise it uses the sandbox registrar and local tables. Credentials are stored as a Vault reference when zunnesco_vault() exists.', 'zunnesco-domains' ); ?></p>

<form method="post" class="zndo-form">
	<?php wp_nonce_field( 'zndo_settings' ); ?>
	<table class="form-table">
		<tr>
			<th><label for="control_plane_url"><?php esc_html_e( 'Control plane URL', 'zunnesco-domains' ); ?></label></th>
			<td><input class="regular-text" id="control_plane_url" name="control_plane_url" value="<?php echo esc_attr( $settings['control_plane_url'] ); ?>" placeholder="http://127.0.0.1:8000" /></td>
		</tr>
		<tr>
			<th><label for="control_plane_key"><?php esc_html_e( 'Control plane key', 'zunnesco-domains' ); ?></label></th>
			<td>
				<input class="regular-text" id="control_plane_key" name="control_plane_key" type="password" value="" autocomplete="off" placeholder="<?php echo esc_attr( $settings['control_plane_key_mask'] ? $settings['control_plane_key_mask'] : '' ); ?>" />
				<p class="description"><?php esc_html_e( 'Leave blank to keep the current key. Never logged in full.', 'zunnesco-domains' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="notify_email"><?php esc_html_e( 'Reminder email', 'zunnesco-domains' ); ?></label></th>
			<td><input class="regular-text" id="notify_email" name="notify_email" type="email" value="<?php echo esc_attr( $settings['notify_email'] ); ?>" /></td>
		</tr>
		<tr>
			<th><label for="currency"><?php esc_html_e( 'Currency (ISO)', 'zunnesco-domains' ); ?></label></th>
			<td><input class="small-text" id="currency" name="currency" value="<?php echo esc_attr( $settings['currency'] ); ?>" maxlength="3" /></td>
		</tr>
	</table>
	<button class="button button-primary" name="zndo_save_settings" value="1"><?php esc_html_e( 'Save settings', 'zunnesco-domains' ); ?></button>
</form>

<p><?php esc_html_e( 'You can also define ZNDO_CONTROL_PLANE_URL and ZNDO_CONTROL_PLANE_KEY in wp-config.php.', 'zunnesco-domains' ); ?></p>
