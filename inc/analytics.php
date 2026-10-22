<?php
/**
 * Quiz analytics built on LearnDash's own statistics tables.
 *
 * Requires "Statistics" to be enabled on a quiz (Quiz > Settings > Statistics) for data to exist.
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capability needed to see analytics and settings.
 *
 * @return string
 */
function tkflld_capability() {
	$cap = defined( 'LEARNDASH_ADMIN_CAPABILITY_CHECK' ) ? LEARNDASH_ADMIN_CAPABILITY_CHECK : 'manage_options';
	return apply_filters( 'tkflld_capability', $cap );
}

/**
 * Resolve a LearnDash table name, or an empty string if unavailable.
 *
 * @param string $key quiz_master | quiz_question | quiz_statistic | quiz_statistic_ref.
 * @return string
 */
function tkflld_table( $key ) {
	if ( ! class_exists( 'LDLMS_DB' ) ) {
		return '';
	}
	return (string) LDLMS_DB::get_table_name( $key );
}

/**
 * Do the statistics tables exist?
 *
 * @return bool
 */
function tkflld_analytics_available() {
	global $wpdb;
	$ref = tkflld_table( 'quiz_statistic_ref' );
	if ( ! $ref ) {
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $ref === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $ref ) ) );
}

/**
 * Normalise a day-range value.
 *
 * @param mixed $days 7, 30, 90 or 0 (all time).
 * @return int
 */
function tkflld_analytics_days( $days ) {
	$days = absint( $days );
	return in_array( $days, array( 7, 30, 90 ), true ) ? $days : 0;
}

/**
 * Per-quiz overview.
 *
 * @param int $days Limit to the last N days (0 = all time).
 * @return array[] Rows: quiz_id, name, attempts, learners, correct, incorrect, rate.
 */
function tkflld_analytics_overview( $days = 0 ) {
	global $wpdb;

	if ( ! tkflld_analytics_available() ) {
		return array();
	}

	$days   = tkflld_analytics_days( $days );
	$key    = 'tkflld_overview_' . $days;
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$since = $days ? time() - $days * DAY_IN_SECONDS : 0;

	$ref    = tkflld_table( 'quiz_statistic_ref' );
	$stat   = tkflld_table( 'quiz_statistic' );
	$master = tkflld_table( 'quiz_master' );

	// Table names come from LearnDash, never from user input.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare(
		"SELECT r.quiz_id,
			m.name AS name,
			COUNT(DISTINCT r.statistic_ref_id) AS attempts,
			COUNT(DISTINCT r.user_id) AS learners,
			COALESCE(SUM(s.correct_count),0) AS correct,
			COALESCE(SUM(s.incorrect_count),0) AS incorrect
		FROM {$ref} r
		LEFT JOIN {$stat} s ON s.statistic_ref_id = r.statistic_ref_id
		LEFT JOIN {$master} m ON m.id = r.quiz_id
		WHERE r.create_time >= %d
		GROUP BY r.quiz_id, m.name
		ORDER BY attempts DESC
		LIMIT 200",
		$since
		),
		ARRAY_A
	);
	// phpcs:enable

	$out = array();
	foreach ( (array) $rows as $row ) {
		$total        = (int) $row['correct'] + (int) $row['incorrect'];
		$row['rate']  = $total ? round( 100 * (int) $row['correct'] / $total, 1 ) : 0;
		$row['name']  = $row['name'] ? $row['name'] : sprintf( /* translators: %d: quiz id */ __( 'Quiz #%d', 'toolkit-for-learndash-lms' ), (int) $row['quiz_id'] );
		$out[]        = $row;
	}

	set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
	return $out;
}

/**
 * Per-question breakdown for a quiz (hardest first).
 *
 * @param int $pro_quiz_id LearnDash Pro Quiz id (the id used in the statistics tables).
 * @param int $days        Limit to the last N days (0 = all time).
 * @return array[] Rows: question_id, title, answered, correct, incorrect, rate, flag.
 */
