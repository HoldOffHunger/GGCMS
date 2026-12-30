<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'modules/html/modify-records.php');

		/*
			An entry's academic references on a modify.php form: the book
			that backs it, where in the book -- headword, volume, chapter,
			page -- and whether the book supports what the entry says.

			A historical citation (J-952) is the same record with three more
			fields filled: a heading, a write-up of how the author discussed
			the entry, and the author's own words as a quote.

			The book is chosen from the entries under the site's Reference
			branch, by way of modify.php's ReferenceChoices().  A site with
			no Reference branch yet gets the raw entry id instead, as
			Association does when it shows raw ids.

			Every input is named academicreference_<Field>, which
			SetRecordFromQuery() strips back to the column: Page, Note and
			the rest would otherwise share a name with another kind's input.
		*/

	class module_modifyacademicreference extends module_modifyrecords {
		public function Records() {
			return $this->that->academicreference;
		}

		public function IsShown($args) {
			return $args['record'] && (int)$args['record']['ReferenceEntryid'];
		}

		public function Slug() {
			return 'academicreference';
		}

		public function AddLabel() {
			return 'Add Academic Reference';
		}

		public function DisplayFields($args) {
			$record = $args['record'];
			$mode = $args['mode'];

			print('Book : ');
			$this->DisplayBook($args);

			print('Headword : ');
			$this->DisplayText(['field'=>'Headword', 'size'=>24, 'maxlength'=>255, 'record'=>$record, 'mode'=>$mode]);

			print('<br>Volume : ');
			$this->DisplayText(['field'=>'VolumeNumber', 'size'=>6, 'maxlength'=>32, 'record'=>$record, 'mode'=>$mode]);
			print(' Volume Title : ');
			$this->DisplayText(['field'=>'VolumeTitle', 'size'=>24, 'maxlength'=>255, 'record'=>$record, 'mode'=>$mode]);

			print('<br>Chapter : ');
			$this->DisplayText(['field'=>'ChapterNumber', 'size'=>6, 'maxlength'=>32, 'record'=>$record, 'mode'=>$mode]);
			print(' Chapter Title : ');
			$this->DisplayText(['field'=>'ChapterTitle', 'size'=>24, 'maxlength'=>255, 'record'=>$record, 'mode'=>$mode]);

			print('<br>Page : ');
			$this->DisplayText(['field'=>'Page', 'size'=>6, 'maxlength'=>32, 'record'=>$record, 'mode'=>$mode]);

			print(' Verdict : ');
			$this->form->DisplayFormField([
				'type'=>'select',
				'name'=>$this->Name(['name'=>'academicreference_Verdict', 'mode'=>$mode]),
				'options'=>$this->VerdictOptions(),
				'selected'=>($mode === 'row' && strlen((string)$record['Verdict'])) ? $record['Verdict'] : 'supports',
			]);

			print('<br>Note : ');
			$this->DisplayText(['field'=>'Note', 'size'=>60, 'maxlength'=>512, 'record'=>$record, 'mode'=>$mode]);

			print('<br>Heading : ');
			$this->DisplayText(['field'=>'Heading', 'size'=>60, 'maxlength'=>255, 'record'=>$record, 'mode'=>$mode]);

			print('<br>Write-up : ');
			$this->DisplayTextArea(['field'=>'WriteUp', 'rows'=>5, 'maxlength'=>1024, 'record'=>$record, 'mode'=>$mode]);

			print('<br>Quote : ');
			$this->DisplayTextArea(['field'=>'Quote', 'rows'=>3, 'maxlength'=>1024, 'record'=>$record, 'mode'=>$mode]);

				// 1 shows first on the entry's page, 2 next; 0 is no priority, shown after those that have one
			print('<br>Priority : ');
			$this->DisplayText(['field'=>'Priority', 'size'=>4, 'maxlength'=>6, 'record'=>$record, 'mode'=>$mode]);

			return TRUE;
		}

			// A text input for one column, filled from the record in a row.

		public function DisplayText($args) {
			$field = $args['field'];

			$text_args = [
				'type'=>'text',
				'name'=>$this->Name(['name'=>'academicreference_' . $field, 'mode'=>$args['mode']]),
				'size'=>$args['size'],
				'maxlength'=>$args['maxlength'],
			];

			if($args['mode'] === 'row') {
				$text_args['value'] = $args['record'][$field];
			}

			$this->form->DisplayFormField($text_args);

			return TRUE;
		}

			// A text area for one of the longer columns, filled from the record in a row.

		public function DisplayTextArea($args) {
			$field = $args['field'];

			$text_args = [
				'type'=>'textarea',
				'name'=>$this->Name(['name'=>'academicreference_' . $field, 'mode'=>$args['mode']]),
				'cols'=>60,
				'rows'=>$args['rows'],
				'maxlength'=>$args['maxlength'],
			];

			if($args['mode'] === 'row') {
				$text_args['value'] = $args['record'][$field];
			}

			$this->form->DisplayFormField($text_args);

			return TRUE;
		}

		public function DisplayBook($args) {
			$mode = $args['mode'];
			$name = $this->Name(['name'=>'academicreference_ReferenceEntryid', 'mode'=>$mode]);
			$chosen = $mode === 'row' ? (string)$args['record']['ReferenceEntryid'] : '';
			$books = $this->that->ReferenceChoices();

			if(!count($books)) {
				$id_args = ['type'=>'text', 'name'=>$name, 'size'=>8, 'maxlength'=>11];

				if($mode === 'row') {
					$id_args['value'] = $chosen;
				}

				$this->form->DisplayFormField($id_args);

				return TRUE;
			}

			$options = $this->BookOptions(['books'=>$books, 'chosen'=>$chosen]);

			$this->form->DisplayFormField([
				'type'=>'select',
				'name'=>$name,
				'options'=>$options,
				'selected'=>$chosen,
			]);

			return TRUE;
		}

			/*
				The choices for a row's book: none, then the Reference branch's
				books.  A historical citation's source is more often a text in
				the site's own library than a book of that branch, and a select
				that left it out would post the row back with no source: the
				save then took the row for a blank one and emptied its verdict,
				so every citation of an entry lost its source at the entry's
				next save, the form's or modify_entry.php's (27 December 2026).
				A source that is not one of the books is therefore offered too,
				by its entry id, and stays chosen.
			*/

		public function BookOptions($args) {
			$chosen = (string)$args['chosen'];
			$listed = FALSE;

			$options = [[
				'optionvalue'=>'',
				'optiontitle'=>'(none)',
				'optionmouseover'=>'No book',
			]];

			foreach($args['books'] as $book) {
				$listed = $listed || (string)$book['id'] === $chosen;

				$options[] = [
					'optionvalue'=>$book['id'],
					'optiontitle'=>mb_strlen($book['Title']) > 50 ? mb_substr($book['Title'], 0, 50) . '...' : $book['Title'],
					'optionmouseover'=>'[' . $book['id'] . '] ' . $book['Title'],
				];
			}

			if(!$listed && (int)$chosen) {
				$options[] = [
					'optionvalue'=>$chosen,
					'optiontitle'=>'Entry ' . $chosen . ' (not a Reference book)',
					'optionmouseover'=>'[' . $chosen . '] An entry outside the Reference branch, such as a text in the library',
				];
			}

			return $options;
		}

		public function VerdictOptions() {
			$options = [];

			foreach($this->that->AcademicReferenceVerdicts() as $verdict) {
				$options[] = [
					'optionvalue'=>$verdict,
					'optiontitle'=>$verdict,
					'optionmouseover'=>'Set Verdict to ' . $verdict,
				];
			}

			return $options;
		}
	}

?>
