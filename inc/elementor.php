<?php
/**
 * Elementor integration: "My Quiz Results" widget.
 *
 * Loaded only when Elementor fires its widget registration hook, so the plugin has no hard
 * dependency on Elementor.
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the widget category and widget.
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
 */
function tkflld_register_elementor_widgets( $widgets_manager ) {
	require_once TKFLLD_DIR . 'inc/elementor-widget-results.php';
	if ( method_exists( $widgets_manager, 'register' ) ) {
		$widgets_manager->register( new TKFLLD_Elementor_Results_Widget() );
	} else {
		$widgets_manager->register_widget_type( new TKFLLD_Elementor_Results_Widget() ); // Elementor < 3.5.
	}
}
add_action( 'elementor/widgets/register', 'tkflld_register_elementor_widgets' );
