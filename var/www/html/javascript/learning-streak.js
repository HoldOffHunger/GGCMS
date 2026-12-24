	// J-634: a learning streak and a weekly goal, kept on the learner's own device. A day counts when a lesson quiz or
	// the matching game is finished (language-lesson-and-quiz.js and lesson-match.js call LearningStreak.practised()).
	// Dates are the learner's own local dates. Everything is drawn here in the browser, so the cached page holds
	// nothing of any one learner's, and with localStorage blocked the badge just stays hidden.
	// The sums are pure functions, so `node --test tests/javascript` checks them without a browser.
(function(root) {
	var STORE = 'earthfluent-practice';
	var GOAL = 'earthfluent-weekly-goal';
	var KEEP_DAYS = 400;
	var DEFAULT_GOAL = 3;

		// A local date as "2026-12-22", and back; built from year, month and day, so a clock change never moves it
	function dayKey(date) {
		function two(n) { return (n < 10 ? '0' : '') + n; }
		return date.getFullYear() + '-' + two(date.getMonth() + 1) + '-' + two(date.getDate());
	}

	function fromKey(key) {
		var parts = key.split('-');
		return new Date(+parts[0], +parts[1] - 1, +parts[2]);
	}

	function addDays(key, days) {
		var date = fromKey(key);
		date.setDate(date.getDate() + days);
		return dayKey(date);
	}

		// Whether something is a day the calendar has: "2026-02-31" has the right shape, but reads back as 3 March
	function isDay(key) {
		return typeof key === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(key) && dayKey(fromKey(key)) === key;
	}

		// The real days in a list, each once, in the order they came
	function realDays(list) {
		var seen = {};
		return list.filter(function(key) {
			if(!isDay(key) || seen[key]) {
				return false;
			}
			seen[key] = true;
			return true;
		});
	}

		// Days practised in a row, back from today. Today not practised yet doesn't break it (the day isn't over).
		// One missed day in any seven is forgiven as a rest day; a second within seven days of the first, or two in a
		// row, ends the streak there.
	function streak(dates, today) {
		var practised = {};
		dates.forEach(function(key) { practised[key] = true; });

		var days = 0;
		var rests = 0;
		var lastRest = null;	// how many days back the last forgiven miss was
		var pendingRest = null;
		var day = practised[today] ? today : addDays(today, -1);
		var back = practised[today] ? 0 : 1;

		for(var guard = 0; guard <= KEEP_DAYS; guard++, day = addDays(day, -1), back++) {
			if(practised[day]) {
				if(pendingRest !== null) {
					rests++;
					lastRest = pendingRest;
					pendingRest = null;
				}
				days++;
				continue;
			}
			if(pendingRest !== null || (lastRest !== null && back - lastRest < 7)) {
				break;
			}
			pendingRest = back;	// forgiven only if practice carries on before it
		}

		return {days: days, rests: rests};
	}

		// Days practised this week (Monday to Sunday, local). It walks the week's own days, so nothing else in the list
		// (an impossible date, a repeat, a day still to come) can add to the count.
	function thisWeek(dates, today) {
		var practised = {};
		dates.forEach(function(key) { practised[key] = true; });

		var count = 0;
		for(var back = (fromKey(today).getDay() + 6) % 7; back >= 0; back--) {
			if(practised[addDays(today, -back)]) {
				count++;
			}
		}
		return count;
	}

		// Add today to one language's dates, keeping only the last 400 days. Days still to come are dropped, except
		// tomorrow: a learner who flies west across the date line has practised it.
	function record(dates, today) {
		var oldest = addDays(today, -KEEP_DAYS);
		var tomorrow = addDays(today, 1);
		var kept = realDays(dates).filter(function(key) { return key > oldest && key <= tomorrow && key !== today; });
		kept.push(today);
		kept.sort();
		return kept;
	}

		// What storage holds, kept only as an object of language to "2026-12-22" dates. An array or anything else at the
		// root, a language holding something other than a list, and anything in a list that isn't a day the calendar has
		// (or is there twice) are dropped, so corrupt but valid JSON never throws and the next practice day is still recorded.
	function clean(all) {
		var kept = {};
		if(!all || typeof all !== 'object' || Array.isArray(all)) {
			return kept;
		}
		Object.keys(all).forEach(function(language) {
			if(Array.isArray(all[language])) {
				kept[language] = realDays(all[language]);
			}
		});
		return kept;
	}

		// The goal as kept or picked: a whole number from 1 to 7 and nothing else ("5days" is no goal), or the default
	function goalOf(value) {
		var goal = String(value).trim();
		return /^[1-7]$/.test(goal) ? +goal : DEFAULT_GOAL;
	}

	function streakLine(result) {
		if(!result.days) {
			return 'No streak yet';
		}
		return result.days + (result.days === 1 ? ' day' : ' days') + ' in a row' +
			(result.rests ? ', with ' + result.rests + (result.rests === 1 ? ' rest day' : ' rest days') : '');
	}

	function weekLine(done, goal) {
		return done + ' of ' + goal + (goal === 1 ? ' day' : ' days') + ' this week';
	}

	var api = {
		dayKey: dayKey, addDays: addDays, streak: streak, thisWeek: thisWeek, record: record, clean: clean,
		goalOf: goalOf, streakLine: streakLine, weekLine: weekLine
	};

	if(typeof module !== 'undefined' && module.exports) {
		module.exports = api;
		return;
	}

		// In the page

	function storage() {
		try {
			var probe = '__streak';
			root.localStorage.setItem(probe, probe);
			root.localStorage.removeItem(probe);
			return root.localStorage;
		} catch(error) {
			return null;
		}
	}

	function load(store) {
		try {
			return clean(JSON.parse(store.getItem(STORE) || '{}'));
		} catch(error) {
			return {};
		}
	}

	function badges() {
		return Array.prototype.slice.call(root.document.querySelectorAll('.learning-streak[data-language]'));
	}

	function draw() {
		var store = storage();
		badges().forEach(function(badge) {
			if(!store) {
				return;
			}
			var dates = load(store)[badge.getAttribute('data-language')] || [];
			var today = dayKey(new Date());
			var goal = goalOf(store.getItem(GOAL));
			badge.querySelector('.learning-streak-days').textContent = streakLine(streak(dates, today));
			badge.querySelector('.learning-streak-week').textContent = weekLine(thisWeek(dates, today), goal);
			badge.querySelector('.learning-streak-goal').value = String(goal);
			badge.hidden = false;
		});
	}

	function mount() {
		var store = storage();
		badges().forEach(function(badge) {
			badge.querySelector('.learning-streak-goal').addEventListener('change', function() {
				if(store) {
					store.setItem(GOAL, String(goalOf(this.value)));
				}
				draw();
			});
			badge.querySelector('.learning-streak-clear').addEventListener('click', function() {
				if(store && root.confirm('Clear your practice history on this device?')) {
					store.removeItem(STORE);
					store.removeItem(GOAL);
					draw();
				}
			});
		});
		draw();
	}

	api.practised = function() {
		var store = storage();
		if(!store) {
			return;
		}
		var all = load(store);
		var today = dayKey(new Date());
		badges().forEach(function(badge) {
			var language = badge.getAttribute('data-language');
			all[language] = record(all[language] || [], today);
		});
		try {
			store.setItem(STORE, JSON.stringify(all));
		} catch(error) {
			return;
		}
		draw();
	};

	root.LearningStreak = api;

	if(root.document.readyState === 'loading') {
		root.document.addEventListener('DOMContentLoaded', mount);
	} else {
		mount();
	}
})(this);
