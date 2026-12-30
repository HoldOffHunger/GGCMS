<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			What to read next, at the end of a text (J-46): up to three of the
			entries it recommends, each with its picture, its title and its
			author.  Nothing at all is printed when there is nothing to
			recommend.

			A recommendation is an Association row of Type Recommendation --
			AssociationTypes, in classes/Database/ -- and is shown where a
			reader finishes, which depends on the page:

			  a text on one page       at its foot
			  a work with chapters     after its list of chapters
			  a work's last chapter    what the chapter itself recommends, or
			                           else what the work does
			  any other chapter        nothing: the next chapter is what to
			                           read next, and the page says so already

			A part of a book that is itself in parts is finished the same way:
			the last chapter of the last part shows what the book recommends.
		*/

	class module_readnext extends module_spacing {
		const MOST = 3;

		public $that;
		public $chapter;

			// 'chapter' is TRUE for a page laid out as a part of the work above it

		public function __construct($args) {
			$this->that = $args['that'];
			$this->chapter = !empty($args['chapter']);
		}

			// Display()
			// Tests: ReadNextTest::testDisplay()
			// Test file: tests/src/modules/html/ReadNextTest.php

		public function Display() {
			$source = $this->Source();

			if(!$source) {
				return FALSE;
			}

			$entries = $this->that->GetRecommendedEntries(['entry'=>$source, 'except'=>$this->that->entry['id'], 'max'=>static::MOST]);

			if(!count($entries)) {
				return FALSE;
			}

			print('<section class="block associations read-next" id="read-next">');
			print('<h2 class="block-title">Read next</h2>');

			foreach($entries as $entry) {
				$this->DisplayCard(['entry'=>$entry]);
			}

			print('</section>');

			return TRUE;
		}

			// Source()
			// Tests: ReadNextTest::testSource()
			// Test file: tests/src/modules/html/ReadNextTest.php
			/*
				The entry whose recommendations this page shows, or NULL.  The
				database is asked where a chapter stands only when there is
				something to show, so a page with nothing to recommend costs no
				query.
			*/

		public function Source() {
			$entry = $this->that->entry;
			$record_list = array_values($this->that->record_list);
			$place = count($record_list) - 1;

				// The section itself -- /anarchism/ -- is at 0, and a work at 1
			if(!$this->chapter || $place < 2) {
				return !empty($entry['recommendation']) ? $entry : NULL;
			}

			$works = array_slice($record_list, 1, $place - 1);

			if(empty($entry['recommendation']) && !count(array_filter(array_column($works, 'recommendation')))) {
				return NULL;
			}

			while($place >= 2) {
				$work = $record_list[$place - 1];

				if($this->that->orm->GetLastChildid(['parentid'=>$work['id']]) !== (int)$record_list[$place]['id']) {
					return NULL;
				}

				if(!empty($entry['recommendation'])) {
					return $entry;
				}

				if(!empty($work['recommendation'])) {
					return $work;
				}

				$place--;
			}

			return NULL;
		}

		public function DisplayCard($args) {
			$entry = $args['entry'];
			$url = $this->EntryURL(['entry'=>$entry]);
			$image = $entry['image'][0] ?? NULL;
			$author = $this->AuthorName(['entry'=>$entry]);

			print('<article class="author-card">');

			if($image) {
				print('<a class="author-card-image" href="' . ggurl($url) . '" tabindex="-1" aria-hidden="true">');
				print('<img alt="" loading="lazy" src="/image/' . implode('/', str_split($image['FileDirectory'])) . '/' . $image['IconFileName'] . '">');
				print('</a>');
			}

			print('<div class="author-card-body">');
			print('<h3 class="author-card-name"><a href="' . ggurl($url) . '">' . $this->CleanTitle(['title'=>$entry['Title']]) . '</a></h3>');

			if($author !== '') {
				print('<p class="author-card-subtitle">by ' . $author . '</p>');
			}

			print('</div>');
			print('</article>');

			return TRUE;
		}

			// AuthorName()
			// Tests: ReadNextTest::testAuthorName()
			// Test file: tests/src/modules/html/ReadNextTest.php
			/*
				The first person credited as its Author, as the entry's own page
				picks one (entry-record.php), or else its first Artist, who made
				a song or a picture that has no author.  '' when nobody is: an
				editor or a translator is neither, and is not named.
			*/

		public function AuthorName($args) {
			$artist = '';

			foreach((array)($args['entry']['association'] ?? []) as $association) {
				$credit = $association['SubType'] ?? '';

				if(($association['Type'] ?? '') !== 'Role' || !in_array($credit, ['Author', 'Artist'], TRUE)) {
					continue;
				}

				$name = $this->CleanTitle(['title'=>$association['entry']['Title'] ?? '']);

				if(!preg_match('/[^\p{Z}\p{C}]/u', $name)) {		# nothing to see: a no-break space is no name, "0" is
					continue;
				}

				if($credit === 'Author') {
					return $name;
				}

				if($artist === '') {
					$artist = $name;
				}
			}

			return $artist;
		}

			// EntryURL()
			// Tests: ReadNextTest::testEntryURL()
			// Test file: tests/src/modules/html/ReadNextTest.php

		public function EntryURL($args) {
			$entry = $args['entry'];
			$codes = [];

			foreach($entry['parents'] as $parent) {
				if((string)$parent['Code'] !== '' && (int)$parent['id'] !== (int)$entry['id']) {
					$codes[] = $parent['Code'];
				}
			}

			$codes[] = $entry['Code'];

			return '/' . implode('/', $codes) . '/view.php';
		}

			// Titles are kept as they are printed, but for control characters

		public function CleanTitle($args) {
			return trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F-\x9F]/u', '', (string)$args['title']));
		}
	}

?>
