<?php
/**
 * Dashboard View: KPI overview, quick actions, connection health, and recent logs.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

$rwsp_stats    = RWSP_DB::get_dashboard_stats();
$rwsp_accounts = RWSP_Accounts::get_all();
$rwsp_recent   = RWSP_DB::query_logs( array( 'per_page' => 8 ) );
?>
<div class="rwsp-kpi-grid">
	<div class="rwsp-kpi-card is-indigo">
		<div class="rwsp-kpi-icon" aria-hidden="true"><span class="dashicons dashicons-admin-users"></span></div>
		<div class="rwsp-kpi-body">
			<strong class="rwsp-kpi-value"><?php echo esc_html( number_format_i18n( (int) $rwsp_stats['active_accounts'] ) ); ?></strong>
			<span class="rwsp-kpi-label"><?php esc_html_e( 'Active Accounts', 'royal-post2social' ); ?></span>
		</div>
	</div>
	<div class="rwsp-kpi-card is-ocean">
		<div class="rwsp-kpi-icon" aria-hidden="true"><span class="dashicons dashicons-networking"></span></div>
		<div class="rwsp-kpi-body">
			<strong class="rwsp-kpi-value"><?php echo esc_html( number_format_i18n( (int) $rwsp_stats['active_channels'] ) ); ?></strong>
			<span class="rwsp-kpi-label"><?php esc_html_e( 'Active Channels', 'royal-post2social' ); ?></span>
		</div>
	</div>
	<div class="rwsp-kpi-card is-success">
		<div class="rwsp-kpi-icon" aria-hidden="true"><span class="dashicons dashicons-yes-alt"></span></div>
		<div class="rwsp-kpi-body">
			<strong class="rwsp-kpi-value rwsp-text-success"><?php echo esc_html( number_format_i18n( (int) $rwsp_stats['published_posts'] ) ); ?></strong>
			<span class="rwsp-kpi-label"><?php esc_html_e( 'Published Posts', 'royal-post2social' ); ?></span>
		</div>
	</div>
	<div class="rwsp-kpi-card is-primary">
		<div class="rwsp-kpi-icon" aria-hidden="true"><span class="dashicons dashicons-calendar-alt"></span></div>
		<div class="rwsp-kpi-body">
			<strong class="rwsp-kpi-value rwsp-text-primary"><?php echo esc_html( number_format_i18n( (int) $rwsp_stats['scheduled_posts'] ) ); ?></strong>
			<span class="rwsp-kpi-label"><?php esc_html_e( 'Scheduled Posts', 'royal-post2social' ); ?></span>
		</div>
	</div>
	<div class="rwsp-kpi-card is-danger">
		<div class="rwsp-kpi-icon" aria-hidden="true"><span class="dashicons dashicons-warning"></span></div>
		<div class="rwsp-kpi-body">
			<strong class="rwsp-kpi-value rwsp-text-danger"><?php echo esc_html( number_format_i18n( (int) $rwsp_stats['failed_posts'] ) ); ?></strong>
			<span class="rwsp-kpi-label"><?php esc_html_e( 'Failed Posts', 'royal-post2social' ); ?></span>
		</div>
	</div>
	<div class="rwsp-kpi-card is-purple">
		<div class="rwsp-kpi-icon" aria-hidden="true"><span class="dashicons dashicons-chart-bar"></span></div>
		<div class="rwsp-kpi-body">
			<strong class="rwsp-kpi-value"><?php echo esc_html( number_format_i18n( (int) $rwsp_stats['manual_posts'] ) . ' / ' . number_format_i18n( (int) $rwsp_stats['auto_posts'] ) ); ?></strong>
			<span class="rwsp-kpi-label"><?php esc_html_e( 'Manual / Auto', 'royal-post2social' ); ?></span>
		</div>
	</div>
</div>

<div class="rwsp-actions-bar">
	<div class="rwsp-actions-bar-title">
		<span class="rwsp-card-icon is-purple" aria-hidden="true"><span class="dashicons dashicons-controls-play"></span></span>
		<div>
			<h3><?php esc_html_e( 'Quick Actions', 'royal-post2social' ); ?></h3>
			<span class="rwsp-small rwsp-muted"><?php esc_html_e( 'Jump directly to composing, connecting accounts, or managing rules.', 'royal-post2social' ); ?></span>
		</div>
	</div>
	<div class="rwsp-btn-group">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=composer' ) ); ?>" class="button button-primary">
			<span class="dashicons dashicons-edit-page" aria-hidden="true"></span>
			<?php esc_html_e( 'Compose Post', 'royal-post2social' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=accounts' ) ); ?>" class="button">
			<span class="dashicons dashicons-networking" aria-hidden="true"></span>
			<?php esc_html_e( 'Connect Account', 'royal-post2social' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=rules' ) ); ?>" class="button">
			<span class="dashicons dashicons-randomize" aria-hidden="true"></span>
			<?php esc_html_e( 'Auto-Publish Rules', 'royal-post2social' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=posts&view=calendar' ) ); ?>" class="button">
			<span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
			<?php esc_html_e( 'Visual Calendar', 'royal-post2social' ); ?>
		</a>
	</div>
</div>

<div class="rwsp-grid-2">
	<div class="rwsp-card">
		<div class="rwsp-card-header">
			<div class="rwsp-card-title-group">
				<span class="rwsp-card-icon" aria-hidden="true"><span class="dashicons dashicons-networking"></span></span>
				<div>
					<h2><?php esc_html_e( 'Connected Accounts Health', 'royal-post2social' ); ?></h2>
					<span class="rwsp-card-subtitle"><?php esc_html_e( 'Live status and last sync timestamp for your hubs and direct channels.', 'royal-post2social' ); ?></span>
				</div>
			</div>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=accounts' ) ); ?>" class="button button-small">
				<?php esc_html_e( 'Manage Accounts', 'royal-post2social' ); ?>
			</a>
		</div>
		<?php if ( empty( $rwsp_accounts ) ) : ?>
			<div class="rwsp-empty-state">
				<div class="rwsp-empty-icon" aria-hidden="true"><span class="dashicons dashicons-share-alt"></span></div>
				<h3><?php esc_html_e( 'No Accounts Connected Yet', 'royal-post2social' ); ?></h3>
				<p><?php esc_html_e( 'No social accounts connected yet. Connect Buffer, Zernio, Telegram, Bluesky, Mastodon, Discord, or Slack to start publishing.', 'royal-post2social' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=accounts' ) ); ?>" class="button button-primary">
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
					<?php esc_html_e( 'Connect First Account', 'royal-post2social' ); ?>
				</a>
			</div>
		<?php else : ?>
			<div class="rwsp-table-wrap">
				<table class="widefat striped rwsp-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Account', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Provider', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Status', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Last Sync', 'royal-post2social' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rwsp_accounts as $rwsp_acc ) : ?>
							<?php $rwsp_prov = RWSP_Provider_Registry::get( (string) $rwsp_acc['provider'] ); ?>
							<tr>
								<td><strong><?php echo esc_html( (string) $rwsp_acc['label'] ); ?></strong></td>
								<td><span class="rwsp-pill"><?php echo esc_html( $rwsp_prov ? $rwsp_prov->get_label() : (string) $rwsp_acc['provider'] ); ?></span></td>
								<td>
									<span class="rwsp-badge rwsp-badge-<?php echo esc_attr( (string) $rwsp_acc['status'] ); ?>">
										<?php echo esc_html( ucfirst( str_replace( '_', ' ', (string) $rwsp_acc['status'] ) ) ); ?>
									</span>
								</td>
								<td class="rwsp-mono rwsp-small"><?php echo esc_html( (string) ( $rwsp_acc['last_synced_at'] ?: '-' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>

	<div class="rwsp-card">
		<div class="rwsp-card-header">
			<div class="rwsp-card-title-group">
				<span class="rwsp-card-icon is-emerald" aria-hidden="true"><span class="dashicons dashicons-list-view"></span></span>
				<div>
					<h2><?php esc_html_e( 'Recent Publishing Activity', 'royal-post2social' ); ?></h2>
					<span class="rwsp-card-subtitle"><?php esc_html_e( 'Latest dispatch results across your active social channels.', 'royal-post2social' ); ?></span>
				</div>
			</div>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=logs' ) ); ?>" class="button button-small">
				<?php esc_html_e( 'View All Logs', 'royal-post2social' ); ?>
			</a>
		</div>
		<?php if ( empty( $rwsp_recent['items'] ) ) : ?>
			<div class="rwsp-empty-state">
				<div class="rwsp-empty-icon" aria-hidden="true"><span class="dashicons dashicons-megaphone"></span></div>
				<h3><?php esc_html_e( 'No Activity Recorded Yet', 'royal-post2social' ); ?></h3>
				<p><?php esc_html_e( 'No publishing activity recorded yet.', 'royal-post2social' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=composer' ) ); ?>" class="button">
					<span class="dashicons dashicons-edit-page" aria-hidden="true"></span>
					<?php esc_html_e( 'Compose First Post', 'royal-post2social' ); ?>
				</a>
			</div>
		<?php else : ?>
			<div class="rwsp-table-wrap">
				<table class="widefat striped rwsp-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Time', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Channel', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Status', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Message', 'royal-post2social' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rwsp_recent['items'] as $rwsp_row ) : ?>
							<tr>
								<td class="rwsp-mono rwsp-small"><?php echo esc_html( (string) $rwsp_row['created_at'] ); ?></td>
								<td><strong><?php echo esc_html( (string) ( $rwsp_row['channel_name'] ?: '-' ) ); ?></strong></td>
								<td>
									<span class="rwsp-badge rwsp-badge-<?php echo esc_attr( (string) $rwsp_row['status'] ); ?>">
										<?php echo esc_html( strtoupper( (string) $rwsp_row['status'] ) ); ?>
									</span>
								</td>
								<td><?php echo esc_html( wp_trim_words( (string) $rwsp_row['message'], 12 ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
