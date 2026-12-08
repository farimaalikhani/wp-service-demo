<?php
/**
 * Plugin Name:       WP Service Demo
 * Description:       پلاگین تست برای شرکت 0 و 1
 * Version:           1.0.0
 * Author:            Farima Alikhani
 * Text Domain:       wp-service-demo
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPSD_VERSION', '1.0.0' );
define( 'WPSD_PLUGIN_FILE', __FILE__ );
define( 'WPSD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WPSD_PLUGIN_DIR . 'includes/class-database.php';
require_once WPSD_PLUGIN_DIR . 'includes/class-rest-api.php';
require_once WPSD_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once WPSD_PLUGIN_DIR . 'includes/class-admin.php';

register_activation_hook( WPSD_PLUGIN_FILE, array( 'WPSD_Database', 'create_table' ) );
add_action( 'rest_api_init', array( 'WPSD_REST_API', 'register_routes' ) );
add_action( 'init', array( 'WPSD_Shortcode', 'init' ) );

if ( is_admin() ) {
	WPSD_Admin::init();
}