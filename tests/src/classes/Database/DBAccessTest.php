<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'classes/Database/DBAccess.php');

		/*
			A prepared statement that runs, fails, or throws as told.
		*/

	class DBAccessTestStatement {
		public $outcome;

		public function __construct($outcome) {
			$this->outcome = $outcome;
		}

		public function execute() {
			if($this->outcome instanceof Throwable) {
				throw $this->outcome;
			}

			return $this->outcome;
		}
	}

		/*
			A row cache that records what it was told to delete.
		*/

	class DBAccessTestFileCache {
		public $deleted = [];
		public $deleted_all = [];

		public function DeleteCache($args) {
			$this->deleted[$args['type']][] = $args['arguments'];
			return TRUE;
		}

		public function DeleteCache_All($args) {
			$this->deleted_all[$args['type']] = ($this->deleted_all[$args['type']] ?? 0) + 1;
			return TRUE;
		}

		public function DeleteCache_Subtypes($args) {
			return [];
		}

		public function DeleteCache_PathSegment($args) {
			return TRUE;
		}
	}

		/*
			A DBAccess that records the SQL it was asked to run, and answers it
			from a list, in order.
		*/

	class DBAccessTestRecorder extends DBAccess {
		public $ran = [];
		public $answers = [];

		public function FillArraysFromDB($args) {
			$this->ran[] = $args;

			return array_shift($this->answers) ?? [];
		}
	}

		/*
			A link whose prepare() throws, as mysqli does on PHP 8.1 and above.
		*/

	class DBAccessTestLink {
		public $error = 'Table is full';
		public $errno = 1114;
		public $outcome;

		public function __construct($outcome) {
			$this->outcome = $outcome;
		}

		public function prepare($query) {
			if($this->outcome instanceof Throwable) {
				throw $this->outcome;
			}

			return $this->outcome;
		}

		public function query($query) {
			return FALSE;
		}
	}

	class DBAccessTest extends GGCMSTestCase {
		public function testExecuteStatement() {
			$db_access = $this->newWithoutConstructor(['class'=>'DBAccess']);

			$unholdable = new mysqli_sql_exception('Conversion from collation utf8mb4_0900_ai_ci into utf8mb3_general_ci impossible for parameter', 3988);

			$this->assertTrue($db_access->ExecuteStatement(['statement'=>new DBAccessTestStatement(TRUE), 'query'=>'SELECT 1']));
			$this->assertFalse($db_access->ExecuteStatement(['statement'=>new DBAccessTestStatement(FALSE), 'query'=>'SELECT 1']));

			$this->assertNull($db_access->ExecuteStatement(['statement'=>new DBAccessTestStatement($unholdable), 'query'=>"\n\tselect id FROM User WHERE Username = ?"]), 'a lookup for what no row can hold matches nothing');
			$this->assertFalse($db_access->ExecuteStatement(['statement'=>new DBAccessTestStatement($unholdable), 'query'=>'INSERT INTO Comment (Comment) VALUES (?)']), 'a write that cannot be stored is a failed write');

			$this->expectException(mysqli_sql_exception::class);
			$db_access->ExecuteStatement(['statement'=>new DBAccessTestStatement(new mysqli_sql_exception('Column cannot be null', 1048)), 'query'=>'SELECT 1']);
		}

		public function testFlushPageCacheNow() {
				// A run that has promised to re-render its own pages flushes nothing, whichever DBAccess is asked
			$db_access = (new ReflectionClass('DBAccess'))->newInstanceWithoutConstructor();

			DBAccess::$keep_page_cache = TRUE;

			try {
				$this->assertFalse($db_access->FlushPageCacheNow());
			} finally {
				DBAccess::$keep_page_cache = FALSE;
			}
		}

			// A reader signing up or logging in must not empty the site's page cache (RevoltLib, 8 Dec 2026)
		public function testMarkPageCacheDirtyIgnoresAccounts() {
			foreach(['User', 'UserSession', 'LoginAttempt'] as $type) {
				$db_access = $this->newWithoutConstructor(['class'=>'DBAccess']);

				$this->assertFalse($db_access->MarkPageCacheDirty(['type'=>$type]), $type . ' is not content');
				$this->assertNull($db_access->page_cache_dirty, $type . ' leaves the page cache alone');
			}
		}

			// A comment refreshes the cache when it is approved, and only then (Ben, 8 Dec 2026)
		public function testMarkPageCacheDirtyOnlyForApprovedComments() {
			$submitted = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$this->assertFalse($submitted->MarkPageCacheDirty(['type'=>'Comment', 'definition'=>['Entryid'=>1, 'Comment'=>'hello', 'Approved'=>0]]), 'a submitted comment shows nowhere yet');
			$this->assertNull($submitted->page_cache_dirty);

			$rejected = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$this->assertFalse($rejected->MarkPageCacheDirty(['type'=>'Comment', 'update'=>['Approved'=>0, 'Rejected'=>1], 'where'=>['id'=>5]]), 'a rejected comment shows nowhere');
			$this->assertNull($rejected->page_cache_dirty);

			$approved = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$this->assertTrue($approved->MarkPageCacheDirty(['type'=>'Comment', 'update'=>['Approved'=>1, 'Rejected'=>0], 'where'=>['id'=>5]]), 'an approved comment refreshes the cache');
			$this->assertSame('domain', $approved->page_cache_dirty_scope, 'approval is made from userstatus.php, not the entry, so the whole site');

			$deleted = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$this->assertTrue($deleted->MarkPageCacheDirty(['type'=>'Comment', 'where'=>['id'=>5]]), 'a deleted comment may have been showing');
		}

			// An import flushes after every entry; each flush must be of what came since the last
		public function testFlushRowCacheNowForgetsWhatItFlushed() {
			$db_access = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$db_access->db_file_cache = new DBAccessTestFileCache();
			$db_access->row_cache_dirty = TRUE;		# already registered, so no shutdown flush is queued by the test

			$db_access->MarkRowCacheDirty(['type'=>'Assignment', 'update'=>['id'=>1, 'Parentid'=>7, 'Childid'=>12], 'where'=>['id'=>1]]);
			$db_access->FlushRowCacheNow();

			$this->assertContains(12, $db_access->db_file_cache->deleted['ggcms_ChildRecordCount'][0]);
			$this->assertSame(1, $db_access->db_file_cache->deleted_all['ggcms_RecordTree']);

			$db_access->db_file_cache->deleted = [];
			$db_access->MarkRowCacheDirty(['type'=>'Assignment', 'update'=>['Ordering'=>2], 'where'=>['id'=>5]]);
			$db_access->FlushRowCacheNow();

			$this->assertArrayNotHasKey('ggcms_ChildRecordCount', $db_access->db_file_cache->deleted, 'nothing named an entry since the last flush');
			$this->assertSame(1, $db_access->db_file_cache->deleted_all['ggcms_RecordTree'], 'the trees are not cleared again for a write that moved nothing');
			$this->assertTrue($db_access->row_cache_dirty, 'the shutdown flush stays registered');
		}

			// A moved entry's old path must stop resolving from the row cache
		public function testMarkRowCacheDirtyClearsTreesOnAMove() {
			$fresh = function() {
				$db_access = $this->newWithoutConstructor(['class'=>'DBAccess']);
				$db_access->db_file_cache = new stdClass();
				$db_access->row_cache_dirty = TRUE;		# already registered, so no shutdown flush is queued by the test

				return $db_access;
			};

			$moved = $fresh();
			$moved->MarkRowCacheDirty(['type'=>'Assignment', 'update'=>['id'=>60207, 'Parentid'=>75870, 'Childid'=>60207], 'where'=>['id'=>60207]]);
			$this->assertTrue($moved->row_cache_dirty_all_trees, 'a repointed assignment clears every cached tree');
			$this->assertArrayHasKey(75870, $moved->row_cache_dirty_entry_ids);

			$made = $fresh();
			$made->MarkRowCacheDirty(['type'=>'Assignment', 'definition'=>['Parentid'=>2, 'Childid'=>75870]]);
			$this->assertNotTrue($made->row_cache_dirty_all_trees, 'a new assignment adds a path and takes none away');

			$ordered = $fresh();
			$ordered->MarkRowCacheDirty(['type'=>'Assignment', 'update'=>['Ordering'=>3], 'where'=>['id'=>60207]]);
			$this->assertNotTrue($ordered->row_cache_dirty_all_trees, 'an assignment written without a parent moves nothing');
		}

		public function newRecorder() {
			$db_access = $this->newWithoutConstructor(['class'=>'DBAccessTestRecorder']);
			$db_access->hardcoded_table_entries = new HardcodedTableDescriptions([]);
			$db_access->record_select = new RecordSelect(['dbaccessobject'=>$db_access]);

			return $db_access;
		}

			/*
				User is not content, so the page cache is left alone, and leaving by
				the same door the row cache kept a changed name or address for good:
				ggcms_UserIds is what SimpleORM shows an entry's author from.
			*/

		public function testMarkRowCacheDirtyFlushesAChangedUser() {
			$db_access = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$db_access->db_file_cache = new DBAccessTestFileCache();
			$db_access->row_cache_dirty = TRUE;		# already registered, so no shutdown flush is queued by the test

			$db_access->MarkRowCacheDirty(['type'=>'User', 'update'=>['Username'=>'new-name'], 'where'=>['id'=>5]]);
			$db_access->FlushRowCacheNow();

			$this->assertSame([[5]], $db_access->db_file_cache->deleted['ggcms_UserIds'] ?? NULL);
			$this->assertArrayNotHasKey('ggcms_EntryRecords', $db_access->db_file_cache->deleted);
			$this->assertSame([], $db_access->db_file_cache->deleted_all);

				// A sign-up names no id, and has nothing cached to forget
			$fresh = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$fresh->db_file_cache = new DBAccessTestFileCache();
			$this->assertFalse($fresh->MarkRowCacheDirty(['type'=>'User', 'definition'=>['Username'=>'reader']]));
			$this->assertNull($fresh->row_cache_dirty);
		}

			/*
				With no condition, the clause that reads the id back joined the SET
				list instead: LastModificationDate = NOW() AND (...), on every row of
				the table.
			*/

		public function testUpdateRecordRefusesToUpdateEveryRow() {
			foreach([NULL, [], ''] as $where) {
				$db_access = $this->newRecorder();

				try {
					$db_access->UpdateRecord(['type'=>'Tag', 'update'=>['Tag'=>'history'], 'where'=>$where]);
					$this->fail('an update with no condition was run');
				} catch(InvalidArgumentException $exception) {
					$this->assertStringContainsString('Tag', $exception->getMessage(), 'the message names the table');
				}

				$this->assertSame([], $db_access->ran);
				$this->assertNull($db_access->page_cache_dirty, 'nothing was written, so nothing is flushed');
			}
		}

		public function testUpdateRecordRefusesToSetNothing() {
			$db_access = $this->newRecorder();

			$this->expectException(InvalidArgumentException::class);
			$db_access->UpdateRecord(['type'=>'Tag', 'update'=>['id'=>5], 'where'=>['id'=>5]]);
		}

			// The queries an ordinary update runs, which the refusals above must not change
		public function testUpdateRecord() {
			$db_access = $this->newRecorder();
			$db_access->page_cache_dirty = TRUE;		# already registered, so no shutdown flush is queued by the test
			$db_access->answers = [[], [], [['@update_id'=>5]], [['id'=>5]]];

			$this->assertSame([['id'=>5]], $db_access->UpdateRecord(['type'=>'Tag', 'update'=>['id'=>5, 'Tag'=>'0'], 'where'=>['id'=>5]]));
			$this->assertSame('UPDATE Tag SET Tag = ?, LastModificationDate = NOW() WHERE id = ? AND (SELECT @update_id := id)', $db_access->ran[1]['query']);
			$this->assertSame(['0', 5], $db_access->ran[1]['recordvalues']);
		}

			// Every field of a RAW condition counts, not only the last
		public function testGetRecordWhereKeepsEveryRawField() {
			$db_access = $this->newRecorder();

			$results = $db_access->GetRecordWhere([
				'recorddescription'=>$db_access->GetRecordDescription(['type'=>'Entry']),
				'recordwhere'=>[
					'RAW'=>[
						'Title'=>['RLIKE', "'^A'"],
						'Code'=>['IS NOT', 'NULL'],
					],
					'Publish'=>1,
				],
				'delimiter'=>' AND ',
			]);

			$this->assertSame("Title RLIKE '^A' AND Code IS NOT NULL AND Publish = ?", $results['sqlwhereclause']);
			$this->assertSame('i', $results['sqlbindstring']);
			$this->assertSame([1], $results['sqlwherevalues']);
			$this->assertSame(["'^A'", 'NULL', '?'], $results['allbindings'], 'one for each column GetRecordColumns() names');
		}

			// "Everything not in this empty list" is the whole table
		public function testDeleteOtherRecordsRefusesToEmptyATable() {
			$db_access = $this->newRecorder();

			try {
				$db_access->DeleteOtherRecords(['type'=>'LookupListItem', 'field'=>'id', 'fieldtype'=>'int', 'notin'=>[]]);
				$this->fail('the whole table was deleted');
			} catch(InvalidArgumentException $exception) {
				$this->assertStringContainsString('LookupListItem', $exception->getMessage());
			}

			$this->assertSame([], $db_access->ran);

			$db_access->page_cache_dirty = TRUE;
			$db_access->DeleteOtherRecords(['type'=>'LookupListItem', 'field'=>'id', 'fieldtype'=>'int', 'notin'=>[], 'extrafield'=>'LookupListid', 'extravalue'=>5, 'extrafieldtype'=>'int']);
			$this->assertSame('DELETE FROM LookupListItem WHERE LookupListid = ?', $db_access->ran[0]['query'], 'emptying one list is what an editor asks for');
		}

			/*
				mysqli throws on PHP 8.1 and above, and "Unknown column 'Link' in
				'where clause'" does not say in which of a page's fifty queries.
			*/

		public function testFillArraysFromDBNamesTheQueryThatThrew() {
			$refusal = new mysqli_sql_exception("Unknown column 'Link' in 'where clause'", 1054);

			$prepared = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$prepared->db_link = new DBAccessTestLink($refusal);

			$executed = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$executed->db_link = new DBAccessTestLink(new DBAccessTestStatement($refusal));

			foreach([$prepared, $executed] as $db_access) {
				try {
					$db_access->FillArraysFromDB(['query'=>"SELECT * FROM Link\n\tWHERE Link = 'x' AND id IN(?, ?, ?) LIMIT 40,20"]);
					$this->fail('the refusal was swallowed');
				} catch(mysqli_sql_exception $exception) {
					$this->assertSame(1054, $exception->getCode(), 'callers tell a duplicate from a fault by its code');
					$this->assertSame($refusal, $exception->getPrevious());
					$this->assertSame(
						"Unknown column 'Link' in 'where clause' (MySQL 1054, in: SELECT * FROM Link WHERE Link = 'x' AND id IN(?...) LIMIT ...)",
						$exception->getMessage(),
						'the same query asked for more ids, or a later page, is the same error ticket'
					);
				}
			}
		}

		public function testGetErrorNamesTheError() {
			$db_access = $this->newWithoutConstructor(['class'=>'DBAccess']);
			$db_access->db_link = new DBAccessTestLink(FALSE);

			$error = $db_access->FillArraysFromDB(['query'=>'INSERT INTO Tag (Tag) VALUES (?)', 'recordvalues'=>['x']]);

			$this->assertSame(1114, $error['errornumber']);
			$this->assertSame('ER_RECORD_FILE_FULL', $error['errorname']);
			$this->assertSame('INSERT INTO Tag (Tag) VALUES (?)', $error['query']);
		}
	}

?>
