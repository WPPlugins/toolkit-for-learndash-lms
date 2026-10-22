<?php
/**
 * Core helpers: options, skins, LearnDash detection, upgrade routine.
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values for every setting. Checkbox settings are "on" when present and non-empty
 * (this is the same storage format 1.x used, so existing sites keep their settings).
 *
 * @return array
 */
function tkflld_defaults() {
	return array(
		'skin'           => 'default',
		'primary'        => '#2563eb',
		'accent'         => '#16a34a',
		'danger'         => '#dc2626',
		'radius'         => '10',
		'font_scale'     => '100',
		'font_family'    => '',
		'feedback_high'  => '',
		'feedback_mid'   => '',
		'feedback_low'   => '',
	);
}

/**
 * Checkbox-type settings and their labels, grouped for the admin screen.
 *
 * @return array
 */
function tkflld_toggle_groups() {
	return array(
		'hide'     => array(
			'title' => __( 'Hide page elements', 'toolkit-for-learndash-lms' ),
			'items' => array(
				'post_title'  => __( 'Hide post title', 'toolkit-for-learndash-lms' ),
				'postmeta'    => __( 'Hide post meta / author meta', 'toolkit-for-learndash-lms' ),
				'breadcrumbs' => __( 'Hide breadcrumbs on quizzes', 'toolkit-for-learndash-lms' ),
				'start'       => __( 'Hide Start button', 'toolkit-for-learndash-lms' ),
				'back'        => __( 'Hide Back button', 'toolkit-for-learndash-lms' ),
				'next'        => __( 'Hide Next / Finish button', 'toolkit-for-learndash-lms' ),
				'restart'     => __( 'Hide Restart Quiz button', 'toolkit-for-learndash-lms' ),
				'view'        => __( 'Hide View Questions button', 'toolkit-for-learndash-lms' ),
				'continue'    => __( 'Hide Continue button', 'toolkit-for-learndash-lms' ),
				'print'       => __( 'Hide Print Certificate button', 'toolkit-for-learndash-lms' ),
				'results'     => __( 'Hide results heading / text', 'toolkit-for-learndash-lms' ),
			),
		),
		'behavior' => array(
			'title' => __( 'Quiz behaviour', 'toolkit-for-learndash-lms' ),
			'items' => array(
				'high_contrast' => __( 'High-contrast mode (stronger borders and text, easier to read)', 'toolkit-for-learndash-lms' ),
				'pointer'     => __( 'Pointer cursor on answer list items', 'toolkit-for-learndash-lms' ),
				'progress'    => __( 'Show a progress bar while taking a quiz', 'toolkit-for-learndash-lms' ),
				'feedback'    => __( 'Show an encouraging message on the results screen (edit the messages below)', 'toolkit-for-learndash-lms' ),
				'keyboard'    => __( 'Press Enter in a fill-in-the-blank field to go to the next question', 'toolkit-for-learndash-lms' ),
				'ci'          => __( 'Force case sensitivity for fill-in-the-blank answers', 'toolkit-for-learndash-lms' ),
				'cic'         => __( 'Show correct answers exactly as typed in the editor when "View Questions" is clicked', 'toolkit-for-learndash-lms' ),
			),
		),
		'advanced' => array(
			'title' => __( 'Advanced', 'toolkit-for-learndash-lms' ),
			'items' => array(
				'load_everywhere' => __( 'Load skin assets on every page (use if quizzes are embedded in unusual places)', 'toolkit-for-learndash-lms' ),
				'delete_data'     => __( 'Delete all plugin settings when the plugin is uninstalled', 'toolkit-for-learndash-lms' ),
			),
		),
	);
}

/**
 * Registered skins.
 *
 * @return array slug => array( label, description, file )
 */
