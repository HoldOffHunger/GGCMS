<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			What other writers said about an entry, on its page: for each, a
			heading with the point, a short write-up of how that author
			discussed the work or the person, the author's own words as a
			quote, and under it who said it and where, linked to the text it
			comes from.

			An entry may have any number.  Its own page shows the first
			eight, and where there are more a line under them links to
			citations.php, the page that lists them all.  First means by
			Priority: 1 before 2, and every row with a priority before those
			with none (0), which keep the order they were saved in.

			A historical citation (J-952) is an AcademicReference row with a
			Heading, a WriteUp and a Quote, its ReferenceEntryid the text in
			the site's own library that it is drawn from, and its Note the
			source line as written: author, title, year.  A row with no
			heading is a reference book's citation, and
			module_entryacademicreferences' to show.

			A conflicts verdict is not shown, as there.  Nothing prints
			where the site has AcademicReference switched off or the entry
			has none to show.
		*/

	class module_entryhistoricalcitations extends module_spacing {
		public $that;
		public $first = 8;

		public function __construct($args) {
			$this->that = $args['that'];
		}

		public function Display($args) {
			$citations = $this->Citations();

			if(!count($citations)) {
				return TRUE;
			}

			$shown = array_slice($citations, 0, $this->first);
			$sources = $this->Sources(['citations'=>$shown]);

			print('<section class="block historical-citations" id="citations">');
			print('<h2 class="block-title">' . htmlspecialchars($args['header'] ?? 'What others have said', ENT_QUOTES, 'UTF-8') . '</h2>');

			foreach($shown as $citation) {
				print($this->Citation(['citation'=>$citation, 'source'=>$sources[(int)$citation['ReferenceEntryid']] ?? NULL]));
			}

				// Only where there are more than the page shows: citations.php answers for any entry, and is linked from none that it would only repeat
			if(count($citations) > count($shown)) {
				print('<p class="historical-citations-all"><a href="citations.php">See all ' . count($citations) . '</a></p>');
			}

			print('</section>');

			return TRUE;
		}

			// Every citation the entry has, for citations.php.  FALSE where there is none, which that script answers with a 404.

		public function DisplayAll($args) {
			$citations = $this->Citations();

			if(!count($citations)) {
				return FALSE;
			}

			$sources = $this->Sources(['citations'=>$citations]);

			print('<section class="block historical-citations" id="citations">');

			foreach($citations as $citation) {
				print($this->Citation(['citation'=>$citation, 'source'=>$sources[(int)$citation['ReferenceEntryid']] ?? NULL]));
			}

			print('</section>');

			return TRUE;
		}

			// Whether the entry has more than its own page shows, so that citations.php has something of its own to say.

		public function HasMoreThanShown() {
			return count($this->Citations()) > $this->first;
		}

			// The entry's rows that are historical citations and may be shown to a reader.

		public function Citations() {
			$citations = [];

			if(!$this->that->handler->abstractglobals->child_types->AcademicReference_enabled()) {
				return $citations;
			}

			foreach((array)($this->that->entry['academicreference'] ?? []) as $citation) {
				if(!$citation || !in_array($citation['Verdict'], ['supports', 'mentions'], TRUE)) {
					continue;
				}

				if(!strlen(trim((string)($citation['Heading'] ?? ''))) || !strlen(trim((string)($citation['Quote'] ?? '')))) {
					continue;
				}

				$citations[] = $citation;
			}

			return $this->Ordered(['citations'=>$citations]);
		}

			/*
				By priority: 1 first, then 2, and those with none (0) after
				every one that has it.  Rows that tie keep the order they
				came in, which is the order they were saved.
			*/

		public function Ordered($args) {
			$keyed = [];

			foreach(array_values($args['citations']) as $position => $citation) {
				$priority = max(0, (int)($citation['Priority'] ?? 0));
				$keyed[] = ['rank'=>$priority ? $priority : PHP_INT_MAX, 'position'=>$position, 'citation'=>$citation];
			}

			usort($keyed, function($one, $other) {
				return [$one['rank'], $one['position']] <=> [$other['rank'], $other['position']];
			});

			return array_column($keyed, 'citation');
		}

			// The texts the citations are drawn from, by id, each with its permalink's assignment.  One that is not published has no page to link to.

		public function Sources($args) {
			$ids = array_values(array_unique(array_filter(array_map(function($citation) { return (int)$citation['ReferenceEntryid']; }, $args['citations']))));
			$sources = [];

			if(!count($ids)) {
				return $sources;
			}

			$rows = $this->that->handler->db_access->RunQuery([
				'sql'=>'SELECT Entry.id, MIN(Assignment.id) AS Assignmentid FROM Entry ' .
					'LEFT JOIN Assignment ON Assignment.Childid = Entry.id WHERE Entry.id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') AND Entry.Publish = 1 GROUP BY Entry.id',
				'args'=>$ids,
			]);

			foreach((array)$rows as $row) {
				$sources[(int)$row['id']] = $row;
			}

			return $sources;
		}

			/*
				Where in a book the words are, as the source line ends: the
				chapter by its title, then the page.  A text in the site's own
				library has neither, and its line ends at its title.
			*/

		public function Place($args) {
			$citation = $args['citation'];
			$chapter = trim((string)($citation['ChapterTitle'] ?? ''));
			$page = trim((string)($citation['Page'] ?? ''));
			$place = '';

			if(strlen($chapter)) {
				$place .= ', “' . $chapter . '”';
			}

			if(strlen($page)) {
				$place .= (preg_match('/[-–,]/u', $page) ? ', pp. ' : ', p. ') . $page;
			}

			return $place;
		}

			/*
				One citation.  Every field is typed by hand or written by a
				worker, so every one is escaped.  The pull quote's own styles
				put the quotation marks round the words.
			*/

		public function Citation($args) {
			$citation = $args['citation'];
			$source = $args['source'];
				// A line break typed inside a field is a space on the page: the write-up is one paragraph
			$text = function($value) { return htmlspecialchars(trim(preg_replace('/\s+/u', ' ', (string)$value)), ENT_QUOTES, 'UTF-8'); };

			$html = '<article class="historical-citation">';
			$html .= '<h3 class="historical-citation-heading">' . $text($citation['Heading']) . '</h3>';

			if(strlen(trim((string)($citation['WriteUp'] ?? '')))) {
				$html .= '<p class="historical-citation-writeup">' . $text($citation['WriteUp']) . '</p>';
			}

			$html .= '<figure class="pull-quote"><blockquote><p>' . $text($citation['Quote']) . '</p></blockquote>';

			if(strlen(trim((string)($citation['Note'] ?? '')))) {
				$line = $text($citation['Note']);

				if($source && (int)$source['Assignmentid']) {
					$line = '<a href="/?id=' . (int)$source['Assignmentid'] . '">' . $line . '</a>';
				}

				$html .= '<figcaption>' . $line . $text($this->Place(['citation'=>$citation])) . '</figcaption>';
			}

			$html .= '</figure></article>';

			return $html;
		}
	}

?>
