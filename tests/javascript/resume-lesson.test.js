// J-274: the "carry on where you left off" sums. Run: node --test tests/javascript/resume-lesson.test.js
const test = require('node:test');
const assert = require('node:assert');
const r = require('../../var/www/html/javascript/resume-lesson.js');

const lesson1 = {
	language: 'spanish', languageTitle: 'Spanish',
	url: '/spanish/verbs/verbs-physical-activity-part-1/view.php', title: 'Verbs - Physical Activity, Part 1',
	nextUrl: '/spanish/verbs/verbs-physical-activity-part-2/view.php', nextTitle: 'Verbs - Physical Activity, Part 2',
};

test('opening a lesson keeps it as its language\'s place', () => {
	const all = r.opened({}, lesson1, 100);
	assert.deepStrictEqual(all, {spanish: {url: lesson1.url, title: lesson1.title, language: 'Spanish', at: 100}});
});

test('each language keeps its own place, and a later lesson replaces an earlier one', () => {
	let all = r.opened({}, lesson1, 100);
	all = r.opened(all, {language: 'french', languageTitle: 'French', url: '/french/nouns/nouns-places-part-3/view.php', title: 'Nouns - Places, Part 3'}, 200);
	all = r.opened(all, {language: 'spanish', languageTitle: 'Spanish', url: lesson1.nextUrl, title: lesson1.nextTitle}, 300);
	assert.strictEqual(all.spanish.url, lesson1.nextUrl);
	assert.strictEqual(all.french.title, 'Nouns - Places, Part 3');
	assert.deepStrictEqual(r.shown(all, '').map((p) => p.code), ['spanish', 'french']);
	assert.deepStrictEqual(r.shown(all, 'french').map((p) => p.code), ['french']);
});

test('finishing the quiz moves the place on to the next lesson', () => {
	const all = r.finished(r.opened({}, lesson1, 100), lesson1, 200);
	assert.deepStrictEqual(all.spanish, {url: lesson1.nextUrl, title: lesson1.nextTitle, language: 'Spanish', at: 200});
});

test('finishing the last lesson\'s quiz forgets the language', () => {
	const last = Object.assign({}, lesson1, {nextUrl: '', nextTitle: ''});
	assert.deepStrictEqual(r.finished(r.opened({}, last, 100), last, 200), {});
});

test('a quiz finished in an old tab does not undo a later lesson', () => {
	let all = r.opened({}, lesson1, 100);
	all = r.opened(all, {language: 'spanish', languageTitle: 'Spanish', url: '/spanish/nouns/nouns-places-part-9/view.php', title: 'Nouns - Places, Part 9'}, 200);
	assert.strictEqual(r.finished(all, lesson1, 300).spanish.title, 'Nouns - Places, Part 9');
});

test('clearing forgets only the languages asked for', () => {
	let all = r.opened({}, lesson1, 100);
	all = r.opened(all, {language: 'french', url: '/french/a/view.php', title: 'A'}, 200);
	assert.deepStrictEqual(Object.keys(r.forget(all, ['spanish'])), ['french']);
});

test('corrupt or hostile storage is dropped, never thrown on or linked to', () => {
	assert.deepStrictEqual(r.clean(null), {});
	assert.deepStrictEqual(r.clean([1, 2]), {});
	assert.deepStrictEqual(r.clean({spanish: 'x'}), {});
	assert.deepStrictEqual(r.clean({spanish: {url: 'https://elsewhere.example/view.php', title: 'T'}}), {});
	assert.deepStrictEqual(r.clean({spanish: {url: '//elsewhere.example/view.php', title: 'T'}}), {});
	assert.deepStrictEqual(r.clean({spanish: {url: 'javascript:alert(1)', title: 'T'}}), {});
	assert.deepStrictEqual(r.clean({spanish: {url: '/a/view.php"><script>', title: 'T'}}), {});
	assert.deepStrictEqual(r.clean({'Bad Code': {url: '/a/view.php', title: 'T'}}), {});
	assert.deepStrictEqual(r.clean({spanish: {url: '/a/view.php', title: ''}}), {});
	assert.deepStrictEqual(r.clean({spanish: {url: '/a/view.php', title: 'T', at: 'soon'}}), {spanish: {url: '/a/view.php', title: 'T', language: 'spanish', at: 0}});
});

	// The page side, mounted in a bare VM: a mark, the panels, and a storage that starts with what's given
