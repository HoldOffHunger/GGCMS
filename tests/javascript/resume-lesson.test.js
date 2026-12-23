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
	// ('shared' is another page's data, for two tabs of one site), and 'fire' to send the page a browser event
function mounted(stored, markAttributes, panelLanguages, shared) {
	const fs = require('node:fs');
	const vm = require('node:vm');
	const data = shared || Object.assign({}, stored);
	const writes = [];
	const storage = {
		getItem: (key) => (key in data ? data[key] : null),
		setItem: (key, value) => { if(data.refuse) { throw new Error('refused'); } writes.push(key); data[key] = String(value); },
		removeItem: (key) => { writes.push(key); delete data[key]; },
	};
	const listeners = {};
	const listen = (type, handler) => { (listeners[type] = listeners[type] || []).push(handler); };
	const fire = (type, event) => (listeners[type] || []).forEach((handler) => handler(event || {}));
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
		addEventListener: listen,
		document: {
			addEventListener: listen,
			visibilityState: 'visible',
			readyState: 'complete',
			getElementById: (id) => (id === 'resume-lesson-mark' ? markElement : null),
			querySelectorAll: () => panels,
			createElement: element,
		},
	};
	vm.runInNewContext(fs.readFileSync(__dirname + '/../../var/www/html/javascript/resume-lesson.js', 'utf8'), {window});
	return {window, data, panels, writes, fire};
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

	// Lola's case: the front page left open in one tab while the lesson's quiz is finished in another
const panelLink = (page) => page.panels[0].list.children[0].children[0];

for(const [type, event] of [['storage', {key: 'earthfluent-resume'}], ['pageshow', {persisted: true}], ['focus', {}], ['visibilitychange', {}]]) {
	test('a panel left open in another tab follows the place on ' + type, () => {
		const lesson = mounted({}, markOf(lesson1), []);
		const front = mounted({}, null, [''], lesson.data);
		assert.strictEqual(panelLink(front).href, lesson1.url);
		lesson.window.ResumeLesson.finished();
		front.fire(type, event);
		assert.strictEqual(panelLink(front).href, lesson1.nextUrl);
		assert.strictEqual(front.panels[0].list.children.length, 1);
	});
}

test('a panel left open hides when its last place goes, and shows when one comes', () => {
	const lesson = mounted({}, markOf(Object.assign({}, lesson1, {nextUrl: '', nextTitle: ''})), []);
	const front = mounted({}, null, [''], lesson.data);
	lesson.window.ResumeLesson.finished();
	front.fire('storage', {key: 'earthfluent-resume'});
	assert.strictEqual(front.panels[0].hidden, true);
	mounted({}, markOf(lesson1), [], lesson.data);
	front.fire('storage', {key: 'earthfluent-resume'});
	assert.strictEqual(front.panels[0].hidden, false);
	delete lesson.data['earthfluent-resume'];
	front.fire('storage', {key: null});
	assert.strictEqual(front.panels[0].hidden, true, 'the browser clearing all of the site\'s storage');
});

test('refreshing writes nothing, so two tabs never set each other off', () => {
	const front = mounted({}, null, [''], mounted({}, markOf(lesson1), []).data);
	front.writes.length = 0;
	['pageshow', 'focus', 'visibilitychange'].forEach((type) => front.fire(type));
	front.fire('storage', {key: 'earthfluent-resume'});
	front.fire('storage', {key: '__resume'});
	assert.deepStrictEqual(front.writes, []);
});

test('coming back to an old lesson\'s tab does not make it the place again', () => {
	const old = mounted({}, markOf(lesson1), []);
	mounted({}, markOf(Object.assign({}, lesson1, {url: lesson1.nextUrl, title: lesson1.nextTitle})), [], old.data);
	const before = old.data['earthfluent-resume'];
	['pageshow', 'focus', 'visibilitychange'].forEach((type) => old.fire(type));
	assert.strictEqual(old.data['earthfluent-resume'], before);
});

test('a refresh that changes nothing keeps the same link, so keyboard focus is not lost', () => {
	const front = mounted({}, null, [''], mounted({}, markOf(lesson1), []).data);
	const link = panelLink(front);
	front.fire('focus');
	assert.strictEqual(panelLink(front), link);
});
