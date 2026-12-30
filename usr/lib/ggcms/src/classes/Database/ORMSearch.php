<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Site search over published entries.

		A title or subtitle match counts eighty times a text match
		($title_weight). Measured on RevoltLib, 6 December 2026: a title
		score of about 6 has to clear a text score of about 435, or the
		page named for the search stays under a text that repeats the word.
		An exact title match ($exact_title_bonus) leads a text that only
		mentions the words. A person's own page still leads that: the
		search word is the title's first or last word, however many words
		the name has, and the page is filed in a directory whose published
		children are mostly two-word titles ($named_page_bonus). Measured
		on RevoltLib, 14 December 2026: "Mikhail Bakunin", "Peter Kropotkin"
		and "Emma Goldman" are each first for their surname, and so is
		"Voltairine De Cleyre" for cleyre. The text score is the strongest single
		text body. Description and Quote are not searched.

		The words are bound parameters. The mode is only ever one of the two
		names SearchMode() returns, never the request itself.

		A language (J-267) keeps only text bodies in that language, and
		titles of entries that have one. It is bound too, and only ever a
		code SearchLanguage() accepted.
	*/

	class ORMSearch {
		public $dbaccessobject;
		public $title_weight = 80;
		public $exact_title_bonus = 100000;
		public $named_page_bonus = 200000;

		public function __construct($args) {
			$this->dbaccessobject = $args['dbaccessobject'];
		}

			// Search()
			// Tests: ORMSearchTest::testSearch()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				One row per published entry, highest score first.
			*/

		public function Search($args) {
			$term = $this->SearchTerm(['searchterms'=>$args['searchterms']]);
			$mode = $this->SearchMode(['mode'=>isset($args['mode']) ? $args['mode'] : '']);
			$start_index = isset($args['startindex']) ? (int)$args['startindex'] : 0;
			$limit = isset($args['endindex']) ? (int)$args['endindex'] : 0;

			$language = $this->SearchLanguage(['language'=>isset($args['language']) ? $args['language'] : '']);

			$sql = $this->RankedEntriesSQL(['mode'=>$mode, 'language'=>$language, 'relevance'=>!empty($args['relevance'])]);

			if($start_index > 0 && $limit > 0) {
				$sql .= 'LIMIT ' . ((int)$start_index - 1) . ', ' . (int)$limit . ' ';	# cast: LIMIT won't take a bound string (J-420)
			}

			return $this->Fill(['sql'=>$sql . ';', 'term'=>$term, 'values'=>$this->RankedEntriesValues(['term'=>$term, 'language'=>$language])]);
		}

			// SearchResultsCount()
			// Tests: ORMSearchTest::testSearchResultsCount()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				Counts entries, not text bodies.
			*/

		public function SearchResultsCount($args) {
			return $this->SearchResultsSummary($args)['count'];
		}

			// SearchResultsSummary()
			// Tests: ORMSearchTest::testSearchResultsSummary()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				The count, and the best relevance any result has (J-267's
				match percent is measured against it), in the one query.
			*/

		public function SearchResultsSummary($args) {
			$mode = $this->SearchMode(['mode'=>isset($args['mode']) ? $args['mode'] : '']);
			$language = $this->SearchLanguage(['language'=>isset($args['language']) ? $args['language'] : '']);
			$sql = 'SELECT COUNT(*) AS count, MAX(found.relevance) AS top_relevance FROM (' . $this->RankedEntriesSQL(['mode'=>$mode, 'language'=>$language, 'relevance'=>TRUE]) . ') AS found;';
			$results = $this->Fill(['sql'=>$sql, 'term'=>$args['searchterm'], 'values'=>$this->RankedEntriesValues(['term'=>$args['searchterm'], 'language'=>$language])]);

			if(!$results || !isset($results[0]['count'])) {
				return ['count'=>0, 'top_relevance'=>0.0];
			}

			return [
				'count'=>(int)$results[0]['count'],
				'top_relevance'=>isset($results[0]['top_relevance']) ? (float)$results[0]['top_relevance'] : 0.0,
			];
		}

			// SearchMode()
			// Tests: ORMSearchTest::testSearchMode()
			// Test file: tests/src/classes/Database/ORMSearchTest.php

		public function SearchMode($args) {
			if(isset($args['mode']) && $args['mode'] === 'BOOLEAN') {
				return 'BOOLEAN';
			}

			return 'NATURAL LANGUAGE';
		}

			// SearchLanguage()
			// Tests: ORMSearchTest::testSearchLanguage()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				A language code as TextBody.Language holds them (en, pt-BR,
				zh-Hans), or '' for every language.
			*/

		public function SearchLanguage($args) {
			$language = isset($args['language']) ? trim((string)$args['language']) : '';

			if(!preg_match('/\A[a-z]{2,3}(-[A-Za-z0-9]{2,8})?\z/', $language)) {
				return '';
			}

			return $language;
		}

			// RankedEntriesValues()
			// Tests: ORMSearchTest::testSearchInOneLanguage()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				The bound values, in the order RankedEntriesSQL() asks for
				them: the term for every word placeholder, the language after
				each half's MATCH.
			*/

		public function RankedEntriesValues($args) {
			$term = (string)$args['term'];
			$language = isset($args['language']) ? (string)$args['language'] : '';

			if($language === '') {
				return array_fill(0, 7, $term);
			}

			return [$term, $term, $term, $term, $term, $language, $term, $term, $language];
		}

			// BooleanSearchTerm()
			// Tests: ORMSearchTest::testBooleanSearchTerm()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				Each word optional, and quoted so a parenthesis or a star is
				a letter and not a boolean operator.
			*/

		public function BooleanSearchTerm($args) {
			$term = isset($args['term']) ? (string)$args['term'] : '';
			$words = preg_split('/\s+/u', trim($term));
			$safe = [];

			if(!$words) {
				return '';
			}

			foreach($words as $word) {
				$word = str_replace('"', '', trim((string)$word));

				if($word === '') {
					continue;
				}

				$safe[] = '"' . $word . '"';
			}

			return implode(' ', $safe);
		}

			// SuggestTitles()
			// Tests: ORMSearchTest::testSuggestTitles()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				Misspellings such as Kroptkin. Candidates are titles that share
				the word's first three letters; Levenshtein keeps a distance
				of two or less. Latin words only: SOUNDEX and levenshtein()
				do not measure other scripts.
			*/

		public function SuggestTitles($args) {
			$words = isset($args['words']) ? $args['words'] : [];
			$candidates = [];

			foreach($words as $word) {
				$word = trim((string)$word);

				if(strlen($word) < 4 || strlen($word) !== mb_strlen($word)) {
					continue;
				}

				$prefix = substr($word, 0, 3);
				$like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix) . '%';
				$rows = $this->Fill([
					'sql'=>'SELECT Entry.id, Entry.Title, Entry.Subtitle FROM Entry WHERE Entry.Publish = 1 AND (Entry.Title LIKE ? OR Entry.Subtitle LIKE ?) LIMIT 200;',
					'term'=>$like,
					'bind'=>'ss',
					'values'=>[$like, $like],
				]);

				if(!is_array($rows)) {
					continue;
				}

				foreach($rows as $row) {
					$candidates[(int)$row['id']] = $row;
				}
			}

			$suggestions = [];

			foreach($candidates as $row) {
				$distance = $this->TitleDistance([
					'words'=>$words,
					'title'=>isset($row['Title']) ? $row['Title'] : '',
					'subtitle'=>isset($row['Subtitle']) ? $row['Subtitle'] : '',
				]);

				if($distance === NULL) {
					continue;
				}

				$suggestions[] = [
					'id'=>(int)$row['id'],
					'Title'=>$row['Title'],
					'Subtitle'=>isset($row['Subtitle']) ? $row['Subtitle'] : '',
					'distance'=>$distance,
				];
			}

			usort($suggestions, function($left, $right) {
				if($left['distance'] === $right['distance']) {
					return strcmp($left['Title'], $right['Title']);
				}

				return $left['distance'] <=> $right['distance'];
			});

			return array_slice($suggestions, 0, 8);
		}

			// TitleDistance()
			// Tests: ORMSearchTest::testTitleDistance()
			// Test file: tests/src/classes/Database/ORMSearchTest.php

		public function TitleDistance($args) {
			$words = isset($args['words']) ? $args['words'] : [];
			$haystack = trim((isset($args['title']) ? $args['title'] : '') . ' ' . (isset($args['subtitle']) ? $args['subtitle'] : ''));
			$pieces = preg_split('/[^A-Za-z]+/', $haystack);
			$best = NULL;

			if(!$pieces) {
				return NULL;
			}

			foreach($words as $word) {
				$word = strtolower(trim((string)$word));

				if(strlen($word) < 4 || strlen($word) > 255) {
					continue;
				}

				foreach($pieces as $piece) {
					$piece = strtolower($piece);

					if(strlen($piece) < 4 || strlen($piece) > 255) {
						continue;
					}

					if(abs(strlen($piece) - strlen($word)) > 2) {
						continue;
					}

					$distance = levenshtein($word, $piece);

					if($distance <= 2 && ($best === NULL || $distance < $best)) {
						$best = $distance;
					}
				}
			}

			return $best;
		}

		public function SearchTerm($args) {
			$search_terms = isset($args['searchterms']) ? $args['searchterms'] : [];

			if(!is_array($search_terms)) {
				return (string)$search_terms;
			}

			if(count($search_terms) > 1) {
				return implode(' ', $search_terms);
			}

			if(!$search_terms) {
				return '';
			}

			return (string)$search_terms[0];
		}

		public function RankedEntriesSQL($args) {
			$mode = $this->SearchMode(['mode'=>$args['mode']]);
			$language = $this->SearchLanguage(['language'=>isset($args['language']) ? $args['language'] : '']);
			$weight = (int)$this->title_weight;
			$exact = (int)$this->exact_title_bonus;

			$name = (int)$this->named_page_bonus;
			$directory = 'SELECT a.Parentid AS parent_id FROM Assignment a ';
			$directory .= 'JOIN Entry child ON child.id = a.Childid AND child.Publish = 1 ';
			$directory .= 'GROUP BY a.Parentid HAVING COUNT(*) > 1 AND ';
			$directory .= 'SUM((LENGTH(child.Title) - LENGTH(REPLACE(child.Title, \' \', \'\'))) = 1) * 2 > COUNT(*)';

			$sql = 'SELECT parts.id AS TextBody_Entryid, ';
			$sql .= '(MAX(parts.exact_score) + MAX(parts.name_score) + MAX(parts.title_score) * ' . $weight . ' + MAX(parts.text_score)) AS score ';

			if(!empty($args['relevance'])) {
					// The score without the exact-title and named-page bonuses, which lift a result
					// to the top but say nothing about how well the rest matched (J-267)
				$sql .= ', (MAX(parts.exact_score) + MAX(parts.name_score) > 0) AS bonus';
				$sql .= ', (MAX(parts.title_score) * ' . $weight . ' + MAX(parts.text_score)) AS relevance ';
			}

			$sql .= 'FROM (';
			$sql .= 'SELECT Entry.id AS id, ';
			$sql .= '(LOWER(Entry.Title) = LOWER(?)) * ' . $exact . ' AS exact_score, ';
			$sql .= '(directory.parent_id IS NOT NULL AND (';
			$sql .= 'LOWER(SUBSTRING_INDEX(Entry.Title, \' \', 1)) = LOWER(?) OR LOWER(SUBSTRING_INDEX(Entry.Title, \' \', -1)) = LOWER(?)';
			$sql .= ')) * ' . $name . ' AS name_score, ';
			$sql .= 'MATCH(Entry.Title, Entry.Subtitle) AGAINST (? IN ' . $mode . ' MODE) AS title_score, ';
			$sql .= '0 AS text_score ';
			$sql .= 'FROM Entry ';
			$sql .= 'LEFT JOIN Assignment place ON place.Childid = Entry.id ';
			$sql .= 'LEFT JOIN (' . $directory . ') AS directory ON directory.parent_id = place.Parentid ';
			$sql .= 'WHERE Entry.Publish = 1 AND MATCH(Entry.Title, Entry.Subtitle) AGAINST (? IN ' . $mode . ' MODE) ';

			if($language !== '') {
				$sql .= 'AND EXISTS (SELECT 1 FROM TextBody spoken WHERE spoken.Entryid = Entry.id AND spoken.Language = ?) ';
			}

			$sql .= 'UNION ALL ';
			$sql .= 'SELECT Entry.id AS id, ';
			$sql .= '0 AS exact_score, ';
			$sql .= '0 AS name_score, ';
			$sql .= '0 AS title_score, ';
			$sql .= 'MATCH(TextBody.Text) AGAINST (? IN ' . $mode . ' MODE) AS text_score ';
			$sql .= 'FROM TextBody ';
			$sql .= 'JOIN Entry ON Entry.id = TextBody.Entryid AND Entry.Publish = 1 ';
			$sql .= 'WHERE MATCH(TextBody.Text) AGAINST (? IN ' . $mode . ' MODE)';

			if($language !== '') {
				$sql .= ' AND TextBody.Language = ?';
			}

			$sql .= ') AS parts ';
			$sql .= 'GROUP BY parts.id ';
			$sql .= 'HAVING score > 0 ';
			$sql .= 'ORDER BY score DESC ';

			return $sql;
		}

			// NamedPageTitle()
			// Tests: ORMSearchTest::testNamedPageTitle()
			// Test file: tests/src/classes/Database/ORMSearchTest.php
			/*
				The search word is the title's first or last word. A
				three-word name qualifies: "Voltairine De Cleyre" for cleyre.
				A word only in the middle does not.
			*/

		public function NamedPageTitle($args) {
			$title = trim((string)(isset($args['title']) ? $args['title'] : ''));
			$term = mb_strtolower(trim((string)(isset($args['term']) ? $args['term'] : '')));

			if($title === '' || $term === '') {
				return FALSE;
			}

			$words = preg_split('/\s+/u', $title);
			$first = mb_strtolower($words[0]);
			$last = mb_strtolower($words[count($words) - 1]);

			return $first === $term || $last === $term;
		}

		public function Fill($args) {
			$values = isset($args['values']) ? $args['values'] : array_fill(0, substr_count($args['sql'], '?'), $args['term']);
			$bind = isset($args['bind']) ? $args['bind'] : str_repeat('s', count($values));

			return $this->dbaccessobject->FillArraysFromDB([
				'query'=>$args['sql'],
				'sqlbindstring'=>$bind,
				'recordvalues'=>$values,
			]);
		}
	}

?>
