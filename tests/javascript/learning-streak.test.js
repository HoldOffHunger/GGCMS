// J-634: the learning streak and weekly goal sums. Run: node --test tests/javascript/learning-streak.test.js
const test = require('node:test');
const assert = require('node:assert');
const s = require('../../var/www/html/javascript/learning-streak.js');

test('days in a row count back from today, and today not done yet does not break it', () => {
	assert.deepStrictEqual(s.streak(['2026-12-20', '2026-12-21', '2026-12-22'], '2026-12-22'), {days: 3, rests: 0});
	assert.deepStrictEqual(s.streak(['2026-12-20', '2026-12-21'], '2026-12-22'), {days: 2, rests: 0});
	assert.deepStrictEqual(s.streak([], '2026-12-22'), {days: 0, rests: 0});
});

test('one missed day is forgiven as a rest day, a second within the week ends it', () => {
	assert.deepStrictEqual(s.streak(['2026-12-18', '2026-12-19', '2026-12-21', '2026-12-22'], '2026-12-22'), {days: 4, rests: 1});
		// misses on the 20th and the 17th: three days apart, so the 17th ends it
	assert.deepStrictEqual(s.streak(['2026-12-15', '2026-12-16', '2026-12-18', '2026-12-19', '2026-12-21', '2026-12-22'], '2026-12-22'), {days: 4, rests: 1});
		// two missed days in a row end it
	assert.deepStrictEqual(s.streak(['2026-12-18', '2026-12-21', '2026-12-22'], '2026-12-22'), {days: 2, rests: 0});
		// misses seven days apart are both forgiven
	assert.deepStrictEqual(s.streak(['2026-12-05', '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12', '2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18', '2026-12-19', '2026-12-20', '2026-12-22'], '2026-12-22'),
		{days: 16, rests: 2});
});

test('yesterday missed and today not done yet is a rest day, not the end', () => {
	assert.deepStrictEqual(s.streak(['2026-12-19', '2026-12-20'], '2026-12-22'), {days: 2, rests: 1});
});

test('a month end, a year end and a clock change are counted as ordinary days', () => {
	assert.deepStrictEqual(s.streak(['2026-11-29', '2026-11-30', '2026-12-01'], '2026-12-01'), {days: 3, rests: 0});
	assert.deepStrictEqual(s.streak(['2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02'], '2027-01-02'), {days: 4, rests: 0});
		// clocks go back on 1 Nov 2026 in the US and forward on 14 Mar 2027
	assert.deepStrictEqual(s.streak(['2026-10-31', '2026-11-01', '2026-11-02'], '2026-11-02'), {days: 3, rests: 0});
	assert.deepStrictEqual(s.streak(['2027-03-13', '2027-03-14', '2027-03-15'], '2027-03-15'), {days: 3, rests: 0});
	assert.strictEqual(s.addDays('2027-03-14', 1), '2027-03-15');
	assert.strictEqual(s.addDays('2026-03-29', -1), '2026-03-28');
});

test('this week runs Monday to Sunday', () => {
		// 22 Dec 2026 is a Tuesday
	assert.strictEqual(s.thisWeek(['2026-12-20', '2026-12-21', '2026-12-22'], '2026-12-22'), 2);
	assert.strictEqual(s.thisWeek(['2026-12-27'], '2026-12-27'), 1);
	assert.strictEqual(s.weekLine(2, 3), '2 of 3 days this week');
	assert.strictEqual(s.weekLine(1, 1), '1 of 1 day this week');
});

test('the record keeps each day once, and only the last 400 days', () => {
	assert.deepStrictEqual(s.record(['2026-12-21', '2026-12-22'], '2026-12-22'), ['2026-12-21', '2026-12-22']);
	assert.deepStrictEqual(s.record(['2025-11-17', '2025-11-18', '2026-12-01'], '2026-12-22'), ['2025-11-18', '2026-12-01', '2026-12-22']);
});

test('the goal is 1 to 7 days, 3 when unset or nonsense', () => {
	assert.strictEqual(s.goalOf(null), 3);
	assert.strictEqual(s.goalOf('9'), 3);
	assert.strictEqual(s.goalOf('5'), 5);
	assert.strictEqual(s.streakLine({days: 1, rests: 0}), '1 day in a row');
	assert.strictEqual(s.streakLine({days: 4, rests: 1}), '4 days in a row, with 1 rest day');
});

	// The page side, mounted in a bare VM: a badge per language, and a storage that starts with what's given
function mounted(stored, languages) {
	const fs = require('node:fs');
	const path = require('node:path');
	const vm = require('node:vm');
	const items = {'earthfluent-practice': stored};
	const store = {
		getItem: (key) => (key in items ? items[key] : null),
		setItem: (key, value) => { items[key] = String(value); },
		removeItem: (key) => { delete items[key]; }
	};
	const badges = languages.map((language) => {
		const parts = {};
		['days', 'week', 'goal', 'clear'].forEach((name) => {
			parts['.learning-streak-' + name] = {textContent: '', value: '', addEventListener: () => {}};
		});
		return {hidden: true, parts: parts, getAttribute: () => language, querySelector: (selector) => parts[selector]};
	});
	const context = {
		localStorage: store,
		confirm: () => false,
		document: {readyState: 'complete', querySelectorAll: () => badges, addEventListener: () => {}}
	};
	vm.createContext(context);
	vm.runInContext(fs.readFileSync(path.join(__dirname, '../../var/www/html/javascript/learning-streak.js'), 'utf8'), context);
	return {badges: badges, items: items, practised: () => context.LearningStreak.practised()};
}

test('a language holding a string or an object instead of dates mounts as no streak yet', () => {
	['{"German":"bad"}', '{"German":{}}'].forEach((stored) => {
		const page = mounted(stored, ['German']);
		assert.strictEqual(page.badges[0].hidden, false);
		assert.strictEqual(page.badges[0].parts['.learning-streak-days'].textContent, 'No streak yet');
		page.practised();
		assert.deepStrictEqual(Object.keys(JSON.parse(page.items['earthfluent-practice'])), ['German']);
		assert.strictEqual(page.badges[0].parts['.learning-streak-days'].textContent, '1 day in a row');
	});
});

test('an array at the root is thrown away, and the next practice day is still recorded', () => {
	const page = mounted('[]', ['German']);
	page.practised();
	const saved = JSON.parse(page.items['earthfluent-practice']);
	assert.strictEqual(Array.isArray(saved), false);
	assert.strictEqual(saved.German.length, 1);
});

test('one corrupt language does not cost another its days, and stray entries among dates are dropped', () => {
	const page = mounted('{"German":{},"spanish":["2026-12-20",5,"nonsense",null]}', ['German']);
	page.practised();
	const saved = JSON.parse(page.items['earthfluent-practice']);
	assert.deepStrictEqual(saved.spanish, ['2026-12-20']);
	assert.strictEqual(saved.German.length, 1);
	assert.deepStrictEqual(s.clean([]), {});
	assert.deepStrictEqual(s.clean(null), {});
	assert.deepStrictEqual(s.clean({a: 'bad', b: {}, c: ['2026-12-22', 7]}), {c: ['2026-12-22']});
});
