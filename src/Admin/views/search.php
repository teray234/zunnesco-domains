<?php
/**
 * Search + register.
 *
 * @package Zunnesco\Domains
 *
 * @var string $q
 * @var array  $results
 * @var array|null $ai
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="description"><?php esc_html_e( 'Availability is never claimed without adapter verification. Unsupported TLDs return unsupported — not fake available. This screen is sandbox unless a control plane is configured.', 'zunnesco-domains' ); ?></p>

<form method="post" class="zndo-form">
	<?php wp_nonce_field( 'zndo_search' ); ?>
	<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="example or example.com" class="regular-text" />
	<button class="button button-primary" name="zndo_search" value="1"><?php esc_html_e( 'Search', 'zunnesco-domains' ); ?></button>
</form>

<?php if ( ! empty( $results['sandbox'] ) ) : ?>
	<p><strong><?php esc_html_e( 'Sandbox results — not live registrar state.', 'zunnesco-domains' ); ?></strong></p>
<?php endif; ?>

<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Domain', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Status', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'First year', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Renewal', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Dimensions', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Source', 'zunnesco-domains' ); ?></th>
			<th></th>
		</tr>
	</thead>
	<tbody>
		<?php
		$rows = isset( $results['results'] ) ? $results['results'] : array();
		foreach ( $rows as $row ) :
			$prices = isset( $row['prices'] ) && is_array( $row['prices'] ) ? $row['prices'] : array();
			$fy     = isset( $prices['first_year']['minor'] ) ? $prices['first_year']['minor'] . ' ' . $prices['first_year']['currency'] : '—';
			$ren    = isset( $prices['renewal']['minor'] ) ? $prices['renewal']['minor'] . ' ' . $prices['renewal']['currency'] : '—';
			$dims   = isset( $row['dimensions'] ) ? $row['dimensions'] : array();
			?>
			<tr>
				<td><?php echo esc_html( $row['fqdn'] ); ?></td>
				<td><?php echo esc_html( $row['status'] ); ?></td>
				<td><?php echo esc_html( $fy ); ?><?php echo ! empty( $prices['premium_renewal'] ) ? ' <em>' . esc_html__( 'premium renewal', 'zunnesco-domains' ) . '</em>' : ''; ?></td>
				<td><?php echo esc_html( $ren ); ?></td>
				<td>
					<?php if ( $dims ) : ?>
						<small><?php echo esc_html( sprintf( 'len %d · spell %d · tld %d · renew %d', $dims['length'], $dims['spelling'], $dims['tld_fit'], $dims['renewal_cost'] ) ); ?></small>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( $row['registrar_source'] . ' @ ' . $row['checked_at'] ); ?></td>
				<td>
					<?php if ( 'available' === $row['status'] ) : ?>
						<form method="post">
							<?php wp_nonce_field( 'zndo_register' ); ?>
							<input type="hidden" name="fqdn" value="<?php echo esc_attr( $row['fqdn'] ); ?>" />
							<label><input type="checkbox" name="auto_renew" value="1" /> <?php esc_html_e( 'Auto-renew', 'zunnesco-domains' ); ?></label>
							<button class="button" name="zndo_register" value="1"><?php esc_html_e( 'Register (sandbox)', 'zunnesco-domains' ); ?></button>
						</form>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<h2><?php esc_html_e( 'AI suggestions', 'zunnesco-domains' ); ?></h2>
<p class="description"><?php esc_html_e( 'Not trademark clearance and not registration availability without live registrar verification. Not legal advice.', 'zunnesco-domains' ); ?></p>
<form method="post">
	<?php wp_nonce_field( 'zndo_ai' ); ?>
	<input type="hidden" name="ai_action" value="suggest" />
	<button class="button" name="zndo_ai" value="1"><?php esc_html_e( 'Request AI names', 'zunnesco-domains' ); ?></button>
</form>
<?php if ( $ai ) : ?>
	<pre><?php echo esc_html( wp_json_encode( $ai, JSON_PRETTY_PRINT ) ); ?></pre>
<?php endif; ?>
