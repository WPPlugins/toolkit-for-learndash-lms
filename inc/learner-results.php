<?php
/**
 * Learner-facing quiz results: [tkflld_my_quiz_results] shortcode and block.
 *
 * Reads LearnDash's per-user quiz history (user meta "_sfwd-quizzes").
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a table of the current user's quiz attempts.
 *
 * @param array $atts limit (int), show_pass (yes/no).
 * @return string HTML
 */
function tkflld_render_my_results( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'limit'     => 10,
			'show_pass' => 'yes',
		),
		$atts,
		'tkflld_my_quiz_results'
	);

	tkflld_enqueue_base();

	if ( ! is_user_logged_in() ) {
		return '<p class="tkflld-empty">' . esc_html__( 'Please log in to see your quiz results.', 'toolkit-for-learndash-lms' ) . '</p>';
	}

	$attempts = get_user_meta( get_current_user_id(), '_sfwd-quizzes', true );
	if ( empty( $attempts ) || ! is_array( $attempts ) ) {
		return '<p class="tkflld-empty">' . esc_html__( 'You have not completed any quizzes yet.', 'toolkit-for-learndash-lms' ) . '</p>';
	}

	usort(
		$attempts,
		function ( $a, $b ) {
			return ( isset( $b['time'] ) ? (int) $b['time'] : 0 ) <=> ( isset( $a['time'] ) ? (int) $a['time'] : 0 );
		}
	);
	$attempts  = array_slice( $attempts, 0, max( 1, absint( $atts['limit'] ) ) );
	$show_pass = 'no' !== $atts['show_pass'];

	ob_start();
	?>
	<table class="tkflld-results">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Quiz', 'toolkit-for-learndash-lms' ); ?></th>
				<th><?php esc_html_e( 'Date', 'toolkit-for-learndash-lms' ); ?></th>
				<th><?php esc_html_e( 'Score', 'toolkit-for-learndash-lms' ); ?></th>
				<?php if ( $show_pass ) : ?>
					<th><?php esc_html_e( 'Result', 'toolkit-for-learndash-lms' ); ?></th>
				<?php endif; ?>
			</tr>
		</thead>
		<tbody>
		<?php
		foreach ( $attempts as $attempt ) :
			$quiz_id = isset( $attempt['quiz'] ) ? absint( $attempt['quiz'] ) : 0;
			$title   = $quiz_id ? get_the_title( $quiz_id ) : '';
			$link    = $quiz_id ? get_permalink( $quiz_id ) : '';
			$percent = isset( $attempt['percentage'] ) ? round( (float) $attempt['percentage'], 1 ) : 0;
			$points  = isset( $attempt['score'], $attempt['count'] ) ? (int) $attempt['score'] . '/' . (int) $attempt['count'] : '';
			$passed  = ! empty( $attempt['pass'] );
			$time    = isset( $attempt['time'] ) ? (int) $attempt['time'] : 0;
			?>
			<tr>
				<td data-label="<?php esc_attr_e( 'Quiz', 'toolkit-for-learndash-lms' ); ?>">
					<?php if ( $link ) : ?>
						<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a>
					<?php else : ?>
						<?php esc_html_e( '(deleted quiz)', 'toolkit-for-learndash-lms' ); ?>
					<?php endif; ?>
				</td>
				<td data-label="<?php esc_attr_e( 'Date', 'toolkit-for-learndash-lms' ); ?>"><?php echo $time ? esc_html( wp_date( get_option( 'date_format' ), $time ) ) : '&mdash;'; ?></td>
				<td data-label="<?php esc_attr_e( 'Score', 'toolkit-for-learndash-lms' ); ?>"><?php echo esc_html( $percent . '%' . ( $points ? ' (' . $points . ')' : '' ) ); ?></td>
				<?php if ( $show_pass ) : ?>
					<td data-label="<?php esc_attr_e( 'Result', 'toolkit-for-learndash-lms' ); ?>">
						<span class="<?php echo $passed ? 'tkflld-pass' : 'tkflld-fail'; ?>"><?php echo $passed ? esc_html__( 'Passed', 'toolkit-for-learndash-lms' ) : esc_html__( 'Not passed', 'toolkit-for-learndash-lms' ); ?></span>
					</td>
				<?php endif; ?>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'tkflld_my_quiz_results', 'tkflld_render_my_results' );

/**
 * Register the dynamic block (no build step: the editor script only uses wp.* globals).
 */
function tkflld_register_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'tkflld-block',
		TKFLLD_URL . 'js/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		TKFLLD_VERSION,
		true
	);

	register_block_type(
		'toolkit-for-learndash-lms/my-quiz-results',
		array(
			'api_version'     => 3,
			'title'           => __( 'My Quiz Results', 'toolkit-for-learndash-lms' ),
			'description'     => __( 'Shows the logged-in learner their recent LearnDash quiz results.', 'toolkit-for-learndash-lms' ),
			'category'        => 'widgets',
			'icon'            => 'awards',
			'editor_script'   => 'tkflld-block',
			'attributes'      => array(
				'limit'    => array(
					'type'    => 'number',
					'default' => 10,
				),
				'showPass' => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
			'supports'        => array(
				'align'      => array( 'wide', 'full' ),
				'color'      => array(
					'text'       => true,
					'background' => true,
					'link'       => true,
				),
				'spacing'    => array(
					'margin'  => true,
					'padding' => true,
				),
				'typography' => array(
					'fontSize' => true,
				),
			),
			'render_callback' => function ( $attributes ) {
				$html = tkflld_render_my_results(
					array(
						'limit'     => isset( $attributes['limit'] ) ? $attributes['limit'] : 10,
						'show_pass' => ( isset( $attributes['showPass'] ) && false === $attributes['showPass'] ) ? 'no' : 'yes',
					)
				);
				// Apply the block's colour, spacing and typography settings.
				$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes() : 'class="wp-block-toolkit-for-learndash-lms-my-quiz-results"';
				return '<div ' . $wrapper . '>' . $html . '</div>';
			},
		)
	);
}
add_action( 'init', 'tkflld_register_block' );
