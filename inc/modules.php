<?php
/**
 * Module registry. Pro features live in pro/modules/<name>/module.php and register here.
 * The free plugin only reads the registry (to show the Pro screen); it never contains Pro code.
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registered modules (id => definition).
 *
 * @param array|null $add Module definition to add (internal use by tkflld_register_module()).
 * @return array
 */
function tkflld_modules( $add = null ) {
	static $modules = array();
	if ( is_array( $add ) && ! empty( $add['id'] ) ) {
		$modules[ sanitize_key( $add['id'] ) ] = $add;
	}
	return $modules;
}

/**
 * Register a module. Call from pro/modules/<name>/module.php.
 *
 * @param array $module id, title, desc, boot (callable), default (bool), settings_tab (optional tab slug).
 */
function tkflld_register_module( $module ) {
	$module = wp_parse_args(
		$module,
		array(
			'id'      => '',
			'title'   => '',
			'desc'    => '',
			'boot'    => null,
			'default' => true,
			'tab'     => '',
		)
	);
	tkflld_modules( $module );
}

/**
 * Is a module switched on? (Modules are on by default.)
 *
 * @param string $id Module id.
 * @return bool
 */
function tkflld_module_enabled( $id ) {
	$states  = (array) get_option( 'tkflld_modules', array() );
	$modules = tkflld_modules();
	if ( isset( $states[ $id ] ) ) {
		return '1' === (string) $states[ $id ];
	}
	return isset( $modules[ $id ] ) ? ! empty( $modules[ $id ]['default'] ) : false;
}

/**
 * Include every pro/modules/<name>/module.php so modules can register themselves.
 */
function tkflld_discover_modules() {
	$files = glob( TKFLLD_DIR . 'pro/modules/*/module.php' );
	if ( ! $files ) {
		return;
	}
	foreach ( $files as $file ) {
		require_once $file;
	}
}

/**
 * Boot enabled modules (after all plugins, including LearnDash, have loaded).
 */
function tkflld_boot_modules() {
	foreach ( tkflld_modules() as $id => $module ) {
		if ( tkflld_module_enabled( $id ) && is_callable( $module['boot'] ) ) {
			call_user_func( $module['boot'] );
		}
	}
}

/**
 * Roadmap shown in the free plugin's Pro screen. Only "available" items ship in the Pro package today.
 *
 * @return array[] title, desc, status (available|soon).
 */
function tkflld_pro_catalog() {
	return array(
		array(
			'title'  => __( 'Certificates: unique IDs, verification, expiry', 'toolkit-for-learndash-lms' ),
			'desc'   => __( 'Every LearnDash certificate gets a unique ID and a public verification page. Email on issue, expiry and renewal reminders, revoke and reissue, bulk issue, LinkedIn "add to profile" link, CSV export and webhook.', 'toolkit-for-learndash-lms' ),
			'status' => 'available',
		),
		array(
			'title'  => __( 'Per-question timers', 'toolkit-for-learndash-lms' ),
			'desc'   => __( 'Time limit per question with auto-advance.', 'toolkit-for-learndash-lms' ),
			'status' => 'soon',
		),
		array(
			'title'  => __( 'Tolerant answers and partial credit', 'toolkit-for-learndash-lms' ),
			'desc'   => __( 'Accept accents and small typos; award partial credit for multi-part answers.', 'toolkit-for-learndash-lms' ),
			'status' => 'soon',
		),
		array(
			'title'  => __( 'CSV question import / export', 'toolkit-for-learndash-lms' ),
			'desc'   => __( 'Write quizzes in a spreadsheet and bulk edit questions.', 'toolkit-for-learndash-lms' ),
			'status' => 'soon',
		),
		array(
			'title'  => __( 'Advanced analytics and scheduled reports', 'toolkit-for-learndash-lms' ),
			'desc'   => __( 'Per-learner and per-group reports, weekly email digests.', 'toolkit-for-learndash-lms' ),
			'status' => 'soon',
		),
		array(
			'title'  => __( 'Webhooks and integrations', 'toolkit-for-learndash-lms' ),
			'desc'   => __( 'Zapier / Make, Slack, WooCommerce and Google Sheets.', 'toolkit-for-learndash-lms' ),
			'status' => 'soon',
		),
	);
}
