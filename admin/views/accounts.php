<?php
/**
 * Accounts & Channels Management View (Tabbed Sections, Scheduling Hubs, Optional OAuth Extensions, and Direct Channels).
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

$rwsp_grouped      = RWSP_Provider_Registry::grouped();
$rwsp_accounts     = RWSP_Accounts::get_all();
$rwsp_hubs         = is_array( $rwsp_grouped['hub'] ?? null ) ? $rwsp_grouped['hub'] : array();
$rwsp_direct       = is_array( $rwsp_grouped['direct_token'] ?? null ) ? $rwsp_grouped['direct_token'] : array();
$rwsp_has_oauth    = (bool) has_action( 'rwsp_accounts_oauth_section' );
$rwsp_acc_count    = count( $rwsp_accounts );
$rwsp_hub_count    = count( $rwsp_hubs );
$rwsp_direct_count = count( $rwsp_direct );

$rwsp_hub_colors = (array) apply_filters(
	'rwsp_hub_provider_colors',
	array(
		'buffer' => '#1e293b',
		'zernio' => '#0284c7',
	)
);

$rwsp_direct_badges = (array) apply_filters(
	'rwsp_direct_provider_badges',
	array(
		'telegram' => array( 'color' => '#26A5E4', 'icon' => 'dashicons-format-chat', 'short' => 'TG' ),
		'bluesky'  => array( 'color' => '#0285FF', 'icon' => 'dashicons-cloud', 'short' => 'BS' ),
		'mastodon' => array( 'color' => '#6364FF', 'icon' => 'dashicons-share-alt', 'short' => 'MA' ),
		'discord'  => array( 'color' => '#5865F2', 'icon' => 'dashicons-groups', 'short' => 'DC' ),
		'slack'    => array( 'color' => '#4A154B', 'icon' => 'dashicons-format-status', 'short' => 'SL' ),
	)
);
?>
<div class="rwsp-accounts-tabs-root" data-rwsp-tabs="accounts-sections">
	<div class="rwsp-subnav" role="tablist" aria-label="<?php esc_attr_e( 'Account sections', 'royal-post2social' ); ?>">
		<button type="button" class="rwsp-subnav-btn is-active" role="tab" aria-selected="true" data-rwsp-tab-target="connected">
			<span class="dashicons dashicons-networking" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Connected Accounts', 'royal-post2social' ); ?></span>
			<span class="rwsp-count-pill"><?php echo esc_html( number_format_i18n( $rwsp_acc_count ) ); ?></span>
		</button>

		<?php if ( $rwsp_has_oauth ) : ?>
			<button type="button" class="rwsp-subnav-btn" role="tab" aria-selected="false" data-rwsp-tab-target="oauth">
				<span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
				<span><?php esc_html_e( '1-Click Cloud OAuth', 'royal-post2social' ); ?></span>
			</button>
		<?php endif; ?>

		<button type="button" class="rwsp-subnav-btn" role="tab" aria-selected="false" data-rwsp-tab-target="hubs">
			<span class="dashicons dashicons-cloud" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Scheduling Hubs', 'royal-post2social' ); ?></span>
			<span class="rwsp-count-pill"><?php echo esc_html( number_format_i18n( $rwsp_hub_count ) ); ?></span>
		</button>

		<button type="button" class="rwsp-subnav-btn" role="tab" aria-selected="false" data-rwsp-tab-target="direct">
			<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Direct Channels', 'royal-post2social' ); ?></span>
			<span class="rwsp-count-pill"><?php echo esc_html( number_format_i18n( $rwsp_direct_count ) ); ?></span>
		</button>
	</div>

	<div class="rwsp-tab-panel is-active" role="tabpanel" data-rwsp-tab-panel="connected">
		<div class="rwsp-card">
			<div class="rwsp-card-header">
				<div class="rwsp-card-title-group">
					<span class="rwsp-card-icon is-emerald" aria-hidden="true"><span class="dashicons dashicons-networking"></span></span>
					<div>
						<h2><?php esc_html_e( 'Connected Accounts & Synced Channels', 'royal-post2social' ); ?></h2>
						<span class="rwsp-card-subtitle"><?php esc_html_e( 'Manage connected hubs and direct social channels, sync profiles, or toggle channels individually.', 'royal-post2social' ); ?></span>
					</div>
				</div>
				<div class="rwsp-btn-group">
					<button type="button" class="button button-primary button-small" data-rwsp-switch-tab="hubs">
						<span class="dashicons dashicons-cloud" aria-hidden="true"></span>
						<?php esc_html_e( 'Add Scheduling Hub', 'royal-post2social' ); ?>
					</button>
					<button type="button" class="button button-small" data-rwsp-switch-tab="direct">
						<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
						<?php esc_html_e( 'Direct Connect', 'royal-post2social' ); ?>
					</button>
				</div>
			</div>

			<?php if ( empty( $rwsp_accounts ) ) : ?>
				<div class="rwsp-empty-state">
					<div class="rwsp-empty-icon" aria-hidden="true"><span class="dashicons dashicons-admin-links"></span></div>
					<h3><?php esc_html_e( 'No Accounts Connected Yet', 'royal-post2social' ); ?></h3>
					<p>
						<?php
						echo $rwsp_has_oauth
							? esc_html__( 'Choose a Scheduling Hub, Direct Channel, or 1-Click OAuth provider to connect your first social account.', 'royal-post2social' )
							: esc_html__( 'Choose a Scheduling Hub or Direct Channel to connect your first social account.', 'royal-post2social' );
						?>
					</p>
					<div class="rwsp-btn-group" style="justify-content:center;">
						<?php if ( $rwsp_has_oauth ) : ?>
							<button type="button" class="button button-primary" data-rwsp-switch-tab="oauth">
								<span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
								<?php esc_html_e( '1-Click Cloud OAuth', 'royal-post2social' ); ?>
							</button>
						<?php endif; ?>
						<button type="button" class="button <?php echo $rwsp_has_oauth ? '' : 'button-primary'; ?>" data-rwsp-switch-tab="hubs">
							<span class="dashicons dashicons-cloud" aria-hidden="true"></span>
							<?php esc_html_e( 'Connect a Scheduling Hub', 'royal-post2social' ); ?>
						</button>
						<button type="button" class="button" data-rwsp-switch-tab="direct">
							<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
							<?php esc_html_e( 'Direct Connect', 'royal-post2social' ); ?>
						</button>
					</div>
				</div>
			<?php else : ?>
				<div class="rwsp-account-list">
					<?php foreach ( $rwsp_accounts as $rwsp_acc ) : ?>
						<?php
						$rwsp_prov     = RWSP_Provider_Registry::get( (string) $rwsp_acc['provider'] );
						$rwsp_channels = RWSP_Accounts::get_channels_by_account( (int) $rwsp_acc['id'] );
						?>
						<div class="rwsp-account-box is-status-<?php echo esc_attr( sanitize_html_class( (string) $rwsp_acc['status'] ) ); ?>">
							<div class="rwsp-account-top">
								<div>
									<div class="rwsp-account-identity">
										<strong><?php echo esc_html( (string) $rwsp_acc['label'] ); ?></strong>
										<span class="rwsp-pill"><?php echo esc_html( $rwsp_prov ? $rwsp_prov->get_label() : (string) $rwsp_acc['provider'] ); ?></span>
										<span class="rwsp-pill"><?php echo esc_html( strtoupper( (string) $rwsp_acc['auth_type'] ) ); ?></span>
										<span class="rwsp-badge rwsp-badge-<?php echo esc_attr( (string) $rwsp_acc['status'] ); ?>">
											<?php echo esc_html( ucfirst( str_replace( '_', ' ', (string) $rwsp_acc['status'] ) ) ); ?>
										</span>
									</div>
									<?php if ( ! empty( $rwsp_acc['last_error'] ) ) : ?>
										<div class="rwsp-text-danger rwsp-small" style="margin-top:6px;"><?php echo esc_html( (string) $rwsp_acc['last_error'] ); ?></div>
									<?php endif; ?>
								</div>
								<div class="rwsp-btn-group">
									<button type="button" class="button button-small rwsp-sync-account" data-id="<?php echo esc_attr( (string) $rwsp_acc['id'] ); ?>">
										<span class="dashicons dashicons-update" aria-hidden="true"></span>
										<?php esc_html_e( 'Sync Channels', 'royal-post2social' ); ?>
									</button>
									<button type="button" class="button button-small rwsp-test-account" data-id="<?php echo esc_attr( (string) $rwsp_acc['id'] ); ?>">
										<span class="dashicons dashicons-yes" aria-hidden="true"></span>
										<?php esc_html_e( 'Test', 'royal-post2social' ); ?>
									</button>
									<button type="button" class="button button-small rwsp-toggle-account" data-id="<?php echo esc_attr( (string) $rwsp_acc['id'] ); ?>">
										<?php echo 'paused' === $rwsp_acc['status'] ? esc_html__( 'Resume', 'royal-post2social' ) : esc_html__( 'Pause', 'royal-post2social' ); ?>
									</button>
									<button type="button" class="button button-small rwsp-rename-account" data-id="<?php echo esc_attr( (string) $rwsp_acc['id'] ); ?>" data-label="<?php echo esc_attr( (string) $rwsp_acc['label'] ); ?>">
										<?php esc_html_e( 'Rename', 'royal-post2social' ); ?>
									</button>
									<?php do_action( 'rwsp_account_row_actions', $rwsp_acc ); ?>
									<button type="button" class="button button-small button-link-delete rwsp-delete-account" data-id="<?php echo esc_attr( (string) $rwsp_acc['id'] ); ?>">
										<?php esc_html_e( 'Delete', 'royal-post2social' ); ?>
									</button>
								</div>
							</div>

							<?php if ( ! empty( $rwsp_channels ) ) : ?>
								<div class="rwsp-channel-chips">
									<?php foreach ( $rwsp_channels as $rwsp_ch ) : ?>
										<?php $rwsp_color = RWSP_Provider_Registry::get_network_color( (string) $rwsp_ch['network'] ); ?>
										<div class="rwsp-ch-chip <?php echo $rwsp_ch['is_active'] ? 'is-on' : 'is-off'; ?>">
											<span class="rwsp-net-dot" style="background:<?php echo esc_attr( $rwsp_color ); ?>;"></span>
											<span><?php echo esc_html( (string) $rwsp_ch['name'] ); ?></span>
											<small class="rwsp-muted">(<?php echo esc_html( RWSP_Provider_Registry::get_network_label( (string) $rwsp_ch['network'] ) ); ?>)</small>
											<button type="button" class="button-link rwsp-toggle-channel" data-id="<?php echo esc_attr( (string) $rwsp_ch['id'] ); ?>">
												<?php echo $rwsp_ch['is_active'] ? esc_html__( 'Active', 'royal-post2social' ) : esc_html__( 'Off', 'royal-post2social' ); ?>
											</button>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $rwsp_has_oauth ) : ?>
		<div class="rwsp-tab-panel" role="tabpanel" data-rwsp-tab-panel="oauth" hidden>
			<?php
			/**
			 * Allow extensions to render OAuth provider connection cards here.
			 */
			do_action( 'rwsp_accounts_oauth_section' );
			?>
		</div>
	<?php endif; ?>

	<div class="rwsp-tab-panel" role="tabpanel" data-rwsp-tab-panel="hubs" hidden>
		<div class="rwsp-card" data-rwsp-tabs="hub-providers">
			<div class="rwsp-card-header">
				<div class="rwsp-card-title-group">
					<span class="rwsp-card-icon" aria-hidden="true"><span class="dashicons dashicons-cloud"></span></span>
					<div>
						<h2><?php esc_html_e( 'Connect a Scheduling Hub', 'royal-post2social' ); ?></h2>
						<span class="rwsp-card-subtitle"><?php esc_html_e( 'Select a scheduling hub tab below to connect and sync all of its social profiles.', 'royal-post2social' ); ?></span>
					</div>
				</div>
			</div>

			<?php if ( ! empty( $rwsp_hubs ) ) : ?>
				<div class="rwsp-provider-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Scheduling Hubs', 'royal-post2social' ); ?>">
					<?php
					$rwsp_hub_idx = 0;
					foreach ( $rwsp_hubs as $rwsp_slug => $rwsp_provider ) :
						$rwsp_is_first  = ( 0 === $rwsp_hub_idx );
						$rwsp_hub_color = $rwsp_hub_colors[ $rwsp_slug ] ?? '#2563eb';
						$rwsp_hub_idx++;
						?>
						<button
							type="button"
							class="rwsp-provider-tab <?php echo $rwsp_is_first ? 'is-active' : ''; ?>"
							role="tab"
							aria-selected="<?php echo $rwsp_is_first ? 'true' : 'false'; ?>"
							data-rwsp-tab-target="<?php echo esc_attr( 'hub-' . $rwsp_slug ); ?>"
						>
							<span class="rwsp-net-dot" style="background:<?php echo esc_attr( $rwsp_hub_color ); ?>;"></span>
							<span><?php echo esc_html( $rwsp_provider->get_label() ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>

				<?php
				$rwsp_hub_idx = 0;
				foreach ( $rwsp_hubs as $rwsp_slug => $rwsp_provider ) :
					$rwsp_is_first  = ( 0 === $rwsp_hub_idx );
					$rwsp_hub_color = $rwsp_hub_colors[ $rwsp_slug ] ?? '#2563eb';
					$rwsp_hub_idx++;
					?>
					<div
						class="rwsp-tab-panel rwsp-provider-panel <?php echo $rwsp_is_first ? 'is-active' : ''; ?>"
						role="tabpanel"
						data-rwsp-tab-panel="<?php echo esc_attr( 'hub-' . $rwsp_slug ); ?>"
						<?php echo $rwsp_is_first ? '' : 'hidden'; ?>
					>
						<div class="rwsp-provider-panel-head">
							<div class="rwsp-provider-panel-brand">
								<span class="rwsp-sm-platform-icon" style="background:<?php echo esc_attr( $rwsp_hub_color ); ?>;" aria-hidden="true">
									<span class="dashicons dashicons-cloud"></span>
								</span>
								<div>
									<h3><?php echo esc_html( $rwsp_provider->get_label() ); ?></h3>
									<p class="rwsp-muted rwsp-small"><?php echo esc_html( $rwsp_provider->get_description() ); ?></p>
								</div>
							</div>
							<div class="rwsp-btn-group">
								<span class="rwsp-pill"><?php esc_html_e( 'Hub API', 'royal-post2social' ); ?></span>
								<?php if ( '' !== $rwsp_provider->get_docs_url() ) : ?>
									<a href="<?php echo esc_url( $rwsp_provider->get_docs_url() ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">
										<span class="dashicons dashicons-external" aria-hidden="true"></span>
										<?php esc_html_e( 'Get API Key', 'royal-post2social' ); ?>
									</a>
								<?php endif; ?>
							</div>
						</div>

						<form class="rwsp-connect-form" data-provider="<?php echo esc_attr( $rwsp_slug ); ?>">
							<div class="rwsp-provider-form-grid">
								<div class="rwsp-field">
									<label><?php esc_html_e( 'Account Label (Optional)', 'royal-post2social' ); ?></label>
									<input type="text" name="label" class="widefat" placeholder="<?php echo esc_attr( $rwsp_provider->get_label() ); ?>">
								</div>
								<?php foreach ( $rwsp_provider->get_connection_fields() as $rwsp_field ) : ?>
									<div class="rwsp-field">
										<label><?php echo esc_html( (string) $rwsp_field['label'] ); ?></label>
										<input
											type="<?php echo esc_attr( (string) ( $rwsp_field['type'] ?? 'text' ) ); ?>"
											name="credentials[<?php echo esc_attr( (string) $rwsp_field['name'] ); ?>]"
											class="widefat"
											<?php echo ! empty( $rwsp_field['required'] ) ? 'required' : ''; ?>
											placeholder="<?php echo esc_attr( (string) ( $rwsp_field['placeholder'] ?? '' ) ); ?>"
										>
										<?php if ( ! empty( $rwsp_field['help'] ) ) : ?>
											<small class="rwsp-muted"><?php echo esc_html( (string) $rwsp_field['help'] ); ?></small>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
							<div class="rwsp-actions-row rwsp-provider-panel-foot">
								<button type="submit" class="button button-primary button-large">
									<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
									<?php esc_html_e( 'Connect & Sync', 'royal-post2social' ); ?>
								</button>
							</div>
						</form>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>

	<div class="rwsp-tab-panel" role="tabpanel" data-rwsp-tab-panel="direct" hidden>
		<div class="rwsp-card rwsp-sm-direct-card" data-rwsp-tabs="direct-providers">
			<div class="rwsp-card-header">
				<div class="rwsp-card-title-group">
					<span class="rwsp-card-icon is-purple" aria-hidden="true"><span class="dashicons dashicons-admin-links"></span></span>
					<div>
						<h2><?php esc_html_e( 'Direct Connect Social Channel', 'royal-post2social' ); ?></h2>
						<span class="rwsp-card-subtitle"><?php esc_html_e( 'Instant API connection using Bot Tokens, App Passwords, or Incoming Webhooks without third-party subscriptions.', 'royal-post2social' ); ?></span>
					</div>
				</div>
				<span class="rwsp-badge rwsp-badge-active"><?php esc_html_e( 'Direct API', 'royal-post2social' ); ?></span>
			</div>

			<?php if ( ! empty( $rwsp_direct ) ) : ?>
				<div class="rwsp-sm-split">
					<div class="rwsp-sm-left">
						<div class="rwsp-sm-pane-head">
							<span class="rwsp-sm-step-label"><?php esc_html_e( '1. Choose Direct Platform', 'royal-post2social' ); ?></span>
							<span class="rwsp-pill"><?php echo esc_html( number_format_i18n( $rwsp_direct_count ) ); ?></span>
						</div>

						<div class="rwsp-sm-platform-grid" role="tablist" aria-label="<?php esc_attr_e( 'Direct Channels', 'royal-post2social' ); ?>">
							<?php
							$rwsp_dir_idx = 0;
							foreach ( $rwsp_direct as $rwsp_slug => $rwsp_provider ) :
								$rwsp_is_first = ( 0 === $rwsp_dir_idx );
								$rwsp_dir_idx++;
								$rwsp_meta     = $rwsp_direct_badges[ $rwsp_slug ] ?? array(
									'color' => RWSP_Provider_Registry::get_network_color( 'remote_wordpress' === $rwsp_slug ? 'wordpress' : (string) $rwsp_slug ),
									'icon'  => 'dashicons-share',
									'short' => strtoupper( substr( (string) $rwsp_slug, 0, 2 ) ),
								);
								?>
								<button
									type="button"
									class="rwsp-sm-platform-card <?php echo $rwsp_is_first ? 'is-active' : ''; ?>"
									role="tab"
									aria-selected="<?php echo $rwsp_is_first ? 'true' : 'false'; ?>"
									data-rwsp-tab-target="<?php echo esc_attr( 'direct-' . $rwsp_slug ); ?>"
									style="--rwsp-plat-color:<?php echo esc_attr( (string) $rwsp_meta['color'] ); ?>;"
								>
									<span class="rwsp-sm-platform-icon" style="background:<?php echo esc_attr( (string) $rwsp_meta['color'] ); ?>;" aria-hidden="true">
										<span class="dashicons <?php echo esc_attr( (string) $rwsp_meta['icon'] ); ?>"></span>
									</span>
									<strong class="rwsp-sm-platform-name"><?php echo esc_html( $rwsp_provider->get_label() ); ?></strong>
									<span class="rwsp-sm-platform-tag"><?php esc_html_e( 'Direct API', 'royal-post2social' ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="rwsp-sm-right">
						<?php
						$rwsp_dir_idx = 0;
						foreach ( $rwsp_direct as $rwsp_slug => $rwsp_provider ) :
							$rwsp_is_first = ( 0 === $rwsp_dir_idx );
							$rwsp_dir_idx++;
							$rwsp_meta     = $rwsp_direct_badges[ $rwsp_slug ] ?? array(
								'color' => RWSP_Provider_Registry::get_network_color( 'remote_wordpress' === $rwsp_slug ? 'wordpress' : (string) $rwsp_slug ),
								'icon'  => 'dashicons-share',
								'short' => strtoupper( substr( (string) $rwsp_slug, 0, 2 ) ),
							);
							?>
							<div
								class="rwsp-tab-panel rwsp-sm-detail-panel <?php echo $rwsp_is_first ? 'is-active' : ''; ?>"
								role="tabpanel"
								data-rwsp-tab-panel="<?php echo esc_attr( 'direct-' . $rwsp_slug ); ?>"
								<?php echo $rwsp_is_first ? '' : 'hidden'; ?>
							>
								<div class="rwsp-sm-detail-head">
									<div class="rwsp-provider-panel-brand">
										<span class="rwsp-sm-platform-icon" style="background:<?php echo esc_attr( (string) $rwsp_meta['color'] ); ?>;" aria-hidden="true">
											<span class="dashicons <?php echo esc_attr( (string) $rwsp_meta['icon'] ); ?>"></span>
										</span>
										<div>
											<span class="rwsp-sm-step-eyebrow"><?php esc_html_e( '2. Enter Channel Credentials', 'royal-post2social' ); ?></span>
											<h3><?php echo esc_html( $rwsp_provider->get_label() ); ?></h3>
										</div>
									</div>
									<div class="rwsp-btn-group">
										<span class="rwsp-pill"><?php esc_html_e( 'Selected Platform', 'royal-post2social' ); ?></span>
										<?php if ( '' !== $rwsp_provider->get_docs_url() ) : ?>
											<a href="<?php echo esc_url( $rwsp_provider->get_docs_url() ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">
												<span class="dashicons dashicons-external" aria-hidden="true"></span>
												<?php esc_html_e( 'Docs', 'royal-post2social' ); ?>
											</a>
										<?php endif; ?>
									</div>
								</div>

								<p class="rwsp-sm-detail-desc"><?php echo esc_html( $rwsp_provider->get_description() ); ?></p>

								<form class="rwsp-connect-form" data-provider="<?php echo esc_attr( $rwsp_slug ); ?>">
									<div class="rwsp-field">
										<label><?php esc_html_e( 'Channel Label (Optional)', 'royal-post2social' ); ?></label>
										<input type="text" name="label" class="widefat" placeholder="<?php echo esc_attr( $rwsp_provider->get_label() ); ?>">
									</div>
									<?php foreach ( $rwsp_provider->get_connection_fields() as $rwsp_field ) : ?>
										<div class="rwsp-field">
											<label><?php echo esc_html( (string) $rwsp_field['label'] ); ?></label>
											<input
												type="<?php echo esc_attr( (string) ( $rwsp_field['type'] ?? 'text' ) ); ?>"
												name="credentials[<?php echo esc_attr( (string) $rwsp_field['name'] ); ?>]"
												class="widefat"
												<?php echo ! empty( $rwsp_field['required'] ) ? 'required' : ''; ?>
												placeholder="<?php echo esc_attr( (string) ( $rwsp_field['placeholder'] ?? '' ) ); ?>"
											>
											<?php if ( ! empty( $rwsp_field['help'] ) ) : ?>
												<small class="rwsp-muted"><?php echo esc_html( (string) $rwsp_field['help'] ); ?></small>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
									<div class="rwsp-actions-row rwsp-provider-panel-foot">
										<button type="submit" class="button button-primary button-large">
											<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
											<?php esc_html_e( 'Connect & Save Channel', 'royal-post2social' ); ?>
										</button>
									</div>
								</form>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
