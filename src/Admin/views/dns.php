<?php
/**
 * DNS editor.
 *
 * @package Zunnesco\Domains
 *
 * @var array       $domains
 * @var object|null $domain
 * @var array       $records
 * @var array       $versions
 * @var array|null  $preview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lines = array();
foreach ( $records as $record ) {
	$lines[] = trim( $record['type'] . ' ' . $record['name'] . ' ' . $record['value'] . ' ' . $record['ttl'] . ' ' . ( null !== $record['priority'] ? $record['priority'] : '' ) );
}
?>
<p class="description"><?php echo esc_html( \Zunnesco\Domains\DnsProvider\ZoneEditor::dnssec_warning() ); ?></p>
<p class="description"><?php esc_html_e( 'Registrar and DNS provider are separate. A domain can use Cloudflare DNS while registered at Namecheap. High-risk bulk edits require an impact preview.', 'zunnesco-domains' ); ?></p>

<form method="get">
	<input type="hidden" name="page" value="zndo-dns" />
	<select name="domain" onchange="this.form.submit()">
		<option value="0"><?php esc_html_e( 'Select a domain', 'zunnesco-domains' ); ?></option>
		<?php foreach ( $domains as $row ) : ?>
			<option value="<?php echo (int) $row->id; ?>" <?php selected( $domain ? (int) $domain->id : 0, (int) $row->id ); ?>><?php echo esc_html( $row->fqdn ); ?></option>
		<?php endforeach; ?>
	</select>
</form>

<?php if ( $domain ) : ?>
	<form method="post">
		<?php wp_nonce_field( 'zndo_dns' ); ?>
		<input type="hidden" name="domain_id" value="<?php echo (int) $domain->id; ?>" />
		<p><label><?php esc_html_e( 'Records (TYPE NAME VALUE TTL [PRIORITY])', 'zunnesco-domains' ); ?></label></p>
		<textarea name="records" rows="10" class="large-text code"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
		<p>
			<label><input type="checkbox" name="impact_preview" value="1" /> <?php esc_html_e( 'I reviewed the impact of this bulk change', 'zunnesco-domains' ); ?></label>
		</p>
		<button class="button button-primary" name="zndo_dns_publish" value="1"><?php esc_html_e( 'Publish (snapshot first)', 'zunnesco-domains' ); ?></button>
	</form>

	<h2><?php esc_html_e( 'Templates', 'zunnesco-domains' ); ?></h2>
	<form method="post">
		<?php wp_nonce_field( 'zndo_dns' ); ?>
		<input type="hidden" name="domain_id" value="<?php echo (int) $domain->id; ?>" />
		<select name="template">
			<option value="wordpress-hosting">WordPress hosting</option>
			<option value="email">Email</option>
			<option value="verification">Verification</option>
		</select>
		<button class="button" name="zndo_dns_template" value="1"><?php esc_html_e( 'Preview template', 'zunnesco-domains' ); ?></button>
	</form>

	<?php if ( $preview ) : ?>
		<h3><?php esc_html_e( 'Template preview', 'zunnesco-domains' ); ?></h3>
		<pre><?php echo esc_html( wp_json_encode( $preview['preview'], JSON_PRETTY_PRINT ) ); ?></pre>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Versions / rollback', 'zunnesco-domains' ); ?></h2>
	<table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'Version', 'zunnesco-domains' ); ?></th><th><?php esc_html_e( 'Note', 'zunnesco-domains' ); ?></th><th><?php esc_html_e( 'When', 'zunnesco-domains' ); ?></th><th></th></tr></thead>
		<tbody>
			<?php foreach ( $versions as $ver ) : ?>
				<tr>
					<td><?php echo (int) $ver->version; ?></td>
					<td><?php echo esc_html( $ver->note ); ?></td>
					<td><?php echo esc_html( $ver->created_at ); ?></td>
					<td>
						<form method="post">
							<?php wp_nonce_field( 'zndo_dns' ); ?>
							<input type="hidden" name="domain_id" value="<?php echo (int) $domain->id; ?>" />
							<input type="hidden" name="version" value="<?php echo (int) $ver->version; ?>" />
							<button class="button" name="zndo_dns_rollback" value="1"><?php esc_html_e( 'Rollback', 'zunnesco-domains' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
