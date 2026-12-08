<?php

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
	}

?>
