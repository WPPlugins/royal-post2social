<?php
/**
 * Admin UI Controller, Navigation, Asset Enqueuing (with full JS i18n), and AJAX Handlers.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Admin {

	/**
	 * Register menus, assets, and AJAX endpoints.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'highlight_submenu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		$ajax_map = array(
			'rwsp_load_tab'           => 'ajax_load_tab',
			'rwsp_connect_account'    => 'ajax_connect_account',
			'rwsp_test_account'       => 'ajax_test_account',
			'rwsp_sync_account'       => 'ajax_sync_account',
			'rwsp_toggle_account'     => 'ajax_toggle_account',
			'rwsp_rename_account'     => 'ajax_rename_account',
			'rwsp_delete_account'     => 'ajax_delete_account',
			'rwsp_toggle_channel'     => 'ajax_toggle_channel',
			'rwsp_save_rules'         => 'ajax_save_rules',
			'rwsp_preview_status'     => 'ajax_preview_status',
			'rwsp_test_send_latest'   => 'ajax_test_send_latest',
			'rwsp_create_manual_post' => 'ajax_create_manual_post',
			'rwsp_retry_target'       => 'ajax_retry_target',
			'rwsp_delete_social_post' => 'ajax_delete_social_post',
			'rwsp_clear_logs'         => 'ajax_clear_logs',
			'rwsp_save_settings'      => 'ajax_save_settings',
		);

		foreach ( $ajax_map as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Return all registered admin tabs.
	 *
	 * @return array<string, array{label:string, callback:callable, icon?:string}>
	 */
	public static function get_tabs(): array {
		$tabs = array(
			'dashboard' => array(
				'label'    => __( 'Dashboard', 'royal-post2social' ),
				'icon'     => 'dashicons-dashboard',
				'callback' => array( __CLASS__, 'render_view_dashboard' ),
			),
			'composer'  => array(
				'label'    => __( 'Composer', 'royal-post2social' ),
				'icon'     => 'dashicons-edit-page',
				'callback' => array( __CLASS__, 'render_view_composer' ),
			),
			'posts'     => array(
				'label'    => __( 'Posts & Calendar', 'royal-post2social' ),
				'icon'     => 'dashicons-calendar-alt',
				'callback' => array( __CLASS__, 'render_view_posts_calendar' ),
			),
			'accounts'  => array(
				'label'    => __( 'Accounts & Channels', 'royal-post2social' ),
				'icon'     => 'dashicons-networking',
				'callback' => array( __CLASS__, 'render_view_accounts' ),
			),
			'rules'     => array(
				'label'    => __( 'Auto-Publish Rules', 'royal-post2social' ),
				'icon'     => 'dashicons-randomize',
				'callback' => array( __CLASS__, 'render_view_rules' ),
			),
			'logs'      => array(
				'label'    => __( 'Logs', 'royal-post2social' ),
				'icon'     => 'dashicons-list-view',
				'callback' => array( __CLASS__, 'render_view_logs' ),
			),
			'settings'  => array(
				'label'    => __( 'Settings', 'royal-post2social' ),
				'icon'     => 'dashicons-admin-generic',
				'callback' => array( __CLASS__, 'render_view_settings' ),
			),
		);

		/**
		 * Allow extensions to register additional admin tabs.
		 *
		 * @param array<string, array{label:string, callback:callable, icon?:string}> $tabs Registered tabs.
		 */
		return (array) apply_filters( 'rwsp_admin_tabs', $tabs );
	}

	/**
	 * Resolve visual header metadata (icon, title, subtitle, animated gradient theme) for a tab.
	 *
	 * @param string               $slug Tab slug.
	 * @param array<string, mixed> $cfg  Tab configuration.
	 * @return array{nav_icon:string, header_icon:string, title:string, subtitle:string, theme:string}
	 */
	public static function get_tab_visual_meta( string $slug, array $cfg ): array {
		$defaults = array(
			'dashboard' => array(
				'nav_icon'    => 'dashicons-dashboard',
				'header_icon' => 'dashicons-share-alt',
				'title'       => __( 'Social Publishing Dashboard', 'royal-post2social' ),
				'subtitle'    => __( 'Real-time overview of connected accounts, scheduled queues, and publishing performance.', 'royal-post2social' ),
				'theme'       => 'royal',
			),
			'composer'  => array(
				'nav_icon'    => 'dashicons-edit-page',
				'header_icon' => 'dashicons-edit-page',
				'title'       => __( 'Manual Social Post Composer', 'royal-post2social' ),
				'subtitle'    => __( 'Craft, attach media, and publish or schedule standalone updates across all connected social channels.', 'royal-post2social' ),
				'theme'       => 'purple',
			),
			'posts'     => array(
				'nav_icon'    => 'dashicons-calendar-alt',
				'header_icon' => 'dashicons-calendar-alt',
				'title'       => __( 'Posts & Visual Calendar', 'royal-post2social' ),
				'subtitle'    => __( 'Track scheduled queues, inspect per-channel delivery outcomes, and browse your monthly content calendar.', 'royal-post2social' ),
				'theme'       => 'emerald',
			),
			'accounts'  => array(
				'nav_icon'    => 'dashicons-networking',
				'header_icon' => 'dashicons-networking',
				'title'       => __( 'Accounts & Channels', 'royal-post2social' ),
				'subtitle'    => __( 'Connect scheduling hubs and direct social channels, sync profiles, and verify connection health.', 'royal-post2social' ),
				'theme'       => 'ocean',
			),
			'rules'     => array(
				'nav_icon'    => 'dashicons-randomize',
				'header_icon' => 'dashicons-randomize',
				'title'       => __( 'Auto-Publish Rules', 'royal-post2social' ),
				'subtitle'    => __( 'Automate WordPress sharing with dynamic tag templates, custom delays, and per-channel media rules.', 'royal-post2social' ),
				'theme'       => 'violet',
			),
			'logs'      => array(
				'nav_icon'    => 'dashicons-list-view',
				'header_icon' => 'dashicons-list-view',
				'title'       => __( 'Activity & Publishing Logs', 'royal-post2social' ),
				'subtitle'    => __( 'Audit every delivery attempt, inspect API payloads and responses, and troubleshoot issues quickly.', 'royal-post2social' ),
				'theme'       => 'dark',
			),
			'settings'  => array(
				'nav_icon'    => 'dashicons-admin-generic',
				'header_icon' => 'dashicons-admin-generic',
				'title'       => __( 'Plugin Settings', 'royal-post2social' ),
				'subtitle'    => __( 'Configure publishing workflow, WP-Cron execution, text sanitizers, retention, and cleanup options.', 'royal-post2social' ),
				'theme'       => 'dark',
			),
		);

		$fallback_icon = ! empty( $cfg['icon'] ) ? (string) $cfg['icon'] : 'dashicons-admin-plugins';
		$meta          = $defaults[ $slug ] ?? array(
			'nav_icon'    => $fallback_icon,
			'header_icon' => $fallback_icon,
			'title'       => (string) ( $cfg['label'] ?? __( 'Royal Post2Social', 'royal-post2social' ) ),
			'subtitle'    => __( 'Unified WordPress social publishing and scheduling platform.', 'royal-post2social' ),
			'theme'       => 'royal',
		);

		if ( ! empty( $cfg['icon'] ) ) {
			$meta['nav_icon'] = (string) $cfg['icon'];
		}

		/**
		 * Allow extensions to customize the animated page header metadata for any tab.
		 *
		 * @param array<string, string> $meta Resolved header metadata.
		 * @param string                $slug Active tab slug.
		 * @param array<string, mixed>  $cfg  Tab configuration.
		 */
		return (array) apply_filters( 'rwsp_tab_header_meta', $meta, $slug, $cfg );
	}

	/**
	 * Register top-level WordPress admin menu and submenus.
	 */
	public static function register_menus(): void {
		if ( ! RWSP_DB::current_user_can_access( 'settings' ) ) {
			return;
		}

		$cap = current_user_can( 'manage_options' ) ? 'manage_options' : 'read';

		add_menu_page(
			__( 'Royal Post2Social', 'royal-post2social' ),
			__( 'Royal Post2Social', 'royal-post2social' ),
			$cap,
			'royal-post2social',
			array( __CLASS__, 'render_page' ),
			'dashicons-share-alt',
			81
		);

		$tabs = self::get_tabs();
		foreach ( $tabs as $slug => $cfg ) {
			$menu_slug = ( 'dashboard' === $slug ) ? 'royal-post2social' : 'royal-post2social&tab=' . $slug;
			add_submenu_page(
				'royal-post2social',
				(string) $cfg['label'],
				(string) $cfg['label'],
				$cap,
				$menu_slug,
				array( __CLASS__, 'render_page' )
			);
		}
	}

	/**
	 * Keep WordPress sidebar submenu highlight aligned with active tab.
	 */
	public static function highlight_submenu( ?string $submenu_file ): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'royal-post2social' !== $page ) {
			return $submenu_file;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		$tabs = self::get_tabs();
		if ( 'dashboard' === $tab || ! isset( $tabs[ $tab ] ) ) {
			return 'royal-post2social';
		}
		return 'royal-post2social&tab=' . $tab;
	}

	/**
	 * Enqueue styles, scripts, bundled SweetAlert2, WP Media, and localized multilingual JS strings.
	 */
	public static function enqueue_assets( string $hook_suffix ): void {
		$is_plugin_page = ( false !== strpos( $hook_suffix, 'royal-post2social' ) );
		$is_editor_page = in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'edit.php' ), true );

		if ( ! $is_plugin_page && ! $is_editor_page ) {
			return;
		}

		wp_enqueue_style(
			'rwsp-sweetalert2',
			RWSP_URL . 'assets/vendor/sweetalert2/sweetalert2.min.css',
			array(),
			'11.26.25'
		);
		wp_enqueue_script(
			'rwsp-sweetalert2',
			RWSP_URL . 'assets/vendor/sweetalert2/sweetalert2.min.js',
			array(),
			'11.26.25',
			true
		);

		wp_enqueue_style(
			'rwsp-admin',
			RWSP_URL . 'assets/css/admin.css',
			array( 'rwsp-sweetalert2' ),
			RWSP_VERSION
		);

		if ( $is_plugin_page ) {
			wp_enqueue_media();
		}

		wp_enqueue_script(
			'rwsp-admin',
			RWSP_URL . 'assets/js/admin.js',
			array( 'jquery', 'rwsp-sweetalert2' ),
			RWSP_VERSION,
			true
		);

		$tag_chips_flat = array();
		foreach ( RWSP_Tags::get_tag_chips() as $group_chips ) {
			foreach ( $group_chips as $chip ) {
				$tag_chips_flat[] = $chip;
			}
		}

		wp_localize_script(
			'rwsp-admin',
			'rwspAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'restUrl'   => esc_url_raw( rest_url( RWSP_Rest::NAMESPACE ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'nonce'     => wp_create_nonce( 'rwsp_admin_nonce' ),
				'isRtl'     => is_rtl(),
				'tagChips'  => $tag_chips_flat,
				'i18n'      => array(
					'working'        => __( 'Working...', 'royal-post2social' ),
					'success'        => __( 'Success', 'royal-post2social' ),
					'error'          => __( 'Error', 'royal-post2social' ),
					'confirm'        => __( 'Are you sure?', 'royal-post2social' ),
					'yesDelete'      => __( 'Yes, delete', 'royal-post2social' ),
					'cancel'         => __( 'Cancel', 'royal-post2social' ),
					'renamePrompt'   => __( 'Enter new account label', 'royal-post2social' ),
					'save'           => __( 'Save', 'royal-post2social' ),
					'selectMedia'    => __( 'Select Media for Social Post', 'royal-post2social' ),
					'useMedia'       => __( 'Use Selected Media', 'royal-post2social' ),
					'noEvents'       => __( 'No posts scheduled for this date.', 'royal-post2social' ),
					'payloadDetails' => __( 'Payload & Response Details', 'royal-post2social' ),
					'confirmClear'   => __( 'Clear all activity logs? This cannot be undone.', 'royal-post2social' ),
					'requestFailed'  => __( 'Network or server error occurred. Please try again.', 'royal-post2social' ),
					'chars'          => __( 'chars', 'royal-post2social' ),
					'today'          => __( 'Today', 'royal-post2social' ),
					'selected'       => __( 'selected', 'royal-post2social' ),
					'remove'         => __( 'Remove', 'royal-post2social' ),
					'months'         => array(
						__( 'January', 'royal-post2social' ),
						__( 'February', 'royal-post2social' ),
						__( 'March', 'royal-post2social' ),
						__( 'April', 'royal-post2social' ),
						__( 'May', 'royal-post2social' ),
						__( 'June', 'royal-post2social' ),
						__( 'July', 'royal-post2social' ),
						__( 'August', 'royal-post2social' ),
						__( 'September', 'royal-post2social' ),
						__( 'October', 'royal-post2social' ),
						__( 'November', 'royal-post2social' ),
						__( 'December', 'royal-post2social' ),
					),
					'weekdays'       => array(
						__( 'Sun', 'royal-post2social' ),
						__( 'Mon', 'royal-post2social' ),
						__( 'Tue', 'royal-post2social' ),
						__( 'Wed', 'royal-post2social' ),
						__( 'Thu', 'royal-post2social' ),
						__( 'Fri', 'royal-post2social' ),
						__( 'Sat', 'royal-post2social' ),
					),
				),
			)
		);
	}

	/**
	 * Render top-level admin shell and active tab view.
	 */
	public static function render_page(): void {
		if ( ! RWSP_DB::current_user_can_access( 'settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'royal-post2social' ) );
		}

		$tabs = self::get_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		if ( ! isset( $tabs[ $active_tab ] ) ) {
			$active_tab = 'dashboard';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = isset( $_GET['rwsp_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['rwsp_notice'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error  = isset( $_GET['rwsp_error'] ) ? sanitize_text_field( wp_unslash( $_GET['rwsp_error'] ) ) : '';
		$settings    = RWSP_DB::get_settings();
		$header_meta = self::get_tab_visual_meta( $active_tab, $tabs[ $active_tab ] );
		$theme_slug  = sanitize_html_class( (string) ( $header_meta['theme'] ?? 'royal' ) );
		?>
		<div class="wrap rwsp-wrap" data-active-tab="<?php echo esc_attr( $active_tab ); ?>">
			<div id="rwsp-page-header" class="rwsp-header rwsp-page-header rwsp-theme-<?php echo esc_attr( $theme_slug ); ?>" data-theme="<?php echo esc_attr( $theme_slug ); ?>">
				<span class="rwsp-header-orb rwsp-header-orb-1" aria-hidden="true"></span>
				<span class="rwsp-header-orb rwsp-header-orb-2" aria-hidden="true"></span>
				<span class="rwsp-header-grid" aria-hidden="true"></span>

				<div class="rwsp-header-topbar">
					<div class="rwsp-header-brand-row">
						<span class="rwsp-brand-chip">
							<span class="dashicons dashicons-share-alt" aria-hidden="true"></span>
							<?php esc_html_e( 'Royal Post2Social', 'royal-post2social' ); ?>
						</span>
						<span class="rwsp-version-pill">v<?php echo esc_html( RWSP_VERSION ); ?></span>
						<?php if ( ! empty( $settings['test_mode'] ) ) : ?>
							<span class="rwsp-pill rwsp-pill-warn"><?php esc_html_e( 'Test Mode Active', 'royal-post2social' ); ?></span>
						<?php endif; ?>
						<?php do_action( 'rwsp_header_badges' ); ?>
					</div>

					<div class="rwsp-header-actions">
						<?php if ( 'composer' !== $active_tab ) : ?>
							<a id="rwsp-hero-cta" href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=composer' ) ); ?>" class="rwsp-hero-cta">
								<span class="dashicons dashicons-plus-alt2 rwsp-hero-cta-icon" aria-hidden="true"></span>
								<span class="rwsp-hero-cta-label"><?php esc_html_e( 'New Social Post', 'royal-post2social' ); ?></span>
							</a>
						<?php else : ?>
							<a id="rwsp-hero-cta" href="<?php echo esc_url( admin_url( 'admin.php?page=royal-post2social&tab=posts&view=calendar' ) ); ?>" class="rwsp-hero-cta">
								<span class="dashicons dashicons-calendar-alt rwsp-hero-cta-icon" aria-hidden="true"></span>
								<span class="rwsp-hero-cta-label"><?php esc_html_e( 'Visual Calendar', 'royal-post2social' ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				</div>

				<div class="rwsp-header-content">
					<h1 class="rwsp-page-title">
						<span class="rwsp-process-icon" aria-hidden="true">
							<span id="rwsp-header-icon" class="dashicons <?php echo esc_attr( (string) $header_meta['header_icon'] ); ?>"></span>
						</span>
						<span id="rwsp-header-title"><?php echo esc_html( (string) $header_meta['title'] ); ?></span>
					</h1>
					<p id="rwsp-header-subtitle" class="rwsp-page-subtitle"><?php echo esc_html( (string) $header_meta['subtitle'] ); ?></p>
				</div>
			</div>

			<?php if ( '' !== $notice ) : ?>
				<div class="notice notice-success is-dismissible rwsp-notice"><p><?php echo esc_html( $notice ); ?></p></div>
			<?php endif; ?>
			<?php if ( '' !== $error ) : ?>
				<div class="notice notice-error is-dismissible rwsp-notice"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<nav class="rwsp-nav" aria-label="<?php esc_attr_e( 'Plugin sections', 'royal-post2social' ); ?>">
				<?php foreach ( $tabs as $slug => $cfg ) : ?>
					<?php
					$url      = ( 'dashboard' === $slug )
						? admin_url( 'admin.php?page=royal-post2social' )
						: admin_url( 'admin.php?page=royal-post2social&tab=' . $slug );
					$tab_meta = self::get_tab_visual_meta( $slug, $cfg );
					?>
					<a href="<?php echo esc_url( $url ); ?>" data-tab="<?php echo esc_attr( $slug ); ?>" class="rwsp-nav-item <?php echo $active_tab === $slug ? 'is-active' : ''; ?>">
						<span class="dashicons <?php echo esc_attr( (string) $tab_meta['nav_icon'] ); ?>" aria-hidden="true"></span>
						<span><?php echo esc_html( (string) $cfg['label'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="rwsp-body-shell">
				<div class="rwsp-tab-progress" id="rwsp-tab-progress" aria-hidden="true"></div>
				<div id="rwsp-tab-body" class="rwsp-body" aria-live="polite">
					<?php call_user_func( $tabs[ $active_tab ]['callback'] ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	public static function render_view_dashboard(): void {
		include RWSP_DIR . 'admin/views/dashboard.php';
	}

	public static function render_view_composer(): void {
		include RWSP_DIR . 'admin/views/composer.php';
	}

	public static function render_view_posts_calendar(): void {
		include RWSP_DIR . 'admin/views/posts-calendar.php';
	}

	public static function render_view_accounts(): void {
		include RWSP_DIR . 'admin/views/accounts.php';
	}

	public static function render_view_rules(): void {
		include RWSP_DIR . 'admin/views/rules.php';
	}

	public static function render_view_logs(): void {
		include RWSP_DIR . 'admin/views/logs.php';
	}

	public static function render_view_settings(): void {
		include RWSP_DIR . 'admin/views/settings.php';
	}

	/**
	 * Verify AJAX nonce and permission.
	 */
	private static function guard_ajax(): void {
		check_ajax_referer( 'rwsp_admin_nonce', 'nonce' );
		if ( ! RWSP_DB::current_user_can_access( 'settings' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'royal-post2social' ) ), 403 );
		}
	}

	/**
	 * AJAX: Render an admin tab view on click without full page reload.
	 */
	public static function ajax_load_tab(): void {
		self::guard_ajax();

		$tabs = self::get_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_REQUEST['tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['tab'] ) ) : 'dashboard';
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'dashboard';
		}

		ob_start();
		call_user_func( $tabs[ $tab ]['callback'] );
		$html = (string) ob_get_clean();

		$meta      = self::get_tab_visual_meta( $tab, $tabs[ $tab ] );
		$is_comp   = ( 'composer' === $tab );
		$cta_href  = $is_comp
			? admin_url( 'admin.php?page=royal-post2social&tab=posts&view=calendar' )
			: admin_url( 'admin.php?page=royal-post2social&tab=composer' );
		$cta_icon  = $is_comp ? 'dashicons-calendar-alt' : 'dashicons-plus-alt2';
		$cta_label = $is_comp
			? __( 'Visual Calendar', 'royal-post2social' )
			: __( 'New Social Post', 'royal-post2social' );

		wp_send_json_success(
			array(
				'tab'         => $tab,
				'theme'       => sanitize_html_class( (string) ( $meta['theme'] ?? 'royal' ) ),
				'header_icon' => sanitize_html_class( (string) ( $meta['header_icon'] ?? 'dashicons-share-alt' ) ),
				'title'       => (string) $meta['title'],
				'subtitle'    => (string) $meta['subtitle'],
				'cta_href'    => $cta_href,
				'cta_icon'    => $cta_icon,
				'cta_label'   => $cta_label,
				'submenu'     => ( 'dashboard' === $tab ) ? 'royal-post2social' : 'royal-post2social&tab=' . $tab,
				'html'        => $html,
			)
		);
	}

	public static function ajax_connect_account(): void {
		self::guard_ajax();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$provider_slug = sanitize_key( wp_unslash( $_POST['provider'] ?? '' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$label         = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$account_id    = absint( $_POST['account_id'] ?? 0 );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_creds = isset( $_POST['credentials'] ) && is_array( $_POST['credentials'] ) ? map_deep( wp_unslash( $_POST['credentials'] ), 'sanitize_text_field' ) : array();

		$credentials = array();
		foreach ( $raw_creds as $k => $v ) {
			$key = sanitize_key( (string) $k );
			if ( false !== strpos( $key, 'url' ) ) {
				$credentials[ $key ] = esc_url_raw( trim( (string) $v ) );
			} else {
				$credentials[ $key ] = sanitize_text_field( trim( (string) $v ) );
			}
		}

		$res = RWSP_Accounts::connect_via_provider( $provider_slug, $credentials, $label, $account_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: account label, 2: synced channel count */
					__( 'Connected "%1$s" and synced %2$d channel(s).', 'royal-post2social' ),
					$res['label'],
					$res['channels_count']
				),
				'data'    => $res,
			)
		);
	}

	public static function ajax_test_account(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$account_id = absint( $_POST['account_id'] ?? 0 );
		$account    = RWSP_Accounts::get( $account_id );
		if ( ! $account ) {
			wp_send_json_error( array( 'message' => __( 'Account not found.', 'royal-post2social' ) ) );
		}
		$provider = RWSP_Provider_Registry::get( (string) $account['provider'] );
		if ( ! $provider ) {
			wp_send_json_error( array( 'message' => __( 'Provider is not registered.', 'royal-post2social' ) ) );
		}
		$res = $provider->test_connection( $account );
		if ( is_wp_error( $res ) ) {
			RWSP_Accounts::update_fields( $account_id, array( 'last_error' => $res->get_error_message() ) );
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		RWSP_Accounts::update_fields( $account_id, array( 'status' => 'active', 'last_error' => '' ) );
		wp_send_json_success( array( 'message' => (string) ( $res['message'] ?? __( 'Connection verified.', 'royal-post2social' ) ) ) );
	}

	public static function ajax_sync_account(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$account_id = absint( $_POST['account_id'] ?? 0 );
		$res        = RWSP_Accounts::sync_account_channels( $account_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: synced channel count */
					__( 'Synced %d channel(s) successfully.', 'royal-post2social' ),
					count( $res )
				),
			)
		);
	}

	public static function ajax_toggle_account(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$account_id = absint( $_POST['account_id'] ?? 0 );
		$account    = RWSP_Accounts::get( $account_id );
		if ( ! $account ) {
			wp_send_json_error( array( 'message' => __( 'Account not found.', 'royal-post2social' ) ) );
		}
		$next = ( 'paused' === $account['status'] ) ? 'active' : 'paused';
		RWSP_Accounts::update_fields( $account_id, array( 'status' => $next ) );
		wp_send_json_success(
			array(
				'status'  => $next,
				'message' => 'active' === $next
					? __( 'Account resumed.', 'royal-post2social' )
					: __( 'Account paused.', 'royal-post2social' ),
			)
		);
	}

	public static function ajax_rename_account(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$account_id = absint( $_POST['account_id'] ?? 0 );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$label      = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
		if ( '' === $label ) {
			wp_send_json_error( array( 'message' => __( 'Account label cannot be empty.', 'royal-post2social' ) ) );
		}
		RWSP_Accounts::update_fields( $account_id, array( 'label' => $label ) );
		wp_send_json_success( array( 'message' => __( 'Account renamed.', 'royal-post2social' ) ) );
	}

	public static function ajax_delete_account(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$account_id = absint( $_POST['account_id'] ?? 0 );
		if ( ! RWSP_Accounts::delete_account( $account_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not delete account.', 'royal-post2social' ) ) );
		}
		wp_send_json_success( array( 'message' => __( 'Account and its channels deleted.', 'royal-post2social' ) ) );
	}

	public static function ajax_toggle_channel(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$channel_id = absint( $_POST['channel_id'] ?? 0 );
		$state      = RWSP_Accounts::toggle_channel( $channel_id );
		if ( null === $state ) {
			wp_send_json_error( array( 'message' => __( 'Channel not found.', 'royal-post2social' ) ) );
		}
		wp_send_json_success(
			array(
				'is_active' => $state,
				'message'   => $state
					? __( 'Channel enabled.', 'royal-post2social' )
					: __( 'Channel disabled.', 'royal-post2social' ),
			)
		);
	}

	public static function ajax_save_rules(): void {
		self::guard_ajax();

		$supported_types   = RWSP_DB::get_supported_post_types();
		$supported_actions = RWSP_DB::get_supported_actions();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_type = sanitize_key( wp_unslash( $_POST['post_type'] ?? 'post' ) );
		if ( ! isset( $supported_types[ $post_type ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unsupported post type.', 'royal-post2social' ) ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$action    = sanitize_key( wp_unslash( $_POST['rule_action'] ?? 'publish' ) );
		if ( ! isset( $supported_actions[ $action ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unsupported trigger action.', 'royal-post2social' ) ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$pt_enabled = ! empty( $_POST['pt_enabled'] ) ? 1 : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$act_enabled = ! empty( $_POST['act_enabled'] ) ? 1 : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_channels = isset( $_POST['channels'] ) && is_array( $_POST['channels'] ) ? map_deep( wp_unslash( $_POST['channels'] ), 'sanitize_textarea_field' ) : array();

		$rules    = RWSP_DB::get_rules();
		$clean_ch = array();

		foreach ( $raw_channels as $cid => $ch_cfg ) {
			$cid = absint( $cid );
			if ( $cid <= 0 || ! is_array( $ch_cfg ) ) {
				continue;
			}
			$statuses = array();
			$raw_st   = isset( $ch_cfg['statuses'] ) && is_array( $ch_cfg['statuses'] ) ? array_values( $ch_cfg['statuses'] ) : array();

			foreach ( $raw_st as $st ) {
				if ( ! is_array( $st ) ) {
					continue;
				}
				$statuses[] = self::sanitize_status_rule( $st );
			}

			$clean_ch[ $cid ] = array(
				'enabled'  => ! empty( $ch_cfg['enabled'] ) ? 1 : 0,
				'statuses' => $statuses,
			);
		}

		if ( ! isset( $rules[ $post_type ] ) || ! is_array( $rules[ $post_type ] ) ) {
			$rules[ $post_type ] = array( 'enabled' => $pt_enabled, 'actions' => array() );
		}
		$rules[ $post_type ]['enabled']                = $pt_enabled;
		$rules[ $post_type ]['actions'][ $action ] = array(
			'enabled'  => $act_enabled,
			'channels' => $clean_ch,
		);

		RWSP_DB::save_rules( $rules );
		wp_send_json_success( array( 'message' => __( 'Auto-publish rules saved successfully.', 'royal-post2social' ) ) );
	}

	/**
	 * Sanitize a single status rule array cleanly (preserving camelCase schedule modes).
	 *
	 * @param array<string, mixed> $st Raw rule fields.
	 * @return array<string, mixed>
	 */
	private static function sanitize_status_rule( array $st ): array {
		$defaults = RWSP_DB::default_status_rule();

		$clean = array(
			'enabled'           => ! empty( $st['enabled'] ) ? 1 : 0,
			'template'          => sanitize_textarea_field( (string) ( $st['template'] ?? $defaults['template'] ) ),
			'schedule_mode'     => RWSP_DB::normalize_schedule_mode( (string) ( $st['schedule_mode'] ?? 'shareNow' ) ),
			'delay_amount'      => max( 1, absint( $st['delay_amount'] ?? 1 ) ),
			'delay_unit'        => in_array( $st['delay_unit'] ?? 'hours', array( 'minutes', 'hours', 'days' ), true ) ? (string) $st['delay_unit'] : 'hours',
			'schedule_meta_key' => sanitize_text_field( (string) ( $st['schedule_meta_key'] ?? '' ) ),
			'media_mode'        => sanitize_key( (string) ( $st['media_mode'] ?? 'featured_or_first' ) ),
		);

		/**
		 * Filter sanitized status rule fields before saving.
		 *
		 * @param array<string, mixed> $clean Sanitized core rule fields.
		 * @param array<string, mixed> $st    Raw submitted rule fields.
		 */
		return (array) apply_filters( 'rwsp_sanitize_status_rule', $clean, $st );
	}

	public static function ajax_preview_status(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$template  = sanitize_textarea_field( wp_unslash( $_POST['template'] ?? '' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_type = sanitize_key( wp_unslash( $_POST['post_type'] ?? 'post' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$network   = sanitize_key( wp_unslash( $_POST['network'] ?? '' ) );

		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		if ( empty( $posts ) ) {
			wp_send_json_error( array( 'message' => __( 'No published post found for preview.', 'royal-post2social' ) ) );
		}

		$post = $posts[0];
		$text = RWSP_Tags::parse( $template, $post );
		if ( RWSP_Publisher::is_google_network( $network ) ) {
			$text = RWSP_Publisher::sanitize_google_business_text( $text, RWSP_DB::get_settings() );
		}

		wp_send_json_success(
			array(
				'post_title' => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
				'preview'    => $text,
				'length'     => mb_strlen( $text ),
			)
		);
	}

	public static function ajax_test_send_latest(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_type = sanitize_key( wp_unslash( $_POST['post_type'] ?? 'post' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$dry_run   = ! empty( $_POST['dry_run'] );

		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
			)
		);

		if ( empty( $posts ) ) {
			wp_send_json_error( array( 'message' => __( 'No published post found for this post type.', 'royal-post2social' ) ) );
		}

		$summary = RWSP_Publisher::send_wp_post(
			(int) $posts[0]->ID,
			'publish',
			true,
			array(),
			array(
				'dry_run'        => $dry_run,
				'skip_sent_meta' => true,
			)
		);

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: sent count, 2: error count, 3: skipped count */
					__( 'Completed: %1$d sent, %2$d failed, %3$d skipped.', 'royal-post2social' ),
					$summary['sent'],
					$summary['errors'],
					$summary['skipped']
				),
				'details' => $summary['messages'],
			)
		);
	}

	public static function ajax_create_manual_post(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$content = sanitize_textarea_field( wp_unslash( $_POST['content'] ?? '' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$link_url = esc_url_raw( wp_unslash( $_POST['link_url'] ?? '' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_channel_ids = isset( $_POST['channel_ids'] ) && is_array( $_POST['channel_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['channel_ids'] ) ) : array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_media_ids = isset( $_POST['media_ids'] ) && is_array( $_POST['media_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['media_ids'] ) ) : array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$schedule_mode = sanitize_text_field( wp_unslash( $_POST['schedule_mode'] ?? 'shareNow' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$scheduled_at = sanitize_text_field( wp_unslash( $_POST['scheduled_at'] ?? '' ) );

		$args = array(
			'title'         => $title,
			'content'       => $content,
			'link_url'      => $link_url,
			'channel_ids'   => $raw_channel_ids,
			'media'         => $raw_media_ids,
			'schedule_mode' => $schedule_mode,
			'scheduled_at'  => $scheduled_at,
		);

		$res = RWSP_Publisher::create_manual_post( $args );
		if ( ! $res['success'] ) {
			wp_send_json_error( $res );
		}
		wp_send_json_success( $res );
	}

	public static function ajax_retry_target(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$target_id = absint( $_POST['target_id'] ?? 0 );
		$res       = RWSP_Publisher::retry_target( $target_id, true );
		if ( ! $res['success'] ) {
			wp_send_json_error( $res );
		}
		wp_send_json_success( $res );
	}

	public static function ajax_delete_social_post(): void {
		global $wpdb;
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id = absint( $_POST['post_id'] ?? 0 );
		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'royal-post2social' ) ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( RWSP_DB::targets_table(), array( 'social_post_id' => $id ), array( '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( RWSP_DB::posts_table(), array( 'id' => $id ), array( '%d' ) );

		wp_send_json_success( array( 'message' => __( 'Social post deleted.', 'royal-post2social' ) ) );
	}

	public static function ajax_clear_logs(): void {
		self::guard_ajax();
		RWSP_DB::clear_logs();
		wp_send_json_success( array( 'message' => __( 'All logs cleared.', 'royal-post2social' ) ) );
	}

	public static function ajax_save_settings(): void {
		self::guard_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? map_deep( wp_unslash( $_POST['settings'] ), 'sanitize_text_field' ) : array();

		$clean = array(
			'enabled'                  => ! empty( $raw['enabled'] ) ? 1 : 0,
			'test_mode'                => ! empty( $raw['test_mode'] ) ? 1 : 0,
			'async_publish'            => ! empty( $raw['async_publish'] ) ? 1 : 0,
			'update_cooldown_minutes'  => max( 0, absint( $raw['update_cooldown_minutes'] ?? 15 ) ),
			'max_retry_attempts'       => max( 1, min( 10, absint( $raw['max_retry_attempts'] ?? 3 ) ) ),
			'log_retention_days'       => absint( $raw['log_retention_days'] ?? 14 ),
			'gbp_strip_phones'         => ! empty( $raw['gbp_strip_phones'] ) ? 1 : 0,
			'gbp_strip_hashtags'       => ! empty( $raw['gbp_strip_hashtags'] ) ? 1 : 0,
			'gbp_max_chars'            => max( 200, min( 1500, absint( $raw['gbp_max_chars'] ?? 1400 ) ) ),
			'delete_data_on_uninstall' => ! empty( $raw['delete_data_on_uninstall'] ) ? 1 : 0,
		);

		$clean = (array) apply_filters( 'rwsp_sanitize_settings', $clean, $raw );
		RWSP_DB::save_settings( $clean );

		wp_send_json_success( array( 'message' => __( 'Settings saved successfully.', 'royal-post2social' ) ) );
	}
}
