<?php
/**
 * Front-end: skin loading, CSS variables, element hiding, quiz UX script.
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Should plugin assets load on this request?
 *
 * @return bool
 */
function tkflld_should_load_assets() {
	if ( tkflld_on( 'load_everywhere' ) ) {
		return true;
	}

	$load = false;
	if ( is_singular( tkflld_post_types() ) ) {
		$load = true;
	} elseif ( is_singular() ) {
		$post = get_post();
		if ( $post instanceof WP_Post ) {
			foreach ( array( 'ld_quiz', 'ld_course_content', 'ld_lesson_list', 'ld_topic_list', 'learndash_course_content', 'tkflld_my_quiz_results' ) as $shortcode ) {
				if ( has_shortcode( $post->post_content, $shortcode ) ) {
					$load = true;
					break;
				}
			}
			if ( ! $load && false !== strpos( $post->post_content, 'wp:learndash/' ) ) {
				$load = true;
			}
		}
	}

	/**
	 * Filter whether Toolkit assets load on the current request.
	 *
	 * @param bool $load Whether to load.
	 */
	return (bool) apply_filters( 'tkflld_load_front_assets', $load );
}

/**
 * Which skin applies to the current request (a quiz can override the global skin).
 *
 * @return string
 */
function tkflld_current_skin() {
	$skins = tkflld_skins();
	$skin  = tkflld_opt( 'skin' );

	if ( is_singular( 'sfwd-quiz' ) ) {
		$override = get_post_meta( get_queried_object_id(), '_tkflld_skin', true );
		if ( $override && isset( $skins[ $override ] ) ) {
			$skin = $override;
		}
	}

	return isset( $skins[ $skin ] ) ? $skin : 'default';
}

/**
 * Enqueue only the shared base stylesheet and colour variables.
 * Used by the shortcode, block and Elementor widget so they look right on any page, in any builder.
 */
function tkflld_enqueue_base() {
	static $done = false;
	wp_enqueue_style( 'tkflld-base', TKFLLD_URL . 'css/front.css', array(), TKFLLD_VERSION );
	if ( ! $done ) {
		wp_add_inline_style( 'tkflld-base', tkflld_variables_css() );
		$done = true;
	}
}

/**
 * Enqueue skin, variables and script.
 */
function tkflld_enqueue_front() {
	if ( ! tkflld_should_load_assets() ) {
		return;
	}

	$skins = tkflld_skins();
	$skin  = tkflld_current_skin();

	// Shared base (progress bar, focus rings, reduced-motion handling).
	tkflld_enqueue_base();

	if ( 'default' !== $skin ) {
		$skin_url = isset( $skins[ $skin ]['url'] ) ? $skins[ $skin ]['url'] : TKFLLD_URL . 'skins/css/' . $skin . '.css';
		wp_enqueue_style( 'tkflld-skin', $skin_url, array( 'tkflld-base' ), TKFLLD_VERSION );
	}

	wp_add_inline_style( 'tkflld-base', tkflld_hide_css() );

	wp_enqueue_script( 'tkflld-front', TKFLLD_URL . 'js/front-scripts.js', array( 'jquery' ), TKFLLD_VERSION, true );
	wp_localize_script(
		'tkflld-front',
		'tkflld',
		array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'tkflld_answers' ),
			'cic'      => tkflld_on( 'cic' ),
			'progress' => tkflld_on( 'progress' ),
			'keyboard' => tkflld_on( 'keyboard' ),
			'feedback' => tkflld_on( 'feedback' ) ? tkflld_feedback_messages() : null,
			'i18n'     => array(
				/* translators: 1: current question number, 2: total number of questions */
				'progress' => __( 'Question %1$s of %2$s', 'toolkit-for-learndash-lms' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'tkflld_enqueue_front' );

/**
 * Feedback messages: editable text, falling back to the defaults.
 *
 * @return array high|mid|low
 */
function tkflld_feedback_messages() {
	$defaults = tkflld_default_feedback();
	$out      = array();
	foreach ( array( 'high', 'mid', 'low' ) as $level ) {
		$text         = tkflld_opt( 'feedback_' . $level );
		$out[ $level ] = $text ? $text : $defaults[ $level ];
	}
	return $out;
}

/**
 * CSS custom properties from the colour editor.
 *
 * @return string
 */
function tkflld_variables_css() {
	$font = tkflld_opt( 'font_family' );
	$css  = ':root{';
	$css .= '--tkflld-primary:' . sanitize_hex_color( tkflld_opt( 'primary' ) ) . ';';
	$css .= '--tkflld-accent:' . sanitize_hex_color( tkflld_opt( 'accent' ) ) . ';';
	$css .= '--tkflld-danger:' . sanitize_hex_color( tkflld_opt( 'danger' ) ) . ';';
	$css .= '--tkflld-radius:' . absint( tkflld_opt( 'radius' ) ) . 'px;';
	$css .= '--tkflld-font-scale:' . ( absint( tkflld_opt( 'font_scale' ) ) / 100 ) . ';';
	if ( $font ) {
		$css .= '--tkflld-font:' . $font . ';';
	}
	$css .= "}\n";
	return $css;
}

/**
 * CSS to hide elements chosen in settings.
 *
 * @return string
 */
function tkflld_hide_css() {
	$rules = array(
		'post_title'  => '.single-sfwd-quiz .entry-title',
		'breadcrumbs' => '.single-sfwd-quiz .ld-breadcrumbs',
		'postmeta'    => '.single-sfwd-quiz .post-meta-wrapper, .single-sfwd-quiz .post-meta',
		'start'       => 'input[name="startQuiz"].wpProQuiz_button',
		'next'        => 'input[name="next"].wpProQuiz_button',
		'back'        => 'input[name="back"].wpProQuiz_button',
		'results'     => 'h4.wpProQuiz_header',
		'view'        => 'input[name="reShowQuestion"].wpProQuiz_button',
		'restart'     => 'input[name="restartQuiz"].wpProQuiz_button',
		'print'       => '.wpProQuiz_certificate',
		'continue'    => '.quiz_continue_link',
	);

	$css = '';
	foreach ( $rules as $option => $selector ) {
		if ( tkflld_on( $option ) ) {
			$css .= $selector . '{display:none !important;}' . "\n";
		}
	}
	if ( tkflld_on( 'pointer' ) ) {
		$css .= '.wpProQuiz_content .wpProQuiz_questionListItem label{cursor:pointer;}' . "\n";
	}
	return $css;
}

/**
 * Body classes so themes and custom CSS can target the active skin.
 *
 * @param array $classes Existing classes.
 * @return array
 */
function tkflld_body_class( $classes ) {
	if ( tkflld_should_load_assets() ) {
		$classes[] = 'tkflld-skin-' . tkflld_current_skin();
		if ( tkflld_on( 'high_contrast' ) ) {
			$classes[] = 'tkflld-high-contrast';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'tkflld_body_class' );
