<?php
/**
 * Admin: settings screen, per-quiz skin box, tools (export/import/reset).
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the settings page under LearnDash (or Settings when LearnDash menu is absent).
 */
function tkflld_admin_menu() {
	$title = __( 'Toolkit', 'toolkit-for-learndash-lms' );
	$cap   = tkflld_capability();

	if ( tkflld_learndash_active() ) {
		add_submenu_page( 'learndash-lms', __( 'Toolkit for LearnDash', 'toolkit-for-learndash-lms' ), $title, $cap, 'tkflld', 'tkflld_render_settings_page' );
	} else {
		add_options_page( __( 'Toolkit for LearnDash', 'toolkit-for-learndash-lms' ), $title, $cap, 'tkflld', 'tkflld_render_settings_page' );
	}
}
add_action( 'admin_menu', 'tkflld_admin_menu', 99 );

/**
 * Plugin list links.
 *
 * @param array $links Existing.
 * @return array
 */
function tkflld_plugin_links( $links ) {
	$settings = '<a href="' . esc_url( admin_url( 'admin.php?page=tkflld' ) ) . '">' . esc_html__( 'Settings', 'toolkit-for-learndash-lms' ) . '</a>';
	array_unshift( $links, $settings );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( TKFLLD_FILE ), 'tkflld_plugin_links' );

/**
 * Admin assets, only on our screen.
 *
 * @param string $hook Screen hook.
 */
function tkflld_admin_assets( $hook ) {
	
	$on_page = isset( $_GET['page'] ) && 'tkflld' === sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	
	if ( ! $on_page ) {
		return;
	}
	
	$css_file = TKFLLD_DIR . 'css/admin-styles.css'; // filesystem path
	
	wp_enqueue_style(
		'tkflld-admin',
		TKFLLD_URL . 'css/admin-styles.css',
		array(),
		file_exists( $css_file ) ? filemtime( $css_file ) : TKFLLD_VERSION
	);
	
	wp_enqueue_script( 'tkflld-admin', TKFLLD_URL . 'js/admin-scripts.js', array(), TKFLLD_VERSION, true );
	wp_localize_script(
		'tkflld-admin',
		'tkflldAdmin',
		array(
			'confirmReset' => __( 'Reset all Toolkit settings to their defaults?', 'toolkit-for-learndash-lms' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'tkflld_admin_assets' );

/**
 * Notice when LearnDash is missing.
 */
function tkflld_admin_notices() {
	if ( tkflld_learndash_active() || ! current_user_can( tkflld_capability() ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || false === strpos( $screen->id, 'tkflld' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' . esc_html__( 'LearnDash LMS is not active. Toolkit settings can be saved, but skins, answers and analytics only work with LearnDash.', 'toolkit-for-learndash-lms' ) . '</p></div>';
}
add_action( 'admin_notices', 'tkflld_admin_notices' );

/**
 * Save settings (nonce + capability checked, values whitelisted).
 */
function tkflld_handle_save() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to change these settings.', 'toolkit-for-learndash-lms' ), 403 );
	}
	check_admin_referer( 'tkflld_save_settings' );

	$raw = isset( $_POST['tkflld_options'] ) ? (array) $_POST['tkflld_options'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised in tkflld_sanitize_options().
	update_option( 'tkflld_options', tkflld_sanitize_options( $raw ) );

	wp_safe_redirect( add_query_arg( array( 'page' => 'tkflld', 'updated' => '1', 'tab' => tkflld_current_tab_from_post() ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_tkflld_save', 'tkflld_handle_save' );

/**
 * Tab to return to after saving.
 *
 * @return string
 */
function tkflld_current_tab_from_post() {
	$tab = isset( $_POST['tkflld_tab'] ) ? sanitize_key( wp_unslash( $_POST['tkflld_tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification
	return in_array( $tab, array( 'start', 'general', 'themes', 'analytics', 'tools', 'health', 'help', 'pro' ), true ) ? $tab : 'general';
}

/**
 * Reset to defaults.
 */
function tkflld_handle_reset() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'toolkit-for-learndash-lms' ), 403 );
	}
	check_admin_referer( 'tkflld_reset' );
	update_option( 'tkflld_options', tkflld_defaults() );
	wp_safe_redirect( add_query_arg( array( 'page' => 'tkflld', 'reset' => '1', 'tab' => 'tools' ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_tkflld_reset', 'tkflld_handle_reset' );

/**
 * Download settings as JSON.
 */
function tkflld_handle_export_settings() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'toolkit-for-learndash-lms' ), 403 );
	}
	check_admin_referer( 'tkflld_export_settings' );

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="tkflld-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
	echo wp_json_encode(
		array(
			'plugin'  => 'toolkit-for-learndash-lms',
			'version' => TKFLLD_VERSION,
			'options' => (array) get_option( 'tkflld_options', array() ),
		),
		JSON_PRETTY_PRINT
	);
	exit;
}
add_action( 'admin_post_tkflld_export_settings', 'tkflld_handle_export_settings' );

/**
 * Import settings from a JSON file (validated through the same sanitiser as the form).
 */
function tkflld_handle_import_settings() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'toolkit-for-learndash-lms' ), 403 );
	}
	check_admin_referer( 'tkflld_import_settings' );

	$redirect = add_query_arg( array( 'page' => 'tkflld', 'tab' => 'tools' ), admin_url( 'admin.php' ) );

	if ( empty( $_FILES['tkflld_import']['tmp_name'] ) || ! is_uploaded_file( $_FILES['tkflld_import']['tmp_name'] ) ) { // phpcs:ignore
		wp_safe_redirect( add_query_arg( 'import', 'missing', $redirect ) );
		exit;
	}

	$size = isset( $_FILES['tkflld_import']['size'] ) ? (int) $_FILES['tkflld_import']['size'] : 0;
	if ( $size > 100 * KB_IN_BYTES ) {
		wp_safe_redirect( add_query_arg( 'import', 'invalid', $redirect ) );
		exit;
	}

	$json = file_get_contents( $_FILES['tkflld_import']['tmp_name'] ); // phpcs:ignore
	$data = json_decode( (string) $json, true );

	if ( ! is_array( $data ) || empty( $data['options'] ) || ! is_array( $data['options'] ) || ( isset( $data['plugin'] ) && 'toolkit-for-learndash-lms' !== $data['plugin'] ) ) {
		wp_safe_redirect( add_query_arg( 'import', 'invalid', $redirect ) );
		exit;
	}

	update_option( 'tkflld_options', tkflld_sanitize_options( wp_slash( $data['options'] ) ) );
	wp_safe_redirect( add_query_arg( 'import', 'ok', $redirect ) );
	exit;
}
add_action( 'admin_post_tkflld_import_settings', 'tkflld_handle_import_settings' );

/* ------------------------------------------------------------------ */
/* Per-quiz skin override                                              */
/* ------------------------------------------------------------------ */

/**
 * Meta box on quizzes.
 */
function tkflld_add_meta_box() {
	add_meta_box( 'tkflld_quiz_skin', __( 'Toolkit: quiz theme', 'toolkit-for-learndash-lms' ), 'tkflld_meta_box_html', 'sfwd-quiz', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'tkflld_add_meta_box' );

/**
 * Meta box markup.
 *
 * @param WP_Post $post Quiz.
 */
function tkflld_meta_box_html( $post ) {
	$current = get_post_meta( $post->ID, '_tkflld_skin', true );
	wp_nonce_field( 'tkflld_quiz_skin', 'tkflld_quiz_skin_nonce' );
	echo '<p><label for="tkflld_quiz_skin_field">' . esc_html__( 'Theme for this quiz', 'toolkit-for-learndash-lms' ) . '</label></p>';
	echo '<select name="tkflld_quiz_skin" id="tkflld_quiz_skin_field" style="width:100%">';
	echo '<option value="">' . esc_html__( 'Use global setting', 'toolkit-for-learndash-lms' ) . '</option>';
	foreach ( tkflld_skins() as $slug => $skin ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $slug ), selected( $current, $slug, false ), esc_html( $skin['label'] ) );
	}
	echo '</select>';
}

/**
 * Save per-quiz skin.
 *
 * @param int $post_id Post ID.
 */
function tkflld_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['tkflld_quiz_skin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tkflld_quiz_skin_nonce'] ) ), 'tkflld_quiz_skin' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$skin = isset( $_POST['tkflld_quiz_skin'] ) ? sanitize_key( wp_unslash( $_POST['tkflld_quiz_skin'] ) ) : '';
	if ( $skin && isset( tkflld_skins()[ $skin ] ) ) {
		update_post_meta( $post_id, '_tkflld_skin', $skin );
	} else {
		delete_post_meta( $post_id, '_tkflld_skin' );
	}
}
add_action( 'save_post_sfwd-quiz', 'tkflld_save_meta_box' );

