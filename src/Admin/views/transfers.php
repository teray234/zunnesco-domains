<?php
/**
 * Transfers.
 *
 * @package Zunnesco\Domains
 *
 * @var array $transfers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="description"><?php esc_html_e( 'Legitimate transfers are not blocked with artificial barriers. Transfer-out requires reauth, ownership check, unlock, encrypted auth code, notify, and audit. Auth codes are masked in logs.', 'zunnesco-domains' ); ?></p>

<form method="post" class="zndo-form">
	<?php wp_nonce_field( 'zndo_transfer' ); ?>
	<input type="text" name="fqdn" placeholder="example.com" required />
	<select name="direction">
		<option value="in"><?php esc_html_e( 'Transfer in', 'zunnesco-domains' ); ?></option>
		<option value="out"><?php esc_html_e( 'Transfer out', 'zunnesco-domains' ); ?></option>
	</select>
	<input type="password" name="auth_code" placeholder="<?php esc_attr_e( 'Auth code', 'zunnesco-domains' ); ?>" autocomplete="off" />
	<label><input type="checkbox" name="reauth" value="1" /> <?php esc_html_e( 'Reauthenticated', 'zunnesco-domains' ); ?></label>
	<label><input type="checkbox" name="ownership_ok" value="1" /> <?php esc_html_e( 'Ownership verified', 'zunnesco-domains' ); ?></label>
	<button class="button button-primary" name="zndo_transfer" value="1"><?php esc_html_e( 'Start transfer', 'zunnesco-domains' ); ?></button>
</form>

<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'FQDN', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Direction', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Status', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Created', 'zunnesco-domains' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $transfers as $row ) : ?>
			<tr>
				<td><?php echo esc_html( $row->fqdn ); ?></td>
				<td><?php echo esc_html( $row->direction ); ?></td>
				<td><?php echo esc_html( $row->status ); ?></td>
				<td><?php echo esc_html( $row->created_at ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
