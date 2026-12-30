<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class SearchTermsFakeDB {
		public $calls = [];
		public $rows = [];

		public function FillArraysFromDB($args) {
			$this->calls[] = $args;

			return $this->rows;
		}
	}

	class SearchTermsTest extends GGCMSTestCase {
		public function terms() {
			$this->requireEngine(['file'=>'classes/Database/SearchTerms.php']);
			$database = new SearchTermsFakeDB();

			return [new SearchTerms(['dbaccessobject'=>$database]), $database];
		}

		public function testNormalise() {
			[$terms] = $this->terms();

			$this->assertSame('mutual aid', $terms->Normalise(['term'=>"  Mutual \t\n  AID "]));
			$this->assertSame('élisée reclus', $terms->Normalise(['term'=>'ÉLISÉE   Reclus']));
			$this->assertSame(100, mb_strlen($terms->Normalise(['term'=>str_repeat('ab ', 80)])));
			$this->assertSame('', $terms->Normalise(['term'=>'   ']));
		}

		public function testShouldRecord() {
			[$terms] = $this->terms();

			$this->assertTrue($terms->ShouldRecord(['term'=>'bakunin', 'results'=>12, 'counted'=>'']));
			$this->assertFalse($terms->ShouldRecord(['term'=>'bakunin', 'results'=>0, 'counted'=>'']), 'a search that found nothing is never recorded');
			$this->assertFalse($terms->ShouldRecord(['term'=>'bakunin', 'results'=>12, 'counted'=>'1']), 'a reload, Back or the next page counts once');
			$this->assertFalse($terms->ShouldRecord(['term'=>'  ', 'results'=>12, 'counted'=>'']));
		}

		public function testRecord() {
			[$terms, $database] = $this->terms();

			$this->assertTrue($terms->Record(['term'=>' Mutual  Aid ', 'results'=>7]));
			$call = $database->calls[0];

			$this->assertStringContainsString('INSERT INTO SearchTerm', $call['query']);
			$this->assertStringContainsString('ON DUPLICATE KEY UPDATE Searches = Searches + 1', $call['query']);
			$this->assertStringContainsString('CURDATE()', $call['query'], 'the day only, never a time of day');
			$this->assertStringNotContainsString('NOW()', $call['query']);
			$this->assertSame(['mutual aid', 7, 7], $call['recordvalues']);
			$this->assertSame('sii', $call['sqlbindstring']);

			$this->assertFalse($terms->Record(['term'=>'bakunin', 'results'=>0]));
			$this->assertCount(1, $database->calls);
		}

		public function testIsSuggestable() {
			[$terms] = $this->terms();
			$bad = ['damn'=>TRUE, 'two words'=>TRUE];

			$this->assertTrue($terms->IsSuggestable(['term'=>'mutual aid', 'badwords'=>$bad]));
			$this->assertTrue($terms->IsSuggestable(['term'=>'1917 revolution', 'badwords'=>$bad]));
			$this->assertTrue($terms->IsSuggestable(['term'=>'damnation', 'badwords'=>$bad]), 'whole words only');
			$this->assertFalse($terms->IsSuggestable(['term'=>'damn the state', 'badwords'=>$bad]));
			$this->assertFalse($terms->IsSuggestable(['term'=>'say two words now', 'badwords'=>$bad]));
			$this->assertFalse($terms->IsSuggestable(['term'=>'1917', 'badwords'=>$bad]));
			$this->assertFalse($terms->IsSuggestable(['term'=>'12-04-2026', 'badwords'=>$bad]));
			$this->assertFalse($terms->IsSuggestable(['term'=>'https://example.org', 'badwords'=>$bad]));
			$this->assertFalse($terms->IsSuggestable(['term'=>'buy cheap pills.com', 'badwords'=>$bad]));
			$this->assertFalse($terms->IsSuggestable(['term'=>'me@example.org', 'badwords'=>$bad]));
			$this->assertTrue($terms->IsSuggestable(['term'=>'st. petersburg', 'badwords'=>$bad]), 'a full stop and a space is not an address');
			$this->assertTrue($terms->IsSuggestable(['term'=>"kropotkin's mutual aid", 'badwords'=>$bad]));
			$this->assertFalse($terms->IsSuggestable(['term'=>"damn's", 'badwords'=>$bad]), 'a possessive of a listed word');
			$this->assertFalse($terms->IsSuggestable(['term'=>'', 'badwords'=>$bad]));
		}

		public function testBadWordList() {
			[$terms] = $this->terms();
			$this->requireEngine(['file'=>'classes/Language/Words/BadWords_en.php']);
			$bad = (new BadWords_en())->Words();

			$this->assertSame(398, count($bad));
			$this->assertFalse($terms->IsSuggestable(['term'=>'two girls one cup', 'badwords'=>$bad]), 'a phrase on the list');
			$this->assertTrue($terms->IsSuggestable(['term'=>'mutual aid', 'badwords'=>$bad]));
			$this->assertTrue($terms->IsSuggestable(['term'=>'emma goldman', 'badwords'=>$bad]));

			foreach(['sex', 'sexuality', 'rape', 'pornography', 'nude'] as $subject) {
				$this->assertTrue($terms->IsSuggestable(['term'=>$subject, 'badwords'=>$bad]), $subject . ' was struck from the list on purpose');
			}
		}

		public function testSuggestions() {
			[$terms] = $this->terms();
			$rows = [
				['Term'=>'bakunin', 'Searches'=>40, 'LastResults'=>120],
				['Term'=>'damn', 'Searches'=>30, 'LastResults'=>4],
				['Term'=>'kropotkin', 'Searches'=>20, 'LastResults'=>90],
				['Term'=>'nothing here', 'Searches'=>15, 'LastResults'=>0],
				['Term'=>'goldman', 'Searches'=>3, 'LastResults'=>40],
				['Term'=>'rare', 'Searches'=>2, 'LastResults'=>5],
			];

			$this->assertSame(['bakunin', 'kropotkin', 'goldman'], $terms->Suggestions(['rows'=>$rows, 'count'=>500, 'badwords'=>['damn'=>TRUE]]));
			$this->assertSame(['bakunin', 'kropotkin'], $terms->Suggestions(['rows'=>$rows, 'count'=>2, 'badwords'=>['damn'=>TRUE]]));
		}

		public function testLanguages() {
			[$terms] = $this->terms();

			$this->assertSame([], $terms->Languages(['counts'=>['en'=>15078, ''=>3, 'tr'=>2, 'pl'=>1]]), 'RevoltLib is not multilingual');
			$this->assertSame(['en', 'es'], $terms->Languages(['counts'=>['en'=>900, 'es'=>300, 'fr'=>10]]));
			$this->assertSame([], $terms->Languages(['counts'=>['en'=>230]]));
			$this->assertSame([], $terms->Languages(['counts'=>[]]));
			$this->assertSame([], $terms->Languages(['counts'=>['en'=>10, 'es'=>10]]), 'twenty texts at least');
		}

		public function testFileLocation() {
			[$terms] = $this->terms();

			$this->assertSame('/mnt/cache/pages/revoltlib.com/search-suggestions.json', $terms->FileLocation(['root'=>'/mnt/cache/pages/', 'host'=>'www.revoltlib.com']));
			$this->assertFalse($terms->FileLocation(['root'=>'/mnt/cache/pages', 'host'=>'../etc']));
			$this->assertFalse($terms->FileLocation(['root'=>'/mnt/cache/pages', 'host'=>'revoltlib.com/../../x']));
		}

		public function testWriteAndReadFile() {
			[$terms] = $this->terms();
			$root = sys_get_temp_dir() . '/ggcms-searchterms-' . getmypid();

			$this->assertTrue($terms->WriteFile(['root'=>$root, 'host'=>'example.com', 'data'=>['terms'=>['élan'], 'languages'=>[]]]));
			$this->assertSame(['terms'=>['élan'], 'languages'=>[]], $terms->ReadFile(['root'=>$root, 'host'=>'www.example.com']));
			$this->assertSame([], $terms->ReadFile(['root'=>$root, 'host'=>'missing.com']));

			unlink($root . '/example.com/search-suggestions.json');
			rmdir($root . '/example.com');
			rmdir($root);
		}
	}

?>
