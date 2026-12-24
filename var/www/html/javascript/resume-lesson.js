	// J-274: "carry on where you left off", one lesson per language, kept on the learner's own device. A lesson page
	// carries a #resume-lesson-mark naming itself and the lesson after it; opening it keeps it as that language's place,
	// and finishing its quiz (language-lesson-and-quiz.js calls ResumeLesson.finished()) moves the place on to the next
	// lesson, or forgets it after the last. A .resume-lessons panel (the front page, a language's page) lists the places
	// kept, with a button to clear them. Everything is drawn here in the browser, so the cached page holds nothing of
	// any one learner's, and with localStorage blocked the panel just stays hidden.
	// The sums are pure functions, so `node --test tests/javascript` checks them without a browser.
(function(root) {
	var STORE = 'earthfluent-resume';

		// A place is a path on this site, never another site's address or a script
	function safePath(path) {
		return typeof path === 'string' && /^\/[^\/\\]/.test(path) && !/[\s"'<>]/.test(path) && path.length <= 500;
	}

	function safeText(text) {
		return typeof text === 'string' && text.length > 0 && text.length <= 300;
	}

		// What storage holds, kept only as an object of language code to {url, title, language, at}. Anything else is
		// dropped, so corrupt but valid JSON never throws and the next lesson is still kept.
	function clean(all) {
		var kept = {};
		if(!all || typeof all !== 'object' || Array.isArray(all)) {
			return kept;
		}
		Object.keys(all).forEach(function(code) {
			var place = all[code];
			if(!/^[a-z0-9-]{1,40}$/.test(code) || !place || typeof place !== 'object') {
				return;
			}
			if(!safePath(place.url) || !safeText(place.title)) {
				return;
			}
			kept[code] = {
				url: place.url,
				title: place.title,
				language: safeText(place.language) ? place.language : code,
				at: typeof place.at === 'number' ? place.at : 0
			};
		});
		return kept;
	}

		// The lesson just opened becomes its language's place
	function opened(all, mark, now) {
		var kept = clean(all);
		if(mark && /^[a-z0-9-]{1,40}$/.test(mark.language || '') && safePath(mark.url) && safeText(mark.title)) {
			kept[mark.language] = {url: mark.url, title: mark.title, language: safeText(mark.languageTitle) ? mark.languageTitle : mark.language, at: now};
		}
		return kept;
	}

		// A finished quiz moves the place on to the next lesson, or forgets the language after its last lesson. Only when
		// the place is still this lesson: a quiz finished in an old tab doesn't undo a later lesson.
	function finished(all, mark, now) {
		var kept = clean(all);
		if(!mark || !kept[mark.language] || kept[mark.language].url !== mark.url) {
			return kept;
		}
		if(safePath(mark.nextUrl) && safeText(mark.nextTitle)) {
			kept[mark.language] = {url: mark.nextUrl, title: mark.nextTitle, language: kept[mark.language].language, at: now};
		} else {
			delete kept[mark.language];
		}
		return kept;
	}

		// The places to show: one language's, or every one, the most recent first
	function shown(all, language) {
		var kept = clean(all);
		return Object.keys(kept)
			.filter(function(code) { return !language || code === language; })
			.map(function(code) { var place = kept[code]; place.code = code; return place; })
			.sort(function(a, b) { return b.at - a.at; });
	}

	function forget(all, codes) {
		var kept = clean(all);
		codes.forEach(function(code) { delete kept[code]; });
		return kept;
	}

	var api = {clean: clean, opened: opened, finished: finished, shown: shown, forget: forget, safePath: safePath};

	if(typeof module !== 'undefined' && module.exports) {
		module.exports = api;
		return;
	}

		// In the page

	function storage() {
		try {
			var probe = '__resume';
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

	function save(store, all) {
		try {
			store.setItem(STORE, JSON.stringify(all));
		} catch(error) {
			// full or refused: the place just isn't kept
		}
	}

	function mark() {
		var element = root.document.getElementById('resume-lesson-mark');
		if(!element) {
			return null;
		}
		return {
			language: element.getAttribute('data-language') || '',
			languageTitle: element.getAttribute('data-language-title') || '',
			url: element.getAttribute('data-url') || '',
			title: element.getAttribute('data-title') || '',
			nextUrl: element.getAttribute('data-next-url') || '',
			nextTitle: element.getAttribute('data-next-title') || ''
		};
	}

	function panels() {
		return Array.prototype.slice.call(root.document.querySelectorAll('.resume-lessons'));
	}

	var drawn = [];	// what each panel shows, as JSON

		// Only reads storage. A panel whose places haven't changed is left alone, so a refresh never takes a link away
		// from under a click or the keyboard's focus.
	function draw(store) {
		panels().forEach(function(panel, index) {
			var list = panel.querySelector('.resume-lessons-list');
			var places = store ? shown(load(store), panel.getAttribute('data-language') || '') : [];
			var now = JSON.stringify(places);
			if(drawn[index] === now) {
				return;
			}
			drawn[index] = now;
			list.textContent = '';
			places.forEach(function(place) {
				var item = root.document.createElement('li');
				var link = root.document.createElement('a');
				link.className = 'resume-lessons-link';
				link.href = place.url;
				if(!panel.getAttribute('data-language')) {
					var language = root.document.createElement('span');
					language.className = 'resume-lessons-language';
					language.textContent = place.language;
					link.appendChild(language);
				}
				var title = root.document.createElement('span');
				title.className = 'resume-lessons-title';
				title.textContent = place.title;
				link.appendChild(title);
				item.appendChild(link);
				list.appendChild(item);
			});
			panel.hidden = !places.length;
		});
	}

	function mount() {
		var store = storage();
		var here = mark();
		if(store && here) {
			save(store, opened(load(store), here, Date.now()));
		}
		panels().forEach(function(panel) {
			panel.querySelector('.resume-lessons-clear').addEventListener('click', function() {
				if(!store) {
					return;
				}
				var all = load(store);
				var codes = shown(all, panel.getAttribute('data-language') || '').map(function(place) { return place.code; });
				save(store, forget(all, codes));
				draw(store);
			});
		});
		draw(store);
		keepFresh(store);
	}

		// A panel left open while another tab moves the place on would keep the old lesson's link, and following it would
		// open that lesson and take the place back to it. So the panels are drawn again when another tab changes the
		// places, and when the reader comes back to this one, from the back button too. The lesson isn't opened() again:
		// coming back to an old lesson's tab isn't opening it.
	function keepFresh(store) {
		var refresh = function() { draw(store); };
		root.addEventListener('storage', function(event) {
			if(event.key === STORE || event.key === null) {	// null: the whole storage was cleared
				refresh();
			}
		});
		root.addEventListener('pageshow', refresh);
		root.addEventListener('focus', refresh);
		root.document.addEventListener('visibilitychange', refresh);
	}

	api.finished = function() {
		var store = storage();
		var here = mark();
		if(store && here) {
			save(store, finished(load(store), here, Date.now()));
		}
	};

	root.ResumeLesson = api;

	if(root.document.readyState === 'loading') {
		root.document.addEventListener('DOMContentLoaded', mount);
	} else {
		mount();
	}
})(typeof window !== 'undefined' ? window : this);
