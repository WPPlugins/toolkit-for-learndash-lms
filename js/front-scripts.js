/* Toolkit for LearnDash LMS - front end */
jQuery(function ($) {
	'use strict';

	var answersCache = {};

	/* ---------- Case-preserving correct answers on "View Questions" ---------- */

	function fetchAnswers(quizId) {
		if (answersCache[quizId]) {
			return answersCache[quizId];
		}
		answersCache[quizId] = $.post(tkflld.ajax_url, {
			action: 'tkflld_answers',
			nonce: tkflld.nonce,
			quiz_id: quizId
		});
		return answersCache[quizId];
	}

	function applyAnswers(answers) {
		$.each(answers, function (questionId, blanks) {
			var $list = $('ul.wpProQuiz_questionList[data-question_id="' + questionId + '"]');
			if (!$list.length) {
				return;
			}
			var $spans = $list.find('span.wpProQuiz_clozeCorrect');
			if ($spans.length > 1) {
				$.each(blanks, function (i, text) {
					$spans.eq(i).text('(' + text + ')');
				});
			} else if ($spans.length === 1) {
				$spans.text('(' + blanks.join(', ') + ')');
			}
		});
	}

	if (tkflld.cic) {
		$('body').on('click', 'input.wpProQuiz_button_reShowQuestion', function () {
			var meta = $(this).closest('.wpProQuiz_content').data('quiz-meta');
			if (!meta || !meta.quiz_post_id) {
				return;
			}
			fetchAnswers(meta.quiz_post_id).done(function (res) {
				if (res && res.success && res.data) {
					// Wait a tick: LearnDash renders the review list after the click handler runs.
					setTimeout(function () { applyAnswers(res.data); }, 50);
				}
			});
		});
	}

	/* ---------- Progress bar ---------- */

	function setupProgress($quiz) {
		if ($quiz.data('tkflldProgress')) {
			return;
		}
		$quiz.data('tkflldProgress', true);

		var $bar = $('<div class="tkflld-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" hidden>' +
			'<div class="tkflld-progress__fill"></div><span class="tkflld-progress__label"></span></div>');
		$quiz.find('.wpProQuiz_quiz').first().before($bar);

		// Screen-reader announcement when the question changes.
		var $live = $('<div class="tkflld-sr-only" aria-live="polite" aria-atomic="true"></div>');
		$bar.after($live);
		var lastAnnounced = '';

		function update() {
			var $page = $quiz.find('.wpProQuiz_question_page:visible').first();
			var $nums = $page.find('span');
			if (!$page.length || $nums.length < 2) {
				// Fall back to counting visible/hidden question items.
				$bar.prop('hidden', true);
				return;
			}
			var current = parseInt($nums.eq(0).text(), 10);
			var total = parseInt($nums.eq(1).text(), 10);
			if (!current || !total) {
				$bar.prop('hidden', true);
				return;
			}
			var pct = Math.round(((current - 1) / total) * 100);
			$bar.prop('hidden', false)
				.attr('aria-valuenow', pct)
				.find('.tkflld-progress__fill').css('width', pct + '%');
			var label = tkflld.i18n.progress.replace('%1$s', current).replace('%2$s', total);
			$bar.find('.tkflld-progress__label').text(label);
			if (label !== lastAnnounced) {
				lastAnnounced = label;
				$live.text(label);
			}
		}

		update();
		if (window.MutationObserver) {
			new MutationObserver(update).observe($quiz.get(0), {
				subtree: true,
				attributes: true,
				attributeFilter: ['style', 'class']
			});
		}
	}

	if (tkflld.progress) {
		$('.wpProQuiz_content').each(function () { setupProgress($(this)); });
	}

	/* ---------- Encouraging message on the results screen ---------- */

	function setupFeedback($quiz) {
		var $results = $quiz.find('.wpProQuiz_results').first();
		if (!$results.length || !window.MutationObserver) {
			return;
		}
		var apply = function () {
			if (!$results.is(':visible') || $results.find('.tkflld-feedback').length) {
				return;
			}
			var correct = parseFloat($results.find('.wpProQuiz_correct_answer').first().text());
			var total = parseFloat($results.find('.wpProQuiz_question_count').first().text());
			if (isNaN(correct) || !total) {
				return;
			}
			var pct = (correct / total) * 100;
			var level = pct >= 80 ? 'high' : (pct >= 50 ? 'mid' : 'low');
			var msg = tkflld.feedback[level];
			if (msg) {
				$('<p class="tkflld-feedback" role="status"></p>').text(msg).prependTo($results);
			}
		};
		new MutationObserver(apply).observe($quiz.get(0), {
			subtree: true,
			attributes: true,
			childList: true,
			attributeFilter: ['style', 'class']
		});
	}

	if (tkflld.feedback) {
		$('.wpProQuiz_content').each(function () { setupFeedback($(this)); });
	}

	/* ---------- Enter key goes to next question ---------- */

	if (tkflld.keyboard) {
		$('body').on('keydown', '.wpProQuiz_questionList input[type="text"]', function (e) {
			if (e.key !== 'Enter' || e.isComposing) {
				return;
			}
			var $next = $(this).closest('.wpProQuiz_listItem').find('input[name="next"]:visible').first();
			if ($next.length) {
				e.preventDefault();
				$next.trigger('click');
			}
		});
	}
});
