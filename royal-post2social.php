<?php
/**
 * Plugin Name:       Royal Post2Social
 * Plugin URI:        https://royaltechbd.com/royal-post2social
 * Description:       Auto-publish WordPress posts, pages, and custom post types to Buffer, Zernio, Telegram, Bluesky, Mastodon, Discord, and Slack.
 * Version:           26.12.23.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Royal Technologies
 * Author URI:        https://royaltechbd.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       royal-post2social
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'RWSP_VERSION', '26.12.23.2' );
define( 'RWSP_DB_VERSION', '26.12.18' );
define( 'RWSP_FILE', __FILE__ );
define( 'RWSP_DIR', plugin_dir_path( __FILE__ ) );
define( 'RWSP_URL', plugin_dir_url( __FILE__ ) );
define( 'RWSP_SLUG', 'royal-post2social' );

/**
 * Class autoloader for RWSP_ core classes and built-in providers.
 */
spl_autoload_register(
	function ( string $class ): void {
		if ( 0 !== strpos( $class, 'RWSP_' ) || 0 === strpos( $class, 'RWSP_Pro_' ) ) {
			return;
		}

		if ( 'RWSP_Provider_Interface' === $class ) {
			$file = RWSP_DIR . 'includes/providers/interface-rwsp-provider.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
			return;
		}

		$slug = strtolower( str_replace( '_', '-', $class ) );
		$paths = array(
			RWSP_DIR . 'includes/class-' . $slug . '.php',
			RWSP_DIR . 'includes/providers/class-' . $slug . '.php',
		);

		foreach ( $paths as $file ) {
			if ( file_exists( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
);

/**
 * Ensure recurring cron events are scheduled.
 */
function rwsp_ensure_crons(): void {
	add_filter( 'cron_schedules', array( 'RWSP_Scheduler', 'register_cron_intervals' ) );

	if ( ! wp_next_scheduled( RWSP_Scheduler::CRON_HOOK ) ) {
		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'rwsp_5min', RWSP_Scheduler::CRON_HOOK );
	}
	if ( ! wp_next_scheduled( 'rwsp_prune_logs_cron' ) ) {
		wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'rwsp_prune_logs_cron' );
	}
}

/**
 * Activation callback: install custom DB tables and schedule crons.
 */
function rwsp_activate(): void {
	RWSP_DB::install();
	rwsp_ensure_crons();
}
register_activation_hook( __FILE__, 'rwsp_activate' );

/**
 * Deactivation callback: clear plugin scheduled hooks.
 */
function rwsp_deactivate(): void {
	foreach ( array( RWSP_Scheduler::CRON_HOOK, 'rwsp_prune_logs_cron' ) as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}
	do_action( 'rwsp_deactivated' );
}
register_deactivation_hook( __FILE__, 'rwsp_deactivate' );

/**
 * Run DB upgrades after in-place updates.
 */
function rwsp_maybe_upgrade(): void {
	if ( get_option( RWSP_DB::OPTION_DB_VERSION, '' ) !== RWSP_DB_VERSION ) {
		RWSP_DB::install();
		rwsp_ensure_crons();
	}
}
add_action( 'plugins_loaded', 'rwsp_maybe_upgrade', 5 );

/**
 * Bootstrap core modules.
 */
function rwsp_bootstrap(): void {
	RWSP_Plugin::instance();
}
add_action( 'plugins_loaded', 'rwsp_bootstrap', 10 );

/**
 * Add Settings link on Plugins list screen.
 *
 * @param array<int, string> $links Existing plugin action links.
 * @return array<int, string>
 */
function rwsp_plugin_action_links( array $links ): array {
	$url = admin_url( 'admin.php?page=royal-post2social' );
	array_unshift(
		$links,
		'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Dashboard', 'royal-post2social' ) . '</a>'
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( RWSP_FILE ), 'rwsp_plugin_action_links' );
