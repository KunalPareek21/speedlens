<?php
/**
 * Uninstall handler.
 *
 * Runs when a user clicks "Delete" on the Plugins screen.
 * Removes ALL plugin data from the database.
 *
 * IMPORTANT: Only runs when uninstall is initiated by WordPress.
 *
 * @package SpeedLensAI
 */

// Safety check — only run via WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// ── Drop custom tables ───────────────────────────────────────────────────────
$tables = [
	'speedlens_snapshots',
	'speedlens_plugin_profiles',
	'speedlens_query_log',
	'speedlens_asset_profiles',
	'speedlens_web_vitals',
	'speedlens_ai_usage',
	'speedlens_hook_profiles',
];

foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// ── Remove plugin options ────────────────────────────────────────────────────
$options = [
	'speedlens_ai_settings',
	'speedlens_ai_db_version',
	'speedlens_ai_installed_at',
	'speedlens_menu_position',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

// ── Remove transients ────────────────────────────────────────────────────────
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_speedlens_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_speedlens_' ) . '%'
	)
);

// ── Remove capabilities ──────────────────────────────────────────────────────
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'speedlens_view_reports' );
	$admin->remove_cap( 'speedlens_manage_settings' );
	$admin->remove_cap( 'speedlens_export_data' );
}

// Clear scheduled cron events.
wp_clear_scheduled_hook( 'speedlens_ai_daily_cleanup' );