/* ------------------------------------------------------------------ */
/* Settings page                                                       */
/* ------------------------------------------------------------------ */

/**
 * Render the settings screen.
 */
function tkflld_render_settings_page() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		return;
	}

	$tabs = array(
		'start'     => __( 'Quick start', 'toolkit-for-learndash-lms' ),
		'general'   => __( 'General', 'toolkit-for-learndash-lms' ),
		'themes'    => __( 'Themes', 'toolkit-for-learndash-lms' ),
		'analytics' => __( 'Analytics', 'toolkit-for-learndash-lms' ),
		'tools'     => __( 'Tools', 'toolkit-for-learndash-lms' ),
		'health'    => __( 'Health', 'toolkit-for-learndash-lms' ),
		'help'      => __( 'Help', 'toolkit-for-learndash-lms' ),
	);
	// Modules can add tabs (for example Certificates) and render them on tkflld_render_tab_{slug}.
	$tabs['pro'] = $GLOBALS['tkflld_pro'] ? __( 'Pro', 'toolkit-for-learndash-lms' ) : __( 'Go Pro', 'toolkit-for-learndash-lms' );
	$tabs = apply_filters( 'tkflld_admin_tabs', $tabs );
	$default = get_option( 'tkflld_wizard_done' ) ? 'general' : 'start';
	$active  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! isset( $tabs[ $active ] ) ) {
		$active = 'general';
	}
	?>
	<div class="wrap tkflld-wrap">
		<h1>
			<?php esc_html_e( 'Toolkit for LearnDash LMS', 'toolkit-for-learndash-lms' ); ?>
			<span class="tkflld-version">v<?php echo esc_html( TKFLLD_VERSION ); ?></span>
		</h1>

		<?php tkflld_render_flash(); ?>

		<nav class="nav-tab-wrapper tkflld-tabs" role="tablist">
			<?php foreach ( $tabs as $slug => $label ) : ?>
				<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'tkflld', 'tab' => $slug ), admin_url( 'admin.php' ) ) ); ?>"
					class="nav-tab<?php echo $slug === $active ? ' nav-tab-active' : ''; ?>"
					role="tab" aria-selected="<?php echo $slug === $active ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php
		if ( has_action( 'tkflld_render_tab_' . $active ) ) {
			do_action( 'tkflld_render_tab_' . $active );
			echo '</div>';
			return;
		}

		switch ( $active ) {
			case 'pro':
				tkflld_render_pro_tab();
				break;
			case 'start':
				tkflld_render_start_tab();
				break;
			case 'health':
				tkflld_render_health_tab();
				break;
			case 'themes':
				tkflld_render_form_open( 'themes' );
				tkflld_render_themes_tab();
				tkflld_render_form_close();
				break;
			case 'analytics':
				tkflld_render_analytics_tab();
				break;
			case 'tools':
				tkflld_render_tools_tab();
				break;
			case 'help':
				tkflld_render_help_tab();
				break;
			default:
				tkflld_render_form_open( 'general' );
				tkflld_render_general_tab();
				tkflld_render_form_close();
		}
		?>
	</div>
	<?php
}

