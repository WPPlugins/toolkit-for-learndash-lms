<?php
/**
 * The "Pro" admin tab: module switches in Pro, a feature overview in the free plugin.
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Pro tab.
 */
function tkflld_render_pro_tab() {
	global $tkflld_pro, $tkflld_premium_link;

	if ( $tkflld_pro ) {
		tkflld_render_module_switches();
		return;
	}
	?>
	<div class="tkflld-card">
		<h2><?php esc_html_e( 'Toolkit Pro', 'toolkit-for-learndash-lms' ); ?></h2>
		<p><?php esc_html_e( 'Pro adds modules on top of this plugin. Install the Pro package over the free plugin and the features below appear here, ready to switch on.', 'toolkit-for-learndash-lms' ); ?></p>
		<div class="tkflld-skins">
			<?php foreach ( tkflld_pro_catalog() as $item ) : ?>
				<div class="tkflld-skin">
					<strong><?php echo esc_html( $item['title'] ); ?></strong>
					<small><?php echo esc_html( $item['desc'] ); ?></small>
					<span class="tkflld-flag tkflld-flag--<?php echo esc_attr( $item['status'] ); ?>"><?php echo 'available' === $item['status'] ? esc_html__( 'In Pro', 'toolkit-for-learndash-lms' ) : esc_html__( 'Roadmap', 'toolkit-for-learndash-lms' ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<p><a class="button button-primary" href="<?php echo esc_url( $tkflld_premium_link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Toolkit Pro', 'toolkit-for-learndash-lms' ); ?></a></p>
	</div>
	<?php
}

/**
 * Module on/off switches (Pro only).
 */
function tkflld_render_module_switches() {
	$modules = tkflld_modules();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="tkflld_save_modules" />';
	wp_nonce_field( 'tkflld_save_modules' );
	echo '<div class="tkflld-card"><h2>' . esc_html__( 'Pro modules', 'toolkit-for-learndash-lms' ) . '</h2>';
	if ( ! $modules ) {
		echo '<p>' . esc_html__( 'No modules found in the pro/modules folder.', 'toolkit-for-learndash-lms' ) . '</p></div></form>';
		return;
	}
	echo '<ul class="tkflld-toggles" style="columns:1">';
	foreach ( $modules as $id => $module ) {
		printf(
			'<li><label><input type="checkbox" name="tkflld_modules[%1$s]" value="1"%2$s /> <strong>%3$s</strong></label><br /><span class="description">%4$s</span>%5$s</li>',
			esc_attr( $id ),
			checked( tkflld_module_enabled( $id ), true, false ),
			esc_html( $module['title'] ),
			esc_html( $module['desc'] ),
			$module['tab'] ? ' <a href="' . esc_url( admin_url( 'admin.php?page=tkflld&tab=' . $module['tab'] ) ) . '">' . esc_html__( 'Open', 'toolkit-for-learndash-lms' ) . '</a>' : ''
		);
	}
	echo '</ul><p class="submit"><button type="submit" class="button button-primary">' . esc_html__( 'Save modules', 'toolkit-for-learndash-lms' ) . '</button></p></div></form>';
}

/**
 * Save module switches.
 */
function tkflld_handle_save_modules() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'toolkit-for-learndash-lms' ), 403 );
	}
	check_admin_referer( 'tkflld_save_modules' );

	$posted = isset( $_POST['tkflld_modules'] ) ? (array) wp_unslash( $_POST['tkflld_modules'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$states = array();
	foreach ( array_keys( tkflld_modules() ) as $id ) {
		$states[ $id ] = isset( $posted[ $id ] ) ? '1' : '0';
	}
	update_option( 'tkflld_modules', $states );

	wp_safe_redirect( add_query_arg( array( 'page' => 'tkflld', 'tab' => 'pro', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_tkflld_save_modules', 'tkflld_handle_save_modules' );
