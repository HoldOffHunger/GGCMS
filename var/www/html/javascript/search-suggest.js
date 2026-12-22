/*
	search-suggest.js -- the search boxes' type-ahead, and remembered
	searches (J-267).

	Type-ahead: the site's popular searches are one small static file,
	/_cache/<site>/search-suggestions.json, built each night.  It's fetched
	once, the first time a box gets focus, and filtered here as the reader
	types: no request per keystroke.  Until a site has popular searches of
	its own, its starting searches (data-defaults on this script's tag)
	stand in.

	Remembered searches live in this browser's localStorage under one key,
	and are never sent anywhere.  The search page shows the last ten, each
	removable, and fills an empty box with the last one.

	Keys: up and down move through the list while focus stays in the box;
	Enter takes the highlighted one; Escape closes the list and keeps what
	was typed; Tab moves on as usual.

	The search page marks its own address counted=1 once it has loaded, so
	a reload or Back isn't counted as a second search.
*/

(function() {
	var STORE = 'ggcms-search';
	var MAX_SHOWN = 8;
	var MAX_RECENT = 10;
	var script = document.currentScript;
	var defaults = [];
	var popular = null;
	var fetching = null;

	try {
		defaults = JSON.parse((script && script.getAttribute('data-defaults')) || '[]') || [];
	} catch(error) {
		defaults = [];
	}

		// Storage, always inside try: private windows and full disks throw

	function load() {
		try {
			var data = JSON.parse(window.localStorage.getItem(STORE) || '{}');

			if(!data || typeof data !== 'object') {
				return {recent: []};
			}

			if(!Array.isArray(data.recent)) {
				data.recent = [];
			}

			return data;
		} catch(error) {
			return {recent: []};
		}
	}

	function save(data) {
		try {
			window.localStorage.setItem(STORE, JSON.stringify(data));
		} catch(error) {
		}
	}

	function normalise(term) {
		return String(term || '').replace(/\s+/g, ' ').trim();
	}

	function remember(term) {
		term = normalise(term);

		if(term === '') {
			return;
		}

		var data = load();

		data.recent = [term].concat(data.recent.filter(function(old) {
			return old.toLowerCase() !== term.toLowerCase();
		})).slice(0, MAX_RECENT);

		save(data);
	}

	function forget(term) {
		var data = load();

		data.recent = term === null ? [] : data.recent.filter(function(old) {
			return old !== term;
		});

		save(data);
	}

		// The popular searches, fetched once per page, on first focus

	function site() {
		return window.location.hostname.toLowerCase().replace(/^www\./, '');
	}

	function fetchPopular() {
		if(fetching) {
			return fetching;
		}

		fetching = window.fetch('/_cache/' + site() + '/search-suggestions.json', {credentials: 'omit'}).then(function(response) {
			if(!response.ok) {
				throw new Error(response.status);
			}

			return response.json();
		}).then(function(data) {
			popular = data && Array.isArray(data.terms) && data.terms.length ? data.terms : defaults;
		}).catch(function() {
			popular = defaults;
		});

		return fetching;
	}

	function matches(typed) {
		var needle = normalise(typed).toLowerCase();
		var seen = Object.create(null);	// a plain {} already "has" constructor and toString
		var found = [];
		var pools = [load().recent, popular || defaults];

		if(needle === '') {
			return load().recent.slice(0, MAX_SHOWN);
		}

		for(var pool = 0; pool < pools.length; pool++) {
			for(var index = 0; index < pools[pool].length && found.length < MAX_SHOWN; index++) {
				var term = String(pools[pool][index]);
				var lower = term.toLowerCase();

				if(seen[lower] || lower === needle) {
					continue;
				}

				if(lower.indexOf(needle) === 0 || lower.indexOf(' ' + needle) !== -1) {
					seen[lower] = true;
					found.push(term);
				}
			}
		}

		return found;
	}

		// One list per box

	var count = 0;

	function attach(input) {
		var form = input.form;
		var id = 'search-suggest-' + (++count);
		var list = document.createElement('ul');
		var active = -1;
		var shown = [];

		list.id = id;
		list.className = 'search-suggest';
		list.setAttribute('role', 'listbox');
		list.hidden = true;

		input.setAttribute('role', 'combobox');
		input.setAttribute('aria-autocomplete', 'list');
		input.setAttribute('aria-expanded', 'false');
		input.setAttribute('aria-controls', id);
		input.parentNode.insertBefore(list, input.nextSibling);

		if(form) {
			form.classList.add('search-suggest-form');
		}

		function close() {
			list.hidden = true;
			active = -1;
			input.setAttribute('aria-expanded', 'false');
			input.removeAttribute('aria-activedescendant');
		}

		function highlight(index) {
			var items = list.children;

			for(var item = 0; item < items.length; item++) {
				items[item].setAttribute('aria-selected', item === index ? 'true' : 'false');
			}

			active = index;

			if(index >= 0 && items[index]) {
				input.setAttribute('aria-activedescendant', items[index].id);
			} else {
				input.removeAttribute('aria-activedescendant');
			}
		}

		function choose(term) {
			input.value = term;
			close();

			if(form) {
				if(typeof form.requestSubmit === 'function') {
					form.requestSubmit();
				} else {
					form.submit();
				}
			}
		}

		function open() {
			shown = matches(input.value);
			list.replaceChildren();

			if(!shown.length) {
				close();
				return;
			}

			shown.forEach(function(term, index) {
				var item = document.createElement('li');

				item.id = id + '-' + index;
				item.setAttribute('role', 'option');
				item.setAttribute('aria-selected', 'false');
				item.textContent = term;

					// mousedown, not click: the box keeps its focus
				item.addEventListener('mousedown', function(event) {
					event.preventDefault();
					choose(term);
				});

				list.appendChild(item);
			});

			list.hidden = false;
			active = -1;
			input.setAttribute('aria-expanded', 'true');
		}

		input.addEventListener('focus', function() {
			fetchPopular().then(function() {
				if(document.activeElement === input) {
					open();
				}
			});
		});

		input.addEventListener('input', function() {
			if(popular === null) {
				fetchPopular().then(open);
			} else {
				open();
			}
		});

		input.addEventListener('keydown', function(event) {
			if(event.key === 'Escape') {
				if(!list.hidden) {
					event.preventDefault();
					close();
				}

				return;
			}

			if(event.key === 'Tab') {
				close();
				return;
			}

			if(list.hidden || !shown.length) {
				return;
			}

			if(event.key === 'ArrowDown') {
				event.preventDefault();
				highlight(active + 1 >= shown.length ? 0 : active + 1);
			} else if(event.key === 'ArrowUp') {
				event.preventDefault();
				highlight(active - 1 < 0 ? shown.length - 1 : active - 1);
			} else if(event.key === 'Enter' && active >= 0) {
				event.preventDefault();
				choose(shown[active]);
			}
		});

		input.addEventListener('blur', function() {
			close();
		});
	}

		// The search page: remember, refill, list, and mark counted

	function searchPage() {
		var form = document.getElementById('search-form');
		var input = document.getElementById('search');
		var toggle = document.getElementById('search-textlanguage');
		var recentBox = document.getElementById('search-recent');

		if(!form || !input) {
			return;
		}

		var current = form.getAttribute('data-search') || '';

		if(current !== '') {
			remember(current);

				// a reload or Back is the same search, already counted
			if(window.history && window.history.replaceState) {
				var url = new URL(window.location.href);

				if(url.searchParams.get('counted') !== '1') {
					url.searchParams.set('counted', '1');
					window.history.replaceState(window.history.state, '', url.toString());
				}
			}
		} else if(input.value === '') {
			var last = load().recent[0];

			if(last) {
				input.value = last;
			}
		}

		if(toggle) {
			var data = load();

			if(current === '' && data.languageOnly) {
				toggle.checked = true;
			}

			toggle.addEventListener('change', function() {
				var stored = load();

				stored.languageOnly = toggle.checked;
				save(stored);
			});
		}

			// the same words again, narrowed or not, is the same search
		form.addEventListener('submit', function() {
			var old = form.querySelector('input[name="counted"]');

			if(old) {
				old.parentNode.removeChild(old);
			}

			if(current !== '' && normalise(input.value).toLowerCase() === normalise(current).toLowerCase()) {
				var marker = document.createElement('input');

				marker.type = 'hidden';
				marker.name = 'counted';
				marker.value = '1';
				form.appendChild(marker);
			}
		});

		function drawRecent() {
			var recent = load().recent;

			recentBox.replaceChildren();

			if(!recent.length) {
				recentBox.hidden = true;
				return;
			}

			var heading = document.createElement('p');
			var list = document.createElement('ul');
			var clear = document.createElement('button');

			heading.className = 'search-recent-title';
			heading.textContent = 'Your recent searches';

			recent.forEach(function(term) {
				var item = document.createElement('li');
				var link = document.createElement('a');
				var remove = document.createElement('button');

				link.href = 'search.php?' + new URLSearchParams({search: term}).toString();
				link.textContent = term;

				remove.type = 'button';
				remove.className = 'search-recent-remove';
				remove.setAttribute('aria-label', 'Forget ' + term);
				remove.textContent = '\u00d7';
				remove.addEventListener('click', function() {
					forget(term);
					drawRecent();
				});

				item.appendChild(link);
				item.appendChild(remove);
				list.appendChild(item);
			});

			clear.type = 'button';
			clear.className = 'search-recent-forget';
			clear.textContent = 'Forget my searches';
			clear.addEventListener('click', function() {
				forget(null);
				drawRecent();
			});

			recentBox.appendChild(heading);
			recentBox.appendChild(list);
			recentBox.appendChild(clear);
			recentBox.hidden = false;
		}

		if(recentBox) {
			drawRecent();
		}
	}

	function start() {
		['site-search-input', 'search'].forEach(function(id) {
			var input = document.getElementById(id);

			if(input) {
				attach(input);
			}
		});

		searchPage();
	}

	if(document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
