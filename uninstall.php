<?php
/**
 * Cleanup on plugin deletion. Only runs when the merchant chose the
 * « Also delete data » option (`pay4all_win.uninstall_delete_data`).
 * Silently returns otherwise so a « Delete plugin » click keeps their
 * contests + entries intact.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$p4all_win_settings = get_option( 'pay4all_win_settings', [] );
if ( ! is_array( $p4all_win_settings ) || empty( $p4all_win_settings['uninstall_delete_data'] ) ) {
	return;
}

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- one-shot uninstall DROP, table name from $wpdb->prefix + literal.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}p4all_contest_entries" );

// Delete every contest post + attached meta.
$p4all_win_contest_ids = get_posts( [
	'post_type'      => 'p4all_contest',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'fields'         => 'ids',
	'no_found_rows'  => true,
] );
if ( is_array( $p4all_win_contest_ids ) ) {
	foreach ( $p4all_win_contest_ids as $id ) {
		wp_delete_post( (int) $id, true );
	}
}

// Purge options.
delete_option( 'pay4all_win_settings' );
delete_option( 'pay4all_win_db_version' );
delete_option( 'pay4all_win_activated_at' );
delete_option( 'pay4all_win_rewrite_v' );
