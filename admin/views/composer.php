<?php
/**
 * Manual Social Post Composer View: standalone social publishing & scheduling.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

$rwsp_channels = RWSP_Accounts::get_all_channels( true );
?>
<div class="rwsp-card">
	<div class="rwsp-card-header">
		<div class="rwsp-card-title-group">
			<span class="rwsp-card-icon is-purple" aria-hidden="true"><span class="dashicons dashicons-edit-page"></span></span>
			<div>
				<h2><?php esc_html_e( 'Manual Social Post Composer', 'royal-post2social' ); ?></h2>
				<span class="rwsp-card-subtitle"><?php esc_html_e( 'Create and schedule standalone social updates independent of WordPress blog posts.', 'royal-post2social' ); ?></span>
			</div>
		</div>
	</div>

	<?php if ( empty( $rwsp_channels ) ) : ?>
		<div class="rwsp-empty-state">
			<div class="rwsp-empty-icon" aria-hidden="true"><span class="dashicons dashicons-networking"></span></div>
			<h3><?php esc_html_e( 'No active channels are connected yet.', 'royal-post2social' ); ?></h3>
			<p><?php esc_html_e( 'Connect at least one scheduling hub or direct channel to compose and schedule social updates.', 'royal-post2social' ); ?></p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=accounts' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'Connect an account first.', 'royal-post2social' ); ?>
			</a>
		</div>
	<?php else : ?>
		<form id="rwsp-composer-form" class="rwsp-form">
			<div class="rwsp-grid-2">
				<div class="rwsp-composer-panel">
					<div class="rwsp-field">
						<label for="rwsp-comp-title"><?php esc_html_e( 'Internal / Post Title (Optional)', 'royal-post2social' ); ?></label>
						<input type="text" id="rwsp-comp-title" name="title" class="widefat" placeholder="<?php esc_attr_e( 'e.g., Weekend Flash Sale Announcement', 'royal-post2social' ); ?>">
					</div>

					<div class="rwsp-field">
						<div class="rwsp-field-top">
							<label for="rwsp-comp-content"><?php esc_html_e( 'Post Content', 'royal-post2social' ); ?></label>
							<span class="rwsp-char-counter" id="rwsp-comp-counter">0 <?php esc_html_e( 'chars', 'royal-post2social' ); ?></span>
						</div>
						<textarea id="rwsp-comp-content" name="content" rows="8" class="widefat" required placeholder="<?php esc_attr_e( 'Write your social media post here...', 'royal-post2social' ); ?>"></textarea>
					</div>

					<div class="rwsp-field">
						<label for="rwsp-comp-link"><?php esc_html_e( 'Link URL (Optional)', 'royal-post2social' ); ?></label>
						<input type="url" id="rwsp-comp-link" name="link_url" class="widefat" placeholder="https://example.com/landing-page">
					</div>

					<div class="rwsp-field">
						<label><?php esc_html_e( 'Media Attachment (Image / Video)', 'royal-post2social' ); ?></label>
						<div class="rwsp-media-picker">
							<div class="rwsp-btn-group">
								<button type="button" class="button" id="rwsp-comp-pick-media">
									<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
									<?php esc_html_e( 'Select from Media Library', 'royal-post2social' ); ?>
								</button>
								<button type="button" class="button button-link-delete" id="rwsp-comp-clear-media" style="display:none;">
									<span class="dashicons dashicons-trash" aria-hidden="true"></span>
									<?php esc_html_e( 'Clear Media', 'royal-post2social' ); ?>
								</button>
							</div>
							<div id="rwsp-comp-media-preview" class="rwsp-media-thumbs"></div>
						</div>
					</div>
				</div>

				<div class="rwsp-composer-panel">
					<div class="rwsp-field">
						<div class="rwsp-field-top">
							<label>
								<?php esc_html_e( 'Select Target Channels', 'royal-post2social' ); ?>
								<span class="rwsp-pill" id="rwsp-comp-selected-count">0 <?php esc_html_e( 'selected', 'royal-post2social' ); ?></span>
							</label>
							<div class="rwsp-btn-group">
								<button type="button" class="button button-small" id="rwsp-comp-select-all"><?php esc_html_e( 'Select All', 'royal-post2social' ); ?></button>
								<button type="button" class="button button-small" id="rwsp-comp-clear-all"><?php esc_html_e( 'Clear', 'royal-post2social' ); ?></button>
							</div>
						</div>
						<div class="rwsp-channel-checklist">
							<?php foreach ( $rwsp_channels as $rwsp_ch ) : ?>
								<?php
								$rwsp_net_label = RWSP_Provider_Registry::get_network_label( (string) $rwsp_ch['network'] );
								$rwsp_color     = RWSP_Provider_Registry::get_network_color( (string) $rwsp_ch['network'] );
								$rwsp_limit     = RWSP_Provider_Registry::get_network_char_limit( (string) $rwsp_ch['network'] );
								?>
								<label class="rwsp-channel-item">
									<input type="checkbox" name="channel_ids[]" value="<?php echo esc_attr( (string) $rwsp_ch['id'] ); ?>" data-limit="<?php echo esc_attr( (string) $rwsp_limit ); ?>">
									<span class="rwsp-net-dot" style="background:<?php echo esc_attr( $rwsp_color ); ?>;"></span>
									<span class="rwsp-channel-meta">
										<strong><?php echo esc_html( (string) $rwsp_ch['name'] ); ?></strong>
										<small><?php echo esc_html( $rwsp_net_label . ' · ' . $rwsp_ch['account_label'] ); ?></small>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="rwsp-field">
						<label for="rwsp-comp-mode"><?php esc_html_e( 'Publishing Mode', 'royal-post2social' ); ?></label>
						<select id="rwsp-comp-mode" name="schedule_mode" class="widefat">
							<option value="shareNow"><?php esc_html_e( 'Publish Immediately', 'royal-post2social' ); ?></option>
							<option value="addToQueue"><?php esc_html_e( 'Add to Provider Queue (Buffer)', 'royal-post2social' ); ?></option>
							<option value="shareNext"><?php esc_html_e( 'Add to Top of Queue (Buffer)', 'royal-post2social' ); ?></option>
							<option value="draft"><?php esc_html_e( 'Save as Provider Draft', 'royal-post2social' ); ?></option>
						</select>
					</div>

					<div class="rwsp-field">
						<label for="rwsp-comp-schedule"><?php esc_html_e( 'Or Schedule via WordPress Calendar (Site Timezone)', 'royal-post2social' ); ?></label>
						<input type="datetime-local" id="rwsp-comp-schedule" name="scheduled_at" class="widefat">
						<p class="description">
							<?php
							printf(
								/* translators: %s: WordPress site timezone string */
								esc_html__( 'Leave blank to send immediately. Site timezone: %s', 'royal-post2social' ),
								esc_html( wp_timezone_string() )
							);
							?>
						</p>
					</div>

					<div class="rwsp-actions-row">
						<button type="submit" class="button button-primary button-large" id="rwsp-comp-submit">
							<span class="dashicons dashicons-share-alt2" aria-hidden="true"></span>
							<?php esc_html_e( 'Publish / Schedule Post', 'royal-post2social' ); ?>
						</button>
					</div>
				</div>
			</div>
		</form>
	<?php endif; ?>
</div>
