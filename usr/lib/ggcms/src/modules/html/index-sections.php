<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'modules/html/entry-child.php');

		/*
			The sections of a collection's index page: a handful of its
			entries drawn at random, then its pictures, tags, quotes,
			descriptions, texts, dates and best-liked entries, each a few at
			random.  The script fills children_random, images_random,
			tags_random, quotes_random, descriptions_random,
			textbodies_random, eventdates_random and likes_random; each
			section prints nothing when its list is empty.

			The same sections were pasted into the index templates of most
			sites, a hundred lines apiece.  The heading of each is the
			template's own, in its own voice, so it is passed in; how the
			dates read is the one real difference between copies, and is a
			switch.

			Switches:
			  eventstyle  'works' (default) reads "Publication of The Title :
			              Subtitle."; 'people' reads "Birth Day of an
			              Anarchist Writer." from the person's subtitle
			  children    the module_entrychild switches for the random
			              entries, as the template passed them before

			The site's abstract globals switch more, each off by default
			(J-256): IndexSectionCounts() puts how many there are in all
			beside each heading, IndexTagMinimumCount() leaves rarer tags out
			of the cloud, and IndexEventDateAuthors() names a work's author
			on its date.
		*/

	class module_indexsections extends module_spacing {
		public $that;
		public $event_style;
		public $children_switches;

		public function __construct($args) {
			$this->that = $args['that'];
			$this->event_style = $args['eventstyle'] ?? 'works';
			$this->children_switches = $args['children'] ?? [];
		}

		public function Open($args) {
			print('<section class="block index-section ' . $args['class'] . '">');

			$count_note = $this->CountNote(['key'=>$args['count'] ?? '']);

			if(strlen($count_note)) {
				print('<div class="block-head">');
				print('<h2 class="block-title">' . $args['header'] . '</h2>');
				print('<p class="block-note">' . $count_note . '</p>');
				print('</div>');
			} else {
				print('<h2 class="block-title">' . $args['header'] . '</h2>');
			}

			return TRUE;
		}

			// CountNote()
			// Tests: IndexSectionsTest::testCountNote()
			// Test file: tests/src/modules/html/IndexSectionsTest.php
			/*
				"8,118 texts": how many of a section's kind there are under
				this entry, when the site asks for counts and the script
				counted them (SimpleORM::SetIndexSectionCounts()).  Empty
				otherwise, and the heading prints as it always did.
			*/

		public function CountNote($args) {
			$nouns = [
				'images'=>['picture', 'pictures'],
				'tags'=>['tag', 'tags'],
				'quotes'=>['quote', 'quotes'],
				'descriptions'=>['description', 'descriptions'],
				'textbodies'=>['text', 'texts'],
				'eventdates'=>['date', 'dates'],
				'likes'=>['upvote', 'upvotes'],
			];

			$key = $args['key'];
			$counts = $this->that->index_section_counts;

			if(!array_key_exists($key, $nouns) || !is_array($counts) || !array_key_exists($key, $counts)) {
				return '';
			}

			$count = (int)$counts[$key];

			return number_format($count) . ' ' . $nouns[$key][$count === 1 ? 0 : 1];
		}

			// Setting()
			// Tests: IndexSectionsTest::testSetting()
			// Test file: tests/src/modules/html/IndexSectionsTest.php
			/*
				A switch from the site's abstract globals, or its default --
				the page as it was -- for a site whose globals predate it.
			*/

		public function Setting($args) {
			$globals = $this->that->handler->globals ?? NULL;

			if(!is_object($globals) || !method_exists($globals, $args['name'])) {
				return $args['default'];
			}

			return $globals->{$args['name']}();
		}

		public function Close() {
			print('</section>');

			return TRUE;
		}

		public function EntryURL($args) {
			return $args['code'] . '/view.php';
		}

		public function EntryTitle($args) {
			$item = $args['item'];

			return $item['Entry.Title'] . ($item['Entry.Subtitle'] ? ' : ' . $item['Entry.Subtitle'] : '');
		}

			// A handful of entries, as cards
			// -------------------------------------------------------------

		public function DisplayChildren($args) {
			if(!$this->that->children_random || !count($this->that->children_random)) {
				return FALSE;
			}

			$this->Open(['class'=>'children index-children', 'header'=>$args['header']]);
			print('<div class="entry-list">');

			foreach($this->that->children_random as $child) {
				$entry_child = new module_entrychild(['that'=>$this->that, 'child'=>$child] + $this->children_switches);
				$entry_child->Display();
			}

			print('</div>');
			$this->Close();

			return TRUE;
		}

			// Pictures
			// -------------------------------------------------------------

		public function DisplayImages($args) {
			if(!$this->that->images_random || !count($this->that->images_random)) {
				return FALSE;
			}

			$this->Open(['class'=>'gallery', 'header'=>$args['header'], 'count'=>'images']);
			print('<ul class="gallery-grid">');

			foreach($this->that->images_random as $image) {
				$title = $this->EntryTitle(['item'=>$image]);

				print('<li><a href="' . ggurl($this->EntryURL(['code'=>$image['Entry.Code']])) . '" title="' . htmlspecialchars(strip_tags($title), ENT_QUOTES, 'UTF-8') . '">');
				print('<img alt="' . htmlspecialchars(strip_tags($title), ENT_QUOTES, 'UTF-8') . '" loading="lazy" width="' . ceil($image['IconPixelWidth']) . '" height="' . ceil($image['IconPixelHeight']) . '" src="/image/' . implode('/', str_split($image['FileDirectory'])) . '/' . $image['IconFileName'] . '">');
				print('</a></li>');
			}

			print('</ul>');
			$this->Close();

			return TRUE;
		}

			// Tags
			// -------------------------------------------------------------

		public function DisplayTags($args) {
			$tags = $this->TagsToShow();

			if(!count($tags)) {
				return FALSE;
			}

			$this->Open(['class'=>'tags', 'header'=>$args['header'], 'count'=>'tags']);
			print('<ul class="chips">');

			foreach($tags as $tag) {
				$count = (int) $this->that->tag_counts[$tag['Tag']];

				print('<li><a href="/view.php?action=browseByTag&amp;tag=' . urlencode($tag['Tag']) . '">' . $tag['Tag']);

				if($count > 1) {
					print(' <span class="chip-count">' . number_format($count) . '</span>');
				}

				print('</a></li>');
			}

			print('</ul>');
			$this->Close();

			return TRUE;
		}

			// TagsToShow()
			// Tests: IndexSectionsTest::testTagsToShow()
			// Test file: tests/src/modules/html/IndexSectionsTest.php
			/*
				The random tags, less any on fewer entries than the site's
				IndexTagMinimumCount() (Ben's notes: "index tags, count 5+
				only", and 2+ in another).  0, the default, keeps them all.
			*/

		public function TagsToShow() {
			$tags = is_array($this->that->tags_random) ? $this->that->tags_random : [];
			$minimum = (int)$this->Setting(['name'=>'IndexTagMinimumCount', 'default'=>0]);

			if($minimum < 1) {
				return $tags;
			}

			$shown = [];

			foreach($tags as $tag) {
				if((int)($this->that->tag_counts[$tag['Tag']] ?? 0) >= $minimum) {
					$shown[] = $tag;
				}
			}

			return $shown;
		}

			// Quotes, descriptions and texts: a passage, linked to its entry
			// -------------------------------------------------------------

		public function DisplayQuotes($args) {
			if(!$this->that->quotes_random || !count($this->that->quotes_random)) {
				return FALSE;
			}

			$this->Open(['class'=>'passages quotes', 'header'=>$args['header'], 'count'=>'quotes']);
			print('<div class="passage-grid">');

			foreach($this->that->quotes_random as $quote) {
				$this->DisplayPassage([
					'item'=>$quote,
					'text'=>'&ldquo;' . $quote['Quote'] . '&rdquo;',
					'class'=>'passage-quote',
				]);
			}

			print('</div>');
			$this->Close();

			return TRUE;
		}

		public function DisplayDescriptions($args) {
			if(!$this->that->descriptions_random || !count($this->that->descriptions_random)) {
				return FALSE;
			}

			$this->Open(['class'=>'passages', 'header'=>$args['header'], 'count'=>'descriptions']);
			print('<div class="passage-grid">');

			foreach($this->that->descriptions_random as $description) {
				$this->DisplayPassage([
					'item'=>$description,
					'text'=>$description['Description'],
					'class'=>'passage-description',
				]);
			}

			print('</div>');
			$this->Close();

			return TRUE;
		}

		public function DisplayTexts($args) {
			if(!$this->that->textbodies_random || !count($this->that->textbodies_random)) {
				return FALSE;
			}

			$this->Open(['class'=>'passages', 'header'=>$args['header'], 'count'=>'textbodies']);
			print('<div class="passage-grid">');

			foreach($this->that->textbodies_random as $textbody) {
				$this->DisplayPassage([
					'item'=>$textbody,
					'text'=>$this->that->cleanser_object->FormatListOutput(['text'=>mb_strcut($textbody['Text'], 0, 500)]),
					'class'=>'passage-text',
				]);
			}

			print('</div>');
			$this->Close();

			return TRUE;
		}

		public function DisplayPassage($args) {
			$item = $args['item'];
			$url = $this->EntryURL(['code'=>$item['Entry.Code']]);

			print('<figure class="passage ' . $args['class'] . '">');
			print('<blockquote><a href="' . ggurl($url) . '">' . $args['text'] . '</a></blockquote>');
			print('<figcaption><a href="' . ggurl($url) . '">' . $this->EntryTitle(['item'=>$item]) . '</a></figcaption>');
			print('</figure>');

			return TRUE;
		}

			// Dates
			// -------------------------------------------------------------

		public function DisplayEventDates($args) {
			if(!$this->that->eventdates_random || !count($this->that->eventdates_random)) {
				return FALSE;
			}

			$this->Open(['class'=>'chronology', 'header'=>$args['header'], 'count'=>'eventdates']);
			print('<ol class="timeline">');

			foreach($this->that->eventdates_random as $eventdate) {
				[$event_date, $event_time] = array_pad(explode(' ', $eventdate['EventDateTime']), 2, '00:00:00');
				$url = $this->EntryURL(['code'=>$eventdate['Entry.Code']]);

				print('<li class="timeline-item">');
				print('<time class="timeline-date">');

				if($event_date != '0000-00-00') {
					print(date("F j, Y", strtotime($event_date)));
				}

				if($event_time != '00:00:00') {
					print(' ' . $event_time);
				}

				print('</time> ');
				$this->DisplayEventText(['eventdate'=>$eventdate, 'url'=>$url]);
				print('</li>');
			}

			print('</ol>');
			$this->Close();

			return TRUE;
		}

			// DisplayEventText()
			// Tests: IndexSectionsTest::testDisplayEventText()
			// Test file: tests/src/modules/html/IndexSectionsTest.php
			/*
				"Publication of The Title." as one link; with the site's
				IndexEventDateAuthors() on and the work's author found
				(SimpleORM::SetEventDateAuthors()), ", by" and the author's
				own link follow it (Ben's note 101).  A person's dates are
				about that person, so they never get one.
			*/

		public function DisplayEventText($args) {
			$eventdate = $args['eventdate'];
			$text = $eventdate['Title'] . ' of ' . $this->EventSubject(['eventdate'=>$eventdate]);
			$author = $eventdate['author'] ?? NULL;

			if($this->event_style === 'people' || !is_array($author) || (string)$author['Code'] === '' || !$this->Setting(['name'=>'IndexEventDateAuthors', 'default'=>FALSE])) {
				print('<a class="timeline-text" href="' . ggurl($args['url']) . '">' . $text . '.</a>');

				return TRUE;
			}

			$author_url = $this->that->EntryAssociationURL(['section'=>$this->that->handler->globals->AssociationSectionCode(), 'code'=>$author['Code']]);

			print('<span class="timeline-text">');
			print('<a href="' . ggurl($args['url']) . '">' . $text . '</a>');
			print(', by <a href="' . ggurl($author_url) . '">' . $author['Title'] . '</a>.');
			print('</span>');

			return TRUE;
		}

			/*
				What the date belongs to.  A work is named; a person is
				described, by the subtitle their page gives them -- "an
				Anarchist Writer" -- falling back to their name.
			*/

		public function EventSubject($args) {
			$eventdate = $args['eventdate'];

			if($this->event_style !== 'people') {
				return $this->EntryTitle(['item'=>$eventdate]);
			}

			$subject = $eventdate['Entry.Subtitle'] ? $eventdate['Entry.Subtitle'] : $eventdate['Entry.Title'];
			$article = strpos('aeiou', strtolower(substr($subject, 0, 1))) !== FALSE ? 'an ' : 'a ';

			return $article . $subject;
		}

			// The best-liked
			// -------------------------------------------------------------

		public function DisplayLikes($args) {
			if(!$this->that->likes_random || !count($this->that->likes_random)) {
				return FALSE;
			}

			$this->Open(['class'=>'likes', 'header'=>$args['header'], 'count'=>'likes']);
			print('<ol class="ledger ledger-likes">');

			foreach($this->that->likes_random as $like) {
				$url = $this->EntryURL(['code'=>$like['Entry.Code']]);

				print('<li>');
				print('<span class="ledger-date">' . number_format($like['counts']['likes']) . ' upvotes</span>');
				print('<a class="ledger-title" href="' . ggurl($url) . '">' . $this->EntryTitle(['item'=>$like]) . '</a>');
				print('</li>');
			}

			print('</ol>');
			$this->Close();

			return TRUE;
		}
	}

?>
