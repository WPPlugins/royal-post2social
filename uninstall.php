<?php
/**
 * Uninstall cleanup for Royal Post2Social.
 *
 * Only deletes custom tables and options when the administrator explicitly enabled
 * "Delete all plugin tables, accounts, and settings upon plugin uninstallation".
 *
 * @package Royal_Post2Social
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$rwsp_settings = get_option( 'rwsp_settings', array() );
if ( ! is_array( $rwsp_settings ) || empty( $rwsp_settings['delete_data_on_uninstall'] ) ) {
	return;
}

global $wpdb;

$rwsp_tables = array(
	$wpdb->prefix . 'rwsp_accounts',
	$wpdb->prefix . 'rwsp_channels',
	$wpdb->prefix . 'rwsp_social_posts',
	$wpdb->prefix . 'rwsp_post_targets',
	$wpdb->prefix . 'rwsp_logs',
);

foreach ( $rwsp_tables as $rwsp_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $rwsp_table ) );
}

$rwsp_options = array(
	'rwsp_settings',
	'rwsp_rules',
	'rwsp_db_version',
);

foreach ( $rwsp_options as $rwsp_opt ) {
	delete_option( $rwsp_opt );
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
		$wpdb->esc_like( '_rwsp_' ) . '%'
	)
);
