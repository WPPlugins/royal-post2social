<?php
/**
 * Database schema, settings storage, rules normalization, and logging for Royal Post2Social.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_DB {

	const OPTION_SETTINGS   = 'rwsp_settings';
	const OPTION_RULES      = 'rwsp_rules';
	const OPTION_DB_VERSION = 'rwsp_db_version';

	/**
	 * Get custom table names.
	 */
	public static function accounts_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'rwsp_accounts';
	}

	public static function channels_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'rwsp_channels';
	}

	public static function posts_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'rwsp_social_posts';
	}

	public static function targets_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'rwsp_post_targets';
	}

	public static function logs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'rwsp_logs';
	}

	/**
	 * Install or upgrade all custom tables via dbDelta.
	 */
	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$accounts_table = self::accounts_table();
		$channels_table = self::channels_table();
		$posts_table    = self::posts_table();
		$targets_table  = self::targets_table();
		$logs_table     = self::logs_table();

		$sql_accounts = "CREATE TABLE {$accounts_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			provider varchar(50) NOT NULL DEFAULT '',
			label varchar(190) NOT NULL DEFAULT '',
			auth_type varchar(30) NOT NULL DEFAULT 'api_key',
			credentials_enc longtext NULL,
			remote_user_id varchar(190) NOT NULL DEFAULT '',
			remote_email varchar(190) NOT NULL DEFAULT '',
			meta_json longtext NULL,
			token_expires_at bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(30) NOT NULL DEFAULT 'active',
			last_synced_at datetime NULL,
			last_error text NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_acc_provider (provider),
			KEY idx_acc_status (status)
		) {$charset_collate};";

		$sql_channels = "CREATE TABLE {$channels_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			account_id bigint(20) unsigned NOT NULL DEFAULT 0,
			provider varchar(50) NOT NULL DEFAULT '',
			remote_channel_id varchar(190) NOT NULL DEFAULT '',
			network varchar(50) NOT NULL DEFAULT '',
			name varchar(190) NOT NULL DEFAULT '',
			handle varchar(190) NOT NULL DEFAULT '',
			avatar_url text NULL,
			profile_url text NULL,
			channel_type varchar(60) NOT NULL DEFAULT '',
			meta_json longtext NULL,
			is_active tinyint(1) unsigned NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_ch_account_id (account_id),
			KEY idx_ch_provider (provider),
			KEY idx_ch_network (network),
			KEY idx_ch_is_active (is_active)
		) {$charset_collate};";

		$sql_posts = "CREATE TABLE {$posts_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			wp_post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source varchar(30) NOT NULL DEFAULT 'manual',
			title varchar(255) NOT NULL DEFAULT '',
			content longtext NOT NULL,
			media_json longtext NULL,
			link_url text NULL,
			schedule_mode varchar(32) NOT NULL DEFAULT 'shareNow',
			scheduled_at datetime NULL,
			status varchar(24) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_sp_wp_post_id (wp_post_id),
			KEY idx_sp_source (source),
			KEY idx_sp_status (status),
			KEY idx_sp_scheduled_at (scheduled_at)
		) {$charset_collate};";

		$sql_targets = "CREATE TABLE {$targets_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			social_post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			channel_id bigint(20) unsigned NOT NULL DEFAULT 0,
			provider varchar(50) NOT NULL DEFAULT '',
			network varchar(50) NOT NULL DEFAULT '',
			status varchar(24) NOT NULL DEFAULT 'pending',
			remote_post_id varchar(190) NOT NULL DEFAULT '',
			remote_url text NULL,
			scheduled_for datetime NULL,
			published_at datetime NULL,
			attempts smallint(5) unsigned NOT NULL DEFAULT 0,
			error_message text NULL,
			payload_json longtext NULL,
			response_json longtext NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_pt_social_post_id (social_post_id),
			KEY idx_pt_channel_id (channel_id),
			KEY idx_pt_status (status)
		) {$charset_collate};";

		$sql_logs = "CREATE TABLE {$logs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			wp_post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			social_post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			post_title varchar(255) NOT NULL DEFAULT '',
			action varchar(32) NOT NULL DEFAULT 'publish',
			provider varchar(50) NOT NULL DEFAULT '',
			account_id bigint(20) unsigned NOT NULL DEFAULT 0,
			channel_id bigint(20) unsigned NOT NULL DEFAULT 0,
			channel_name varchar(190) NOT NULL DEFAULT '',
			network varchar(50) NOT NULL DEFAULT '',
			status varchar(24) NOT NULL DEFAULT 'success',
			remote_post_id varchar(190) NOT NULL DEFAULT '',
			scheduled_for varchar(64) NOT NULL DEFAULT '',
			message text NOT NULL,
			payload_json longtext NULL,
			response_json longtext NULL,
			PRIMARY KEY  (id),
			KEY idx_log_wp_post_id (wp_post_id),
			KEY idx_log_social_post_id (social_post_id),
			KEY idx_log_provider (provider),
			KEY idx_log_status (status),
			KEY idx_log_action (action),
			KEY idx_log_created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql_accounts );
		dbDelta( $sql_channels );
		dbDelta( $sql_posts );
		dbDelta( $sql_targets );
		dbDelta( $sql_logs );

		update_option( self::OPTION_DB_VERSION, RWSP_DB_VERSION, false );
	}

	/**
	 * Default global settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_settings(): array {
		$defaults = array(
			'enabled'                  => 1,
			'test_mode'                => 0,
			'async_publish'            => 0,
			'update_cooldown_minutes'  => 15,
			'max_retry_attempts'       => 3,
			'log_retention_days'       => 14,
			'gbp_strip_phones'         => 1,
			'gbp_strip_hashtags'       => 1,
			'gbp_max_chars'            => 1400,
			'delete_data_on_uninstall' => 0,
		);

		/**
		 * Filter default plugin settings.
		 *
		 * @param array<string, mixed> $defaults Default settings map.
		 */
		return (array) apply_filters( 'rwsp_default_settings', $defaults );
	}

	/**
	 * Return merged plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::default_settings() );
	}

	/**
	 * Save plugin settings.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 */
	public static function save_settings( array $settings ): bool {
		$merged = wp_parse_args( $settings, self::default_settings() );
		return update_option( self::OPTION_SETTINGS, $merged, false );
	}

	/**
	 * Return saved auto-publish rules.
	 *
	 * Structure: [ post_type => [ 'enabled' => bool, 'actions' => [ action => [ 'enabled' => bool, 'channels' => [ channel_id => [ 'enabled' => bool, 'statuses' => [...] ] ] ] ] ] ]
	 *
	 * @return array<string, mixed>
	 */
	public static function get_rules(): array {
		$rules = get_option( self::OPTION_RULES, array() );
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Save auto-publish rules.
	 *
	 * @param array<string, mixed> $rules Rules tree.
	 */
	public static function save_rules( array $rules ): bool {
		return update_option( self::OPTION_RULES, $rules, false );
	}

	/**
	 * Supported post types for auto-publishing.
	 *
	 * @return array<string, WP_Post_Type>
	 */
	public static function get_supported_post_types(): array {
		$all     = get_post_types( array( 'public' => true ), 'objects' );
		$default = is_array( $all ) ? $all : array();
		unset( $default['attachment'] );

		/**
		 * Filter supported post types for auto-publishing.
		 *
		 * @param array<string, WP_Post_Type> $post_types Post type objects keyed by slug.
		 */
		$filtered = apply_filters( 'rwsp_supported_post_types', $default );
		return is_array( $filtered ) ? $filtered : $default;
	}

	/**
	 * Supported auto-publish rule actions.
	 *
	 * @return array<string, string>
	 */
	public static function get_supported_actions(): array {
		$default = array(
			'publish' => __( 'On Publish', 'royal-post2social' ),
			'update'  => __( 'On Update', 'royal-post2social' ),
		);

		/**
		 * Filter supported auto-publish rule actions.
		 *
		 * @param array<string, string> $actions Action slug => label map.
		 */
		$filtered = apply_filters( 'rwsp_supported_actions', $default );
		return is_array( $filtered ) ? $filtered : $default;
	}

	/**
	 * Check whether the current user can access plugin screens.
	 */
	public static function current_user_can_access( string $context = 'settings' ): bool {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return (bool) apply_filters( 'rwsp_current_user_can_access', false, $context );
	}

	/**
	 * Default message template for a given social network.
	 */
	public static function default_template( string $network = '' ): string {
		$network = strtolower( $network );
		if ( false !== strpos( $network, 'google' ) ) {
			return "{title}\n\n{excerpt:words(35)}\n\n{url}";
		}
		if ( in_array( $network, array( 'twitter', 'x', 'bluesky' ), true ) ) {
			return "{title}\n\n{url} {hashtags}";
		}
		return "{title}\n\n{excerpt:words(30)}\n\n{url}\n\n{hashtags}";
	}

	/**
	 * Default status rule structure for a channel.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_status_rule( string $network = '', string $template = '' ): array {
		$defaults = array(
			'enabled'           => 1,
			'template'          => '' !== $template ? $template : self::default_template( $network ),
			'schedule_mode'     => 'shareNow',
			'delay_amount'      => 1,
			'delay_unit'        => 'hours',
			'schedule_meta_key' => '',
			'media_mode'        => 'featured_or_first',
		);

		/**
		 * Filter default status rule fields for a channel.
		 *
		 * @param array<string, mixed> $defaults Default status rule fields.
		 * @param string               $network  Social network slug.
		 */
		return (array) apply_filters( 'rwsp_default_status_rule', $defaults, $network );
	}

	/**
	 * Normalize schedule mode while preserving Buffer camelCase enums.
	 */
	public static function normalize_schedule_mode( string $mode ): string {
		$raw = trim( $mode );
		$map = array(
			'sharenow'          => 'shareNow',
			'now'               => 'shareNow',
			'sharenext'         => 'shareNext',
			'addtoqueue'        => 'addToQueue',
			'queue'             => 'addToQueue',
			'custom_delay'      => 'custom_delay',
			'customscheduled'   => 'custom_delay',
			'custom_field_date' => 'custom_field_date',
			'draft'             => 'draft',
		);
		$lower = strtolower( $raw );
		return $map[ $lower ] ?? 'shareNow';
	}

	/**
	 * Insert an activity/API log row (automatically redacts secrets).
	 *
	 * @param array<string, mixed> $entry Log row fields.
	 */
	public static function insert_log( array $entry ): int {
		global $wpdb;

		$payload  = isset( $entry['payload'] ) ? wp_json_encode( RWSP_Crypto::redact_for_log( $entry['payload'] ) ) : null;
		$response = isset( $entry['response'] ) ? wp_json_encode( RWSP_Crypto::redact_for_log( $entry['response'] ) ) : null;

		$data = array(
			'created_at'     => (string) ( $entry['created_at'] ?? current_time( 'mysql' ) ),
			'wp_post_id'     => absint( $entry['wp_post_id'] ?? $entry['post_id'] ?? 0 ),
			'social_post_id' => absint( $entry['social_post_id'] ?? 0 ),
			'post_title'     => mb_substr( (string) ( $entry['post_title'] ?? '' ), 0, 250 ),
			'action'         => sanitize_key( (string) ( $entry['action'] ?? 'publish' ) ),
			'provider'       => sanitize_key( (string) ( $entry['provider'] ?? '' ) ),
			'account_id'     => absint( $entry['account_id'] ?? 0 ),
			'channel_id'     => absint( $entry['channel_id'] ?? 0 ),
			'channel_name'   => mb_substr( (string) ( $entry['channel_name'] ?? '' ), 0, 185 ),
			'network'        => sanitize_key( (string) ( $entry['network'] ?? '' ) ),
			'status'         => sanitize_key( (string) ( $entry['status'] ?? 'info' ) ),
			'remote_post_id' => mb_substr( (string) ( $entry['remote_post_id'] ?? '' ), 0, 185 ),
			'scheduled_for'  => mb_substr( (string) ( $entry['scheduled_for'] ?? '' ), 0, 60 ),
			'message'        => (string) ( $entry['message'] ?? '' ),
			'payload_json'   => is_string( $payload ) ? $payload : null,
			'response_json'  => is_string( $response ) ? $response : null,
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert( self::logs_table(), $data );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Query logs with filters and pagination.
	 *
	 * @param array<string, mixed> $args Filter args.
	 * @return array{items:array<int, array<string, mixed>>, total:int}
	 */
	public static function query_logs( array $args = array() ): array {
		global $wpdb;

		$table        = self::logs_table();
		$per_page     = max( 1, min( 100, absint( $args['per_page'] ?? 25 ) ) );
		$page         = max( 1, absint( $args['page'] ?? 1 ) );
		$offset       = ( $page - 1 ) * $per_page;
		$status_val   = ! empty( $args['status'] ) ? sanitize_key( (string) $args['status'] ) : '';
		$provider_val = ! empty( $args['provider'] ) ? sanitize_key( (string) $args['provider'] ) : '';
		$action_val   = ! empty( $args['action'] ) ? sanitize_key( (string) $args['action'] ) : '';
		$wp_post_id   = ! empty( $args['wp_post_id'] ) ? absint( $args['wp_post_id'] ) : 0;
		$search_raw   = ! empty( $args['search'] ) ? sanitize_text_field( (string) $args['search'] ) : '';
		$search_like  = '' !== $search_raw ? '%' . $wpdb->esc_like( $search_raw ) . '%' : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i
				WHERE (%s = %s OR status = %s)
				AND (%s = %s OR provider = %s)
				AND (%s = %s OR action = %s)
				AND (%d = 0 OR wp_post_id = %d)
				AND (%s = %s OR (post_title LIKE %s OR channel_name LIKE %s OR message LIKE %s))',
				$table,
				$status_val,
				'',
				$status_val,
				$provider_val,
				'',
				$provider_val,
				$action_val,
				'',
				$action_val,
				$wp_post_id,
				$wp_post_id,
				$search_like,
				'',
				$search_like,
				$search_like,
				$search_like
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$items = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i
				WHERE (%s = %s OR status = %s)
				AND (%s = %s OR provider = %s)
				AND (%s = %s OR action = %s)
				AND (%d = 0 OR wp_post_id = %d)
				AND (%s = %s OR (post_title LIKE %s OR channel_name LIKE %s OR message LIKE %s))
				ORDER BY id DESC LIMIT %d OFFSET %d',
				$table,
				$status_val,
				'',
				$status_val,
				$provider_val,
				'',
				$provider_val,
				$action_val,
				'',
				$action_val,
				$wp_post_id,
				$wp_post_id,
				$search_like,
				'',
				$search_like,
				$search_like,
				$search_like,
				$per_page,
				$offset
			),
			ARRAY_A
		);

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Delete old logs according to retention settings.
	 */
	public static function prune_old_logs(): void {
		global $wpdb;

		$settings = self::get_settings();
		$days     = absint( $settings['log_retention_days'] ?? 14 );
		if ( 0 === $days ) {
			return;
		}

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		$table  = self::logs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $table, $cutoff ) );
	}

	/**
	 * Clear all logs.
	 */
	public static function clear_logs(): void {
		global $wpdb;
		$table = self::logs_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $table ) );
	}

	/**
	 * Compute Dashboard KPI statistics.
	 *
	 * @return array<string, int>
	 */
	public static function get_dashboard_stats(): array {
		global $wpdb;

		$accounts = self::accounts_table();
		$channels = self::channels_table();
		$posts    = self::posts_table();
		$logs     = self::logs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$active_accounts = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $accounts, 'active' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$active_channels = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE is_active = %d', $channels, 1 ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_posts     = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $posts ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$scheduled_posts = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $posts, 'scheduled' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$published_posts = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status IN (%s, %s)', $posts, 'published', 'partial' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$failed_posts    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $posts, 'failed' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$manual_posts    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE source = %s', $posts, 'manual' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$auto_posts      = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE source != %s', $posts, 'manual' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$logs_success    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $logs, 'success' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$logs_error      = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $logs, 'error' ) );

		return array(
			'active_accounts' => $active_accounts,
			'active_channels' => $active_channels,
			'total_posts'     => $total_posts,
			'scheduled_posts' => $scheduled_posts,
			'published_posts' => $published_posts,
			'failed_posts'    => $failed_posts,
			'manual_posts'    => $manual_posts,
			'auto_posts'      => $auto_posts,
			'logs_success'    => $logs_success,
			'logs_error'      => $logs_error,
		);
	}
}
