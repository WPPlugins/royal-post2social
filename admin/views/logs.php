<?php
/**
 * Activity & API Delivery Logs View.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_status_f   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_provider_f = isset( $_GET['provider'] ) ? sanitize_key( wp_unslash( $_GET['provider'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_search_f   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_paged      = max( 1, absint( $_GET['paged'] ?? 1 ) );

$rwsp_result = RWSP_DB::query_logs(
	array(
		'status'   => $rwsp_status_f,
		'provider' => $rwsp_provider_f,
		'search'   => $rwsp_search_f,
		'page'     => $rwsp_paged,
		'per_page' => 25,
	)
);
$rwsp_providers   = RWSP_Provider_Registry::all();
$rwsp_total_pages = max( 1, (int) ceil( $rwsp_result['total'] / 25 ) );
$rwsp_has_filters = ( '' !== $rwsp_status_f || '' !== $rwsp_provider_f || '' !== $rwsp_search_f );
?>
<div class="rwsp-card">
	<div class="rwsp-card-header">
		<div class="rwsp-card-title-group">
			<span class="rwsp-card-icon is-slate" aria-hidden="true"><span class="dashicons dashicons-list-view"></span></span>
			<div>
				<h2><?php esc_html_e( 'Activity & Publishing Logs', 'royal-post2social' ); ?></h2>
				<span class="rwsp-card-subtitle">
					<?php
					printf(
						/* translators: %s: total log entries count */
						esc_html__( 'Showing %s total recorded delivery event(s).', 'royal-post2social' ),
						esc_html( number_format_i18n( (int) $rwsp_result['total'] ) )
					);
					?>
				</span>
			</div>
		</div>
		<div class="rwsp-btn-group">
			<?php do_action( 'rwsp_logs_header_actions' ); ?>
			<button type="button" class="button button-link-delete" id="rwsp-clear-logs">
				<span class="dashicons dashicons-trash" aria-hidden="true"></span>
				<?php esc_html_e( 'Clear All Logs', 'royal-post2social' ); ?>
			</button>
		</div>
	</div>

	<div class="rwsp-filter-bar">
		<form method="get" class="rwsp-inline-filters">
			<input type="hidden" name="page" value="royal-post2social">
			<input type="hidden" name="tab" value="logs">
			<select name="status">
				<option value=""><?php esc_html_e( 'All Statuses', 'royal-post2social' ); ?></option>
				<option value="success" <?php selected( $rwsp_status_f, 'success' ); ?>><?php esc_html_e( 'Success', 'royal-post2social' ); ?></option>
				<option value="error" <?php selected( $rwsp_status_f, 'error' ); ?>><?php esc_html_e( 'Error', 'royal-post2social' ); ?></option>
				<option value="skipped" <?php selected( $rwsp_status_f, 'skipped' ); ?>><?php esc_html_e( 'Skipped', 'royal-post2social' ); ?></option>
				<option value="test" <?php selected( $rwsp_status_f, 'test' ); ?>><?php esc_html_e( 'Test / Dry Run', 'royal-post2social' ); ?></option>
			</select>
			<select name="provider">
				<option value=""><?php esc_html_e( 'All Providers', 'royal-post2social' ); ?></option>
				<?php foreach ( $rwsp_providers as $rwsp_slug => $rwsp_prov ) : ?>
					<option value="<?php echo esc_attr( $rwsp_slug ); ?>" <?php selected( $rwsp_provider_f, $rwsp_slug ); ?>><?php echo esc_html( $rwsp_prov->get_label() ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr( $rwsp_search_f ); ?>" placeholder="<?php esc_attr_e( 'Search title, channel, message...', 'royal-post2social' ); ?>" style="min-width:230px;">
			<button type="submit" class="button">
				<span class="dashicons dashicons-filter" aria-hidden="true"></span>
				<?php esc_html_e( 'Filter', 'royal-post2social' ); ?>
			</button>
			<?php if ( $rwsp_has_filters ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=logs' ) ); ?>" class="button-link">
					<?php esc_html_e( 'Reset Filters', 'royal-post2social' ); ?>
				</a>
			<?php endif; ?>
		</form>
	</div>

	<?php if ( empty( $rwsp_result['items'] ) ) : ?>
		<div class="rwsp-empty-state">
			<div class="rwsp-empty-icon" aria-hidden="true"><span class="dashicons dashicons-list-view"></span></div>
			<h3><?php esc_html_e( 'No log entries match your filter.', 'royal-post2social' ); ?></h3>
			<p><?php esc_html_e( 'API requests, test dry-runs, and delivery responses will appear here automatically.', 'royal-post2social' ); ?></p>
		</div>
	<?php else : ?>
		<div class="rwsp-table-wrap">
			<table class="widefat striped rwsp-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date / Time', 'royal-post2social' ); ?></th>
						<th><?php esc_html_e( 'Post', 'royal-post2social' ); ?></th>
						<th><?php esc_html_e( 'Provider / Channel', 'royal-post2social' ); ?></th>
						<th><?php esc_html_e( 'Action', 'royal-post2social' ); ?></th>
						<th><?php esc_html_e( 'Status', 'royal-post2social' ); ?></th>
						<th><?php esc_html_e( 'Message', 'royal-post2social' ); ?></th>
						<th><?php esc_html_e( 'Payload', 'royal-post2social' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rwsp_result['items'] as $rwsp_row ) : ?>
						<tr>
							<td class="rwsp-mono rwsp-small"><?php echo esc_html( (string) $rwsp_row['created_at'] ); ?></td>
							<td>
								<?php if ( ! empty( $rwsp_row['wp_post_id'] ) ) : ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $rwsp_row['wp_post_id'] ) ); ?>">
										<strong><?php echo esc_html( (string) ( $rwsp_row['post_title'] ?: '#' . $rwsp_row['wp_post_id'] ) ); ?></strong>
									</a>
								<?php else : ?>
									<?php echo esc_html( (string) ( $rwsp_row['post_title'] ?: '-' ) ); ?>
								<?php endif; ?>
							</td>
							<td>
								<strong><?php echo esc_html( (string) ( $rwsp_row['channel_name'] ?: '-' ) ); ?></strong>
								<div class="rwsp-small rwsp-muted"><?php echo esc_html( strtoupper( (string) $rwsp_row['provider'] ) ); ?></div>
							</td>
							<td><span class="rwsp-pill"><?php echo esc_html( ucfirst( (string) $rwsp_row['action'] ) ); ?></span></td>
							<td>
								<span class="rwsp-badge rwsp-badge-<?php echo esc_attr( (string) $rwsp_row['status'] ); ?>">
									<?php echo esc_html( strtoupper( (string) $rwsp_row['status'] ) ); ?>
								</span>
							</td>
							<td><?php echo esc_html( (string) $rwsp_row['message'] ); ?></td>
							<td>
								<?php if ( ! empty( $rwsp_row['payload_json'] ) || ! empty( $rwsp_row['response_json'] ) ) : ?>
									<button
										type="button"
										class="button button-small rwsp-view-payload"
										data-payload="<?php echo esc_attr( (string) ( $rwsp_row['payload_json'] ?? '' ) ); ?>"
										data-response="<?php echo esc_attr( (string) ( $rwsp_row['response_json'] ?? '' ) ); ?>"
									>
										<span class="dashicons dashicons-editor-code" aria-hidden="true"></span>
										<?php esc_html_e( 'Inspect', 'royal-post2social' ); ?>
									</button>
								<?php else : ?>
									<span class="rwsp-muted">-</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $rwsp_total_pages > 1 ) : ?>
			<div class="rwsp-pagination">
				<?php for ( $rwsp_i = 1; $rwsp_i <= $rwsp_total_pages; $rwsp_i++ ) : ?>
					<a
						class="button <?php echo $rwsp_i === $rwsp_paged ? 'button-primary' : ''; ?>"
						href="<?php echo esc_url( add_query_arg( array( 'page' => 'royal-post2social', 'tab' => 'logs', 'status' => $rwsp_status_f, 'provider' => $rwsp_provider_f, 's' => $rwsp_search_f, 'paged' => $rwsp_i ), admin_url( 'admin.php' ) ) ); ?>"
					>
						<?php echo esc_html( (string) $rwsp_i ); ?>
					</a>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
