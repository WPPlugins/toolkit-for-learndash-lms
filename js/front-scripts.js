// JavaScript Document
jQuery(document).ready(function($){
	$('body').on('click', 'input.wpProQuiz_button_reShowQuestion', function(){
		if(tkflld.ld_lms_cic==true && tkflld.tkflld_relevant_page==true){		
			var q = 0;
			$.each(tkflld.ld_lms, function(question_id, answer_str){
				var question_obj = 'ul.wpProQuiz_questionList[data-question_id="'+question_id+'"]';
				if($(question_obj).length>0){
					if($(question_obj).find('span.wpProQuiz_clozeCorrect').length>1){
						$(question_obj).find('span.wpProQuiz_clozeCorrect').eq(q).html('('+answer_str[q]+')');
					}else{
						$(question_obj).find('span.wpProQuiz_clozeCorrect').html('('+answer_str+')');
					}
					q++;
				}
				
			});
		}
	});
});