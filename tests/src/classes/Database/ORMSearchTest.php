<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class ORMSearchFakeDB {
		public $calls = [];
		public $rows = [];

		public function FillArraysFromDB($args) {
			$this->calls[] = $args;

			return $this->rows;
		}
	}

	class ORMSearchTest extends GGCMSTestCase {
		public function orm() {
			$this->requireEngine(['file'=>'classes/Database/ORMSearch.php']);
			$database = new ORMSearchFakeDB();

			return [new ORMSearch(['dbaccessobject'=>$database]), $database];
		}

		public function testSearch() {
			[$search, $database] = $this->orm();
			$database->rows = [
				['TextBody_Entryid'=>4, 'score'=>9],
			];

			$rows = $search->Search(['searchterms'=>['bakunin'], 'startindex'=>1, 'endindex'=>10]);
			$sql = $database->calls[0]['query'];

			$this->assertSame($database->rows, $rows);
			$this->assertStringContainsString('(MAX(parts.exact_score) + MAX(parts.name_score) + MAX(parts.title_score) * 80 + MAX(parts.text_score)) AS score', $sql);
			$this->assertStringContainsString('LOWER(Entry.Title) = LOWER(?)', $sql);
			$this->assertStringContainsString('AS name_score', $sql);
			$this->assertStringContainsString('SUBSTRING_INDEX(Entry.Title', $sql);
			$this->assertStringNotContainsString('REPLACE(Entry.Title', $sql);
			$this->assertStringContainsString('MATCH(Entry.Title, Entry.Subtitle)', $sql);
			$this->assertStringContainsString('MATCH(TextBody.Text)', $sql);
			$this->assertStringContainsString('Entry.Publish = 1', $sql);
			$this->assertStringContainsString('GROUP BY parts.id', $sql);
			$this->assertStringContainsString('NATURAL LANGUAGE MODE', $sql);
			$this->assertStringContainsString('LIMIT 0, 10', $sql);
			$this->assertStringNotContainsString('Description', $sql);
			$this->assertStringNotContainsString('Quote', $sql);
			$this->assertSame('sssssss', $database->calls[0]['sqlbindstring']);
			$this->assertSame(['bakunin', 'bakunin', 'bakunin', 'bakunin', 'bakunin', 'bakunin', 'bakunin'], $database->calls[0]['recordvalues']);
		}

		public function testSearchResultsCount() {
			[$search, $database] = $this->orm();
			$database->rows = [
				['count'=>3],
			];

			$this->assertSame(3, $search->SearchResultsCount(['searchterm'=>'mutual aid']));
			$sql = $database->calls[0]['query'];
			$this->assertStringContainsString('SELECT COUNT(*) AS count, MAX(found.relevance) AS top_relevance FROM (', $sql);
			$this->assertStringNotContainsString('LIMIT', $sql);
			$this->assertSame(['mutual aid', 'mutual aid', 'mutual aid', 'mutual aid', 'mutual aid', 'mutual aid', 'mutual aid'], $database->calls[0]['recordvalues']);
		}

		public function testSearchResultsSummary() {
			[$search, $database] = $this->orm();
			$database->rows = [
				['count'=>3, 'top_relevance'=>'612.5'],
			];

			$this->assertSame(['count'=>3, 'top_relevance'=>612.5], $search->SearchResultsSummary(['searchterm'=>'bakunin']));
			$sql = $database->calls[0]['query'];
			$this->assertStringContainsString('SELECT COUNT(*) AS count, MAX(found.relevance) AS top_relevance FROM (', $sql);
			$this->assertStringContainsString('(MAX(parts.title_score) * 80 + MAX(parts.text_score)) AS relevance', $sql);
			$this->assertStringContainsString('(MAX(parts.exact_score) + MAX(parts.name_score) > 0) AS bonus', $sql);

			$database->rows = [];
			$this->assertSame(['count'=>0, 'top_relevance'=>0.0], $search->SearchResultsSummary(['searchterm'=>'zzqxwv']));
		}

		public function testSearchAsksForRelevanceOnlyWhenTold() {
			[$search, $database] = $this->orm();

			$search->Search(['searchterms'=>['bakunin'], 'startindex'=>1, 'endindex'=>10]);
			$search->Search(['searchterms'=>['bakunin'], 'startindex'=>1, 'endindex'=>10, 'relevance'=>TRUE]);

			$this->assertStringNotContainsString('AS relevance', $database->calls[0]['query'], 'dbstatus lists the rows as they come');
			$this->assertStringContainsString('AS relevance', $database->calls[1]['query']);
			$this->assertSame(7, count($database->calls[1]['recordvalues']), 'no new placeholders');
		}

		public function testSearchLanguage() {
			[$search] = $this->orm();

			$this->assertSame('en', $search->SearchLanguage(['language'=>'en']));
			$this->assertSame('pt-BR', $search->SearchLanguage(['language'=>'pt-BR']));
			$this->assertSame('zh-Hans', $search->SearchLanguage(['language'=>'zh-Hans']));
			$this->assertSame('', $search->SearchLanguage(['language'=>"en' OR 1=1"]));
			$this->assertSame('', $search->SearchLanguage(['language'=>'']));
		}

		public function testSearchInOneLanguage() {
			[$search, $database] = $this->orm();

			$search->Search(['searchterms'=>['bakunin'], 'startindex'=>1, 'endindex'=>10, 'language'=>'tr']);
			$sql = $database->calls[0]['query'];

			$this->assertStringContainsString('AND EXISTS (SELECT 1 FROM TextBody spoken WHERE spoken.Entryid = Entry.id AND spoken.Language = ?)', $sql);
			$this->assertStringContainsString('AND TextBody.Language = ?', $sql);
			$this->assertSame(substr_count($sql, '?'), count($database->calls[0]['recordvalues']));
			$this->assertSame(['bakunin', 'bakunin', 'bakunin', 'bakunin', 'bakunin', 'tr', 'bakunin', 'bakunin', 'tr'], $database->calls[0]['recordvalues']);

			$search->SearchResultsCount(['searchterm'=>'bakunin', 'language'=>'tr']);
			$this->assertSame(substr_count($database->calls[1]['query'], '?'), count($database->calls[1]['recordvalues']));

			$search->Search(['searchterms'=>['bakunin'], 'language'=>"x' OR 1=1"]);
			$this->assertStringNotContainsString('Language = ?', $database->calls[2]['query'], 'an unusable code is no filter at all');
		}

		public function testSearchMode() {
			[$search, $database] = $this->orm();

			$this->assertSame('NATURAL LANGUAGE', $search->SearchMode(['mode'=>'']));
			$this->assertSame('NATURAL LANGUAGE', $search->SearchMode(['mode'=>'UNION SELECT']));
			$this->assertSame('BOOLEAN', $search->SearchMode(['mode'=>'BOOLEAN']));

			$search->Search(['searchterms'=>['bakunin'], 'mode'=>'BOOLEAN', 'startindex'=>1, 'endindex'=>10]);
			$this->assertStringContainsString('IN BOOLEAN MODE', $database->calls[0]['query']);
			$this->assertStringNotContainsString('UNION SELECT', $database->calls[0]['query']);
		}

		public function testNamedPageTitle() {
			[$search] = $this->orm();

			$this->assertTrue($search->NamedPageTitle(['title'=>'Voltairine De Cleyre', 'term'=>'cleyre']));
			$this->assertTrue($search->NamedPageTitle(['title'=>'Mikhail Bakunin', 'term'=>'Bakunin']));
			$this->assertFalse($search->NamedPageTitle(['title'=>'The Ideas of Bakunin Today', 'term'=>'bakunin']));
		}

		public function testBooleanSearchTerm() {
			[$search] = $this->orm();

			$this->assertSame('"a("', $search->BooleanSearchTerm(['term'=>'a(']));
			$this->assertSame('".*"', $search->BooleanSearchTerm(['term'=>'.*']));
			$this->assertSame('"mutual" "aid"', $search->BooleanSearchTerm(['term'=>'mutual aid']));
		}

		public function testSuggestTitles() {
			[$search, $database] = $this->orm();
			$database->rows = [
				['id'=>7, 'Title'=>'Peter Kropotkin', 'Subtitle'=>''],
				['id'=>8, 'Title'=>'The Conquest of Bread', 'Subtitle'=>''],
			];

			$suggestions = $search->SuggestTitles(['words'=>['Kroptkin']]);

			$this->assertCount(1, $suggestions);
			$this->assertSame(7, $suggestions[0]['id']);
			$this->assertSame(1, $suggestions[0]['distance']);
			$this->assertStringContainsString('LIKE ?', $database->calls[0]['query']);
			$this->assertSame(['Kro%', 'Kro%'], $database->calls[0]['recordvalues']);
		}

		public function testTitleDistance() {
			[$search] = $this->orm();

			$this->assertSame(1, $search->TitleDistance(['words'=>['Kroptkin'], 'title'=>'Peter Kropotkin', 'subtitle'=>'']));
			$this->assertNull($search->TitleDistance(['words'=>['Kroptkin'], 'title'=>'The Conquest of Bread', 'subtitle'=>'']));
		}
	}

?>
