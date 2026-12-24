<?php
/**
 * Social Posts Table & Visual Calendar View.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

global $wpdb;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_view_mode = isset( $_GET['view'] ) && 'calendar' === sanitize_key( wp_unslash( $_GET['view'] ) ) ? 'calendar' : 'list';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_status_f  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_source_f  = isset( $_GET['source'] ) ? sanitize_key( wp_unslash( $_GET['source'] ) ) : '';

$rwsp_p_table = RWSP_DB::posts_table();
$rwsp_t_table = RWSP_DB::targets_table();
$rwsp_c_table = RWSP_DB::channels_table();

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$rwsp_posts = $wpdb->get_results(
	$wpdb->prepare(
		'SELECT * FROM %i WHERE (%s = %s OR status = %s) AND (%s = %s OR source = %s) ORDER BY id DESC LIMIT 50',
		$rwsp_p_table,
		$rwsp_status_f,
		'',
		$rwsp_status_f,
		$rwsp_source_f,
		'',
		$rwsp_source_f
	),
	ARRAY_A
);
$rwsp_posts = is_array( $rwsp_posts ) ? $rwsp_posts : array();
?>
<div class="rwsp-card">
	<div class="rwsp-card-header">
		<div class="rwsp-segmented">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=posts&view=list' ) ); ?>" class="button <?php echo 'list' === $rwsp_view_mode ? 'button-primary' : ''; ?>">
				<span class="dashicons dashicons-editor-ul" aria-hidden="true"></span>
				<?php esc_html_e( 'Posts List', 'royal-post2social' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=posts&view=calendar' ) ); ?>" class="button <?php echo 'calendar' === $rwsp_view_mode ? 'button-primary' : ''; ?>">
				<span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Visual Calendar', 'royal-post2social' ); ?>
			</a>
		</div>

		<?php if ( 'list' === $rwsp_view_mode ) : ?>
			<form method="get" class="rwsp-inline-filters">
				<input type="hidden" name="page" value="royal-post2social">
				<input type="hidden" name="tab" value="posts">
				<?php
				$rwsp_source_options = (array) apply_filters(
					'rwsp_posts_source_filters',
					array(
						'manual'       => __( 'Manual', 'royal-post2social' ),
						'auto_publish' => __( 'Auto Publish', 'royal-post2social' ),
						'auto_update'  => __( 'Auto Update', 'royal-post2social' ),
					)
				);
				?>
				<select name="source">
					<option value=""><?php esc_html_e( 'All Sources', 'royal-post2social' ); ?></option>
					<?php foreach ( $rwsp_source_options as $rwsp_src_key => $rwsp_src_label ) : ?>
						<option value="<?php echo esc_attr( (string) $rwsp_src_key ); ?>" <?php selected( $rwsp_source_f, (string) $rwsp_src_key ); ?>><?php echo esc_html( (string) $rwsp_src_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="status">
					<option value=""><?php esc_html_e( 'All Statuses', 'royal-post2social' ); ?></option>
					<option value="published" <?php selected( $rwsp_status_f, 'published' ); ?>><?php esc_html_e( 'Published', 'royal-post2social' ); ?></option>
					<option value="scheduled" <?php selected( $rwsp_status_f, 'scheduled' ); ?>><?php esc_html_e( 'Scheduled', 'royal-post2social' ); ?></option>
					<option value="partial" <?php selected( $rwsp_status_f, 'partial' ); ?>><?php esc_html_e( 'Partial', 'royal-post2social' ); ?></option>
					<option value="failed" <?php selected( $rwsp_status_f, 'failed' ); ?>><?php esc_html_e( 'Failed', 'royal-post2social' ); ?></option>
				</select>
				<button type="submit" class="button">
					<span class="dashicons dashicons-filter" aria-hidden="true"></span>
					<?php esc_html_e( 'Filter', 'royal-post2social' ); ?>
				</button>
			</form>
		<?php endif; ?>
	</div>

	<?php if ( 'calendar' === $rwsp_view_mode ) : ?>
		<div id="rwsp-calendar-root" class="rwsp-calendar">
			<div class="rwsp-calendar-bar">
				<div class="rwsp-btn-group">
					<button type="button" class="button" id="rwsp-cal-prev" aria-label="<?php esc_attr_e( 'Previous month', 'royal-post2social' ); ?>">&larr;</button>
					<button type="button" class="button" id="rwsp-cal-today"><?php esc_html_e( 'Today', 'royal-post2social' ); ?></button>
					<button type="button" class="button" id="rwsp-cal-next" aria-label="<?php esc_attr_e( 'Next month', 'royal-post2social' ); ?>">&rarr;</button>
				</div>
				<h3 id="rwsp-cal-title"></h3>
				<div class="rwsp-calendar-legend">
					<span class="rwsp-legend-item"><span class="rwsp-legend-dot is-published"></span><?php esc_html_e( 'Published', 'royal-post2social' ); ?></span>
					<span class="rwsp-legend-item"><span class="rwsp-legend-dot is-scheduled"></span><?php esc_html_e( 'Scheduled', 'royal-post2social' ); ?></span>
					<span class="rwsp-legend-item"><span class="rwsp-legend-dot is-failed"></span><?php esc_html_e( 'Failed', 'royal-post2social' ); ?></span>
				</div>
			</div>
			<div class="rwsp-calendar-grid" id="rwsp-cal-grid"></div>
		</div>
	<?php else : ?>
		<?php if ( empty( $rwsp_posts ) ) : ?>
			<div class="rwsp-empty-state">
				<div class="rwsp-empty-icon" aria-hidden="true"><span class="dashicons dashicons-calendar-alt"></span></div>
				<h3><?php esc_html_e( 'No social posts found.', 'royal-post2social' ); ?></h3>
				<p><?php esc_html_e( 'Scheduled and published social posts from the Composer or Auto-Publish rules will appear here.', 'royal-post2social' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=composer' ) ); ?>" class="button button-primary">
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
					<?php esc_html_e( 'New Social Post', 'royal-post2social' ); ?>
				</a>
			</div>
		<?php else : ?>
			<div class="rwsp-table-wrap">
				<table class="widefat striped rwsp-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Title / Content', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Source', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Channel Delivery Status', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Status', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Scheduled / Created', 'royal-post2social' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'royal-post2social' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rwsp_posts as $rwsp_p ) : ?>
							<?php
							// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
							$rwsp_targets = $wpdb->get_results(
								$wpdb->prepare(
									'SELECT t.*, c.name AS channel_name FROM %i t LEFT JOIN %i c ON c.id = t.channel_id WHERE t.social_post_id = %d',
									$rwsp_t_table,
									$rwsp_c_table,
									(int) $rwsp_p['id']
								),
								ARRAY_A
							);
							?>
							<tr>
								<td>
									<strong><?php echo esc_html( (string) $rwsp_p['title'] ); ?></strong>
									<div class="rwsp-muted rwsp-small"><?php echo esc_html( wp_trim_words( (string) $rwsp_p['content'], 16 ) ); ?></div>
								</td>
								<td><span class="rwsp-pill"><?php echo esc_html( ucfirst( str_replace( '_', ' ', (string) $rwsp_p['source'] ) ) ); ?></span></td>
								<td>
									<?php foreach ( (array) $rwsp_targets as $rwsp_t ) : ?>
										<div class="rwsp-target-line">
											<span class="rwsp-badge rwsp-badge-<?php echo esc_attr( (string) $rwsp_t['status'] ); ?>">
												<?php echo esc_html( (string) ( $rwsp_t['channel_name'] ?: $rwsp_t['network'] ) . ': ' . ucfirst( (string) $rwsp_t['status'] ) ); ?>
											</span>
											<?php if ( 'failed' === $rwsp_t['status'] ) : ?>
												<button type="button" class="button button-small rwsp-retry-target" data-target-id="<?php echo esc_attr( (string) $rwsp_t['id'] ); ?>" title="<?php echo esc_attr( (string) $rwsp_t['error_message'] ); ?>">
													<span class="dashicons dashicons-update" aria-hidden="true"></span>
													<?php esc_html_e( 'Retry', 'royal-post2social' ); ?>
												</button>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								</td>
								<td>
									<span class="rwsp-badge rwsp-badge-<?php echo esc_attr( (string) $rwsp_p['status'] ); ?>">
										<?php echo esc_html( ucfirst( (string) $rwsp_p['status'] ) ); ?>
									</span>
								</td>
								<td class="rwsp-mono rwsp-small">
									<?php
									if ( ! empty( $rwsp_p['scheduled_at'] ) ) {
										echo esc_html( get_date_from_gmt( (string) $rwsp_p['scheduled_at'], 'Y-m-d H:i' ) );
									} else {
										echo esc_html( (string) $rwsp_p['created_at'] );
									}
									?>
								</td>
								<td>
									<button type="button" class="button button-small button-link-delete rwsp-delete-post" data-post-id="<?php echo esc_attr( (string) $rwsp_p['id'] ); ?>">
										<span class="dashicons dashicons-trash" aria-hidden="true"></span>
										<?php esc_html_e( 'Delete', 'royal-post2social' ); ?>
									</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
