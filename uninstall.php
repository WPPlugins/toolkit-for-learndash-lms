<?php
/**
 * Uninstall: remove data only if the site owner opted in ("Delete all plugin settings" in Advanced).
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$tkflld_options = get_option( 'tkflld_options', array() );

if ( is_array( $tkflld_options ) && ! empty( $tkflld_options['delete_data'] ) ) {
	delete_option( 'tkflld_options' );
	delete_option( 'tkflld_version' );
	delete_option( 'tkflld_wizard_done' );
	foreach ( array( 0, 7, 30, 90 ) as $tkflld_days ) {
		delete_transient( 'tkflld_overview_' . $tkflld_days );
		delete_transient( 'tkflld_trend_' . $tkflld_days );
	}
	delete_post_meta_by_key( '_tkflld_skin' );

	// Pro certificates module data.
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}tkflld_certificates" );
	delete_option( 'tkflld_cert_db_version' );
	delete_option( 'tkflld_cert_settings' );
	delete_option( 'tkflld_cert_verify_page' );
	delete_option( 'tkflld_modules' );
	wp_clear_scheduled_hook( 'tkflld_cert_daily' );
}