function mounted(stored, markAttributes, panelLanguages) {
	const fs = require('node:fs');
	const vm = require('node:vm');
	const data = Object.assign({}, stored);
	const storage = {
		getItem: (key) => (key in data ? data[key] : null),
		setItem: (key, value) => { if(data.refuse) { throw new Error('refused'); } data[key] = String(value); },
		removeItem: (key) => { delete data[key]; },
	};
	function element(tag) {
		return {
			tag, children: [], attributes: {}, hidden: true, className: '', href: '', listeners: {},
			set textContent(text) { this._text = text; if(text === '') { this.children = []; } },
			get textContent() { return this._text !== undefined && !this.children.length ? this._text : this.children.map((c) => c.textContent).join(' '); },
			appendChild(child) { this.children.push(child); },
			getAttribute(name) { return name in this.attributes ? this.attributes[name] : null; },
			addEventListener(type, handler) { this.listeners[type] = handler; },
		};
	}
	const markElement = markAttributes ? Object.assign(element('div'), {attributes: markAttributes}) : null;
	const panels = panelLanguages.map((language) => {
		const panel = element('section');
		if(language) {
			panel.attributes['data-language'] = language;
		}
		panel.list = element('ul');
		panel.clear = element('button');
		panel.querySelector = (selector) => (selector === '.resume-lessons-list' ? panel.list : panel.clear);
		return panel;
	});
	const window = {
		localStorage: storage,
		document: {
			readyState: 'complete',
			getElementById: (id) => (id === 'resume-lesson-mark' ? markElement : null),
			querySelectorAll: () => panels,
			createElement: element,
		},
	};
	vm.runInNewContext(fs.readFileSync(__dirname + '/../../var/www/html/javascript/resume-lesson.js', 'utf8'), {window});
	return {window, data, panels};
}

const markOf = (lesson) => ({
	'data-language': lesson.language, 'data-language-title': lesson.languageTitle, 'data-url': lesson.url,
	'data-title': lesson.title, 'data-next-url': lesson.nextUrl, 'data-next-title': lesson.nextTitle,
});

test('a lesson page keeps itself, and its finished quiz moves on', () => {
	const page = mounted({}, markOf(lesson1), []);
	assert.strictEqual(JSON.parse(page.data['earthfluent-resume']).spanish.url, lesson1.url);
	page.window.ResumeLesson.finished();
	assert.strictEqual(JSON.parse(page.data['earthfluent-resume']).spanish.url, lesson1.nextUrl);
});

test('the front page lists every place, a language page only its own, and clear empties it', () => {
	const stored = {'earthfluent-resume': JSON.stringify({
		spanish: {url: lesson1.url, title: lesson1.title, language: 'Spanish', at: 1},
		french: {url: '/french/a/view.php', title: 'A', language: 'French', at: 2},
	})};
	const page = mounted(stored, null, ['', 'spanish']);
	const [front, spanish] = page.panels;
	assert.strictEqual(front.hidden, false);
	assert.strictEqual(front.list.children.length, 2);
	assert.strictEqual(front.list.children[0].children[0].href, '/french/a/view.php');
	assert.strictEqual(spanish.list.children.length, 1);
	assert.strictEqual(spanish.list.children[0].children[0].href, lesson1.url);
	spanish.clear.listeners.click();
	assert.deepStrictEqual(Object.keys(JSON.parse(page.data['earthfluent-resume'])), ['french']);
	assert.strictEqual(spanish.hidden, true);
	assert.strictEqual(front.list.children.length, 1);
});

test('with storage refused the panel stays hidden and nothing throws', () => {
	const page = mounted({refuse: true}, markOf(lesson1), ['']);
	assert.strictEqual(page.panels[0].hidden, true);
	page.window.ResumeLesson.finished();
	assert.deepStrictEqual(Object.keys(page.data), ['refuse']);
});
