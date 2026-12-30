<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			The page of a Reference book (J-952): a book the site cites and
			does not hold.  It shows the book's card -- who wrote, edited and
			translated it, who published it and when, its ISBN -- from its
			Publication row, and under that every entry the book is cited
			for, each with the heading of what the book says of it, linked
			to that entry's citations.

			The book's text is never here; the card and the list are the
			whole page.  A book cited for nothing shows its card alone.
			Nothing prints where the site has Publication switched off.
		*/

	class module_entryreferencebook extends module_spacing {
		public $that;

		public function __construct($args) {
			$this->that = $args['that'];
		}

		public function Display($args) {
			if(!$this->that->handler->abstractglobals->child_types->Publication_enabled()) {
				return TRUE;
			}

			print('<section class="block reference-book">');
			print($this->Card(['publication'=>$this->Publication()]));
			print($this->CitedFor(['rows'=>$this->Citations()]));
			print('</section>');

			return TRUE;
		}

		public function Publication() {
			$rows = $this->that->handler->db_access->RunQuery([
				'sql'=>'SELECT * FROM Publication WHERE Entryid = ? ORDER BY id LIMIT 1',
				'args'=>[(int)$this->that->entry['id']],
			]);

			return $rows[0] ?? [];
		}

			// The published entries this book is cited for, each once for every citation it has from the book, with the address of its page

		public function Citations() {
			if(!$this->that->handler->abstractglobals->child_types->AcademicReference_enabled()) {
				return [];
			}

			return (array)$this->that->handler->db_access->RunQuery([
				'sql'=>'SELECT Cited.id, Cited.Title, AcademicReference.Heading, AcademicReference.ChapterTitle, MIN(Assignment.id) AS Assignmentid ' .
					'FROM AcademicReference JOIN Entry Cited ON Cited.id = AcademicReference.Entryid ' .
					'JOIN Assignment ON Assignment.Childid = Cited.id ' .
					'WHERE AcademicReference.ReferenceEntryid = ? AND AcademicReference.Verdict <> ? AND Cited.Publish = 1 ' .
					'GROUP BY AcademicReference.id, Cited.id, Cited.Title, AcademicReference.Heading, AcademicReference.ChapterTitle ' .
					'ORDER BY Cited.Title, AcademicReference.id',
				'args'=>[(int)$this->that->entry['id'], 'conflicts'],
			]);
		}

			// The card: one line for each thing the Publication row gives, and none for what it leaves empty

		public function Card($args) {
			$publication = $args['publication'] ?: [];
			$text = function($value) { return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8'); };
			$labels = [
				'Authors'=>'By',
				'Editors'=>'Edited by',
				'Translators'=>'Translated by',
				'Publisher'=>'Publisher',
				'Edition'=>'Edition',
				'Year'=>'Year',
				'ISBN'=>'ISBN',
			];
			$lines = '';

			foreach($labels as $field => $label) {
				if(strlen(trim((string)($publication[$field] ?? '')))) {
					$lines .= '<dt>' . $label . '</dt><dd>' . $text($publication[$field]) . '</dd>';
				}
			}

			if(!strlen($lines)) {
				return '';
			}

			return '<dl class="reference-book-card">' . $lines . '</dl>';
		}

		public function CitedFor($args) {
			$rows = $args['rows'];
			$text = function($value) { return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8'); };

			if(!count($rows)) {
				return '';
			}

			$html = '<h2 class="block-title">Cited for</h2><ul class="reference-book-cited">';

			foreach($rows as $row) {
				$html .= '<li><a href="/?id=' . (int)$row['Assignmentid'] . '#citations">' . $text($row['Title']) . '</a>';

				if(strlen(trim((string)($row['Heading'] ?? '')))) {
					$html .= ': ' . $text($row['Heading']);
				}

				if(strlen(trim((string)($row['ChapterTitle'] ?? '')))) {
					$html .= ' <span class="reference-book-place">(“' . $text($row['ChapterTitle']) . '”)</span>';
				}

				$html .= '</li>';
			}

			return $html . '</ul>';
		}
	}

?>
