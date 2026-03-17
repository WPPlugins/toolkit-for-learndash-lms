<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
Plugin Name: Toolkit for Learndash LMS
Plugin URI: http://androidbubble.com/blog/wordpress/plugins/toolkit-for-learndash
Description: An essential toolkit for Learndash LMS plugin with multitier content management options.
Author: Fahad Mahmood
Version: 1.1.1
Text Domain: toolkit-for-learndash
Domain Path: /languages
Author URI: https://profiles.wordpress.org/fahadmahmood/
License: GPL2
*/

global $tkflld_data, $tkflld_pro, $tkflld_premium_link, $tkflld_dir, $tkflld_url, $tkflld_options, $wp_docs_tabs, $tkflld_sfwd_lms, $tkflld_learn_dash_update_flag;

// Core paths
$tkflld_dir = plugin_dir_path( __FILE__ );
$tkflld_url = plugin_dir_url( __FILE__ );

// Plugin data (admin only)
if ( is_admin() ) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $tkflld_data = get_plugin_data( __FILE__ );
}

// Options
$tkflld_options = (array) get_option( 'tkflld_options', array() );
$tkflld_learn_dash_update_flag = get_option( 'tkflld_learn_dash_update_flag', true );

// Plugin dependency checks (proper way)
include_once ABSPATH . 'wp-admin/includes/plugin.php';

$tkflld_sfwd_lms = is_plugin_active( 'sfwd-lms/sfwd_lms.php' );
$wp_docs_tabs    = is_plugin_active( 'wp-responsive-tabs/index.php' );

// Premium link
$tkflld_premium_link = esc_url( 'https://shop.androidbubbles.com/product/toolkit-for-learndash-pro' );

// Pro file
$tkflld_pro_file = trailingslashit( $tkflld_dir ) . 'pro/tkflld-pro.php';

if ( file_exists( $tkflld_pro_file ) ) {
    include_once $tkflld_pro_file;
    $tkflld_pro = true;
} else {
    $tkflld_pro = false;
}

// Core functions
include_once $tkflld_dir . 'inc/functions.php';

// Admin hooks
if ( is_admin() ) {
    add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'tkflld_plugin_links' );
}

add_action( 'init', 'tkflld_init_session', 1 );
