<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Decides, for one book of a books file, whether it can be made and
		what its Entry and Publication rows hold (J-952).  Nothing here
		touches the database, so each outcome is tested without one;
		ReferenceBookImporter asks and writes.

		A reference book is a catalog card for a book the site cites and
		does not hold: a title, a code, and who published it and when.
		It never carries the book's text.
	*/

	class ReferenceBook {
		public function __construct($args) {
		}

			/*
				Why this book cannot be made, or '' when it can.  The code is
				the worker's to choose and only checked here, since a citation
				names its book by that same code.
			*/

		public function Refusal($args) {
			$book = $args['book'];
			$code = (string)($book['Code'] ?? '');

			if(!strlen(trim((string)($book['Title'] ?? '')))) {
				return 'no Title';
			}

			if(!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $code)) {
				return 'its Code "' . $code . '" is not lowercase words joined by hyphens';
			}

			if($code === 'reference') {
				return 'its Code is the Reference branch\'s own';
			}

			if(!strlen(trim((string)($book['Authors'] ?? ''))) && !strlen(trim((string)($book['Editors'] ?? '')))) {
				return 'no Authors and no Editors';
			}

			return '';
		}

			/*
				The rows as Entry and Publication hold them, every text cut to
				its column; the lengths are the table descriptions'.
			*/

		public function Rows($args) {
			$book = $args['book'];
			$title = mb_substr(trim((string)$book['Title']), 0, 255);

			$entry = [
				'Title'=>$title,
				'Subtitle'=>mb_substr(trim((string)($book['Subtitle'] ?? '')), 0, 255),
				'ListTitle'=>$this->ListTitle(['title'=>$title]),
				'ListTitleSortKey'=>$this->ListTitleSortKey(['title'=>$title]),
				'Code'=>(string)$book['Code'],
				'Publish'=>1,
			];

			$lengths = [
				'Authors'=>1024,
				'Editors'=>1024,
				'Translators'=>1024,
				'Publisher'=>255,
				'Edition'=>255,
				'Year'=>32,
				'ISBN'=>32,
			];

			$publication = [];

			foreach($lengths as $field => $length) {
				$publication[$field] = mb_substr(trim((string)($book[$field] ?? '')), 0, $length);
			}

			return ['entry'=>$entry, 'publication'=>$publication];
		}

			/*
				A title as lists file it, its leading article moved to the
				end: "Oxford Spanish Dictionary, The".  The sort key is the
				same without marks or accents, as the Edit form's own are.
			*/

		public function ListTitle($args) {
			if(preg_match('/^(The|An|A)\s+(.+)$/u', $args['title'], $parts)) {
				return $parts[2] . ', ' . $parts[1];
			}

			return $args['title'];
		}

		public function ListTitleSortKey($args) {
			$key = $this->ListTitle($args);
			$key = preg_replace('/[\x{0300}-\x{036f}]/u', '', normalizer_normalize($key, Normalizer::FORM_D));
			$key = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $key);

			return trim(preg_replace('/\s+/u', ' ', $key));
		}

			/*
				Whether what the site holds differs from the rows wanted.  A
				missing Publication row is a difference.
			*/

		public function Changed($args) {
			foreach(['entry', 'publication'] as $table) {
				if(!is_array($args['live'][$table] ?? NULL)) {
					return TRUE;
				}

				foreach($args['rows'][$table] as $field => $value) {
					if((string)($args['live'][$table][$field] ?? '') !== (string)$value) {
						return TRUE;
					}
				}
			}

			return FALSE;
		}
	}

?>
