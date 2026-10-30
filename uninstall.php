<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Product data (the _coming_soon* meta of your products) is kept on purpose so
 * that re-installing the plugin does not lose your schedule. Plugin settings
 * are removed. The Pro subscriber table is only dropped if you ticked
 * "Delete all data on uninstall" in the Pro settings.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$woo_cs_pro_options = get_option( 'woo_cs_pro_options', array() );
if ( is_array( $woo_cs_pro_options ) && ! empty( $woo_cs_pro_options['delete_data'] ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from $wpdb->prefix only.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}woo_cs_subscribers" );
	delete_option( 'woo_cs_pro_db_version' );
}

foreach ( array( 'woo_cs_options', 'woo_cs_site', 'woo_cs_pro_options', 'woo_cs_version', 'woo_cs_index_checked' ) as $woo_cs_option ) {
	delete_option( $woo_cs_option );
}

wp_clear_scheduled_hook( 'woo_cs_hourly_sweep' );
if ( function_exists( 'wp_unschedule_hook' ) ) {
	wp_unschedule_hook( 'woo_cs_release_product' );
	wp_unschedule_hook( 'woo_cs_pro_send_batch' );
}
