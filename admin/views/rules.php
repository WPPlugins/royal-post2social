<?php
/**
 * Auto-Publish Rules View: Post Type -> Action -> Channel -> Status Templates with `{` autocomplete.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

$rwsp_post_types = RWSP_DB::get_supported_post_types();
$rwsp_actions    = RWSP_DB::get_supported_actions();
$rwsp_channels   = RWSP_Accounts::get_all_channels( true );
$rwsp_rules      = RWSP_DB::get_rules();
$rwsp_tag_chips  = RWSP_Tags::get_tag_chips();

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_cur_pt = isset( $_GET['pt'] ) ? sanitize_key( wp_unslash( $_GET['pt'] ) ) : 'post';
if ( ! isset( $rwsp_post_types[ $rwsp_cur_pt ] ) ) {
	$rwsp_cur_pt = (string) ( array_key_first( $rwsp_post_types ) ?: 'post' );
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rwsp_cur_act = isset( $_GET['act'] ) ? sanitize_key( wp_unslash( $_GET['act'] ) ) : 'publish';
if ( ! isset( $rwsp_actions[ $rwsp_cur_act ] ) ) {
	$rwsp_cur_act = (string) ( array_key_first( $rwsp_actions ) ?: 'publish' );
}

$rwsp_pt_cfg  = $rwsp_rules[ $rwsp_cur_pt ] ?? array( 'enabled' => 1, 'actions' => array() );
$rwsp_act_cfg = $rwsp_pt_cfg['actions'][ $rwsp_cur_act ] ?? array( 'enabled' => 1, 'channels' => array() );
$rwsp_ch_map  = is_array( $rwsp_act_cfg['channels'] ?? null ) ? $rwsp_act_cfg['channels'] : array();
?>
<div class="rwsp-card">
	<div class="rwsp-card-header">
		<div class="rwsp-card-title-group">
			<span class="rwsp-card-icon is-purple" aria-hidden="true"><span class="dashicons dashicons-randomize"></span></span>
			<div>
				<h2><?php esc_html_e( 'Auto-Publish Rules', 'royal-post2social' ); ?></h2>
				<span class="rwsp-card-subtitle"><?php esc_html_e( 'Configure message templates, scheduling modes, and media selection per channel.', 'royal-post2social' ); ?></span>
			</div>
		</div>
		<div class="rwsp-btn-group">
			<button type="button" class="button rwsp-test-latest" data-pt="<?php echo esc_attr( $rwsp_cur_pt ); ?>" data-dry="1">
				<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
				<?php esc_html_e( 'Dry-Run Latest Post', 'royal-post2social' ); ?>
			</button>
			<button type="button" class="button button-secondary rwsp-test-latest" data-pt="<?php echo esc_attr( $rwsp_cur_pt ); ?>" data-dry="0">
				<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>
				<?php esc_html_e( 'Test Send Latest Post', 'royal-post2social' ); ?>
			</button>
		</div>
	</div>

	<div class="rwsp-rules-selectors">
		<div class="rwsp-selector-group">
			<span class="rwsp-selector-label"><?php esc_html_e( 'Post Type', 'royal-post2social' ); ?></span>
			<div class="rwsp-segmented">
				<?php foreach ( $rwsp_post_types as $rwsp_slug => $rwsp_pt_obj ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=rules&pt=' . $rwsp_slug . '&act=' . $rwsp_cur_act ) ); ?>" class="button <?php echo $rwsp_cur_pt === $rwsp_slug ? 'button-primary' : ''; ?>">
						<?php echo esc_html( (string) $rwsp_pt_obj->labels->name ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="rwsp-selector-group">
			<span class="rwsp-selector-label"><?php esc_html_e( 'Trigger', 'royal-post2social' ); ?></span>
			<div class="rwsp-segmented">
				<?php foreach ( $rwsp_actions as $rwsp_act_slug => $rwsp_act_label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=rules&pt=' . $rwsp_cur_pt . '&act=' . $rwsp_act_slug ) ); ?>" class="button <?php echo $rwsp_cur_act === $rwsp_act_slug ? 'button-primary' : ''; ?>">
						<?php echo esc_html( $rwsp_act_label ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

	<?php if ( empty( $rwsp_channels ) ) : ?>
		<div class="rwsp-empty-state">
			<div class="rwsp-empty-icon" aria-hidden="true"><span class="dashicons dashicons-randomize"></span></div>
			<h3><?php esc_html_e( 'No Channels Ready for Rules', 'royal-post2social' ); ?></h3>
			<p><?php esc_html_e( 'Connect at least one account and sync its channels before configuring auto-publish rules.', 'royal-post2social' ); ?></p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=accounts' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'Connect an account first.', 'royal-post2social' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="rwsp-tag-drawer">
			<div class="rwsp-tag-drawer-head">
				<span class="dashicons dashicons-tag" aria-hidden="true"></span>
				<strong><?php esc_html_e( 'Dynamic Tags (click to insert into focused message, or type { to autocomplete):', 'royal-post2social' ); ?></strong>
			</div>
			<?php foreach ( $rwsp_tag_chips as $rwsp_group => $rwsp_chips ) : ?>
				<div class="rwsp-tag-group">
					<span class="rwsp-tag-group-title"><?php echo esc_html( (string) $rwsp_group ); ?>:</span>
					<?php foreach ( $rwsp_chips as $rwsp_chip ) : ?>
						<button type="button" class="rwsp-tag-chip" data-tag="<?php echo esc_attr( $rwsp_chip['tag'] ); ?>" title="<?php echo esc_attr( $rwsp_chip['label'] ); ?>">
							<?php echo esc_html( $rwsp_chip['tag'] ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<form id="rwsp-rules-form">
			<input type="hidden" name="post_type" value="<?php echo esc_attr( $rwsp_cur_pt ); ?>">
			<input type="hidden" name="rule_action" value="<?php echo esc_attr( $rwsp_cur_act ); ?>">

			<div class="rwsp-rule-toggles">
				<div class="rwsp-toggle-row">
					<div class="rwsp-toggle-text">
						<strong><?php esc_html_e( 'Enable auto-publishing for this Post Type', 'royal-post2social' ); ?></strong>
						<p class="description"><?php esc_html_e( 'Master toggle for the selected WordPress content type.', 'royal-post2social' ); ?></p>
					</div>
					<label class="rwsp-switch">
						<input type="checkbox" name="pt_enabled" value="1" <?php checked( ! empty( $rwsp_pt_cfg['enabled'] ) ); ?>>
						<span class="rwsp-slider"></span>
					</label>
				</div>
				<div class="rwsp-toggle-row">
					<div class="rwsp-toggle-text">
						<strong><?php esc_html_e( 'Enable this Action', 'royal-post2social' ); ?></strong>
						<p class="description"><?php esc_html_e( 'Run enabled channel templates when this trigger fires.', 'royal-post2social' ); ?></p>
					</div>
					<label class="rwsp-switch">
						<input type="checkbox" name="act_enabled" value="1" <?php checked( ! empty( $rwsp_act_cfg['enabled'] ) ); ?>>
						<span class="rwsp-slider"></span>
					</label>
				</div>
			</div>

			<?php foreach ( $rwsp_channels as $rwsp_cid => $rwsp_ch ) : ?>
				<?php
				$rwsp_c_cfg    = $rwsp_ch_map[ $rwsp_cid ] ?? array(
					'enabled'  => 0,
					'statuses' => array( RWSP_DB::default_status_rule( (string) $rwsp_ch['network'] ) ),
				);
				$rwsp_is_ch_on = ! empty( $rwsp_c_cfg['enabled'] );
				$rwsp_statuses = ! empty( $rwsp_c_cfg['statuses'] ) && is_array( $rwsp_c_cfg['statuses'] )
					? array_values( $rwsp_c_cfg['statuses'] )
					: array( RWSP_DB::default_status_rule( (string) $rwsp_ch['network'] ) );
				$rwsp_color = RWSP_Provider_Registry::get_network_color( (string) $rwsp_ch['network'] );
				?>
				<div class="rwsp-rule-channel <?php echo $rwsp_is_ch_on ? 'is-enabled' : 'is-disabled'; ?>" data-channel-id="<?php echo esc_attr( (string) $rwsp_cid ); ?>" data-network="<?php echo esc_attr( (string) $rwsp_ch['network'] ); ?>">
					<div class="rwsp-rule-channel-head">
						<div class="rwsp-rule-channel-title">
							<label class="rwsp-switch">
								<input type="checkbox" class="rwsp-rule-channel-toggle" name="channels[<?php echo esc_attr( (string) $rwsp_cid ); ?>][enabled]" value="1" <?php checked( $rwsp_is_ch_on ); ?>>
								<span class="rwsp-slider"></span>
							</label>
							<span class="rwsp-net-dot" style="background:<?php echo esc_attr( $rwsp_color ); ?>;"></span>
							<strong><?php echo esc_html( (string) $rwsp_ch['name'] ); ?></strong>
							<span class="rwsp-pill"><?php echo esc_html( RWSP_Provider_Registry::get_network_label( (string) $rwsp_ch['network'] ) ); ?></span>
							<small class="rwsp-muted">(<?php echo esc_html( (string) $rwsp_ch['account_label'] ); ?>)</small>
						</div>
					</div>

					<div class="rwsp-statuses-wrap">
						<?php foreach ( $rwsp_statuses as $rwsp_idx => $rwsp_st ) : ?>
							<?php
							$rwsp_st     = wp_parse_args( $rwsp_st, RWSP_DB::default_status_rule( (string) $rwsp_ch['network'] ) );
							$rwsp_prefix = "channels[{$rwsp_cid}][statuses][{$rwsp_idx}]";
							?>
							<div class="rwsp-status-box">
								<input type="hidden" name="<?php echo esc_attr( $rwsp_prefix ); ?>[enabled]" value="1">
								<div class="rwsp-field">
									<div class="rwsp-field-top">
										<label><?php esc_html_e( 'Message Template', 'royal-post2social' ); ?></label>
										<div class="rwsp-btn-group">
											<button type="button" class="button button-small rwsp-preview-btn" data-pt="<?php echo esc_attr( $rwsp_cur_pt ); ?>" data-network="<?php echo esc_attr( (string) $rwsp_ch['network'] ); ?>">
												<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
												<?php esc_html_e( 'Live Preview', 'royal-post2social' ); ?>
											</button>
											<button type="button" class="button button-small button-link-delete rwsp-remove-status" <?php echo count( $rwsp_statuses ) > 1 ? '' : 'style="display:none;"'; ?>>
												<span class="dashicons dashicons-trash" aria-hidden="true"></span>
												<?php esc_html_e( 'Remove', 'royal-post2social' ); ?>
											</button>
										</div>
									</div>
									<textarea name="<?php echo esc_attr( $rwsp_prefix ); ?>[template]" rows="4" class="widefat rwsp-template-input"><?php echo esc_textarea( (string) $rwsp_st['template'] ); ?></textarea>
								</div>

								<div class="rwsp-grid-3">
									<div class="rwsp-field">
										<label><?php esc_html_e( 'Schedule Mode', 'royal-post2social' ); ?></label>
										<select name="<?php echo esc_attr( $rwsp_prefix ); ?>[schedule_mode]" class="widefat rwsp-schedule-mode-select">
											<option value="shareNow" <?php selected( $rwsp_st['schedule_mode'], 'shareNow' ); ?>><?php esc_html_e( 'Share Immediately', 'royal-post2social' ); ?></option>
											<option value="addToQueue" <?php selected( $rwsp_st['schedule_mode'], 'addToQueue' ); ?>><?php esc_html_e( 'Add to Queue', 'royal-post2social' ); ?></option>
											<option value="shareNext" <?php selected( $rwsp_st['schedule_mode'], 'shareNext' ); ?>><?php esc_html_e( 'Top of Queue', 'royal-post2social' ); ?></option>
											<option value="custom_delay" <?php selected( $rwsp_st['schedule_mode'], 'custom_delay' ); ?>><?php esc_html_e( 'Custom Delay', 'royal-post2social' ); ?></option>
											<option value="custom_field_date" <?php selected( $rwsp_st['schedule_mode'], 'custom_field_date' ); ?>><?php esc_html_e( 'Relative to Custom Field Date', 'royal-post2social' ); ?></option>
											<option value="draft" <?php selected( $rwsp_st['schedule_mode'], 'draft' ); ?>><?php esc_html_e( 'Save as Draft', 'royal-post2social' ); ?></option>
											<?php do_action( 'rwsp_rule_schedule_mode_options', $rwsp_st ); ?>
										</select>
									</div>

									<div class="rwsp-field">
										<label><?php esc_html_e( 'Delay / Offset', 'royal-post2social' ); ?></label>
										<div class="rwsp-inline-pair">
											<input type="number" min="1" name="<?php echo esc_attr( $rwsp_prefix ); ?>[delay_amount]" value="<?php echo esc_attr( (string) $rwsp_st['delay_amount'] ); ?>" style="width:76px;">
											<select name="<?php echo esc_attr( $rwsp_prefix ); ?>[delay_unit]">
												<option value="minutes" <?php selected( $rwsp_st['delay_unit'], 'minutes' ); ?>><?php esc_html_e( 'Minutes', 'royal-post2social' ); ?></option>
												<option value="hours" <?php selected( $rwsp_st['delay_unit'], 'hours' ); ?>><?php esc_html_e( 'Hours', 'royal-post2social' ); ?></option>
												<option value="days" <?php selected( $rwsp_st['delay_unit'], 'days' ); ?>><?php esc_html_e( 'Days', 'royal-post2social' ); ?></option>
											</select>
										</div>
									</div>

									<div class="rwsp-field">
										<label><?php esc_html_e( 'Media Mode', 'royal-post2social' ); ?></label>
										<select name="<?php echo esc_attr( $rwsp_prefix ); ?>[media_mode]" class="widefat">
											<option value="featured_or_first" <?php selected( $rwsp_st['media_mode'], 'featured_or_first' ); ?>><?php esc_html_e( 'Featured or First Content Image', 'royal-post2social' ); ?></option>
											<option value="featured_only" <?php selected( $rwsp_st['media_mode'], 'featured_only' ); ?>><?php esc_html_e( 'Featured Image Only', 'royal-post2social' ); ?></option>
											<option value="link_preview" <?php selected( $rwsp_st['media_mode'], 'link_preview' ); ?>><?php esc_html_e( 'Link Preview Card', 'royal-post2social' ); ?></option>
											<option value="none" <?php selected( $rwsp_st['media_mode'], 'none' ); ?>><?php esc_html_e( 'Text Only (No Media)', 'royal-post2social' ); ?></option>
											<?php do_action( 'rwsp_rule_media_mode_options', $rwsp_st ); ?>
										</select>
									</div>
								</div>

								<div class="rwsp-field rwsp-schedule-meta-wrap" <?php echo 'custom_field_date' === $rwsp_st['schedule_mode'] ? '' : 'style="display:none;"'; ?>>
									<label><?php esc_html_e( 'Custom Field Date Meta Key', 'royal-post2social' ); ?></label>
									<input type="text" name="<?php echo esc_attr( $rwsp_prefix ); ?>[schedule_meta_key]" value="<?php echo esc_attr( (string) $rwsp_st['schedule_meta_key'] ); ?>" class="widefat" placeholder="_event_start_date">
									<p class="description"><?php esc_html_e( 'Schedule relative to a date/time stored in this post meta key, minus the delay offset above.', 'royal-post2social' ); ?></p>
								</div>

								<?php
								/**
								 * Allow extensions to render additional status rule fields.
								 */
								do_action( 'rwsp_rule_status_extra_fields', $rwsp_prefix, $rwsp_st, $rwsp_ch, $rwsp_cur_pt );
								?>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="rwsp-rule-channel-footer">
						<button type="button" class="button button-small rwsp-add-status" data-channel-id="<?php echo esc_attr( (string) $rwsp_cid ); ?>" data-next-idx="<?php echo esc_attr( (string) count( $rwsp_statuses ) ); ?>">
							<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
							<?php esc_html_e( 'Add Status Message', 'royal-post2social' ); ?>
						</button>
					</div>

					<?php do_action( 'rwsp_rule_channel_footer', $rwsp_cid, $rwsp_ch, count( $rwsp_statuses ) ); ?>
				</div>
			<?php endforeach; ?>

			<div class="rwsp-sticky-save">
				<span class="rwsp-muted rwsp-small"><?php esc_html_e( 'Save your channel rules to apply changes to upcoming WordPress publications.', 'royal-post2social' ); ?></span>
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" aria-hidden="true"></span>
					<?php esc_html_e( 'Save Rules', 'royal-post2social' ); ?>
				</button>
			</div>
		</form>
	<?php endif; ?>
</div>
