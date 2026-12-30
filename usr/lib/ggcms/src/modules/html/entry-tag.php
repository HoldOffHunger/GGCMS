<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class module_entrytag extends module_spacing {
		public $that;

		public function __construct($args) {
			$this->that = $args['that'];
		}

		public function BackToTopLinkBox() {
			print('<a class="to-top" href="#top">Back to top</a>');

			return TRUE;
		}

			/*
				The entry's tags, each with how many entries on the site share
				it -- a count of 1 says nothing, so it is left off.
			*/

		public function Display($args) {
			$suggest = $this->TakesSuggestions();

			if(!$this->that->entry['tag'] || !$this->that->counts['tag']) {
				if($suggest) {
					print('<section class="block tags" id="tag">');
					print('<h2 class="block-title">Tags</h2>');
					$this->DisplaySuggestLink();
					print('</section>');
				}

				return TRUE;
			}

			print('<section class="block tags" id="tag">');
			print('<h2 class="block-title">Tags</h2>');
			print('<ul class="chips">');

			$tags = $this->that->entry['tag'];

			$max_limit = $this->that->counts['tag'];

			shuffle($tags);

			for($i = 0; $i < $max_limit; $i++) {
				$tag = $tags[$i];
				$count = (int) $this->that->tag_counts[$tag['Tag']];

				print('<li><a href="/view.php?action=browseByTag&amp;tag=' . urlencode($tag['Tag']) . '">');
				print(htmlspecialchars((string)$tag['Tag'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', FALSE));		# J-313: readers' words are among them now; a stored &amp; stays one

				if($count > 1) {
					print(' <span class="chip-count">' . number_format($count) . '</span>');
				}

				print('</a></li>');
			}

			print('</ul>');

			if($suggest) {
				$this->DisplaySuggestLink();
			}

			print('</section>');

			return TRUE;
		}

			// TakesSuggestions()
			// Tests: EntryTagTest::testTheLinkIsOnlyWhereTheSiteTakesTags()
			// Test file: tests/src/modules/html/EntryTagTest.php
			// Whether readers may suggest a tag for this entry (J-313).  Asked before the block is drawn, by a page whose entry has no tags.

		public function TakesSuggestions() {
			$globals = $this->that->handler->globals ?? NULL;

			if(!is_object($globals) || !method_exists($globals, 'UserTagsEnabled') || $globals->UserTagsEnabled() !== TRUE) {
				return FALSE;
			}

			return !empty($this->that->entry['id']) && !empty($this->that->entry['Publish']) && count((array)$this->that->object_list) > 0;
		}

		public function DisplaySuggestLink() {
			print('<p class="tags-suggest"><a href="user-tags.php" rel="nofollow">Suggest a tag</a></p>');

			return TRUE;
		}
	}

?>
