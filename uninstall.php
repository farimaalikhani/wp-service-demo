<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package WP_Service_Demo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$table_name = $wpdb->prefix . 'service_demo_requests';

$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );