<?php
/**
 * Plugin Name:       Toolkit for LearnDash LMS
 * Plugin URI:        https://wordpress.org/plugins/toolkit-for-learndash-lms/
 * Description:       Quiz themes with a colour editor, quick-start wizard, secure case-preserving answers, quiz analytics with CSV export, Elementor widget and block for learner results, and a Pro module system (certificates and more).
 * Version:           2.2.0
 * Requires at least: 5.8
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            Fahad Mahmood
 * Author URI:        https://profiles.wordpress.org/fahadmahmood/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       toolkit-for-learndash-lms
 * Domain Path:       /languages
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TKFLLD_VERSION', '2.2.0' );
define( 'TKFLLD_FILE', __FILE__ );
define( 'TKFLLD_DIR', plugin_dir_path( __FILE__ ) );
define( 'TKFLLD_URL', plugin_dir_url( __FILE__ ) );
define( 'TKFLLD_TEXTDOMAIN', 'toolkit-for-learndash-lms' );

// Legacy globals, kept so third-party snippets written for 1.x keep working.
global $tkflld_dir, $tkflld_url, $tkflld_options, $tkflld_pro, $tkflld_premium_link;
$tkflld_dir          = TKFLLD_DIR;
$tkflld_url          = TKFLLD_URL;
$tkflld_premium_link = 'https://shop.androidbubbles.com/product/toolkit-for-learndash-pro';
$tkflld_options      = (array) get_option( 'tkflld_options', array() );
$tkflld_pro          = file_exists( TKFLLD_DIR . 'pro/tkflld-pro.php' );

require_once TKFLLD_DIR . 'inc/functions.php';
require_once TKFLLD_DIR . 'inc/frontend.php';
require_once TKFLLD_DIR . 'inc/answers.php';
require_once TKFLLD_DIR . 'inc/analytics.php';
require_once TKFLLD_DIR . 'inc/learner-results.php';
require_once TKFLLD_DIR . 'inc/elementor.php';
require_once TKFLLD_DIR . 'inc/modules.php';

if ( $tkflld_pro ) {
	require_once TKFLLD_DIR . 'pro/tkflld-pro.php';
}

if ( is_admin() ) {
	require_once TKFLLD_DIR . 'inc/admin.php';
}

register_activation_hook( __FILE__, 'tkflld_activate' );
register_deactivation_hook( __FILE__, 'tkflld_deactivate' );
