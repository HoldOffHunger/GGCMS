$(document).ready(function(event){
	function showSearch(searchterm) {
		$('#gsc-i-id1').val(searchterm);
		$('#gsc-i-id1').hide();
		$('.gsc-search-button').click();
		$('#gsc-i-id1').val('');
		$('#gsc-i-id1').show();
	}
	
	var lastsearchterm = '';
	
	$('.learn-phrase').click(function(e) {
		var wordid = $(this).attr('id');
		wordid = wordid.replace('nonenglish', 'english');
		var wordid = wordid + '-word';
		var word = $('#' + wordid).val();
		
		searchterm = word;
		
		var wordextraid = wordid + '-extra';
		var extrawords = $('#' + wordextraid);
		
		if(extrawords)
		{
			extrawordvalue = $(extrawords).val();
			if(extrawordvalue)
			{
				searchterm += ' ' + $(extrawords).val();
			}
		}
		
		if(word != lastsearchterm || $('.gs-image :visible').length == 0)	// Don't search the same thing twice in a row.  Unless there's nothing to show currently.
		{
			showSearch(searchterm);
		}
		
		lastsearchterm = word;
	});
	
	var quizquestions = [];
	var quizquestionsextrasearchterms = [];
	var questionindex = 0;
	
	var timeout;
	var delay = 5000;	// 5 seconds
	
	$('.choose-answer').click(function(e) {
		if($(this).prop('disabled')) {
			return false;
		}
		
		var answerid = 'listen-to-phrase-nonenglish-' + $(this).prop('id').replace('choose-phrase-nonenglish-', '') + '-english-translation';
		var givenanswer = $('#' + answerid).val();
		
		var rightanswer = quizquestions[questionindex];
		
		if(rightanswer == givenanswer)
		{
			$('#error-message').html('Correct!');
			$('#message-container').removeClass('is-wrong').addClass('is-right');
			questionindex++;
			if(quizquestions.length < (questionindex + 1))
			{
				$('.choose-answer').prop('disabled', true);
				$('#start-quiz').prop('disabled', false);
				$('.gsc-clear-button').click();
				if(window.ResumeLesson) {
					window.ResumeLesson.finished();	// J-274: a finished quiz moves the learner's place on to the next lesson
				}
				if(timeout) {
					clearTimeout(timeout);
				}
				timeout = setTimeout(function() {
					$('#answer-results-container').hide();
				}, delay);
			}
			else
			{
				quizquestion = quizquestions[questionindex];
				$('#current-question-number').html(questionindex + 1);
				
				searchterm = quizquestion;
				
				if(quizquestionsextrasearchterms[questionindex])
				{	
					quizquestionextra = quizquestionsextrasearchterms[questionindex];
					searchterm +=  ' ' + quizquestionextra;
				}
				
				showSearch(searchterm);
			}
		}
		else
		{
			$('#error-message').html('Incorrect.');
			$('#message-container').removeClass('is-right').addClass('is-wrong');
		}
	});
	
		// The page prints a quiz in one fixed order, so that the page cache can
		// hold it, and the order is made here instead: a short answer list once
		// (a long one stays alphabetical, to scan), and the questions afresh
		// every time Start is pressed.
	function shuffled(items) {
		for(var i = items.length - 1; i > 0; i--) {
			var j = Math.floor(Math.random() * (i + 1));
			var held = items[i];
			items[i] = items[j];
			items[j] = held;
		}
		return items;
	}

	$('[data-shuffle="answers"]').each(function() {
		var list = $(this);
		$(shuffled(list.children('.choose-answer').toArray())).appendTo(list);
	});

	$('.choose-answer').prop('disabled', true);
	$('#start-quiz').prop('disabled', false);
	$('#start-quiz').click(function(e) {
		if(timeout) {
			clearTimeout(timeout);
		}
		$('#answer-results-container').hide();
		$(this).prop('disabled', true);
		$('.choose-answer').prop('disabled', false);
		
		questionindex = 0;
		quizquestionelements = shuffled($('.quiz-question').toArray());
		
		for(i = 0; i < quizquestionelements.length; i++)
		{
			quizquestionelement = quizquestionelements[i];
			quizquestions[i] = $(quizquestionelement).val();
			
			fullquizquestionid = $(quizquestionelement).prop('id').replace('quiz-question-', '');
			quizquestionextra = $('#quiz-question-extra-' + fullquizquestionid);
			if(quizquestionextra)
			{
				extrasearchvalue = $(quizquestionextra).val();
				
				if(extrasearchvalue)
				{
					quizquestionsextrasearchterms[i] = extrasearchvalue;
				}
			}
		}
		
		$('#total-question-count').html(quizquestions.length);
		$('#current-question-number').html('1');
		
		var searchterm = quizquestions[0];
		
		if(quizquestionsextrasearchterms[0])
		{
			searchterm += ' ' + quizquestionsextrasearchterms[0];
		}
		
		showSearch(searchterm);
		$('#message-container').removeClass('is-right is-wrong');
		$('#answer-results-container').show();
		$('#error-message').html('Select the Answers When You are Ready');
	});
});