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

			// A browse page's order is taken whole; without one, the old Entry1-prefixed order stands (J-257)
		public function testGetRecordChildren() {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$db = new class {
				public $queries = [];

				public function FillArraysFromDB($args) {
					$this->queries[] = $args['query'];

					return [];
				}
			};
			$orm->handler = (object)['db_access'=>$db];

				// every key the two read, so the test hears only this change
			$base = ['entry'=>['id'=>3], 'startindex'=>31, 'endindex'=>30, 'orderby'=>'ListTitleSortKey,Entry1.ListTitle,Entry1.Title', 'where'=>[],
				'publish'=>FALSE, 'noassignment'=>FALSE, 'extraselect'=>'', 'alltext'=>FALSE, 'ignore_parent'=>'', 'list'=>NULL, 'association'=>FALSE];

			$this->assertSame([], $orm->GetRecordChildren($base));
			$this->assertStringContainsString(' ORDER BY Entry1.ListTitleSortKey,Entry1.ListTitle,Entry1.Title LIMIT 30,30;', $db->queries[0]);

			$orm->GetRecordChildren($base + ['orderbyraw'=>'Entry1.OriginalCreationDate DESC, Entry1.id DESC']);
			$this->assertStringContainsString(' ORDER BY Entry1.OriginalCreationDate DESC, Entry1.id DESC LIMIT 30,30;', $db->queries[1]);

			$orm->GetRecordAssociated($base + ['orderbyraw'=>'Entry1.OriginalCreationDate, Entry1.id']);
			$this->assertStringContainsString(' ORDER BY Entry1.OriginalCreationDate, Entry1.id LIMIT 30,30;', $db->queries[2]);
		}
	}

?>
