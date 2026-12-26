<?php

		/*
			What other writers said about an entry, on its page: for each, a
			heading with the point, a short write-up of how that author
			discussed the work or the person, the author's own words as a
			quote, and under it who said it and where, linked to the text it
			comes from.  The first three show; the rest open from a Show more
			line, which works without JavaScript.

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
		public $first = 3;

		public function __construct($args) {
			$this->that = $args['that'];
		}

		public function Display($args) {
			$citations = $this->Citations();

			if(!count($citations)) {
				return TRUE;
			}

			$sources = $this->Sources(['citations'=>$citations]);
			$shown = array_slice($citations, 0, $this->first);
			$more = array_slice($citations, $this->first);

			print('<section class="block historical-citations" id="citations">');
			print('<h2 class="block-title">' . htmlspecialchars($args['header'] ?? 'What others have said', ENT_QUOTES, 'UTF-8') . '</h2>');

			foreach($shown as $citation) {
				print($this->Citation(['citation'=>$citation, 'source'=>$sources[(int)$citation['ReferenceEntryid']] ?? NULL]));
			}

			if(count($more)) {
				print('<details class="historical-citations-more">');
				print('<summary>Show ' . count($more) . ' more</summary>');

				foreach($more as $citation) {
					print($this->Citation(['citation'=>$citation, 'source'=>$sources[(int)$citation['ReferenceEntryid']] ?? NULL]));
				}

				print('</details>');
			}

			print('</section>');

			return TRUE;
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

			return $citations;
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

				$html .= '<figcaption>' . $line . '</figcaption>';
			}

			$html .= '</figure></article>';

			return $html;
		}
	}

?>
