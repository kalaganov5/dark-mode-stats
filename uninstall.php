<?php
/**
 * Runs only when the plugin is deleted from the admin.
 * Drops the table, the option and temporary rate-limit data on every site (multisite included).
 * Deactivation keeps the data.
 *
 * @package Dark_Mode_Stats
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes the plugin's data from the current site.
 */
function dark_mode_stats_uninstall_site() {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}dark_mode_stats" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- no user input.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_dark_mode_stats_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_dark_mode_stats_' ) . '%'
		)
	);
	// phpcs:enable WordPress.DB.DirectDatabaseQuery
	delete_option( 'dark_mode_stats_db_version' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $dark_mode_stats_site_id ) {
		switch_to_blog( $dark_mode_stats_site_id );
		dark_mode_stats_uninstall_site();
		restore_current_blog();
	}
} else {
	dark_mode_stats_uninstall_site();
}
