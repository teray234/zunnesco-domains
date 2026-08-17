<?php
/**
 * Portfolio.
 *
 * @package Zunnesco\Domains
 *
 * @var array $domains
 * @var array $filters
 * @var array $audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form method="get" class="zndo-filters">
	<input type="hidden" name="page" value="zndo-domains" />
	<input type="search" name="q" value="<?php echo esc_attr( $filters['q'] ); ?>" placeholder="<?php esc_attr_e( 'Filter FQDN', 'zunnesco-domains' ); ?>" />
	<select name="status">
		<option value=""><?php esc_html_e( 'All statuses', 'zunnesco-domains' ); ?></option>
		<option value="registered" <?php selected( $filters['status'], 'registered' ); ?>><?php esc_html_e( 'Registered', 'zunnesco-domains' ); ?></option>
		<option value="pending" <?php selected( $filters['status'], 'pending' ); ?>><?php esc_html_e( 'Pending', 'zunnesco-domains' ); ?></option>
	</select>
	<input type="number" name="client" value="<?php echo $filters['client_user_id'] ? (int) $filters['client_user_id'] : ''; ?>" placeholder="<?php esc_attr_e( 'Client user ID', 'zunnesco-domains' ); ?>" />
	<button class="button"><?php esc_html_e( 'Filter', 'zunnesco-domains' ); ?></button>
</form>

<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Domain', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Status', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Registrar / DNS', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Lock', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Expires (evidence)', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Health', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Client', 'zunnesco-domains' ); ?></th>
			<th><?php esc_html_e( 'Mode', 'zunnesco-domains' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php if ( ! $domains ) : ?>
			<tr><td colspan="8"><?php esc_html_e( 'No domains yet. Search and register in sandbox, or connect the control plane.', 'zunnesco-domains' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $domains as $domain ) : ?>
			<?php $health = \Zunnesco\Domains\Plugin::instance()->domains()->health( $domain ); ?>
			<tr>
				<td>
					<strong><?php echo esc_html( $domain->fqdn ); ?></strong>
					<div class="row-actions">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=zndo-dns&domain=' . (int) $domain->id ) ); ?>"><?php esc_html_e( 'DNS', 'zunnesco-domains' ); ?></a>
					</div>
				</td>
				<td><?php echo esc_html( $domain->status ); ?></td>
				<td><?php echo esc_html( $domain->registrar . ' / ' . $domain->dns_provider ); ?></td>
				<td>
					<form method="post" style="display:inline">
						<?php wp_nonce_field( 'zndo_lock' ); ?>
						<input type="hidden" name="domain_id" value="<?php echo (int) $domain->id; ?>" />
						<button class="button-link" name="zndo_lock" value="1"><?php echo $domain->locked ? esc_html__( 'Unlock', 'zunnesco-domains' ) : esc_html__( 'Lock', 'zunnesco-domains' ); ?></button>
					</form>
				</td>
				<td><?php echo esc_html( $domain->expires_at_evidence ? $domain->expires_at_evidence : '—' ); ?></td>
				<td>
					<small>
						<?php
						printf(
							/* translators: health dimensions */
							esc_html__( 'exp %1$d · lock %2$d · DNS %3$d · SSL %4$d', 'zunnesco-domains' ),
							(int) $health['expiration'],
							(int) $health['lock'],
							(int) $health['dns'],
							(int) $health['ssl']
						);
						?>
					</small>
				</td>
				<td>
					<form method="post">
						<?php wp_nonce_field( 'zndo_assign' ); ?>
						<input type="hidden" name="domain_id" value="<?php echo (int) $domain->id; ?>" />
						<input type="number" name="client_user_id" value="<?php echo (int) $domain->client_user_id; ?>" min="0" style="width:6em" />
						<button class="button" name="zndo_assign" value="1"><?php esc_html_e( 'Assign', 'zunnesco-domains' ); ?></button>
					</form>
				</td>
				<td><?php echo $domain->sandbox ? esc_html__( 'Sandbox', 'zunnesco-domains' ) : esc_html__( 'Control plane', 'zunnesco-domains' ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<h2><?php esc_html_e( 'Contact profile', 'zunnesco-domains' ); ?></h2>
<form method="post" class="zndo-form">
	<?php wp_nonce_field( 'zndo_contact' ); ?>
	<input type="number" name="domain_id" placeholder="<?php esc_attr_e( 'Domain ID (0 = reusable profile)', 'zunnesco-domains' ); ?>" />
	<select name="role">
		<option value="registrant">registrant</option>
		<option value="admin">admin</option>
		<option value="tech">tech</option>
		<option value="billing">billing</option>
	</select>
	<input type="text" name="name" placeholder="<?php esc_attr_e( 'Name', 'zunnesco-domains' ); ?>" />
	<input type="email" name="email" placeholder="<?php esc_attr_e( 'Email', 'zunnesco-domains' ); ?>" />
	<input type="text" name="org" placeholder="<?php esc_attr_e( 'Org', 'zunnesco-domains' ); ?>" />
	<input type="text" name="country" maxlength="2" placeholder="US" />
	<button class="button button-primary" name="zndo_contact" value="1"><?php esc_html_e( 'Save contact', 'zunnesco-domains' ); ?></button>
</form>

<h2><?php esc_html_e( 'Audit log', 'zunnesco-domains' ); ?></h2>
<table class="widefat striped">
	<thead><tr><th><?php esc_html_e( 'When', 'zunnesco-domains' ); ?></th><th><?php esc_html_e( 'Event', 'zunnesco-domains' ); ?></th><th><?php esc_html_e( 'Meta', 'zunnesco-domains' ); ?></th></tr></thead>
	<tbody>
		<?php foreach ( $audit as $row ) : ?>
			<tr>
				<td><?php echo esc_html( $row->created_at ); ?></td>
				<td><?php echo esc_html( $row->event ); ?></td>
				<td><code><?php echo esc_html( $row->meta_json ); ?></code></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
