<?php
/**
 * Correct answers for fill-in-the-blank questions, delivered on request instead of in page source.
 *
 * 1.x printed every correct answer into the page as a JavaScript variable before the learner
 * had answered anything. 2.x only returns them over AJAX, after the learner has reached the
 * results screen and clicked "View Questions".
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Question ids (LearnDash Pro Quiz ids) belonging to a quiz post.
 *
 * @param int $quiz_post_id Quiz post ID.
 * @return int[]
 */
function tkflld_quiz_question_ids( $quiz_post_id ) {
	$ids = array();

	if ( function_exists( 'learndash_get_quiz_questions' ) ) {
		$questions = learndash_get_quiz_questions( $quiz_post_id );
		if ( is_array( $questions ) ) {
			$ids = array_values( $questions ); // post id => pro question id.
		}
	}

	if ( empty( $ids ) ) {
		$meta = get_post_meta( $quiz_post_id, 'ld_quiz_questions', true );
		if ( is_array( $meta ) ) {
			$ids = array_values( $meta );
		}
	}

	return array_values( array_filter( array_map( 'absint', $ids ) ) );
}

/**
 * Correct answers per question as typed in the editor, for {cloze} and {[multiple][answers]} syntax.
 *
 * @param int|WP_Post $quiz Quiz post.
 * @return array question_id => list of strings (one per blank)
 */
function tkflld_get_question_answers( $quiz = 0, $format = 'array' ) {
	global $wpdb;

	$quiz = get_post( $quiz );
	$out  = array();

	if ( $quiz && 'sfwd-quiz' === $quiz->post_type && class_exists( 'LDLMS_DB' ) ) {
		$ids = tkflld_quiz_question_ids( $quiz->ID );
		if ( $ids ) {
			$table        = LDLMS_DB::get_table_name( 'quiz_question' );
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, answer_data FROM {$table} WHERE id IN ({$placeholders})", $ids ) );

			foreach ( (array) $rows as $row ) {
				$answers = maybe_unserialize( $row->answer_data );
				if ( ! is_array( $answers ) ) {
					continue;
				}
				foreach ( $answers as $answer_data ) {
					if ( ! is_object( $answer_data ) || ! method_exists( $answer_data, 'getAnswer' ) ) {
						continue;
					}
					$blanks = tkflld_parse_cloze( (string) $answer_data->getAnswer() );
					if ( $blanks ) {
						$out[ (int) $row->id ] = $blanks;
					}
				}
			}
		}
	}

	return 'json' === $format ? wp_json_encode( $out ) : $out;
}

/**
 * Parse "{answer}" and "{[a][b]}" blanks from an answer line.
 *
 * @param string $line Answer line.
 * @return string[] Display string for each blank.
 */
function tkflld_parse_cloze( $line ) {
	$blanks = array();
	if ( preg_match_all( '/\{(.*?)\}/s', $line, $matches ) ) {
		foreach ( $matches[1] as $inner ) {
			if ( preg_match_all( '/\[(.*?)\]/s', $inner, $alts ) && ! empty( $alts[1] ) ) {
				$blanks[] = wp_strip_all_tags( implode( ', ', $alts[1] ) );
			} else {
				$blanks[] = wp_strip_all_tags( $inner );
			}
		}
	}
	return $blanks;
}

/**
 * AJAX: return answers for one quiz.
 */
function tkflld_ajax_answers() {
	check_ajax_referer( 'tkflld_answers', 'nonce' );

	if ( ! tkflld_on( 'cic' ) ) {
		wp_send_json_error( null, 403 );
	}

	$quiz_id = isset( $_POST['quiz_id'] ) ? absint( $_POST['quiz_id'] ) : 0;
	$quiz    = $quiz_id ? get_post( $quiz_id ) : null;

	if ( ! $quiz || 'sfwd-quiz' !== $quiz->post_type || 'publish' !== $quiz->post_status ) {
		wp_send_json_error( null, 404 );
	}

	// Password-protected quizzes: do not hand out answers.
	if ( post_password_required( $quiz ) ) {
		wp_send_json_error( null, 403 );
	}

	// Give admins a hook to apply stricter rules (for example, only users who completed the quiz).
	if ( ! apply_filters( 'tkflld_can_view_answers', true, $quiz, get_current_user_id() ) ) {
		wp_send_json_error( null, 403 );
	}

	wp_send_json_success( tkflld_get_question_answers( $quiz ) );
}
add_action( 'wp_ajax_tkflld_answers', 'tkflld_ajax_answers' );
add_action( 'wp_ajax_nopriv_tkflld_answers', 'tkflld_ajax_answers' );
