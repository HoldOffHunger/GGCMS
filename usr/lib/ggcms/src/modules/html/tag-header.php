<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			The head of a page of entries sharing a tag: the tag as its
			title, how many entries carry it, and -- when the word is in the
			dictionaries -- what it means, on a catalogue card.

				ggreq('modules/html/tag-header.php');
				$tag_header = new module_tagheader(['that'=>$this]);
				$tag_header->Display();
				...
				$tag_header->DisplayDefinitions();

			It is the entry header with a different title and byline, so the
			site bar and the page head's pictures come from the same place.
		*/

	require_once(GGCMS_DIR . 'modules/html/entry-header.php');

	class module_tagheader extends module_entryheader {
		public function __construct($args) {
			$this->that = $args['that'];
			$this->header_text = $this->that->tag_cleansed;
			$this->record_list_count = count((array) $this->that->record_list);
		}

		public function DisplayKicker() {
			print('<p class="page-kicker">Tagged</p>');

			return TRUE;
		}

		public function DisplayByline() {
			$count = (int) $this->that->entry_count;

			print('<p class="page-byline">');
			print(number_format($count) . ' ' . ($count === 1 ? 'entry' : 'entries'));

			if($this->that->master_record && $this->that->master_record['Title']) {
				print(' in ' . $this->that->master_record['Title']);
			}

			print('</p>');

			return TRUE;
		}

			/*
				The word's definitions, folded so the tagged entries stay in
				reach.  The cards are module_definitions', which WordWeight's
				word pages share.
			*/

		public function DisplayDefinitions() {
			if(!$this->that->definition_count) {
				return FALSE;
			}

			require_once(GGCMS_DIR . 'modules/html/definitions.php');
			$definitions = new module_definitions(['that'=>$this->that, 'fold'=>TRUE]);

			return $definitions->Display();
		}

			/*
				The tags most often on the same entries, with how many they
				share, and three others at random to wander to (J-257).  The
				page sets both only where the site turned them on.
			*/

		public function DisplayRelatedTags() {
			$related = (array) $this->that->related_tags;
			$wander = (array) $this->that->wander_tags;

			if(!$related && !$wander) {
				return FALSE;
			}

			print('<div class="block page-wide related-tags">');

			if($related) {
				print('<h2 class="related-tags-title">Found with it</h2>');
				print('<ul class="chips chips-small">');

				foreach($related as $row) {
					print('<li><a href="' . ggurl($this->TagURL(['tag'=>$row['Tag']])) . '">' . ggattr($row['Tag']));
					print(' <span class="chip-count" title="entries with both">' . number_format((int) $row['Shared']) . '</span>');
					print('</a></li>');
				}

				print('</ul>');
			}

			if($wander) {
				print('<p class="related-tags-wander">Or wander to ');

				$links = [];

				foreach($wander as $row) {
					$links[] = '<a href="' . ggurl($this->TagURL(['tag'=>$row['Tag']])) . '">' . ggattr($row['Tag']) . '</a>';
				}

				print(implode(', ', $links) . '.</p>');
			}

			print('</div>');

			return TRUE;
		}

		public function TagURL($args) {
			return '/view.php?action=browseByTag&tag=' . urlencode($args['tag']);
		}
	}

?>
