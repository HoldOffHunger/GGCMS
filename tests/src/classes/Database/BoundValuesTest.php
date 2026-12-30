<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-420: no value reaches a query as text glued into the SQL.  Each is
		bound, or, where MySQL won't take a placeholder (LIMIT) or the
		builder has nowhere to carry one (a join's ON, a RAW condition), cast
		to an integer on the line that builds the SQL.  Every test feeds a
		hostile value and shows it can't reach the SQL text.
	*/

	class BoundValuesTestDatabase {
		public $queries = [];
		public $records = [];

		public function FillArraysFromDB($args) {
			$this->queries[] = $args;
			return [];
		}

		public function GetRecords($args) {
			$this->records[] = $args;
			return [];
		}
	}

	class BoundValuesTest extends GGCMSTestCase {
		public const HOSTILE = ["1 OR 1=1", "5; DROP TABLE Entry", "2) OR (1=1"];

		public function assertNoHostileText($sql) {
			foreach(['OR 1=1', 'DROP TABLE', 'OR (1=1'] as $fragment) {
				$this->assertStringNotContainsString($fragment, $sql);
			}
		}

		public function dbAccess() {
			$this->requireEngine(['file'=>'classes/Database/DBAccess.php']);

			$database = new class extends DBAccess {
				public $queries = [];

				public function __construct() {}

				public function FillArraysFromDB($args) {
					$this->queries[] = $args;
					return [];
				}

				public function MarkPageCacheDirty($args) {}
				public function MarkRowCacheDirty($args) {}
			};

				// The cleanser hands back what it was given, so the cast on the building line is all that's tested
			$database->handler = (object)['cleanser'=>new class {
				public function CleanseInput_Integer($args) {
					return ['cleansedinput'=>$args['input']];
				}
			}];

			return $database;
		}

		public function orm() {
			$this->requireEngine(['file'=>'classes/Database/ORM.php']);
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$orm->handler = (object)['db_access'=>new BoundValuesTestDatabase()];

			return $orm;
		}

		public function testGetRecordsLimitIsCast() {
			$database = $this->dbAccess();

			foreach(self::HOSTILE as $hostile) {
				$limit = $database->GetRecords_ApplyLimit(['recordlimit'=>$hostile]);
				$this->assertMatchesRegularExpression('/^ LIMIT \d+$/', $limit, $hostile);
			}

			$this->assertSame(' LIMIT 5', $database->GetRecords_ApplyLimit(['recordlimit'=>'5']));
			$this->assertSame('', $database->GetRecords_ApplyLimit(['recordlimit'=>NULL]));
		}

		public function testDeleteOtherRecordsBindsItsExtraCondition() {
			$database = $this->dbAccess();

			$database->DeleteOtherRecords([
				'type'=>'LookupListItem',
				'field'=>'id',
				'fieldtype'=>'i',
				'notin'=>[3, 4],
				'extrafield'=>'LookupListid',
				'extravalue'=>'7 OR 1=1',
				'extrafieldtype'=>'i',
			]);

			$query = $database->queries[0];
			$this->assertSame('DELETE FROM LookupListItem WHERE id NOT IN(?, ?) AND LookupListid = ?', $query['query']);
			$this->assertSame('iii', $query['sqlbindstring']);
			$this->assertSame([3, 4, '7 OR 1=1'], $query['recordvalues']);

			$database->DeleteOtherRecords([
				'type'=>'LookupListItem',
				'field'=>'id',
				'fieldtype'=>'i',
				'notin'=>[],
				'extrafield'=>'LookupListid',
				'extravalue'=>7,
				'extrafieldtype'=>'i',
			]);

			$this->assertSame('DELETE FROM LookupListItem WHERE LookupListid = ?', $database->queries[1]['query']);
			$this->assertSame('i', $database->queries[1]['sqlbindstring']);
			$this->assertSame([7], $database->queries[1]['recordvalues']);
		}

		public function testDeleteOtherRecordsRefusesTheOldFragment() {
			$database = $this->dbAccess();

			$this->expectException(InvalidArgumentException::class);
			$database->DeleteOtherRecords(['type'=>'LookupListItem', 'field'=>'id', 'fieldtype'=>'i', 'notin'=>[3], 'extrawhere'=>'1=1']);
		}

		public function testPagedORMQueriesCastTheirLimit() {
			foreach(['GetRecordImages', 'GetRecordAssociated', 'GetRecordChildren'] as $function) {
				$orm = $this->orm();

				$orm->$function([
					'entry'=>['id'=>1],
					'startindex'=>'2 OR 1=1',
					'endindex'=>'5; DROP TABLE Entry',
					'orderby'=>'',
					'where'=>[],
					'publish'=>0,
					'extraselect'=>'',
					'alltext'=>0,
					'noassignment'=>0,
					'ignore_parent'=>0,
					'list'=>NULL,
					'association'=>NULL,
				]);

				$sql = $orm->handler->db_access->queries[0]['query'];
				$this->assertStringContainsString('LIMIT 1,5', $sql, $function);
				$this->assertNoHostileText($sql);
			}
		}

		public function testGetRecordsChildrenBindsItsRowRange() {
			$orm = $this->orm();

			$orm->GetRecordsChildren(['parentids'=>[10, 11], 'startindex'=>3, 'endindex'=>5, 'orderby'=>'', 'publish'=>0]);

			$query = $orm->handler->db_access->queries[0];
			$this->assertStringContainsString('BETWEEN ? AND ?', $query['query']);
			$this->assertSame('iiii', $query['sqlbindstring']);
			$this->assertSame([10, 11, 3, 7], $query['recordvalues'], 'rows 3 to 7: start 3, a page of 5');

			$orm = $this->orm();
			$orm->GetRecordsChildren(['parentids'=>[10], 'startindex'=>0, 'endindex'=>0, 'orderby'=>'', 'publish'=>0]);
			$query = $orm->handler->db_access->queries[0];
			$this->assertStringNotContainsString('BETWEEN', $query['query']);
			$this->assertSame('i', $query['sqlbindstring']);
			$this->assertSame([10], $query['recordvalues']);
		}

		public function testRandomRecordsCastTheirIds() {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/search.php']);

			foreach(['SetRandomLikeRecords', 'SetRandomEventDateRecords', 'SetRandomTextBodyRecords', 'SetRandomDescriptionRecords', 'SetRandomQuoteRecords', 'SetRandomImageRecords', 'SetRandomTagRecords'] as $function) {
				$script = $this->newWithoutConstructor(['class'=>'search']);
				$script->handler = (object)['db_access'=>new BoundValuesTestDatabase()];
				$script->entry = ['id'=>'4 OR 1=1'];
				$script->where = ['value'=>['5', '6) OR (1=1']];

				$script->$function();

				$this->assertNotEmpty($script->handler->db_access->records, $function);
				$text = json_encode($script->handler->db_access->records);
				$this->assertStringContainsString('Assignment.Parentid = 4 AND', $text, $function);
				$this->assertStringContainsString('(5,6)', $text, $function);
				$this->assertNoHostileText($text);
			}
		}
	}

?>
