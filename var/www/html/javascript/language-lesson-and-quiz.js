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

		// J-633: which questions were missed on the first try, and the replay of just those (quiz-replay.js)
	var record = null;
	var replaying = false;
	var replaymissed = {};

	function askQuestion(index) {
		$('#current-question-number').html(index + 1);
		var searchterm = quizquestions[index];
		if(quizquestionsextrasearchterms[index]) {
			searchterm += ' ' + quizquestionsextrasearchterms[index];
		}
		showSearch(searchterm);
	}

	function finishQuiz() {
		$('.choose-answer').prop('disabled', true);
		$('#start-quiz').prop('disabled', false);
		$('.gsc-clear-button').click();
		if(timeout) {
			clearTimeout(timeout);
		}
		$('#replay-missed').remove();
		if(window.ResumeLesson && !replaying) {
			window.ResumeLesson.finished();	// J-274: a finished quiz moves the learner's place on to the next lesson
		}
		if(window.LearningStreak && !replaying) {
			window.LearningStreak.practised();	// J-634: a finished quiz counts today
		}
		var replay = window.QuizReplay;
		if(replay && record) {
			if(replaying) {
				var fixed = 0;
				for(var i = 0; i < quizquestions.length; i++) {
					if(!replaymissed[i]) {
						fixed++;
					}
				}
				replaying = false;
				$('#error-message').html(replay.resultsLine(record, fixed));
				return;
			}
			var missed = record.missedIndexes();
			$('#error-message').html(replay.resultsLine(record) + (missed.length ? '' : ' Nothing to go over.'));
			if(missed.length) {
				$('<button id="replay-missed" type="button" class="border-2px font-family-arial font-size-150percent"></button>')
					.text(replay.replayLabel(missed.length))
					.insertAfter('#message-container')
					.click(function() {
						startReplay();
					});
				return;
			}
			return;
		}
		timeout = setTimeout(function() {
			$('#answer-results-container').hide();
		}, delay);
	}

	function startReplay() {
		var set = window.QuizReplay.replaySet(record.firstquestions, record.firstextras, record.missedIndexes(), shuffled);
		$('#replay-missed').remove();
		replaying = true;
		replaymissed = {};
		quizquestions = set.map(function(item) { return item.question; });
		quizquestionsextrasearchterms = set.map(function(item) { return item.extra; });
		questionindex = 0;
		$('#start-quiz').prop('disabled', true);
		$('.choose-answer').prop('disabled', false);
		$('#total-question-count').html(quizquestions.length);
		$('#message-container').removeClass('is-right is-wrong');
		$('#error-message').html('Going over the ones you missed');
		askQuestion(0);
	}
	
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
				finishQuiz();
			}
			else
			{
				askQuestion(questionindex);
			}
		}
		else
		{
			if(replaying) {
				replaymissed[questionindex] = true;
			} else if(record) {
				record.wrong(questionindex);
			}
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
		$('#replay-missed').remove();
		replaying = false;
		$(this).prop('disabled', true);
		$('.choose-answer').prop('disabled', false);
		
		questionindex = 0;
		quizquestions = [];
		quizquestionsextrasearchterms = [];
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
		
		if(window.QuizReplay) {
			record = new window.QuizReplay.QuizRecord(quizquestions.length);
			record.firstquestions = quizquestions.slice();
			record.firstextras = quizquestionsextrasearchterms.slice();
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