function tkflld_analytics_questions( $pro_quiz_id, $days = 0 ) {
	global $wpdb;

	$pro_quiz_id = absint( $pro_quiz_id );
	if ( ! $pro_quiz_id || ! tkflld_analytics_available() ) {
		return array();
	}

	$ref   = tkflld_table( 'quiz_statistic_ref' );
	$stat  = tkflld_table( 'quiz_statistic' );
	$ques  = tkflld_table( 'quiz_question' );
	$days  = tkflld_analytics_days( $days );
	$since = $days ? time() - $days * DAY_IN_SECONDS : 0;

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT s.question_id,
				q.title AS title,
				COUNT(*) AS answered,
				SUM(s.correct_count) AS correct,
				SUM(s.incorrect_count) AS incorrect
			FROM {$stat} s
			INNER JOIN {$ref} r ON r.statistic_ref_id = s.statistic_ref_id
			LEFT JOIN {$ques} q ON q.id = s.question_id
			WHERE r.quiz_id = %d AND r.create_time >= %d
			GROUP BY s.question_id, q.title",
			$pro_quiz_id,
			$since
		),
		ARRAY_A
	);
	// phpcs:enable

	$out = array();
	foreach ( (array) $rows as $row ) {
		$total       = (int) $row['correct'] + (int) $row['incorrect'];
		$row['rate'] = $total ? round( 100 * (int) $row['correct'] / $total, 1 ) : 0;
		$row['title'] = $row['title'] ? $row['title'] : sprintf( /* translators: %d: question id */ __( 'Question #%d', 'toolkit-for-learndash-lms' ), (int) $row['question_id'] );
		// "Needs attention": most learners miss it, and there is enough data to trust that.
		$row['flag']  = ( (int) $row['answered'] >= 5 && $row['rate'] < 50 );
		$out[]       = $row;
	}

	usort(
		$out,
		function ( $a, $b ) {
			return $a['rate'] <=> $b['rate'];
		}
	);

	return $out;
}

/**
 * Attempts per day for the last N days (for the trend chart).
 *
 * @param int $days 7, 30 or 90 (defaults to 30 when "all time" is chosen).
 * @return array date (Y-m-d) => attempts, oldest first, zero-filled.
 */
function tkflld_analytics_trend( $days = 30 ) {
	global $wpdb;

	$days = tkflld_analytics_days( $days );
	$days = $days ? $days : 30;
	if ( ! tkflld_analytics_available() ) {
		return array();
	}

	$key    = 'tkflld_trend_' . $days;
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}

	$ref   = tkflld_table( 'quiz_statistic_ref' );
	$since = time() - $days * DAY_IN_SECONDS;

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT create_time FROM {$ref} WHERE create_time >= %d", $since ),
		ARRAY_A
	);
	// phpcs:enable

	$series = array();
	for ( $i = $days - 1; $i >= 0; $i-- ) {
		$series[ wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
	}
	foreach ( (array) $rows as $row ) {
		$day = wp_date( 'Y-m-d', (int) $row['create_time'] );
		if ( isset( $series[ $day ] ) ) {
			$series[ $day ]++;
		}
	}

	set_transient( $key, $series, 10 * MINUTE_IN_SECONDS );
	return $series;
}

/**
 * Neutralise spreadsheet formula injection in CSV cells.
 *
 * @param mixed $value Cell value.
 * @return mixed
 */
function tkflld_csv_cell( $value ) {
	if ( is_string( $value ) && '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
		return "'" . $value;
	}
	return $value;
}

/**
 * Stream a CSV of the overview, or of one quiz's questions.
 */
function tkflld_handle_csv_export() {
	if ( ! current_user_can( tkflld_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to export this data.', 'toolkit-for-learndash-lms' ), 403 );
	}
	check_admin_referer( 'tkflld_export_csv' );

	$quiz = isset( $_GET['quiz'] ) ? absint( $_GET['quiz'] ) : 0;
	$days = isset( $_GET['days'] ) ? tkflld_analytics_days( $_GET['days'] ) : 0;

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="tkflld-' . ( $quiz ? 'quiz-' . $quiz : 'overview' ) . '-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel reads accents correctly.

	if ( $quiz ) {
		fputcsv( $out, array( 'Question ID', 'Question', 'Answers recorded', 'Correct', 'Incorrect', 'Correct %' ) );
		foreach ( tkflld_analytics_questions( $quiz, $days ) as $row ) {
			fputcsv( $out, array_map( 'tkflld_csv_cell', array( $row['question_id'], $row['title'], $row['answered'], $row['correct'], $row['incorrect'], $row['rate'] ) ) );
		}
	} else {
		fputcsv( $out, array( 'Quiz ID', 'Quiz', 'Attempts', 'Learners', 'Correct answers', 'Incorrect answers', 'Correct %' ) );
		foreach ( tkflld_analytics_overview( $days ) as $row ) {
			fputcsv( $out, array_map( 'tkflld_csv_cell', array( $row['quiz_id'], $row['name'], $row['attempts'], $row['learners'], $row['correct'], $row['incorrect'], $row['rate'] ) ) );
		}
	}

	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
add_action( 'admin_post_tkflld_export_csv', 'tkflld_handle_csv_export' );

/**
 * Clear cached analytics when a quiz attempt is recorded.
 */
function tkflld_flush_analytics_cache() {
	foreach ( array( 0, 7, 30, 90 ) as $days ) {
		delete_transient( 'tkflld_overview_' . $days );
		delete_transient( 'tkflld_trend_' . $days );
	}
}
add_action( 'learndash_quiz_completed', 'tkflld_flush_analytics_cache' );
