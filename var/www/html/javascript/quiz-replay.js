	// J-633: after a lesson quiz, the questions missed on the first try come back once each. The record is kept only in
	// this page while it's open: nothing is saved, so nothing personal reaches the page cache or the server.
	// Pure functions, so `node --test tests/javascript` can check them without a browser.
(function(root) {
	function QuizRecord(count) {
		this.count = count;
		this.missed = {};	// question index -> true once its first answer was wrong
	}

	QuizRecord.prototype.wrong = function(index) {
		this.missed[index] = true;
	};

	QuizRecord.prototype.missedIndexes = function() {
		var indexes = [];
		for(var i = 0; i < this.count; i++) {
			if(this.missed[i]) {
				indexes.push(i);
			}
		}
		return indexes;
	};

	QuizRecord.prototype.rightFirstTime = function() {
		return this.count - this.missedIndexes().length;
	};

		// The replay's questions: each missed one once, in a fresh order
	function replaySet(questions, extras, missedIndexes, shuffle) {
		var set = missedIndexes.map(function(index) {
			return {question: questions[index], extra: extras[index]};
		});
		return shuffle ? shuffle(set) : set;
	}

		// "Right first time: 7 of 10." and, after a replay, how many it fixed; the replay never changes the first count
	function resultsLine(record, fixed) {
		var line = 'Right first time: ' + record.rightFirstTime() + ' of ' + record.count + '.';
		if(fixed !== undefined && fixed !== null) {
			line += ' The replay fixed ' + fixed + ' of ' + record.missedIndexes().length + '.';
		}
		return line;
	}

	function replayLabel(count) {
		return 'Go over the ' + (count === 1 ? 'one' : count) + ' you missed';
	}

	var api = {QuizRecord: QuizRecord, replaySet: replaySet, resultsLine: resultsLine, replayLabel: replayLabel};

	if(typeof module !== 'undefined' && module.exports) {
		module.exports = api;
	} else {
		root.QuizReplay = api;
	}
})(this);
