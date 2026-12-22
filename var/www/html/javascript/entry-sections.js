/*
	An entry page's sections, for the reader: folded away by a button on
	the section's title, and long lists shortened behind "Show all".  The
	site's settings ride on the script tag (module_entrysections, in
	modules/html/entry-sections.php), the same for every reader, because
	the page cache serves one page to everyone.

	Which sections a reader has folded is theirs, kept in their browser by
	the section's kind -- its id, "eventdate", "image" -- so the Chronology
	folded on one entry stays folded on the next.  The text itself and the
	discussion never fold.
*/

(function() {
	var script = document.currentScript;

	if(!script) {
		return;
	}

	var collapsible = script.getAttribute('data-collapsible') === '1';
	var shortLists = parseInt(script.getAttribute('data-short-lists'), 10) || 0;
	var storageKey = 'ggcms-folded-sections';
	var neverFolded = ['textbody', 'comments'];

		// The lists a section may shorten, and what one of their items is called.

	var lists = [
		{section: '.block.quotes', items: ':scope > figure.pull-quote', many: 'quotes'},
		{section: '.block.chronology', items: '.timeline > li', many: 'dates'},
		{section: '.block.links', items: '.link-list > li', many: 'links'},
		{section: '.block.gallery', items: '.gallery-grid > li', many: 'pictures'}
	];

	function readFolded() {
		try {
			var folded = JSON.parse(localStorage.getItem(storageKey) || '{}');

			return (folded && typeof folded === 'object') ? folded : {};
		} catch(e) {
			return {};
		}
	}

	function writeFolded(folded) {
		try {
			localStorage.setItem(storageKey, JSON.stringify(folded));
		} catch(e) {}
	}

	function setFolded(section, button, folded) {
		section.classList.toggle('is-folded', folded);
		button.setAttribute('aria-expanded', folded ? 'false' : 'true');
	}

	function makeCollapsible() {
		var folded = readFolded();
		var titles = document.querySelectorAll('section.block[id] > .block-title, section.block[id] > .block-head > .block-title');

		for(var i = 0; i < titles.length; i++) {
			var title = titles[i];
			var section = title.closest('section.block');

			if(neverFolded.indexOf(section.id) !== -1 || title.querySelector('button')) {
				continue;
			}

			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'block-fold';

			while(title.firstChild) {
				button.appendChild(title.firstChild);
			}

			title.appendChild(button);
			section.classList.add('is-foldable');
			setFolded(section, button, !!folded[section.id]);

			button.addEventListener('click', function(event) {
				var button = event.currentTarget;
				var section = button.closest('section.block');
				var now = readFolded();
				var fold = !section.classList.contains('is-folded');

				if(fold) {
					now[section.id] = 1;
				} else {
					delete now[section.id];
				}

				writeFolded(now);
				setFolded(section, button, fold);
			});
		}
	}

	function shortenSection(section, list) {
		var items = section.querySelectorAll(list.items);

			// Hiding a single item saves nothing a button would not cost.

		if(items.length <= shortLists + 1) {
			return;
		}

		var hidden = [];

		for(var i = shortLists; i < items.length; i++) {
			items[i].hidden = true;
			hidden.push(items[i]);
		}

		var more = document.createElement('button');
		more.type = 'button';
		more.className = 'btn btn-line show-all';
		more.textContent = 'Show all ' + items.length + ' ' + list.many;

		more.addEventListener('click', function() {
			for(var i = 0; i < hidden.length; i++) {
				hidden[i].hidden = false;
			}

			more.parentNode.removeChild(more);
		});

			// After the list the items are in, or after the last of them where they stand in the section itself.

		var last = items[items.length - 1];
		var after = (last.tagName === 'LI') ? last.parentNode : last;

		after.parentNode.insertBefore(more, after.nextSibling);
	}

	function shorten() {
		for(var l = 0; l < lists.length; l++) {
			var sections = document.querySelectorAll('section' + lists[l].section);

			for(var s = 0; s < sections.length; s++) {
				shortenSection(sections[s], lists[l]);
			}
		}
	}

	function start() {
		if(shortLists > 0) {
			shorten();
		}

		if(collapsible) {
			makeCollapsible();
		}
	}

	if(document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
