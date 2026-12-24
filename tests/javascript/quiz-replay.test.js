// J-633: the lesson quiz's replay of the questions missed on the first try. Run: node --test tests/javascript
const test = require('node:test');
const assert = require('node:assert');
const replay = require('../../var/www/html/javascript/quiz-replay.js');

test('only the questions missed on the first try are replayed, once each', () => {
	const record = new replay.QuizRecord(5);
	record.wrong(1);
	record.wrong(3);
	record.wrong(3);	// a second wrong answer to the same question counts once
	assert.deepStrictEqual(record.missedIndexes(), [1, 3]);
	const set = replay.replaySet(['a', 'b', 'c', 'd', 'e'], [undefined, 'x', undefined, 'y', undefined], record.missedIndexes());
	assert.deepStrictEqual(set, [{question: 'b', extra: 'x'}, {question: 'd', extra: 'y'}]);
});

test('a clean run has nothing to replay', () => {
	const record = new replay.QuizRecord(4);
	assert.deepStrictEqual(record.missedIndexes(), []);
	assert.strictEqual(replay.resultsLine(record), 'Right first time: 4 of 4.');
});

test('the results line counts first tries only, and says what the replay fixed', () => {
	const record = new replay.QuizRecord(10);
	record.wrong(0);
	record.wrong(7);
	record.wrong(9);
	assert.strictEqual(replay.resultsLine(record), 'Right first time: 7 of 10.');
	assert.strictEqual(replay.resultsLine(record, 2), 'Right first time: 7 of 10. The replay fixed 2 of 3.');
});

test('the replay is shuffled by the shuffle it is given', () => {
	const set = replay.replaySet(['a', 'b', 'c'], [], [0, 2], (items) => items.reverse());
	assert.deepStrictEqual(set.map((item) => item.question), ['c', 'a']);
	assert.strictEqual(replay.replayLabel(1), 'Go over the one you missed');
	assert.strictEqual(replay.replayLabel(3), 'Go over the 3 you missed');
});