function tkflld_skins() {
	$skins = array(
		'default'  => array(
			'label' => __( 'Default', 'toolkit-for-learndash-lms' ),
			'desc'  => __( 'LearnDash as it ships, no extra styling.', 'toolkit-for-learndash-lms' ),
		),
		'standard' => array(
			'label' => __( 'Standard', 'toolkit-for-learndash-lms' ),
			'desc'  => __( 'Green bordered card with soft highlights.', 'toolkit-for-learndash-lms' ),
		),
		'flipper'  => array(
			'label' => __( 'Flipper', 'toolkit-for-learndash-lms' ),
			'desc'  => __( 'Flip-card look for answers.', 'toolkit-for-learndash-lms' ),
		),
		'modern'   => array(
			'label' => __( 'Modern', 'toolkit-for-learndash-lms' ),
			'desc'  => __( 'Clean cards, rounded buttons. Uses your colours below.', 'toolkit-for-learndash-lms' ),
		),
		'dark'     => array(
			'label' => __( 'Dark', 'toolkit-for-learndash-lms' ),
			'desc'  => __( 'Dark surface with high-contrast text. Uses your colours below.', 'toolkit-for-learndash-lms' ),
		),
	);

	/**
	 * Filter the available skins. A custom skin needs a CSS file at skins/css/{slug}.css
	 * or a 'url' key pointing to a stylesheet.
	 */
	return apply_filters( 'tkflld_skins', $skins );
}

/**
 * Get one option, with defaults.
 *
 * @param string $key     Option key.
 * @param mixed  $default Fallback.
 * @return mixed
 */
function tkflld_opt( $key, $default = '' ) {
	global $tkflld_options;
	$defaults = tkflld_defaults();
	if ( isset( $tkflld_options[ $key ] ) && '' !== $tkflld_options[ $key ] ) {
		return $tkflld_options[ $key ];
	}
	if ( '' !== $default ) {
		return $default;
	}
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
}

/**
 * Is a checkbox setting on?
 *
 * @param string $key Setting key.
 * @return bool
 */
function tkflld_on( $key ) {
	global $tkflld_options;
	return ! empty( $tkflld_options[ $key ] );
}

/**
 * Is LearnDash active?
 *
 * @return bool
 */
function tkflld_learndash_active() {
	return defined( 'LEARNDASH_VERSION' ) || class_exists( 'SFWD_LMS' );
}

/**
 * LearnDash post types where skins and quiz tweaks apply.
 *
 * @return string[]
 */
function tkflld_post_types() {
	return array( 'sfwd-quiz', 'sfwd-lessons', 'sfwd-topic', 'sfwd-courses' );
}

/**
 * Sanitise and persist the settings posted from the admin form.
 *
 * @param array $raw Raw posted values.
 * @return array Clean options.
 */
function tkflld_sanitize_options( $raw ) {
	$raw   = is_array( $raw ) ? wp_unslash( $raw ) : array();
	$clean = array();
	$skins = tkflld_skins();

	foreach ( tkflld_toggle_groups() as $group ) {
		foreach ( array_keys( $group['items'] ) as $key ) {
			if ( ! empty( $raw[ $key ] ) ) {
				$clean[ $key ] = '1';
			}
		}
	}

	$skin          = isset( $raw['skin'] ) ? sanitize_key( $raw['skin'] ) : 'default';
	$clean['skin'] = isset( $skins[ $skin ] ) ? $skin : 'default';

	foreach ( array( 'primary', 'accent', 'danger' ) as $color_key ) {
		$value = isset( $raw[ $color_key ] ) ? sanitize_hex_color( $raw[ $color_key ] ) : '';
		$clean[ $color_key ] = $value ? $value : tkflld_defaults()[ $color_key ];
	}

	$clean['radius']     = (string) max( 0, min( 32, isset( $raw['radius'] ) ? absint( $raw['radius'] ) : 10 ) );
	$clean['font_scale'] = (string) max( 80, min( 140, isset( $raw['font_scale'] ) ? absint( $raw['font_scale'] ) : 100 ) );

	$font = isset( $raw['font_family'] ) ? sanitize_text_field( $raw['font_family'] ) : '';
	// Allow only characters valid in a font stack, so the value can never break out of a CSS declaration.
	$clean['font_family'] = preg_replace( '/[^A-Za-z0-9 ,\'"\-]/', '', $font );

	foreach ( array( 'feedback_high', 'feedback_mid', 'feedback_low' ) as $fb_key ) {
		$text = isset( $raw[ $fb_key ] ) ? sanitize_textarea_field( $raw[ $fb_key ] ) : '';
		$clean[ $fb_key ] = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 300 ) : substr( $text, 0, 300 );
	}

	return $clean;
}

