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

			/*
				Four of Emma Goldman's quotes on one topic share a name: chosen
				by ListTitle, "Next" from the second passed over the rest.
			*/

		public function testSiblingsQuery() {
			$entry = ['id'=>506, 'ListTitle'=>'Emma Goldman on Anarchism and Revolution', 'ListTitleSortKey'=>'00006'];
			$args = ['parent'=>['id'=>296], 'selects'=>['Entry1.id'], 'operator'=>'>'];

			$numbered = $this->SiblingsORM(TRUE)->SiblingsQuery($args + ['entry'=>$entry]);
			$this->assertStringContainsString('(CAST(Entry1.ListTitleSortKey AS UNSIGNED), Entry1.id) > (?, ?)', $numbered['sql']);
			$this->assertStringContainsString('ORDER BY CAST(Entry1.ListTitleSortKey AS UNSIGNED), Entry1.id LIMIT 10', $numbered['sql']);
			$this->assertSame(['iii', [296, 6, 506]], [$numbered['types'], $numbered['values']]);

			$before = $this->SiblingsORM(TRUE)->SiblingsQuery(['operator'=>'<', 'entry'=>$entry] + $args);
			$this->assertStringContainsString('UNSIGNED) DESC, Entry1.id DESC LIMIT', $before['sql']);
		}

			/*
				Every other site, and an entry with no number, keeps the query
				it had.  NULL is an identity that hasn't heard of the question.
			*/

		public function testSiblingsGoByNumber() {
			$entry = ['id'=>506, 'ListTitle'=>'Emma Goldman', 'ListTitleSortKey'=>'00006'];

			$this->assertTrue($this->SiblingsORM(TRUE)->SiblingsGoByNumber(['entry'=>$entry]));

			foreach([[FALSE, '00006'], [NULL, '00006'], [TRUE, 'goldman emma'], [TRUE, '']] as [$by_number, $key]) {
				$entry['ListTitleSortKey'] = $key;
				$orm = $this->SiblingsORM($by_number);
				$this->assertFalse($orm->SiblingsGoByNumber(['entry'=>$entry]));

				$query = $orm->SiblingsQuery(['parent'=>['id'=>296], 'selects'=>['Entry1.id'], 'operator'=>'>', 'entry'=>$entry]);
				$this->assertSame('SELECT Entry1.id FROM Entry AS Entry1 JOIN Assignment AS Assignment1 ON Assignment1.Childid = Entry1.id AND Assignment1.Parentid = ? WHERE Entry1.Publish = 1 AND Entry1.ListTitle > ? ORDER BY Entry1.ListTitleSortKey, Entry1.ListTitle LIMIT 10;', $query['sql']);
				$this->assertSame(['is', [296, 'Emma Goldman']], [$query['types'], $query['values']]);
			}
		}

		private function SiblingsORM($by_number) {
			$site = $by_number === NULL ? new stdClass() : new class($by_number) {
				public $by_number;

				public function __construct($by_number) {
					$this->by_number = $by_number;
				}

				public function SiblingsByNumber() {
					return $this->by_number;
				}
			};

			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$orm->handler = (object)['abstractglobals'=>(object)['site'=>$site]];

			return $orm;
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
