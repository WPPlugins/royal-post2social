<?php
/**
 * Plugin Settings View.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

$rwsp_settings = RWSP_DB::get_settings();
?>
<form id="rwsp-settings-form" class="rwsp-form">
	<div class="rwsp-card">
		<div class="rwsp-card-header">
			<div class="rwsp-card-title-group">
				<span class="rwsp-card-icon" aria-hidden="true"><span class="dashicons dashicons-admin-generic"></span></span>
				<div>
					<h2><?php esc_html_e( 'General & Publishing Settings', 'royal-post2social' ); ?></h2>
					<span class="rwsp-card-subtitle"><?php esc_html_e( 'Control automatic publishing behavior, background processing, retry policies, and log retention.', 'royal-post2social' ); ?></span>
				</div>
			</div>
		</div>

		<div class="rwsp-grid-2" style="margin-bottom:16px;">
			<div class="rwsp-toggle-row">
				<div class="rwsp-toggle-text">
					<strong><?php esc_html_e( 'Enable Automatic WordPress Publishing', 'royal-post2social' ); ?></strong>
					<p class="description"><?php esc_html_e( 'Automatically trigger configured social rules when WordPress posts are published.', 'royal-post2social' ); ?></p>
				</div>
				<label class="rwsp-switch">
					<input type="checkbox" name="settings[enabled]" value="1" <?php checked( ! empty( $rwsp_settings['enabled'] ) ); ?>>
					<span class="rwsp-slider"></span>
				</label>
			</div>

			<div class="rwsp-toggle-row">
				<div class="rwsp-toggle-text">
					<strong><?php esc_html_e( 'Enable Test / Dry-Run Mode', 'royal-post2social' ); ?></strong>
					<p class="description"><?php esc_html_e( 'Logs complete payloads without calling external social APIs.', 'royal-post2social' ); ?></p>
				</div>
				<label class="rwsp-switch">
					<input type="checkbox" name="settings[test_mode]" value="1" <?php checked( ! empty( $rwsp_settings['test_mode'] ) ); ?>>
					<span class="rwsp-slider"></span>
				</label>
			</div>

			<div class="rwsp-toggle-row">
				<div class="rwsp-toggle-text">
					<strong><?php esc_html_e( 'Asynchronous Publishing via WP-Cron', 'royal-post2social' ); ?></strong>
					<p class="description"><?php esc_html_e( 'Offloads external API requests to a background WP-Cron event 10 seconds after publish.', 'royal-post2social' ); ?></p>
				</div>
				<label class="rwsp-switch">
					<input type="checkbox" name="settings[async_publish]" value="1" <?php checked( ! empty( $rwsp_settings['async_publish'] ) ); ?>>
					<span class="rwsp-slider"></span>
				</label>
			</div>
		</div>

		<div class="rwsp-grid-3">
			<div class="rwsp-field">
				<label for="rwsp_retry_limit"><?php esc_html_e( 'Automatic Retry Limit', 'royal-post2social' ); ?></label>
				<input type="number" id="rwsp_retry_limit" min="1" max="10" class="widefat" name="settings[max_retry_attempts]" value="<?php echo esc_attr( (string) $rwsp_settings['max_retry_attempts'] ); ?>">
			</div>

			<div class="rwsp-field">
				<label for="rwsp_log_days"><?php esc_html_e( 'Log Retention (Days)', 'royal-post2social' ); ?></label>
				<input type="number" id="rwsp_log_days" min="0" max="365" class="widefat" name="settings[log_retention_days]" value="<?php echo esc_attr( (string) $rwsp_settings['log_retention_days'] ); ?>">
				<p class="description"><?php esc_html_e( 'Automatically prune logs older than this number of days (0 = keep logs indefinitely).', 'royal-post2social' ); ?></p>
			</div>

			<div class="rwsp-field">
				<label for="rwsp_update_cd"><?php esc_html_e( 'Post Update Cooldown (Minutes)', 'royal-post2social' ); ?></label>
				<input type="number" id="rwsp_update_cd" min="0" class="widefat" name="settings[update_cooldown_minutes]" value="<?php echo esc_attr( (string) $rwsp_settings['update_cooldown_minutes'] ); ?>">
			</div>
		</div>
	</div>

	<div class="rwsp-card">
		<div class="rwsp-card-header">
			<div class="rwsp-card-title-group">
				<span class="rwsp-card-icon is-emerald" aria-hidden="true"><span class="dashicons dashicons-store"></span></span>
				<div>
					<h2><?php esc_html_e( 'Google Business Profile Text Sanitizer', 'royal-post2social' ); ?></h2>
					<span class="rwsp-card-subtitle"><?php esc_html_e( 'Automatically keep Google Business posts compliant with policy rules and length limits.', 'royal-post2social' ); ?></span>
				</div>
			</div>
		</div>

		<div class="rwsp-grid-3">
			<div class="rwsp-toggle-row">
				<div class="rwsp-toggle-text">
					<strong><?php esc_html_e( 'Strip phone numbers (prevents GBP policy rejections)', 'royal-post2social' ); ?></strong>
				</div>
				<label class="rwsp-switch">
					<input type="checkbox" name="settings[gbp_strip_phones]" value="1" <?php checked( ! empty( $rwsp_settings['gbp_strip_phones'] ) ); ?>>
					<span class="rwsp-slider"></span>
				</label>
			</div>
			<div class="rwsp-toggle-row">
				<div class="rwsp-toggle-text">
					<strong><?php esc_html_e( 'Strip #hashtags from GBP updates', 'royal-post2social' ); ?></strong>
				</div>
				<label class="rwsp-switch">
					<input type="checkbox" name="settings[gbp_strip_hashtags]" value="1" <?php checked( ! empty( $rwsp_settings['gbp_strip_hashtags'] ) ); ?>>
					<span class="rwsp-slider"></span>
				</label>
			</div>
			<div class="rwsp-field">
				<label for="rwsp_gbp_max"><?php esc_html_e( 'Max Characters (200-1500)', 'royal-post2social' ); ?></label>
				<input type="number" id="rwsp_gbp_max" min="200" max="1500" class="widefat" name="settings[gbp_max_chars]" value="<?php echo esc_attr( (string) $rwsp_settings['gbp_max_chars'] ); ?>">
			</div>
		</div>
	</div>

	<?php
	/**
	 * Allow extensions to render additional settings sections here.
	 */
	do_action( 'rwsp_settings_extra_sections', $rwsp_settings );
	?>

	<div class="rwsp-card rwsp-card-danger">
		<div class="rwsp-card-header">
			<div class="rwsp-card-title-group">
				<span class="rwsp-card-icon is-danger" aria-hidden="true"><span class="dashicons dashicons-trash"></span></span>
				<div>
					<h2><?php esc_html_e( 'Data & Uninstall', 'royal-post2social' ); ?></h2>
					<span class="rwsp-card-subtitle"><?php esc_html_e( 'Choose whether plugin tables and saved accounts should be removed upon uninstallation.', 'royal-post2social' ); ?></span>
				</div>
			</div>
		</div>
		<div class="rwsp-toggle-row">
			<div class="rwsp-toggle-text">
				<strong><?php esc_html_e( 'Delete all plugin tables, accounts, and settings upon plugin uninstallation', 'royal-post2social' ); ?></strong>
			</div>
			<label class="rwsp-switch">
				<input type="checkbox" name="settings[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $rwsp_settings['delete_data_on_uninstall'] ) ); ?>>
				<span class="rwsp-slider"></span>
			</label>
		</div>
	</div>

	<div class="rwsp-sticky-save">
		<span class="rwsp-muted rwsp-small"><?php esc_html_e( 'Changes take effect immediately after saving.', 'royal-post2social' ); ?></span>
		<button type="submit" class="button button-primary button-large">
			<span class="dashicons dashicons-saved" aria-hidden="true"></span>
			<?php esc_html_e( 'Save Settings', 'royal-post2social' ); ?>
		</button>
	</div>
</form>
