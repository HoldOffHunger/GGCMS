<?php

	require_once(GGCMS_DIR . 'classes/Database/ORM.php');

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

			// An ORM whose database gives these rows and keeps what it was asked
		public function ormAnswering($rows) {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$orm->handler = (object)['db_access'=>new class($rows) {
				public $rows;
				public $asked = [];

				public function __construct($rows) {
					$this->rows = $rows;
				}

				public function FillArraysFromDB($args) {
					$this->asked[] = $args;

					return $this->rows;
				}
			}];

			return $orm;
		}

		public function testGetExistingEntryids() {
			$orm = $this->ormAnswering([['id'=>'5'], ['id'=>'7']]);

			$this->assertSame([5, 7], $orm->GetExistingEntryids(['ids'=>['5', 7, '7', 9]]));
			$this->assertSame([5, 7, 9], $orm->handler->db_access->asked[0]['recordvalues']);
			$this->assertSame('iii', $orm->handler->db_access->asked[0]['sqlbindstring']);

			$this->assertSame([], $orm->GetExistingEntryids(['ids'=>[]]));
			$this->assertCount(1, $orm->handler->db_access->asked, 'no ids, no query');
			$this->assertSame([], $this->ormAnswering(FALSE)->GetExistingEntryids(['ids'=>[5]]));
		}

		public function testGetLastChildid() {
			$orm = $this->ormAnswering([['id'=>'809']]);

			$this->assertSame(809, $orm->GetLastChildid(['parentid'=>'802']));
			$this->assertSame([802], $orm->handler->db_access->asked[0]['recordvalues']);
			$this->assertSame(0, $this->ormAnswering([])->GetLastChildid(['parentid'=>802]));
			$this->assertSame(0, $this->ormAnswering(FALSE)->GetLastChildid(['parentid'=>802]));
		}
	}

?>
