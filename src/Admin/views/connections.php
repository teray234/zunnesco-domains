<?php
/**
 * Connections.
 *
 * @package Zunnesco\Domains
 *
 * @var array $domains
 * @var array $connections
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="description"><?php esc_html_e( 'Target modules supply required records via the zunnesco_domains/connection_records filter.', 'zunnesco-domains' ); ?></p>

<pre><code>$connection = zunnesco_domains()-&gt;connections()-&gt;create([
    'domain_id' =&gt; $domainId,
    'target_type' =&gt; 'funnels.project',
    'target_id' =&gt; $funnelId,
]);</code></pre>

<form method="post" class="zndo-form">
	<?php wp_nonce_field( 'zndo_connect' ); ?>
	<select name="domain_id">
		<?php foreach ( $domains as $domain ) : ?>
			<option value="<?php echo (int) $domain->id; ?>"><?php echo esc_html( $domain->fqdn ); ?></option>
		<?php endforeach; ?>
	</select>
	<input type="text" name="target_type" value="funnels.project" />
	<input type="text" name="target_id" placeholder="<?php esc_attr_e( 'Target ID', 'zunnesco-domains' ); ?>" />
	<button class="button button-primary" name="zndo_connect" value="1"><?php esc_html_e( 'Create connection', 'zunnesco-domains' ); ?></button>
</form>

<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'ID', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Domain', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Target', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Status', 'zunnesco-domains' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $connections as $row ) : ?>
			<tr>
				<td><?php echo (int) $row->id; ?></td>
				<td><?php echo (int) $row->domain_id; ?></td>
				<td><?php echo esc_html( $row->target_type . ':' . $row->target_id ); ?></td>
				<td><?php echo esc_html( $row->status ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