/**
 * Status messages after redirects.
 */
function tkflld_render_flash() {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_GET['updated'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'toolkit-for-learndash-lms' ) . '</p></div>';
	}
	if ( isset( $_GET['reset'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings reset to defaults.', 'toolkit-for-learndash-lms' ) . '</p></div>';
	}
	if ( isset( $_GET['import'] ) ) {
		$state = sanitize_key( wp_unslash( $_GET['import'] ) );
		if ( 'ok' === $state ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings imported.', 'toolkit-for-learndash-lms' ) . '</p></div>';
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Import failed: please choose a settings file exported from this plugin.', 'toolkit-for-learndash-lms' ) . '</p></div>';
		}
	}
	// phpcs:enable
}

/**
 * Open a settings form.
 *
 * @param string $tab Tab slug.
 */
function tkflld_render_form_open( $tab ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tkflld-form">';
	echo '<input type="hidden" name="action" value="tkflld_save" />';
	echo '<input type="hidden" name="tkflld_tab" value="' . esc_attr( $tab ) . '" />';
	wp_nonce_field( 'tkflld_save_settings' );
	// On the tab that does not show every field, carry the other values through so saving never wipes them.
	tkflld_render_carry_fields( $tab );
}

/**
 * Hidden inputs for settings that are not shown on this tab.
 *
 * @param string $tab Tab slug.
 */
function tkflld_render_carry_fields( $tab ) {
	global $tkflld_options;

	if ( 'general' === $tab ) {
		$visible = array( 'feedback_high', 'feedback_mid', 'feedback_low' );
		foreach ( tkflld_toggle_groups() as $group ) {
			$visible = array_merge( $visible, array_keys( $group['items'] ) );
		}
	} else {
		$visible = array( 'skin', 'primary', 'accent', 'danger', 'radius', 'font_scale', 'font_family' );
	}

	foreach ( (array) $tkflld_options as $key => $value ) {
		if ( in_array( $key, $visible, true ) || ! is_scalar( $value ) ) {
			continue;
		}
		printf( '<input type="hidden" name="tkflld_options[%s]" value="%s" />', esc_attr( $key ), esc_attr( $value ) );
	}
}

/**
 * Close a settings form.
 */
function tkflld_render_form_close() {
	echo '<p class="submit"><button type="submit" class="button button-primary button-large">' . esc_html__( 'Save changes', 'toolkit-for-learndash-lms' ) . '</button></p>';
	echo '</form>';
}

/**
 * General tab.
 */
function tkflld_render_general_tab() {
	foreach ( tkflld_toggle_groups() as $group ) {
		echo '<div class="tkflld-card"><h2>' . esc_html( $group['title'] ) . '</h2><ul class="tkflld-toggles">';
		foreach ( $group['items'] as $key => $label ) {
			printf(
				'<li><label><input type="checkbox" name="tkflld_options[%1$s]" value="1"%2$s /> %3$s</label></li>',
				esc_attr( $key ),
				checked( tkflld_on( $key ), true, false ),
				esc_html( $label )
			);
		}
		echo '</ul></div>';
	}
	$defaults = tkflld_default_feedback();
	echo '<div class="tkflld-card"><h2>' . esc_html__( 'Results messages', 'toolkit-for-learndash-lms' ) . '</h2>';
	echo '<p class="description">' . esc_html__( 'Shown above the score when "Show an encouraging message" is on. Leave blank to use the default.', 'toolkit-for-learndash-lms' ) . '</p>';
	$levels = array(
		'high' => __( '80% or more', 'toolkit-for-learndash-lms' ),
		'mid'  => __( '50% to 79%', 'toolkit-for-learndash-lms' ),
		'low'  => __( 'Below 50%', 'toolkit-for-learndash-lms' ),
	);
	foreach ( $levels as $level => $label ) {
		printf(
			'<p><label>%1$s<br /><textarea name="tkflld_options[feedback_%2$s]" rows="2" maxlength="300" class="large-text" placeholder="%3$s">%4$s</textarea></label></p>',
			esc_html( $label ),
			esc_attr( $level ),
			esc_attr( $defaults[ $level ] ),
			esc_textarea( tkflld_opt( 'feedback_' . $level ) )
		);
	}
	echo '</div>';
	echo '<p class="description">' . esc_html__( 'Case sensitivity uses LearnDash\'s own filter. Toolkit no longer edits LearnDash files.', 'toolkit-for-learndash-lms' ) . '</p>';
}

/**
 * Themes tab: skin picker + colour editor + live preview.
 */
function tkflld_render_themes_tab() {
	$current = tkflld_opt( 'skin' );
	echo '<div class="tkflld-card"><h2>' . esc_html__( 'Choose a theme', 'toolkit-for-learndash-lms' ) . '</h2><div class="tkflld-skins">';
	foreach ( tkflld_skins() as $slug => $skin ) {
		$img = TKFLLD_DIR . 'skins/img/' . $slug . '.png';
		echo '<label class="tkflld-skin' . ( $slug === $current ? ' is-active' : '' ) . '">';
		printf( '<input type="radio" name="tkflld_options[skin]" value="%s"%s />', esc_attr( $slug ), checked( $slug, $current, false ) );
		if ( file_exists( $img ) ) {
			echo '<img src="' . esc_url( TKFLLD_URL . 'skins/img/' . $slug . '.png' ) . '" alt="" />';
		} else {
			echo '<span class="tkflld-skin__swatch tkflld-skin__swatch--' . esc_attr( $slug ) . '" aria-hidden="true"></span>';
		}
		echo '<strong>' . esc_html( $skin['label'] ) . '</strong><small>' . esc_html( $skin['desc'] ) . '</small></label>';
	}
	echo '</div></div>';

	echo '<div class="tkflld-card"><h2>' . esc_html__( 'Colour & type editor', 'toolkit-for-learndash-lms' ) . '</h2>';
	echo '<p class="description">' . esc_html__( 'Applied by the Modern and Dark themes, the progress bar and the results table. You can also override the theme for a single quiz from the quiz edit screen.', 'toolkit-for-learndash-lms' ) . '</p>';
	echo '<div class="tkflld-editor"><div class="tkflld-editor__fields">';

	$colors = array(
		'primary' => __( 'Primary (buttons, progress)', 'toolkit-for-learndash-lms' ),
		'accent'  => __( 'Correct answer', 'toolkit-for-learndash-lms' ),
		'danger'  => __( 'Incorrect answer', 'toolkit-for-learndash-lms' ),
	);
	foreach ( $colors as $key => $label ) {
		printf(
			'<p><label>%1$s<br /><input type="color" name="tkflld_options[%2$s]" value="%3$s" data-var="--tkflld-%2$s" /></label></p>',
			esc_html( $label ),
			esc_attr( $key ),
			esc_attr( tkflld_opt( $key ) )
		);
	}
	printf(
		'<p><label>%s<br /><input type="range" min="0" max="32" name="tkflld_options[radius]" value="%d" data-var="--tkflld-radius" data-unit="px" /> <output>%d</output>px</label></p>',
		esc_html__( 'Corner radius', 'toolkit-for-learndash-lms' ),
		(int) tkflld_opt( 'radius' ),
		(int) tkflld_opt( 'radius' )
	);
	printf(
		'<p><label>%s<br /><input type="range" min="80" max="140" step="5" name="tkflld_options[font_scale]" value="%d" data-var="--tkflld-font-scale" data-scale="100" /> <output>%d</output>%%</label></p>',
		esc_html__( 'Text size', 'toolkit-for-learndash-lms' ),
		(int) tkflld_opt( 'font_scale' ),
		(int) tkflld_opt( 'font_scale' )
	);
	printf(
		'<p><label>%s<br /><input type="text" class="regular-text" name="tkflld_options[font_family]" value="%s" placeholder="Georgia, serif" /></label></p>',
		esc_html__( 'Font family (optional)', 'toolkit-for-learndash-lms' ),
		esc_attr( tkflld_opt( 'font_family' ) )
	);
	echo '</div>';

	$style = sprintf(
		'--tkflld-primary:%s;--tkflld-accent:%s;--tkflld-danger:%s;--tkflld-radius:%dpx;--tkflld-font-scale:%s;',
		esc_attr( tkflld_opt( 'primary' ) ),
		esc_attr( tkflld_opt( 'accent' ) ),
		esc_attr( tkflld_opt( 'danger' ) ),
		(int) tkflld_opt( 'radius' ),
		esc_attr( (string) ( (int) tkflld_opt( 'font_scale' ) / 100 ) )
	);
	?>
	<div class="tkflld-preview" style="<?php echo esc_attr( $style ); ?>" aria-label="<?php esc_attr_e( 'Live preview', 'toolkit-for-learndash-lms' ); ?>">
		<div class="tkflld-preview__bar"><span style="width:40%"></span></div>
		<p class="tkflld-preview__q"><?php esc_html_e( 'Which planet is known as the Red Planet?', 'toolkit-for-learndash-lms' ); ?></p>
		<div class="tkflld-preview__a is-correct"><?php esc_html_e( 'Mars', 'toolkit-for-learndash-lms' ); ?></div>
		<div class="tkflld-preview__a is-wrong"><?php esc_html_e( 'Venus', 'toolkit-for-learndash-lms' ); ?></div>
		<div class="tkflld-preview__a"><?php esc_html_e( 'Jupiter', 'toolkit-for-learndash-lms' ); ?></div>
		<button type="button" class="tkflld-preview__btn"><?php esc_html_e( 'Next', 'toolkit-for-learndash-lms' ); ?></button>
	</div>
	<?php
	echo '</div></div>';
}

/**
 * Analytics tab.
 */
function tkflld_render_analytics_tab() {
	echo '<div class="tkflld-card"><h2>' . esc_html__( 'Quiz analytics', 'toolkit-for-learndash-lms' ) . '</h2>';

	if ( ! tkflld_learndash_active() || ! tkflld_analytics_available() ) {
		echo '<p>' . esc_html__( 'LearnDash statistics are not available. Activate LearnDash and enable "Statistics" in a quiz\'s settings to collect data.', 'toolkit-for-learndash-lms' ) . '</p></div>';
		return;
	}

	$quiz_id = isset( $_GET['quiz'] ) ? absint( $_GET['quiz'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$days    = isset( $_GET['days'] ) ? tkflld_analytics_days( wp_unslash( $_GET['days'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$base    = add_query_arg( array( 'page' => 'tkflld', 'tab' => 'analytics' ), admin_url( 'admin.php' ) );
	$qs      = $quiz_id ? array( 'quiz' => $quiz_id ) : array();

	// Date range pills.
	$ranges = array(
		7  => __( 'Last 7 days', 'toolkit-for-learndash-lms' ),
		30 => __( 'Last 30 days', 'toolkit-for-learndash-lms' ),
		90 => __( 'Last 90 days', 'toolkit-for-learndash-lms' ),
		0  => __( 'All time', 'toolkit-for-learndash-lms' ),
	);
	echo '<p class="tkflld-ranges">';
	foreach ( $ranges as $value => $label ) {
		printf(
			'<a class="button%s" href="%s">%s</a> ',
			$value === $days ? ' button-primary' : '',
			esc_url( add_query_arg( array_merge( $qs, array( 'days' => $value ) ), $base ) ),
			esc_html( $label )
		);
	}
	$csv_args = array_merge( $qs, array( 'action' => 'tkflld_export_csv', 'days' => $days ) );
	echo '<a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( $csv_args, admin_url( 'admin-post.php' ) ), 'tkflld_export_csv' ) ) . '">' . esc_html__( 'Download CSV', 'toolkit-for-learndash-lms' ) . '</a></p>';

	if ( $quiz_id ) {
		$questions = tkflld_analytics_questions( $quiz_id, $days );
		echo '<p><a href="' . esc_url( add_query_arg( 'days', $days, $base ) ) . '">&larr; ' . esc_html__( 'All quizzes', 'toolkit-for-learndash-lms' ) . '</a></p>';
		if ( ! $questions ) {
			echo '<p>' . esc_html__( 'No question statistics recorded for this quiz in this period.', 'toolkit-for-learndash-lms' ) . '</p></div>';
			return;
		}
		echo '<p class="description">' . esc_html__( 'Hardest questions first. "Needs attention" means fewer than half of learners got it right (5+ answers).', 'toolkit-for-learndash-lms' ) . '</p>';
		echo '<table class="widefat striped tkflld-table"><thead><tr><th>' . esc_html__( 'Question', 'toolkit-for-learndash-lms' ) . '</th><th>' . esc_html__( 'Answers', 'toolkit-for-learndash-lms' ) . '</th><th>' . esc_html__( 'Correct', 'toolkit-for-learndash-lms' ) . '</th><th>' . esc_html__( 'Incorrect', 'toolkit-for-learndash-lms' ) . '</th><th>' . esc_html__( 'Correct %', 'toolkit-for-learndash-lms' ) . '</th></tr></thead><tbody>';
		foreach ( $questions as $row ) {
			printf(
				'<tr><td>%s%s</td><td>%d</td><td>%d</td><td>%d</td><td><span class="tkflld-meter"><i style="width:%s%%"></i></span> %s%%</td></tr>',
				esc_html( $row['title'] ),
				$row['flag'] ? ' <span class="tkflld-flag">' . esc_html__( 'Needs attention', 'toolkit-for-learndash-lms' ) . '</span>' : '',
				(int) $row['answered'],
				(int) $row['correct'],
				(int) $row['incorrect'],
				esc_attr( (string) $row['rate'] ),
				esc_html( (string) $row['rate'] )
			);
		}
		echo '</tbody></table></div>';
		return;
	}

	$rows = tkflld_analytics_overview( $days );
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'No quiz statistics for this period. Statistics appear after learners finish quizzes that have "Statistics" enabled.', 'toolkit-for-learndash-lms' ) . '</p></div>';
		return;
	}

	tkflld_render_trend_chart( $days );

	echo '<table class="widefat striped tkflld-table"><thead><tr><th>' . esc_html__( 'Quiz', 'toolkit-for-learndash-lms' ) . '</th><th>' . esc_html__( 'Attempts', 'toolkit-for-learndash-lms' ) . '</th><th>' . esc_html__( 'Learners', 'toolkit-for-learndash-lms' ) . '</th><th>' . esc_html__( 'Correct %', 'toolkit-for-learndash-lms' ) . '</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		printf(
			'<tr><td>%s</td><td>%d</td><td>%d</td><td><span class="tkflld-meter"><i style="width:%s%%"></i></span> %s%%</td><td><a href="%s">%s</a></td></tr>',
			esc_html( $row['name'] ),
			(int) $row['attempts'],
			(int) $row['learners'],
			esc_attr( (string) $row['rate'] ),
			esc_html( (string) $row['rate'] ),
			esc_url( add_query_arg( array( 'quiz' => (int) $row['quiz_id'], 'days' => $days ), $base ) ),
			esc_html__( 'Question breakdown', 'toolkit-for-learndash-lms' )
		);
	}
	echo '</tbody></table></div>';
}

/**
 * Simple bar chart of attempts per day (pure HTML/CSS, no external library).
 *
 * @param int $days Range (0 shows 30 days).
 */
function tkflld_render_trend_chart( $days ) {
	$series = tkflld_analytics_trend( $days );
	if ( ! $series ) {
		return;
	}
	$max = max( 1, max( $series ) );
	echo '<div class="tkflld-trend" role="img" aria-label="' . esc_attr__( 'Quiz attempts per day', 'toolkit-for-learndash-lms' ) . '">';
	foreach ( $series as $day => $count ) {
		printf(
			'<span class="tkflld-trend__bar" style="height:%d%%" title="%s"></span>',
			(int) round( 100 * $count / $max ),
			esc_attr( $day . ': ' . $count )
		);
	}
	echo '</div><p class="description">' . esc_html(
		sprintf(
			/* translators: %d: number of days */
			_n( 'Attempts per day, last %d day', 'Attempts per day, last %d days', count( $series ), 'toolkit-for-learndash-lms' ),
			count( $series )
		)
	) . '</p>';
}

/**
 * Tools tab: export / import / reset.
 */
function tkflld_render_tools_tab() {
	?>
	<div class="tkflld-card">
		<h2><?php esc_html_e( 'Export settings', 'toolkit-for-learndash-lms' ); ?></h2>
		<p><?php esc_html_e( 'Copy your configuration to another site.', 'toolkit-for-learndash-lms' ); ?></p>
		<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'action', 'tkflld_export_settings', admin_url( 'admin-post.php' ) ), 'tkflld_export_settings' ) ); ?>"><?php esc_html_e( 'Download settings (.json)', 'toolkit-for-learndash-lms' ); ?></a>
	</div>

	<div class="tkflld-card">
		<h2><?php esc_html_e( 'Import settings', 'toolkit-for-learndash-lms' ); ?></h2>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tkflld_import_settings" />
			<?php wp_nonce_field( 'tkflld_import_settings' ); ?>
			<input type="file" name="tkflld_import" accept="application/json,.json" required />
			<button type="submit" class="button"><?php esc_html_e( 'Import', 'toolkit-for-learndash-lms' ); ?></button>
		</form>
	</div>

	<div class="tkflld-card">
		<h2><?php esc_html_e( 'Reset', 'toolkit-for-learndash-lms' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tkflld-reset-form">
			<input type="hidden" name="action" value="tkflld_reset" />
			<?php wp_nonce_field( 'tkflld_reset' ); ?>
			<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Reset all settings to defaults', 'toolkit-for-learndash-lms' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Help tab.
 */
function tkflld_render_help_tab() {
	?>
	<div class="tkflld-card">
		<h2><?php esc_html_e( 'Using Toolkit', 'toolkit-for-learndash-lms' ); ?></h2>
		<ul class="tkflld-help">
			<li><strong>[tkflld_my_quiz_results limit="10" show_pass="yes"]</strong> &mdash; <?php esc_html_e( 'shows the logged-in learner their recent quiz attempts. A block with the same name is also available in the editor.', 'toolkit-for-learndash-lms' ); ?></li>
			<li><strong>{answer}</strong> / <strong>{[answer one][answer two]}</strong> &mdash; <?php esc_html_e( 'LearnDash fill-in-the-blank syntax. Enable "Show correct answers exactly as typed" to keep your capitalisation on the review screen.', 'toolkit-for-learndash-lms' ); ?></li>
			<li><code>tkflld_skins</code> <?php esc_html_e( 'filter: register your own theme (a CSS file at skins/css/{slug}.css or a url).', 'toolkit-for-learndash-lms' ); ?></li>
			<li><code>tkflld_can_view_answers</code> <?php esc_html_e( 'filter: restrict who can load review answers (for example, only learners who completed the quiz).', 'toolkit-for-learndash-lms' ); ?></li>
			<li><code>tkflld_load_front_assets</code> <?php esc_html_e( 'filter: force Toolkit assets on or off for a request.', 'toolkit-for-learndash-lms' ); ?></li>
		</ul>
		<p><a href="https://wordpress.org/support/plugin/toolkit-for-learndash-lms/" target="_blank" rel="noopener"><?php esc_html_e( 'Support forum', 'toolkit-for-learndash-lms' ); ?></a></p>
	</div>
	<?php
}


/* ------------------------------------------------------------------ */
/* Quick start wizard and presets                                      */
/* ------------------------------------------------------------------ */

/**
 * Quick start tab: choose a preset, a theme and a colour in one step.
 */
function tkflld_render_start_tab() {
	$skins = tkflld_skins();
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tkflld-form">
		<input type="hidden" name="action" value="tkflld_wizard" />
		<?php wp_nonce_field( 'tkflld_wizard' ); ?>

		<div class="tkflld-card">
			<h2><?php esc_html_e( '1. How will learners use your quizzes?', 'toolkit-for-learndash-lms' ); ?></h2>
			<div class="tkflld-skins">
				<?php foreach ( tkflld_presets() as $slug => $preset ) : ?>
					<label class="tkflld-skin">
						<input type="radio" name="tkflld_preset" value="<?php echo esc_attr( $slug ); ?>" <?php checked( 'practice', $slug ); ?> />
						<strong><?php echo esc_html( $preset['label'] ); ?></strong>
						<small><?php echo esc_html( $preset['desc'] ); ?></small>
					</label>
				<?php endforeach; ?>
				<label class="tkflld-skin">
					<input type="radio" name="tkflld_preset" value="keep" />
					<strong><?php esc_html_e( 'Keep my current options', 'toolkit-for-learndash-lms' ); ?></strong>
					<small><?php esc_html_e( 'Only change the theme and colour below.', 'toolkit-for-learndash-lms' ); ?></small>
				</label>
			</div>
		</div>

		<div class="tkflld-card">
			<h2><?php esc_html_e( '2. Pick a theme', 'toolkit-for-learndash-lms' ); ?></h2>
			<div class="tkflld-skins">
				<?php foreach ( $skins as $slug => $skin ) : ?>
					<label class="tkflld-skin">
						<input type="radio" name="tkflld_skin" value="<?php echo esc_attr( $slug ); ?>" <?php checked( 'modern', $slug ); ?> />
						<strong><?php echo esc_html( $skin['label'] ); ?></strong>
						<small><?php echo esc_html( $skin['desc'] ); ?></small>
					</label>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="tkflld-card">
			<h2><?php esc_html_e( '3. Brand colour', 'toolkit-for-learndash-lms' ); ?></h2>
			<p><input type="color" name="tkflld_primary" value="<?php echo esc_attr( tkflld_opt( 'primary' ) ); ?>" /></p>
		</div>

		<p class="submit"><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Apply and finish', 'toolkit-for-learndash-lms' ); ?></button>
		<span class="description"><?php esc_html_e( 'You can fine-tune everything afterwards.', 'toolkit-for-learndash-lms' ); ?></span></p>
	</form>
	<?php
}

/**
 * Apply the quick start choices.
 */
function tkflld_handle_wizard() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to change these settings.', 'toolkit-for-learndash-lms' ), 403 );
	}
	check_admin_referer( 'tkflld_wizard' );

	$options = (array) get_option( 'tkflld_options', array() );
	$presets = tkflld_presets();
	$preset  = isset( $_POST['tkflld_preset'] ) ? sanitize_key( wp_unslash( $_POST['tkflld_preset'] ) ) : 'keep';

	if ( isset( $presets[ $preset ] ) ) {
		$groups = tkflld_toggle_groups();
		// Reset the quiz-screen toggles, keep Advanced ones (data deletion, asset loading).
		foreach ( array_merge( array_keys( $groups['hide']['items'] ), array_keys( $groups['behavior']['items'] ) ) as $key ) {
			unset( $options[ $key ] );
		}
		foreach ( $presets[ $preset ]['options'] as $key ) {
			$options[ $key ] = '1';
		}
	}

	if ( isset( $_POST['tkflld_skin'] ) ) {
		$options['skin'] = sanitize_key( wp_unslash( $_POST['tkflld_skin'] ) );
	}
	if ( isset( $_POST['tkflld_primary'] ) ) {
		$options['primary'] = sanitize_hex_color( wp_unslash( $_POST['tkflld_primary'] ) );
	}

	// Run through the normal sanitiser so every value is validated the same way.
	update_option( 'tkflld_options', tkflld_sanitize_options( wp_slash( $options ) ) );
	update_option( 'tkflld_wizard_done', 1 );

	wp_safe_redirect( add_query_arg( array( 'page' => 'tkflld', 'tab' => 'general', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_tkflld_wizard', 'tkflld_handle_wizard' );

/**
 * One-time welcome notice pointing to Quick start.
 */
function tkflld_welcome_notice() {
	if ( get_option( 'tkflld_wizard_done' ) || ! current_user_can( tkflld_capability() ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || 'plugins' !== $screen->id ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
		esc_html__( 'Toolkit for LearnDash is ready.', 'toolkit-for-learndash-lms' ),
		esc_html__( 'Pick a theme and quiz style in under a minute.', 'toolkit-for-learndash-lms' ),
		esc_url( admin_url( 'admin.php?page=tkflld&tab=start' ) ),
		esc_html__( 'Open Quick start', 'toolkit-for-learndash-lms' )
	);
}
add_action( 'admin_notices', 'tkflld_welcome_notice' );

/* ------------------------------------------------------------------ */
/* Health tab                                                          */
/* ------------------------------------------------------------------ */

/**
 * Run environment checks.
 *
 * @return array[] Each: label, status (ok|warn), note.
 */
function tkflld_health_checks() {
	$checks = array();

	$checks[] = array(
		'label'  => __( 'LearnDash LMS', 'toolkit-for-learndash-lms' ),
		'status' => tkflld_learndash_active() ? 'ok' : 'warn',
		'note'   => tkflld_learndash_active()
			? ( defined( 'LEARNDASH_VERSION' ) ? sprintf( /* translators: %s: version */ __( 'Active (version %s).', 'toolkit-for-learndash-lms' ), LEARNDASH_VERSION ) : __( 'Active.', 'toolkit-for-learndash-lms' ) )
			: __( 'Not active. Toolkit features apply to LearnDash quizzes.', 'toolkit-for-learndash-lms' ),
	);

	$stats = tkflld_analytics_available();
	$checks[] = array(
		'label'  => __( 'Quiz statistics tables', 'toolkit-for-learndash-lms' ),
		'status' => $stats ? 'ok' : 'warn',
		'note'   => $stats ? __( 'Found. Analytics can read them.', 'toolkit-for-learndash-lms' ) : __( 'Not found. Analytics needs LearnDash and quizzes with "Statistics" enabled.', 'toolkit-for-learndash-lms' ),
	);

	$caching = array();
	if ( defined( 'WP_CACHE' ) && WP_CACHE ) {
		$caching[] = 'page cache';
	}
	foreach ( array( 'LiteSpeed_Cache' => 'LiteSpeed Cache', 'WpFastestCache' => 'WP Fastest Cache', 'autoptimizeMain' => 'Autoptimize', 'WP_Rocket\\Plugin' => 'WP Rocket' ) as $class => $name ) {
		if ( class_exists( $class ) ) {
			$caching[] = $name;
		}
	}
	$checks[] = array(
		'label'  => __( 'Caching', 'toolkit-for-learndash-lms' ),
		'status' => $caching ? 'warn' : 'ok',
		'note'   => $caching
			? sprintf( /* translators: %s: list of caching plugins */ __( 'Detected: %s. If "View Questions" answers stop loading, exclude quiz pages from page caching (the answer request uses a nonce).', 'toolkit-for-learndash-lms' ), implode( ', ', $caching ) )
			: __( 'No page cache detected.', 'toolkit-for-learndash-lms' ),
	);

	$checks[] = array(
		'label'  => __( 'PHP version', 'toolkit-for-learndash-lms' ),
		'status' => version_compare( PHP_VERSION, '7.4', '>=' ) ? 'ok' : 'warn',
		'note'   => PHP_VERSION,
	);

	$checks[] = array(
		'label'  => __( 'Elementor', 'toolkit-for-learndash-lms' ),
		'status' => 'ok',
		'note'   => did_action( 'elementor/loaded' ) ? __( 'Active. The "My Quiz Results" widget is available.', 'toolkit-for-learndash-lms' ) : __( 'Not installed (optional).', 'toolkit-for-learndash-lms' ),
	);

	$checks[] = array(
		'label'  => __( 'Block editor', 'toolkit-for-learndash-lms' ),
		'status' => 'ok',
		'note'   => function_exists( 'register_block_type' ) ? __( 'The "My Quiz Results" block is available.', 'toolkit-for-learndash-lms' ) : __( 'Not available.', 'toolkit-for-learndash-lms' ),
	);

	return $checks;
}

/**
 * Health tab.
 */
function tkflld_render_health_tab() {
	echo '<div class="tkflld-card"><h2>' . esc_html__( 'Site health for Toolkit', 'toolkit-for-learndash-lms' ) . '</h2><table class="widefat striped tkflld-table"><tbody>';
	foreach ( tkflld_health_checks() as $check ) {
		printf(
			'<tr><td style="width:28px"><span class="tkflld-dot tkflld-dot--%1$s" aria-hidden="true"></span><span class="screen-reader-text">%2$s</span></td><td><strong>%3$s</strong></td><td>%4$s</td></tr>',
			esc_attr( $check['status'] ),
			'ok' === $check['status'] ? esc_html__( 'OK', 'toolkit-for-learndash-lms' ) : esc_html__( 'Attention', 'toolkit-for-learndash-lms' ),
			esc_html( $check['label'] ),
			esc_html( $check['note'] )
		);
	}
	echo '</tbody></table></div>';
}

/* ------------------------------------------------------------------ */
/* Dashboard widget                                                    */
/* ------------------------------------------------------------------ */

/**
 * Register the dashboard widget for users who can see Toolkit.
 */
function tkflld_register_dashboard_widget() {
	if ( ! current_user_can( tkflld_capability() ) || ! tkflld_learndash_active() ) {
		return;
	}
	wp_add_dashboard_widget( 'tkflld_dashboard', __( 'Quiz activity (last 7 days)', 'toolkit-for-learndash-lms' ), 'tkflld_dashboard_widget_html' );
}
add_action( 'wp_dashboard_setup', 'tkflld_register_dashboard_widget' );

/**
 * Dashboard widget content.
 */
function tkflld_dashboard_widget_html() {
	$rows = tkflld_analytics_overview( 7 );
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'No quiz attempts recorded in the last 7 days.', 'toolkit-for-learndash-lms' ) . '</p>';
	} else {
		$attempts = array_sum( wp_list_pluck( $rows, 'attempts' ) );
		/* translators: %d: number of quiz attempts */
		echo '<p><strong>' . esc_html( sprintf( _n( '%d quiz attempt', '%d quiz attempts', $attempts, 'toolkit-for-learndash-lms' ), $attempts ) ) . '</strong></p><ul>';
		foreach ( array_slice( $rows, 0, 5 ) as $row ) {
			printf( '<li>%s &mdash; %d (%s%%)</li>', esc_html( $row['name'] ), (int) $row['attempts'], esc_html( (string) $row['rate'] ) );
		}
		echo '</ul>';
	}
	echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=tkflld&tab=analytics&days=7' ) ) . '">' . esc_html__( 'Open full analytics', 'toolkit-for-learndash-lms' ) . '</a></p>';
}

require_once TKFLLD_DIR . 'inc/pro-screen.php';
