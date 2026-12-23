<?php

	require_once(GGCMS_DIR . 'classes/Database/ORM.php');

		/*
			A database that records what it was asked, and what it was told had
			changed.  Every table is described, and none has a row unless a test
			gives it one.
		*/

	class ORMTestDBAccess {
		public $db_file_cache;
		public $ran = [];
		public $answers = [];
		public $page_marks = [];
		public $row_marks = [];

		public function FillArraysFromDB($args) {
			$this->ran[] = $args;

			return array_shift($this->answers) ?? [];
		}

		public function MarkPageCacheDirty($args) {
			$this->page_marks[] = $args;
		}

		public function MarkRowCacheDirty($args) {
			$this->row_marks[] = $args;
		}

		public function GetRecordDescription($args) {
			return (new HardcodedTableDescriptions([]))->{'HardcodedTable_' . $args['type']}();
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

		public function newORM() {
			$this->requireEngine(['file'=>'classes/Database/DBAccess.php']);

			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$orm->handler = new stdClass();
			$orm->handler->db_access = new ORMTestDBAccess();

			return $orm;
		}

			/*
				A deleted entry's rows and trees stayed in the row cache, so its old
				address still resolved: these four run their own SQL and none of them
				said that anything had changed.
			*/

		public function testDeletesMarkTheCachesDirty() {
			$entry = ['id'=>12];

			foreach([
				'DeleteEntry'=>[['entry'=>$entry], ['type'=>'Entry', 'where'=>['id'=>12]]],
				'DeleteAssignment'=>[['entry'=>$entry], ['type'=>'Assignment', 'where'=>['Childid'=>12]]],
				'DeleteChosenAssociations'=>[['entry'=>$entry], ['type'=>'Association', 'where'=>['ChosenEntryid'=>12]]],
				'DeleteChildRecords'=>[['parent'=>$entry, 'recordtype'=>'Image', 'recordidstokeep'=>[3]], ['type'=>'Image', 'where'=>['Entryid'=>12]]],
			] as $function => [$args, $marked]) {
				$orm = $this->newORM();
				$orm->$function($args);

				$this->assertSame([$marked], $orm->handler->db_access->page_marks, $function . ' and the page cache');
				$this->assertSame([$marked], $orm->handler->db_access->row_marks, $function . ' and the row cache');
				$this->assertCount(1, $orm->handler->db_access->ran);
			}
		}

			// Whoever credited the deleted entry has it in their own cached rows
		public function testDeleteChosenAssociationsMarksTheEntriesThatMadeThem() {
			$orm = $this->newORM();
			$orm->handler->db_access->db_file_cache = new stdClass();
			$orm->handler->db_access->answers = [[['Entryid'=>40], ['Entryid'=>41]]];

			$orm->DeleteChosenAssociations(['entry'=>['id'=>12]]);

			$this->assertSame([
				['type'=>'Association', 'where'=>['ChosenEntryid'=>12]],
				['type'=>'Association', 'where'=>['Entryid'=>40]],
				['type'=>'Association', 'where'=>['Entryid'=>41]],
			], $orm->handler->db_access->row_marks);
			$this->assertStringStartsWith('SELECT', $orm->handler->db_access->ran[0]['query'], 'read before they are gone');
			$this->assertStringStartsWith('DELETE', $orm->handler->db_access->ran[1]['query']);
		}

			// Both conditions' values are bound; the entry's used to replace the caller's
		public function testGetRecordImagesBindsEveryValue() {
			$orm = $this->newORM();
			$orm->GetRecordImages(['entry'=>['id'=>9], 'where'=>['sql'=>'WHERE Entry1.Publish = ? ', 'bind'=>'i', 'value'=>[1]]]);

			$this->assertSame('ii', $orm->handler->db_access->ran[0]['sqlbindstring']);
			$this->assertSame([1, 9], $orm->handler->db_access->ran[0]['recordvalues']);

			$orm = $this->newORM();
			$orm->GetRecordImages([]);
			$this->assertSame([], $orm->handler->db_access->ran[0]['recordvalues'], 'every image on the site has nothing to bind');
		}

			// With no other condition, the parent to leave out was put on the last LEFT JOIN, where it leaves out nothing
		public function testGetRecordAssociatedLeavesOutAParentOnItsOwn() {
			$orm = $this->newORM();
			$orm->GetRecordAssociated(['entry'=>['id'=>9], 'ignore_parent'=>'people']);
			$this->assertStringContainsString('EntryGreatGrandParent.id = Assignment3.Parentid WHERE (ISNULL(EntryParent.Code)', $orm->handler->db_access->ran[0]['query']);

			$orm = $this->newORM();
			$orm->GetRecordAssociated(['entry'=>['id'=>9], 'ignore_parent'=>'people', 'publish'=>1]);
			$this->assertStringContainsString('WHERE Entry1.Publish = 1 AND (ISNULL(EntryParent.Code)', $orm->handler->db_access->ran[0]['query']);
		}

			// Assignment has an id and two dates of its own, and SELECT * let them overwrite the entry's
		public function testGetLastChildEditedReadsTheEntryAlone() {
			$orm = $this->newORM();
			$orm->GetLastChildEdited(['entry'=>['id'=>9]]);

			$this->assertStringStartsWith('SELECT Entry.* FROM Entry ', $orm->handler->db_access->ran[0]['query']);
		}

		public function testBuildRecordTreeForEntryidsOfNothing() {
			$orm = $this->newORM();

			$this->assertSame([], $orm->buildRecordTreeForEntryids(['entryids'=>[]]));
			$this->assertSame([], $orm->handler->db_access->ran, 'IN () is a syntax error');
		}

			// A count is read from the table, and nothing is written that no read could use
		public function testGetRecordChildrenCount() {
			$orm = $this->newORM();
			$orm->handler->db_access->db_file_cache = new stdClass();		# has no functions, so any use of it is an error
			$orm->handler->db_access->answers = [[['ChildRecordCount'=>12736]]];

			$this->assertSame(12736, $orm->GetRecordChildrenCount(['entry'=>['id'=>9]]));
		}

			/*
				A field an administrator searches by is not always the column's own
				name: Link keeps an address in URL, and TextBody its words in Text.
			*/

		public function testSearchForEntries_ByChildFieldAsksForColumnsThatExist() {
			$descriptions = $this->newDescriptions();

			foreach(['Description', 'Quote', 'Link', 'TextBody', 'Tag', 'AvailabilityStart', 'AvailabilityEnd'] as $field) {
				$orm = $this->newORM();
				$orm->SearchForEntries(['fieldname'=>$field, 'fieldvalue'=>'x']);

				$this->assertSame(1, preg_match('/^SELECT \* FROM (\w+) WHERE (\w+) = \?$/', $orm->handler->db_access->ran[0]['query'], $matches), $field);
				$this->assertArrayHasKey($matches[2], $descriptions->{'HardcodedTable_' . $matches[1]}(), $field);
			}
		}

			// A field no child table has is no result, not SELECT * FROM nothing
		public function testSearchForEntries_ByAnUnknownField() {
			$orm = $this->newORM();

			$this->assertSame([], $orm->SearchForEntries(['fieldname'=>'Nonsense', 'fieldvalue'=>'x']));
			$this->assertSame([], $orm->handler->db_access->ran);
		}

		public function newDescriptions() {
			$this->requireEngine(['file'=>'classes/Database/HardcodedTableDescriptions.php']);

			return new HardcodedTableDescriptions([]);
		}
	}

?>
