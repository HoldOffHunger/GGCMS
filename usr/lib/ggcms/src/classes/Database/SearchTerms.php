<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The record of what readers searched for, and the popular searches
		built from it (J-267).

		One SearchTerm row per term, holding only the term, how many times it
		was searched, and how many results it found last time. No IP, no user,
		and no time of day: both dates are written as the day alone.

		Only a search that found something is recorded. A reload doesn't
		count again. The search page adds counted=1 to its own address once
		it has loaded, and to its page links, so a reload, Back, or the next
		page is never a second search.

		The suggestions are the most searched terms, filtered. They go to a
		static file that nginx serves without PHP, so typing in a search box
		costs the server nothing.
	*/

	class SearchTerms {
		public $dbaccessobject;
		public $max_length = 100;
		public $min_searches = 3;
		public $file_name = 'search-suggestions.json';

		public function __construct($args = []) {
			$this->dbaccessobject = isset($args['dbaccessobject']) ? $args['dbaccessobject'] : NULL;
		}

			// Normalise()
			// Tests: SearchTermsTest::testNormalise()
			// Test file: tests/src/classes/Database/SearchTermsTest.php
			/*
				Lower case, trimmed, single-spaced, at most 100 characters.
			*/

		public function Normalise($args) {
			$term = (string)(isset($args['term']) ? $args['term'] : '');
			$term = preg_replace('/\s+/u', ' ', $term);

			if($term === NULL) {
				return '';	# not UTF-8
			}

			$term = trim(mb_strtolower($term, 'UTF-8'));

			return trim(mb_substr($term, 0, $this->max_length, 'UTF-8'));
		}

			// ShouldRecord()
			// Tests: SearchTermsTest::testShouldRecord()
			// Test file: tests/src/classes/Database/SearchTermsTest.php
			/*
				Only a search that found something, and only once: a request
				that carries counted=1 is a reload, Back, or another page of
				the same search.
			*/

		public function ShouldRecord($args) {
			$results = (int)(isset($args['results']) ? $args['results'] : 0);
			$counted = (string)(isset($args['counted']) ? $args['counted'] : '');
			$term = $this->Normalise(['term'=>isset($args['term']) ? $args['term'] : '']);

			return $results > 0 && $counted !== '1' && $term !== '';
		}

			// Record()
			// Tests: SearchTermsTest::testRecord()
			// Test file: tests/src/classes/Database/SearchTermsTest.php

		public function Record($args) {
			$term = $this->Normalise(['term'=>$args['term']]);
			$results = (int)$args['results'];

			if($term === '' || $results < 1 || !$this->dbaccessobject) {
				return FALSE;
			}

			$sql = 'INSERT INTO SearchTerm (Term, Searches, LastResults, OriginalCreationDate, LastModificationDate) ';
			$sql .= 'VALUES (?, 1, ?, CURDATE(), CURDATE()) ';
			$sql .= 'ON DUPLICATE KEY UPDATE Searches = Searches + 1, LastResults = ?, LastModificationDate = CURDATE();';

			$this->dbaccessobject->FillArraysFromDB([
				'query'=>$sql,
				'sqlbindstring'=>'sii',
				'recordvalues'=>[$term, $results, $results],
				'record_type'=>'SearchTerm',
			]);

			return TRUE;
		}

			// IsSuggestable()
			// Tests: SearchTermsTest::testIsSuggestable()
			// Test file: tests/src/classes/Database/SearchTermsTest.php
			/*
				Never a bad word, an address, an email, or a number. Bad
				words are matched as whole words, so "scunthorpe" is fine.
				Every word can still be searched; this only keeps them out
				of the suggestions.
			*/

		public function IsSuggestable($args) {
			$term = (string)$args['term'];
			$bad_words = isset($args['badwords']) ? $args['badwords'] : [];

			if($term === '') {
				return FALSE;
			}

			if(preg_match('/^[\d\s.,:\/-]+$/u', $term)) {
				return FALSE;	# digits only
			}

			if(preg_match('/(https?:|www\.|:\/\/|[\p{L}\p{N}-]\.\p{L}{2,}(\/|\b)|\S@\S)/iu', $term)) {
				return FALSE;	# an address or an email: any name.ending, with or without a path
			}

			foreach(preg_split('/[^\p{L}\p{N}\']+/u', $term, -1, PREG_SPLIT_NO_EMPTY) as $word) {
				if(isset($bad_words[$word]) || isset($bad_words[preg_replace('/\'s?\z/u', '', $word)])) {
					return FALSE;
				}
			}

			foreach($bad_words as $bad_word => $true) {
				if(strpos($bad_word, ' ') !== FALSE && strpos(' ' . $term . ' ', ' ' . $bad_word . ' ') !== FALSE) {
					return FALSE;	# a bad phrase
				}
			}

			return TRUE;
		}

			// Suggestions()
			// Tests: SearchTermsTest::testSuggestions()
			// Test file: tests/src/classes/Database/SearchTermsTest.php
			/*
				The rows, most searched first, that may be suggested.
			*/

		public function Suggestions($args) {
			$rows = $args['rows'];
			$count = (int)$args['count'];
			$bad_words = isset($args['badwords']) ? $args['badwords'] : [];
			$terms = [];

			foreach($rows as $row) {
				$term = $this->Normalise(['term'=>$row['Term']]);

				if((int)$row['Searches'] < $this->min_searches || (int)$row['LastResults'] < 1) {
					continue;
				}

				if(!$this->IsSuggestable(['term'=>$term, 'badwords'=>$bad_words])) {
					continue;
				}

				$terms[$term] = (int)$row['Searches'];

				if(count($terms) >= $count) {
					break;
				}
			}

			arsort($terms);

			return array_keys($terms);
		}

			// TopRows()
			/*
				Five times as many rows as wanted, so the filter has room to
				drop some and still fill the list.
			*/

		public function TopRows($args) {
			$limit = max(1, (int)$args['count']) * 5;

			$rows = $this->dbaccessobject->FillArraysFromDB([
				'query'=>'SELECT Term, Searches, LastResults FROM SearchTerm WHERE LastResults > 0 AND Searches >= ? ORDER BY Searches DESC, Term ASC LIMIT ' . $limit . ';',
				'sqlbindstring'=>'i',
				'recordvalues'=>[$this->min_searches],
				'record_type'=>'SearchTerm',
			]);

			return is_array($rows) && !isset($rows['line']) ? $rows : [];
		}

			// Languages()
			// Tests: SearchTermsTest::testLanguages()
			// Test file: tests/src/classes/Database/SearchTermsTest.php
			/*
				The languages worth a "only texts in" toggle: each with at
				least 5% of the site's text bodies, and at least 20 of them.
				Two or more such languages, or none at all. RevoltLib's two
				Turkish texts among fifteen thousand don't make it
				multilingual.
			*/

		public function Languages($args) {
			$counts = $args['counts'];
			$total = array_sum($counts);
			$languages = [];

			if($total < 1) {
				return [];
			}

			arsort($counts);

			foreach($counts as $language => $count) {
				if($language === '' || $count < 20 || $count * 20 < $total) {
					continue;
				}

				$languages[] = (string)$language;
			}

			return count($languages) > 1 ? $languages : [];
		}

		public function LanguageCounts() {
			$rows = $this->dbaccessobject->FillArraysFromDB([
				'query'=>'SELECT Language, COUNT(*) AS count FROM TextBody GROUP BY Language;',
				'sqlbindstring'=>'',
				'recordvalues'=>[],
				'record_type'=>'TextBody',
			]);
			$counts = [];

			if(!is_array($rows) || isset($rows['line'])) {
				return $counts;
			}

			foreach($rows as $row) {
				$counts[(string)$row['Language']] = (int)$row['count'];
			}

			return $counts;
		}

			// FileLocation()
			// Tests: SearchTermsTest::testFileLocation()
			// Test file: tests/src/classes/Database/SearchTermsTest.php
			/*
				In the site's page-cache folder, which the web servers
				already serve as plain files: https://<site>/_cache/<site>/
				search-suggestions.json. A flush of that site's page cache
				removes it too, until the next nightly build; the box falls
				back to the site's starting searches meanwhile.
			*/

		public function FileLocation($args) {
			$host = strtolower((string)$args['host']);

			if(strpos($host, 'www.') === 0) {
				$host = substr($host, 4);
			}

			if(!preg_match('/\A[a-z0-9]([a-z0-9.-]*[a-z0-9])?\z/', $host) || strpos($host, '..') !== FALSE) {
				return FALSE;
			}

			return rtrim((string)$args['root'], '/') . '/' . $host . '/' . $this->file_name;
		}

		public function ReadFile($args) {
			$file = $this->FileLocation($args);

			if(!$file || !is_readable($file)) {
				return [];
			}

			$data = json_decode((string)file_get_contents($file), TRUE);

			return is_array($data) ? $data : [];
		}

		public function WriteFile($args) {
			$file = $this->FileLocation($args);

			if(!$file) {
				return FALSE;
			}

			if(!is_dir(dirname($file)) && !mkdir(dirname($file), 0755, TRUE)) {
				return FALSE;
			}

			$partial = $file . '.partial';
			$json = json_encode($args['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			if($json === FALSE || file_put_contents($partial, $json) === FALSE) {
				return FALSE;
			}

			chmod($partial, 0644);

			return rename($partial, $file);
		}
	}

?>
