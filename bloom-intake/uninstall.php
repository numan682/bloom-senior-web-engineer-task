<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Enquiries are client records, so the table is only dropped if the site owner
 * opts in by adding define( 'BLOOM_INTAKE_DELETE_DATA', true ); to wp-config.php.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'bloom_intake_db_version' );
delete_option( 'bloom_intake_hubspot_token' );
delete_option( 'bloom_intake_notify_email' );
wp_clear_scheduled_hook( 'bloom_intake_retry_hubspot' );
wp_unschedule_hook( 'bloom_intake_sync_enquiry' );

if ( defined( 'BLOOM_INTAKE_DELETE_DATA' ) && BLOOM_INTAKE_DELETE_DATA ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}bloom_enquiries" );
}
