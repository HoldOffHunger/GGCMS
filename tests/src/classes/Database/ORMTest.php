<?php

	require_once(GGCMS_DIR . 'classes/Database/ORM.php');

		/*
			ORM::GetSiblings with a fake database holding one book's chapters.
			The fake answers the two ways the query has chosen siblings: by
			ListTitle alone, as it did, and by the sort key with ListTitle
			among equal keys, as it does now (J-259).  Either way it orders
			by the sort key and then ListTitle, as the query does.
		*/

	class ORMTest_SiblingsDatabase {
		public $rows;
		public $queries = [];

		public function FillArraysFromDB($args) {
			$sql = $args['query'];
			$values = $args['recordvalues'];
			$this->queries[] = $args;

			$older = strpos($sql, ' > ?') !== FALSE;
			$by_sort_key = strpos($sql, 'ListTitleSortKey ' . ($older ? '>' : '<') . ' ?') !== FALSE;

			$chosen = [];

			foreach($this->rows as $row) {
				if($by_sort_key) {
					$compared = strcmp($row['ListTitleSortKey'], $values[1]) ?: strcmp($row['ListTitle'], $values[3]);
				}
				else {
					$compared = strcmp($row['ListTitle'], $values[1]);
				}

				if(($older && $compared > 0) || (!$older && $compared < 0)) {
					$chosen[] = $row;
				}
			}

			usort($chosen, function($a, $b) {
				return strcmp($a['ListTitleSortKey'], $b['ListTitleSortKey']) ?: strcmp($a['ListTitle'], $b['ListTitle']);
			});

			if(!$older) {
				$chosen = array_reverse($chosen);
			}

			return array_slice($chosen, 0, 10);
		}
	}

	class ORMTest_SiblingsORM extends ORM {
		public function GetRecordTree_StructureChildRecords($args) {
			return $args['entrieslist'];
		}

		public function GetRecordTree_GetEntryChildRecords($args) {
			return $args['entrieslist'];
		}
	}

	class ORMTest extends GGCMSTestCase {
		public function testCodeCanExist() {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);

			foreach(['people', 'emma-goldman', 'café', 'дерево', '中文', 7] as $code) {
				$this->assertTrue($orm->CodeCanExist(['code'=>$code]), (string)$code);
			}

			foreach(["foo\xC0\xAE", "foo\xFF", "foo\xE2\x82", "people\u{1F600}"] as $code) {
				$this->assertFalse($orm->CodeCanExist(['code'=>$code]), bin2hex($code));
			}
		}

			/*
				The walk is refused before any query: this ORM has no handler,
				so reaching the database at all would be an error.  On the live
				sites the query was reached, and MySQL's refusal was a 500.
			*/

		public function testGetRecordTree() {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);

			$this->assertSame([], $orm->GetRecordTree(['codelist'=>['people', "foo\xC0\xAE"]]));
			$this->assertSame([], $orm->GetRecordTree(['codelist'=>["people\u{1F600}"]]));
		}

		public function newSiblingsORM($args) {
			$database = new ORMTest_SiblingsDatabase();
			$database->rows = $args['rows'];

			$orm = $this->newWithoutConstructor(['class'=>'ORMTest_SiblingsORM']);
			$orm->handler = (object) ['db_access'=>$database];

			return $orm;
		}

		public function siblingChapter($args) {
			$number = $args['number'];
			$sorted = $args['sorted'] ?? TRUE;

			return [
				'ListTitle'=>'Chapter ' . $number,
				'ListTitleSortKey'=>$sorted ? 'Chapter ' . str_pad((string) $number, 10, '0', STR_PAD_LEFT) : '',
			];
		}

		public function siblingTitles($args) {
			return array_map(function($entry) { return $entry['ListTitle']; }, $args['entries']);
		}

			/*
				Chapter 5 of 21: chapters 1 to 4 come before it, nearest last,
				and 6 onwards after it.  By ListTitle alone the chapters before
				it were 12 to 21 and the one just before it was 21.
			*/

		public function testGetSiblings() {
			$rows = [];

			for($number = 1; $number <= 21; $number++) {
				$rows[] = $this->siblingChapter(['number'=>$number]);
			}

			$orm = $this->newSiblingsORM(['rows'=>$rows]);

			$siblings = $orm->GetSiblings([
				'entry'=>$this->siblingChapter(['number'=>5]),
				'parent'=>['id'=>535],
			]);

			$this->assertSame(['Chapter 1', 'Chapter 2', 'Chapter 3', 'Chapter 4'], $this->siblingTitles(['entries'=>$siblings['younger']]));
			$this->assertSame('Chapter 6', $siblings['older'][0]['ListTitle']);
			$this->assertSame('Chapter 15', $siblings['older'][9]['ListTitle']);

				// The values travel beside the query, never in it.

			foreach($orm->handler->db_access->queries as $query) {
				$this->assertSame('isss', $query['sqlbindstring']);
				$this->assertSame([535, 'Chapter 0000000005', 'Chapter 0000000005', 'Chapter 5'], $query['recordvalues']);
			}

				// With no sort keys -- a course of lessons, say -- ListTitle decides, as it did.

			$rows = [];

			foreach(['Lesson A', 'Lesson B', 'Lesson C'] as $title) {
				$rows[] = ['ListTitle'=>$title, 'ListTitleSortKey'=>''];
			}

			$orm = $this->newSiblingsORM(['rows'=>$rows]);

			$siblings = $orm->GetSiblings([
				'entry'=>['ListTitle'=>'Lesson B', 'ListTitleSortKey'=>''],
				'parent'=>['id'=>1],
			]);

			$this->assertSame(['Lesson A'], $this->siblingTitles(['entries'=>$siblings['younger']]));
			$this->assertSame(['Lesson C'], $this->siblingTitles(['entries'=>$siblings['older']]));
		}
	}

?>
