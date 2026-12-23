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

	// The kinds of thing storage can hold besides what practised() wrote (R-634.1, Lola's pass at 411e4e77)

test('a date the calendar does not have is never counted, stored or passed straight to the sums', () => {
	const february = ['2026-02-28', '2026-02-29', '2026-02-30', '2026-02-31', '2026-03-01'];
	assert.deepStrictEqual(s.clean({German: february}), {German: ['2026-02-28', '2026-03-01']});
	assert.strictEqual(s.thisWeek(s.clean({German: february}).German, '2026-03-01'), 2);
	assert.strictEqual(s.thisWeek(february, '2026-03-01'), 2);
	assert.deepStrictEqual(s.record(february, '2026-03-02'), ['2026-02-28', '2026-03-01', '2026-03-02']);
	assert.deepStrictEqual(s.clean({a: ['2026-00-10', '2026-13-01', '2026-04-31', '2026-01-00', '0000-00-00', '0026-01-01']}), {a: []});
		// 29 February is real in a leap year only
	assert.deepStrictEqual(s.clean({a: ['2028-02-29', '2027-02-29', '2100-02-29']}), {a: ['2028-02-29']});
});

test('only an exact date string is a date', () => {
	assert.deepStrictEqual(s.clean({a: ['2026-12-22\n', ' 2026-12-22', '2026-12-22T10:00', '2026-1-2', '٢٠٢٦-١٢-٢٢', '', '0', 0, true, ['2026-12-22'], {}]}), {a: []});
});

test('repeated days count once', () => {
	const repeated = ['2026-12-22', '2026-12-21', '2026-12-22', '2026-12-21'];
	assert.deepStrictEqual(s.clean({a: repeated}), {a: ['2026-12-22', '2026-12-21']});
	assert.strictEqual(s.thisWeek(repeated, '2026-12-22'), 2);
	assert.deepStrictEqual(s.streak(repeated, '2026-12-22'), {days: 2, rests: 0});
	assert.deepStrictEqual(s.record(repeated, '2026-12-23'), ['2026-12-21', '2026-12-22', '2026-12-23']);
});

test('days still to come count for nothing, and are dropped at the next save', () => {
	const ahead = ['2026-12-22', '2026-12-23', '2026-12-24', '2027-01-05', '9999-12-31'];
	assert.strictEqual(s.thisWeek(ahead, '2026-12-22'), 1);
	assert.deepStrictEqual(s.streak(ahead, '2026-12-22'), {days: 1, rests: 0});
		// tomorrow is kept: a learner who flies west across the date line has really practised it
	assert.deepStrictEqual(s.record(ahead, '2026-12-22'), ['2026-12-22', '2026-12-23']);
});

test('a huge list is cut to the last 400 days, and counts no more than its real days', () => {
	const huge = [];
	for(let i = 0; i < 200000; i++) {
		huge.push(s.addDays('2026-12-22', -(i % 1000)));
	}
	huge.push('2026-02-31');
	const kept = s.record(s.clean({a: huge}).a, '2026-12-22');
	assert.strictEqual(kept.length, 400);
	assert.strictEqual(kept[399], '2026-12-22');
	assert.strictEqual(s.thisWeek(huge, '2026-12-22'), 2);
	assert.strictEqual(s.streak(kept, '2026-12-22').days, 400);
});

test('a week that crosses the year, and Sunday at its end, count their own days only', () => {
		// Monday 28 Dec 2026 to Sunday 3 Jan 2027
	const days = ['2026-12-27', '2026-12-28', '2026-12-31', '2026-12-32', '2027-01-01', '2027-01-03', '2027-01-04'];
	assert.strictEqual(s.thisWeek(days, '2027-01-01'), 3);
	assert.strictEqual(s.thisWeek(days, '2027-01-03'), 4);
	assert.strictEqual(s.thisWeek(days, '2027-01-04'), 1);
});

test('a clock change moves no day, even where it skips midnight', () => {
	const zone = process.env.TZ;
	try {
			// each is a Sunday; Santiago and Beirut change at midnight itself, so those days start at one o'clock
		[['America/New_York', '2026-03-08'], ['America/New_York', '2026-11-01'], ['Europe/London', '2026-03-29'],
			['America/Santiago', '2026-09-06'], ['Asia/Beirut', '2026-03-29']].forEach(([name, day]) => {
			process.env.TZ = name;
			const days = [s.addDays(day, -1), day, s.addDays(day, 1)];
			assert.strictEqual(new Set(days).size, 3, name);
			assert.deepStrictEqual(s.clean({a: days}), {a: days}, name);
			assert.deepStrictEqual(s.streak(days, days[2]), {days: 3, rests: 0}, name);
			assert.strictEqual(s.thisWeek(days, day), 2, name);
		});
	} finally {
		if(zone === undefined) { delete process.env.TZ; } else { process.env.TZ = zone; }
	}
});

test('a goal of 0, text, or a number with anything after it is the default', () => {
	['0', 0, '', ' ', '-1', '8', '2.5', '3 days', '1e1', 'three', 'NaN', '[]', undefined, {}].forEach((goal) => {
		assert.strictEqual(s.goalOf(goal), 3, String(goal));
	});
	assert.strictEqual(s.goalOf(7), 7);
	assert.strictEqual(s.goalOf(' 1 '), 1);
	assert.strictEqual(s.goalOf('5days'), 3);
	assert.strictEqual(s.goalOf('5'), 5);
});

test('the badge ignores impossible and repeated days in storage, and the next practice day saves a clean list', () => {
	const today = s.dayKey(new Date());
	const month = today.slice(0, 8);
	const page = mounted(JSON.stringify({German: [today, today, month + '32', month + '00', '2026-02-31', '9999-12-31']}), ['German']);
	assert.strictEqual(page.badges[0].parts['.learning-streak-week'].textContent, '1 of 3 days this week');
	assert.strictEqual(page.badges[0].parts['.learning-streak-days'].textContent, '1 day in a row');
	page.practised();
	assert.deepStrictEqual(JSON.parse(page.items['earthfluent-practice']), {German: [today]});
});
