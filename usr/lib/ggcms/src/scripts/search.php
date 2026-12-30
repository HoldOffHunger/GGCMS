<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	if(!trait_exists('DBFunctions', FALSE)) {
		ggreq('traits/scripts/DBFunctions.php');
	}

	if(!trait_exists('SimpleErrors', FALSE)) {
		ggreq('traits/scripts/SimpleErrors.php');
	}

	if(!trait_exists('SimpleForms', FALSE)) {
		ggreq('traits/scripts/SimpleForms.php');
	}

	if(!trait_exists('SimpleLookupLists', FALSE)) {
		ggreq('traits/scripts/SimpleLookupLists.php');
	}

	if(!trait_exists('SimpleORM', FALSE)) {
		ggreq('traits/scripts/SimpleORM.php');
	}

	if(!trait_exists('SimpleSocialMedia', FALSE)) {
		ggreq('traits/scripts/SimpleSocialMedia.php');
	}

	class search extends basicscript {
						// Traits
						// ---------------------------------------------

		use DBFunctions;
		use SimpleErrors;
		use SimpleForms;
		use SimpleLookupLists;
		use SimpleORM;
		use SimpleSocialMedia;

		public $search_term;
		public $orm_search;
		public $search_results_count;
		public $search_results;
		public $entry_scores;
		public $entries;
		public $search_term_pieces;
		public $page;
		public $custom_per_page_selected;
		public $perpage;
		public $search_record_start_index;
		public $search_record_end_index;
		public $total_pages;
		public $total_results_viewed;
		public $total_results_left;
		public $search_relaxed;
		public $search_boolean_term;
		public $search_suggestions;
		public $search_sections;
		public $search_language;
		public $search_languages;
		public $search_top_score;
		public $search_top_relevance;
		public $search_default_terms;
		public $search_terms;

						// Security Data
						// ---------------------------------------------

		public function IsSecure() {
			return FALSE;
		}

		public function RequiresLogin() {
			return FALSE;
		}

			// GetHTMLFormatData_Robots()
			// Tests: SearchTest::testGetHTMLFormatData_Robots()
			// Test file: tests/src/scripts/SearchTest.php
			/*
				Search results are a crawl of every query. They stay out of
				the index, and the links on the page may still be followed.
			*/

		public function GetHTMLFormatData_Robots() {
			return 'noindex, follow';
		}

						// View Functionality
						// ---------------------------------------------

		public function display() {
			$this->SetORMBasics();
			$this->SetRecordTree();

			if(!$this->ValidateOrm()) {
				return FALSE;	# 404
			}

			$this->SetEntryChildRecordStats([]);

			$this->search_relaxed = FALSE;
			$this->search_boolean_term = '';
			$this->search_suggestions = [];
			$this->search_sections = [];
			$this->search_results = [];
			$this->entries = [];
			$this->search_results_count = 0;
			$this->search_top_score = 0;
			$this->search_top_relevance = 0;

			$this->SetSearchTerm();
			$this->SetSearchLanguages();
			$this->SetSearchLanguage();
			$this->SetSearchDefaultTerms();

			if($this->search_term) {
				$this->SetORMSearch();
				$this->SetSearchResultCount([]);

				if(!$this->search_results_count) {
					$this->SetRelaxedSearch();
				}

				if(!$this->search_results_count) {
					$this->SetSearchSuggestions();
				}

				$this->SetBrowseParameters();
				$this->RecordSearchTerm();

				if($this->search_results_count) {
					$this->PerformSearch();

					if($this->search_results) {
						$this->SetSearchEntries();
						$this->SetEntryScoreList();
						$this->SetSearchTopScore();
						$this->SetSearchEntryScores();
						$this->SetSearchEntryChildRecords();
						$this->SetEntryParents();
						$this->FormatSearchTermInput();
						$this->SetEntrySearchText();
						$this->SetTagCounts();

						if($this->OffersClosestTitles([
							'count'=>$this->search_results_count,
							'words'=>$this->SearchWords(['term'=>$this->search_term]),
							'titles'=>array_map(function($entry) {
								return isset($entry['Title']) ? $entry['Title'] : '';
							}, $this->entries),
						])) {
							$this->SetSearchSuggestions();
						}
					}
				}
			}

			if($this->search_term && !$this->search_results_count) {
				$this->SetSearchSections();
			}

			return TRUE;
		}

		public function SetSearchTerm() {
			return $this->search_term = urldecode((string)$this->Param('search'));
		}

		public function SetORMSearch() {
			ggreq('classes/Database/ORMSearch.php');

			return $this->orm_search = new ORMSearch(['dbaccessobject'=>$this->handler->db_access]);
		}

		public function SetSearchResultCount($args) {
			$mode = isset($args['mode']) ? $args['mode'] : '';
			$term = isset($args['searchterm']) ? $args['searchterm'] : $this->search_term;

			$summary = $this->orm_search->SearchResultsSummary([
				'searchterm'=>$term,
				'mode'=>$mode,
				'language'=>$this->search_language,
			]);
			$this->search_top_relevance = $summary['top_relevance'];

			return $this->search_results_count = $summary['count'];
		}

		public function SetRelaxedSearch() {
			$term = $this->orm_search->BooleanSearchTerm(['term'=>$this->search_term]);

			if($term === '') {
				return FALSE;
			}

			$this->search_boolean_term = $term;
			$this->search_relaxed = TRUE;

			return $this->SetSearchResultCount([
				'searchterm'=>$term,
				'mode'=>'BOOLEAN',
			]);
		}

		public function PerformSearch() {
			$term = $this->search_relaxed ? $this->search_boolean_term : $this->search_term;
			$mode = $this->search_relaxed ? 'BOOLEAN' : '';

			return $this->search_results = $this->orm_search->Search([
				'searchterms'=>[$term],
				'startindex'=>$this->search_record_start_index,
				'endindex'=>$this->perpage,
				'mode'=>$mode,
				'language'=>$this->search_language,
				'relevance'=>TRUE,
			]);
		}

			// SetSearchTopScore()
			/*
				What every result's percent is measured against: the best
				relevance in the whole search, not the page's, which the count
				query already found. Relevance leaves out the exact-title and
				named-page bonuses: measured against a score carrying them,
				every other result read 1% (J-267's try-to-break pass).
			*/

		public function SetSearchTopScore() {
			return $this->search_top_score = (float)$this->search_top_relevance;
		}

			// MatchPercent()
			// Tests: SearchTest::testMatchPercent()
			// Test file: tests/src/scripts/SearchTest.php
			/*
				MySQL's score has no fixed top, so the percent is relative to
				the search's best relevance: a result with an exact title or
				its person's own page (a bonus) reads 100%, as does the most
				relevant, the rest lower, and never 0% for something that
				matched. 'score' is the relevance, without the bonuses.
			*/

		public function MatchPercent($args) {
			$score = (float)$args['score'];
			$top = (float)$args['top'];

			if(!empty($args['bonus'])) {
				return 100;
			}

			if($top <= 0 || $score <= 0) {
				return 0;
			}

			return max(1, min(100, (int)round($score * 100 / $top)));
		}

			// RecordSearchTerm()
			/*
				J-267: count a search that found something, once. Nothing
				about the reader is kept: the term, a count, and the day.
			*/

		public function RecordSearchTerm() {
			$terms = $this->SearchTerms();

			if(!$terms->ShouldRecord([
				'term'=>$this->search_term,
				'results'=>$this->search_results_count,
				'counted'=>(string)$this->Param('counted'),
			])) {
				return FALSE;
			}

			return $terms->Record(['term'=>$this->search_term, 'results'=>$this->search_results_count]);
		}

		public function SearchTerms() {
			if($this->search_terms) {
				return $this->search_terms;
			}

			ggreq('classes/Database/SearchTerms.php');

			return $this->search_terms = new SearchTerms(['dbaccessobject'=>$this->handler->db_access]);
		}

			// SetSearchDefaultTerms()
			/*
				The site's starting searches, from its globals. Empty unless a
				site names some.
			*/

		public function SetSearchDefaultTerms() {
			$terms = [];
			$globals = $this->handler && isset($this->handler->globals) ? $this->handler->globals : NULL;

			if($globals && method_exists($globals, 'Search_DefaultTerms')) {
				$terms = $globals->Search_DefaultTerms();
			}

			return $this->search_default_terms = is_array($terms) ? array_values(array_filter(array_map('strval', $terms), 'strlen')) : [];
		}

			// SetSearchLanguages()
			/*
				The languages a reader may narrow to, from the nightly
				suggestions file: none unless the site holds texts in two or
				more languages in earnest. Reading a small file costs no query.
			*/

		public function SetSearchLanguages() {
			ggreq('classes/Cache/PageCache.php');
			$cache = new PageCache(['handler'=>$this->handler]);
			$data = $this->SearchTerms()->ReadFile([
				'root'=>$cache->CacheRootLocation(),
				'host'=>is_object($this->domain_object) ? (string)$this->domain_object->host : '',
			]);

			return $this->search_languages = isset($data['languages']) && is_array($data['languages']) ? $data['languages'] : [];
		}

			// SetSearchLanguage()
			/*
				textlanguage=, not language=: ?language= already chooses the
				site's interface language (language-links.js). Only one of the
				site's own languages counts.
			*/

		public function SetSearchLanguage() {
			$language = (string)$this->Param('textlanguage');

			if(!in_array($language, $this->search_languages, TRUE)) {
				$language = '';
			}

			return $this->search_language = $language;
		}

			// SearchReadingLanguage()
			/*
				The language the toggle offers: the page's own, when the site
				has texts in it.
			*/

		public function SearchReadingLanguage() {
			if(count($this->search_languages) < 2 || !is_object($this->language_object)) {
				return '';
			}

			$code = (string)$this->language_object->GetLanguageCode();

			return in_array($code, $this->search_languages, TRUE) ? $code : '';
		}

		public function SetEntryScoreList() {
			$entry_scores = [];

			foreach($this->search_results as $search_result) {
				$entry_scores[$search_result['TextBody_Entryid']] = $search_result;
			}

			return $this->entry_scores = $entry_scores;
		}

		public function SetSearchEntryScores() {
			$entry_scores = $this->entry_scores;

			foreach($this->entries as $entry_key => $entry) {
				$found = isset($entry_scores[$entry['id']]) ? $entry_scores[$entry['id']] : [];
				$score = isset($found['score']) ? $found['score'] : 0;
				$relevance = isset($found['relevance']) ? $found['relevance'] : $score;

				$this->entries[$entry_key]['score'] = $score;
				$this->entries[$entry_key]['matchpercent'] = $this->MatchPercent([
					'score'=>$relevance,
					'top'=>$this->search_top_score,
					'bonus'=>!empty($found['bonus']),
				]);
			}

			return TRUE;
		}

		public function SetSearchEntries() {
			$entry_ids = [];

			foreach($this->search_results as $search_result) {
				$entry_id = (int)$search_result['TextBody_Entryid'];

				if($entry_id) {
					$entry_ids[$entry_id] = $entry_id;
				}
			}

			$entry_ids = array_values($entry_ids);

			if(!$entry_ids) {
				return $this->entries = [];
			}

			$entries = $this->handler->db_access->GetRecords([
				'type'=>'Entry',
				'definition'=>[
					'RAW'=>[
						'id'=>[
							'IN',
							'(' . implode(',', array_map('intval', $entry_ids)) . ')',	# cast: a RAW condition is SQL text and can't carry a binding (J-420)
						],
					],
				],
				'limit'=>count($entry_ids),
			]);

			$by_id = [];

			foreach($entries as $entry) {
				$by_id[(int)$entry['id']] = $entry;
			}

			$ordered = [];

			foreach($entry_ids as $entry_id) {
				if(isset($by_id[$entry_id])) {
					$ordered[] = $by_id[$entry_id];
				}
			}

			return $this->entries = $ordered;
		}

		public function SetEntryParents() {
			foreach($this->entries as $entry_key => $entry) {
				$this->entries[$entry_key]['parents'] = $this->GetEntryParents(['entry'=>$entry])['parents'];
			}

			return TRUE;
		}

		public function SetSearchEntryChildRecords() {
			return $this->entries = $this->GetChildRecords(['entries'=>$this->entries]);
		}

			// OffersClosestTitles()
			// Tests: SearchTest::testOffersClosestTitles()
			// Test file: tests/src/scripts/SearchTest.php
			/*
				A few hits that never use the search word in a title are the
				misspelling case: "Kroptkin" finds four texts that contain
				that spelling, and none of them is Kropotkin. Offer the
				closest titles as well. A full page of results does not.
			*/

		public function OffersClosestTitles($args) {
			$count = isset($args['count']) ? (int)$args['count'] : 0;
			$words = isset($args['words']) ? $args['words'] : [];
			$titles = isset($args['titles']) ? $args['titles'] : [];

			if($count < 1 || $count >= 10) {
				return FALSE;
			}

			foreach($titles as $title) {
				if($this->TitleHasSearchWord(['title'=>$title, 'words'=>$words])) {
					return FALSE;
				}
			}

			return TRUE;
		}

		public function TitleHasSearchWord($args) {
			$title = isset($args['title']) ? (string)$args['title'] : '';
			$words = isset($args['words']) ? $args['words'] : [];

			foreach($words as $word) {
				$word = trim((string)$word);

				if($word === '') {
					continue;
				}

				$pattern = '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu';

				if(preg_match($pattern, $title)) {
					return TRUE;
				}
			}

			return FALSE;
		}

		public function SetSearchSuggestions() {
			$words = $this->SearchWords(['term'=>$this->search_term]);
			$rows = $this->orm_search->SuggestTitles(['words'=>$words]);
			$entry_ids = [];
			$distance = [];

			if(!$rows) {
				return $this->search_suggestions = [];
			}

			foreach($rows as $row) {
				$entry_id = (int)$row['id'];
				$entry_ids[] = $entry_id;
				$distance[$entry_id] = (int)$row['distance'];
			}

			$entries = $this->handler->db_access->GetRecords([
				'type'=>'Entry',
				'definition'=>[
					'RAW'=>[
						'id'=>[
							'IN',
							'(' . implode(',', array_map('intval', $entry_ids)) . ')',	# cast: a RAW condition is SQL text and can't carry a binding (J-420)
						],
					],
				],
				'limit'=>count($entry_ids),
			]);

			$by_id = [];

			foreach($entries as $entry) {
				$by_id[(int)$entry['id']] = $entry;
			}

			$ordered = [];

			foreach($entry_ids as $entry_id) {
				if(!isset($by_id[$entry_id])) {
					continue;
				}

				$entry = $by_id[$entry_id];
				$entry['parents'] = $this->GetEntryParents(['entry'=>$entry])['parents'];
				$entry['suggestion_distance'] = $distance[$entry_id];
				$ordered[] = $entry;
			}

			return $this->search_suggestions = $ordered;
		}

		public function SetSearchSections() {
			$sections = [];

			if($this->handler && $this->handler->globals && method_exists($this->handler->globals, 'SiteSections')) {
				$sections = $this->handler->globals->SiteSections();
			}

			if(!is_array($sections)) {
				$sections = [];
			}

			return $this->search_sections = $sections;
		}

		public function FormatSearchTermInput() {
			return $this->search_term_pieces = $this->SearchWords(['term'=>$this->search_term]);
		}

			// SearchWords()
			// Tests: SearchTest::testSearchWords()
			// Test file: tests/src/scripts/SearchTest.php

		public function SearchWords($args) {
			$term = isset($args['term']) ? (string)$args['term'] : '';
			$pieces = preg_split('/\s+/u', trim($term));
			$words = [];

			if(!$pieces) {
				return [];
			}

			foreach($pieces as $piece) {
				$piece = trim($piece);

				if($piece !== '') {
					$words[] = $piece;
				}
			}

			return $words;
		}

		public function SetEntrySearchText() {
			foreach($this->entries as $entry_key => $entry) {
				$text = '';

				if(!empty($entry['textbody'][0]['Text'])) {
					$text = $entry['textbody'][0]['Text'];
					unset($this->entries[$entry_key]['textbody'][0]['Text']);
				}

				$this->entries[$entry_key]['matchedtext'] = $this->SetSingleEntrySearchText(['text'=>$text]);

				if(empty($entry['parents'])) {
					continue;
				}

				$parents = $entry['parents'];

				foreach($parents as $parent_key => $parent) {
					if(isset($parents[$parent_key]['textbody'][0]['Text'])) {
						unset($parents[$parent_key]['textbody'][0]['Text']);
					}
				}

				$this->entries[$entry_key]['parents'] = $parents;
			}

			return TRUE;
		}

			// SetSingleEntrySearchText()
			// Tests: SearchTest::testSetSingleEntrySearchText()
			// Test file: tests/src/scripts/SearchTest.php

		public function SetSingleEntrySearchText($args) {
			return $this->HighlightExcerpt([
				'text'=>isset($args['text']) ? $args['text'] : '',
				'words'=>$this->SearchWords(['term'=>$this->search_term]),
			]);
		}

			// HighlightExcerpt()
			// Tests: SearchTest::testHighlightExcerpt()
			// Test file: tests/src/scripts/SearchTest.php
			/*
				Strip tags, decode entities, find each word through preg_quote,
				cut around the first match, escape, then wrap the matches in
				<mark>. Escaping comes before the mark, so a stored
				&lt;script&gt; is text.
			*/

		public function HighlightExcerpt($args) {
			$text = isset($args['text']) ? (string)$args['text'] : '';
			$words = isset($args['words']) ? $args['words'] : [];
			$plain = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

			if($plain === '') {
				return '';
			}

			$pattern = $this->HighlightPattern(['words'=>$words]);
			$radius = 160;

			if($pattern === '' || !preg_match($pattern, $plain, $found, PREG_OFFSET_CAPTURE)) {
				return $this->EscapeSearchText(['text'=>mb_substr($plain, 0, $radius * 2)]);
			}

			$start_byte = $found[0][1];
			$prefix_length = mb_strlen(substr($plain, 0, $start_byte));
			$from = $prefix_length - $radius;

			if($from < 0) {
				$from = 0;
			}

			$window = mb_substr($plain, $from, $radius * 2);

			if(!preg_match_all($pattern, $window, $hits, PREG_OFFSET_CAPTURE) || empty($hits[0])) {
				return $this->EscapeSearchText(['text'=>$window]);
			}

			$html = '';
			$cursor = 0;

			foreach($hits[0] as $hit) {
				$byte = $hit[1];
				$length = strlen($hit[0]);
				$html .= $this->EscapeSearchText(['text'=>substr($window, $cursor, $byte - $cursor)]);
				$html .= '<mark>' . $this->EscapeSearchText(['text'=>$hit[0]]) . '</mark>';
				$cursor = $byte + $length;
			}

			$html .= $this->EscapeSearchText(['text'=>substr($window, $cursor)]);
			$lead = $from > 0 ? '...' : '';
			$tail = mb_strlen($plain) > ($from + mb_strlen($window)) ? '...' : '';

			return $lead . $html . $tail;
		}

		public function HighlightPattern($args) {
			$words = isset($args['words']) ? $args['words'] : [];
			$quoted = [];

			foreach($words as $word) {
				$word = trim((string)$word);

				if($word === '') {
					continue;
				}

				$quoted[] = preg_quote($word, '/');
			}

			if(!$quoted) {
				return '';
			}

			return '/' . implode('|', $quoted) . '/iu';
		}

		public function EscapeSearchText($args) {
			return htmlspecialchars((string)$args['text'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
		}

			// SearchPageHref()
			// Tests: SearchTest::testSearchPageHref()
			// Test file: tests/src/scripts/SearchTest.php
			/*
				counted=1: the next page is the same search, already counted.
			*/

		public function SearchPageHref($args) {
			$query = [
				'search'=>$this->search_term,
				'page'=>(int)$args['page'],
				'perpage'=>(int)$this->perpage,
			];

			if($this->search_language !== '' && $this->search_language !== NULL) {
				$query['textlanguage'] = $this->search_language;
			}

			$query['counted'] = 1;

			return 'search.php?' . http_build_query($query);
		}

			// StartingSearchHref()
			// Tests: SearchTest::testStartingSearchHref()
			// Test file: tests/src/scripts/SearchTest.php
			/*
				A starting search is the site's suggestion, not a reader's
				own: counted=1 keeps it from making itself popular.
			*/

		public function StartingSearchHref($args) {
			return 'search.php?' . http_build_query(['search'=>(string)$args['term'], 'counted'=>1]);
		}

		public function SearchEntryURL($args) {
			$entry = $args['entry'];
			$codes = [];
			$parents = isset($entry['parents']) && is_array($entry['parents']) ? $entry['parents'] : [];

			foreach($parents as $parent) {
				if(!empty($parent['Code'])) {
					$codes[] = $parent['Code'];
				}
			}

			if(!$codes) {
				return '';
			}

			$url = '/' . implode('/', $codes) . '/view.php';

			if(count($codes) === 1) {
				$url .= '?action=index';
			}

			return $url;
		}

		public function SetBrowseParameters() {
			$this->SetBrowseParameters_PageAndPerPage();
			$this->SetBrowseParameters_TotalPages();
			$this->SetBrowseParameters_RemainingPages();
		}

		public function SetBrowseParameters_PageAndPerPage() {
			$this->page = (int)$this->Param('page');
			$possible_per_page = $this->Param('perpage');

			if($possible_per_page == 'custom') {
				$this->custom_per_page_selected = true;
				$possible_per_page = $this->Param('CustomPerPage');
			}

			$this->perpage = (int)$possible_per_page;

			if($this->perpage < $this->browse_MinPerPage()) {
				$this->perpage = $this->browse_DefaultPerPage();
			} elseif($this->perpage > $this->browse_MaxPerPage()) {
				$this->perpage = $this->browse_MaxPerPage();
			}

			$this->page = $this->CapSearchPage([
				'page'=>$this->page,
				'totalpages'=>$this->UncappedSearchPages(),
				'maxpages'=>$this->Search_MaxPages(),
			]);

			if($this->search_results_count < 1) {
				$this->search_record_start_index = 0;
				$this->search_record_end_index = 0;

				return TRUE;
			}

			$this->search_record_start_index = ($this->page - 1) * $this->perpage + 1;
			$this->search_record_end_index = $this->search_record_start_index + $this->perpage - 1;

			if($this->search_record_end_index > $this->search_results_count) {
				$this->search_record_end_index = $this->search_results_count;
			}

			return TRUE;
		}

		public function SetBrowseParameters_TotalPages() {
			$pages = $this->UncappedSearchPages();
			$max_pages = $this->Search_MaxPages();

			if($pages > $max_pages) {
				$pages = $max_pages;
			}

			return $this->total_pages = $pages;
		}

		public function UncappedSearchPages() {
			if($this->perpage < 1 || $this->search_results_count < 1) {
				return 0;
			}

			return (int)ceil($this->search_results_count / $this->perpage);
		}

		public function SetBrowseParameters_RemainingPages() {
			$this->total_results_viewed = $this->perpage * ($this->page - 1);

			if($this->search_results_count < 1) {
				$this->total_results_left = 0;

				return 0;
			}

			$shown = $this->search_record_end_index - $this->search_record_start_index + 1;

			return $this->total_results_left = $this->search_results_count - $this->total_results_viewed - $shown;
		}

			// CapSearchPage()
			// Tests: SearchTest::testCapSearchPage()
			// Test file: tests/src/scripts/SearchTest.php
			/*
				A page past the cap, or past the last page of results, shows
				the last allowed page.
			*/

		public function CapSearchPage($args) {
			$page = (int)$args['page'];
			$total_pages = (int)$args['totalpages'];
			$max_pages = (int)$args['maxpages'];

			if($max_pages < 1) {
				$max_pages = 1000;
			}

			if($page < 1) {
				$page = 1;
			}

			$last = $total_pages;

			if($last < 1) {
				$last = 1;
			}

			if($last > $max_pages) {
				$last = $max_pages;
			}

			if($page > $last) {
				$page = $last;
			}

			return $page;
		}

			// Search_MaxPages()
			// Tests: SearchTest::testSearch_MaxPages()
			// Test file: tests/src/scripts/SearchTest.php

		public function Search_MaxPages() {
			$globals = NULL;

			if($this->handler && isset($this->handler->globals)) {
				$globals = $this->handler->globals;
			}

			if($globals && method_exists($globals, 'Search_MaxPages')) {
				$max_pages = (int)$globals->Search_MaxPages();

				if($max_pages > 0) {
					return $max_pages;
				}
			}

			return 1000;
		}

		public function browse_DefaultPerPage() {
			return 10;
		}

		public function browse_MinPerPage() {
			return 1;
		}

		public function browse_MaxPerPage() {
			return 200;
		}
	}

?>