/**
 * Presets for the quick start screen: each sets the checkbox options (themes/colours are chosen separately).
 *
 * @return array slug => array( label, desc, options )
 */
function tkflld_presets() {
	return array(
		'practice' => array(
			'label'   => __( 'Friendly practice', 'toolkit-for-learndash-lms' ),
			'desc'    => __( 'Progress bar, Enter to continue, encouraging messages and answers shown as typed. Good for self-study.', 'toolkit-for-learndash-lms' ),
			'options' => array( 'progress', 'keyboard', 'feedback', 'cic', 'pointer' ),
		),
		'exam'     => array(
			'label'   => __( 'Strict exam', 'toolkit-for-learndash-lms' ),
			'desc'    => __( 'Hides Back, Restart and View Questions, forces case-sensitive blanks and shows a progress bar.', 'toolkit-for-learndash-lms' ),
			'options' => array( 'progress', 'back', 'restart', 'view', 'ci', 'breadcrumbs' ),
		),
		'minimal'  => array(
			'label'   => __( 'Clean and minimal', 'toolkit-for-learndash-lms' ),
			'desc'    => __( 'Removes titles, breadcrumbs and post meta around quizzes for a distraction-free page.', 'toolkit-for-learndash-lms' ),
			'options' => array( 'post_title', 'postmeta', 'breadcrumbs', 'pointer' ),
		),
	);
}

/**
 * Default feedback messages (used when the editable fields are empty).
 *
 * @return array
 */
function tkflld_default_feedback() {
	return array(
		'high' => __( 'Excellent work! You really know this material.', 'toolkit-for-learndash-lms' ),
		'mid'  => __( 'Good effort! Review the questions you missed and try again.', 'toolkit-for-learndash-lms' ),
		'low'  => __( 'Keep going. Review the lesson and give it another try.', 'toolkit-for-learndash-lms' ),
	);
}

/**
 * Activation: nothing to create, but record the install and migrate.
 */
function tkflld_activate() {
	tkflld_maybe_upgrade();
}

/**
 * Deactivation: stop scheduled jobs added by modules.
 */
function tkflld_deactivate() {
	wp_clear_scheduled_hook( 'tkflld_cert_daily' );
}

/**
 * One-time upgrade routine, runs when the stored version differs from the code version.
 */
function tkflld_maybe_upgrade() {
	$stored = get_option( 'tkflld_version', '' );
	if ( TKFLLD_VERSION === $stored ) {
		return;
	}

	// Existing installs have already configured the plugin; only brand-new sites get the Quick start prompt.
	if ( '' !== $stored || get_option( 'tkflld_options', false ) ) {
		update_option( 'tkflld_wizard_done', 1 );
	}

	// 1.x patched LearnDash core files on disk and tracked it with these options. 2.x never does that.
	delete_option( 'tkflld_learn_dash_update_flag' );
	delete_option( 'tkfld_last_learn_dash_version' );

	$options = get_option( 'tkflld_options', array() );
	if ( is_array( $options ) ) {
		$merged = array_merge( tkflld_defaults(), $options );
		if ( empty( $merged['skin'] ) || ! array_key_exists( $merged['skin'], tkflld_skins() ) ) {
			$merged['skin'] = 'default';
		}
		update_option( 'tkflld_options', $merged );
	}

	update_option( 'tkflld_version', TKFLLD_VERSION );
}
add_action( 'admin_init', 'tkflld_maybe_upgrade' );

/**
 * Load translations.
 */
function tkflld_load_textdomain() {
	load_plugin_textdomain( 'toolkit-for-learndash-lms', false, dirname( plugin_basename( TKFLLD_FILE ) ) . '/languages' );
}
add_action( 'init', 'tkflld_load_textdomain' );

/**
 * Case sensitivity for fill-in-the-blank answers, through LearnDash's own filter.
 * (1.x edited LearnDash source files for this; that is no longer needed or done.)
 */
add_filter(
	'learndash_quiz_question_cloze_answers_to_lowercase',
	function () {
		return ! tkflld_on( 'ci' );
	}
);
add_filter( 'admin_body_class', function ( $classes ) {
	if (
		isset( $_GET['page'], $_GET['tab'] ) &&
		$_GET['page'] === 'tkflld'
	) {
		$classes .= ' tkflld-page';
	}
	return $classes;
} );