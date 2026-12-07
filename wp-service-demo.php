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