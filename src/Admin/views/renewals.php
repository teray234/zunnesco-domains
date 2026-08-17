<?php
/**
 * Renewals.
 *
 * @package Zunnesco\Domains
 *
 * @var array $domains
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="description"><?php esc_html_e( 'Expiry dates come from registrar evidence fields only. Grace and redemption dates are not invented. Reminders fire at 90 / 30 / 7 / 1 days.', 'zunnesco-domains' ); ?></p>

<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Domain', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Evidence expiry', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Auto-renew', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Prices', 'zunnesco-domains' ); ?></th>
			<th></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $domains as $domain ) : ?>
			<?php
			$snap = json_decode( (string) $domain->price_snapshot, true );
			$fy   = is_array( $snap ) && isset( $snap['first_year'] ) ? $snap['first_year']['minor'] . ' ' . $snap['first_year']['currency'] : '—';
			$ren  = is_array( $snap ) && isset( $snap['renewal'] ) ? $snap['renewal']['minor'] . ' ' . $snap['renewal']['currency'] : '—';
			?>
			<tr>
				<td><?php echo esc_html( $domain->fqdn ); ?></td>
				<td><?php echo esc_html( $domain->expires_at_evidence ? $domain->expires_at_evidence : '—' ); ?></td>
				<td>
					<form method="post">
						<?php wp_nonce_field( 'zndo_renew' ); ?>
						<input type="hidden" name="domain_id" value="<?php echo (int) $domain->id; ?>" />
						<label><input type="checkbox" name="auto_renew" value="1" <?php checked( $domain->auto_renew ); ?> /> <?php esc_html_e( 'On', 'zunnesco-domains' ); ?></label>
						<button class="button" name="zndo_auto_renew" value="1"><?php esc_html_e( 'Save', 'zunnesco-domains' ); ?></button>
					</form>
				</td>
				<td>
					<?php
					printf(
						/* translators: 1: first year 2: renewal */
						esc_html__( 'First year %1$s · renewal %2$s', 'zunnesco-domains' ),
						esc_html( $fy ),
						esc_html( $ren )
					);
					if ( is_array( $snap ) && ! empty( $snap['premium_renewal'] ) ) {
						echo ' · <strong>' . esc_html__( 'Premium renewal', 'zunnesco-domains' ) . '</strong>';
					}
					?>
				</td>
				<td>
					<form method="post">
						<?php wp_nonce_field( 'zndo_renew' ); ?>
						<input type="hidden" name="domain_id" value="<?php echo (int) $domain->id; ?>" />
						<button class="button button-primary" name="zndo_renew" value="1"><?php esc_html_e( 'Renew now', 'zunnesco-domains' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
