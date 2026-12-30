<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'classes/Database/QueryWatch.php');

		/*
			J-492: the warm records slow and unindexed queries, one ticket per
			query shape.
		*/

	class QueryWatchTestGlobals {
		public $enabled = FALSE;
		public $slow = 200;

		public function QueryWatch_Enabled() { return $this->enabled; }
		public function QueryWatch_SlowMilliseconds() { return $this->slow; }
	}

	class QueryWatchTest extends GGCMSTestCase {
		protected function tearDown(): void {
			putenv('GGCMS_QUERY_WATCH');
			QueryWatch::$suspended = FALSE;
			QueryWatch::$explained = [];
			QueryWatch::$table_rows = NULL;

			parent::tearDown();
		}

		public function testOneShapeForQueriesThatDifferOnlyInLiterals() {
			$a = "SELECT * FROM Entry WHERE Code = 'anarchism' AND id > 12   AND Publish = 1";
			$b = "SELECT *\n\tFROM Entry WHERE Code = 'mutual-aid' AND id > 9071 AND Publish = 0";
			$this->assertSame("SELECT * FROM Entry WHERE Code = ? AND id > ? AND Publish = ?", QueryWatch::Shape($a));
			$this->assertSame(QueryWatch::Shape($a), QueryWatch::Shape($b));
			$this->assertSame(
				QueryWatch::Signature(['issuetype'=>'SlowQuery', 'shape'=>QueryWatch::Shape($a)]),
				QueryWatch::Signature(['issuetype'=>'SlowQuery', 'shape'=>QueryWatch::Shape($b)])
			);

			$this->assertSame('SELECT id FROM Entry WHERE id IN (?)', QueryWatch::Shape('SELECT id FROM Entry WHERE id IN (1, 2, 3)'));
			$this->assertSame('SELECT id FROM Entry WHERE id IN (?)', QueryWatch::Shape('SELECT id FROM Entry WHERE id IN (7)'));
			$this->assertSame('SELECT id FROM Entry WHERE id IN (?)', QueryWatch::Shape("SELECT id FROM Entry WHERE id IN ('a','b')"));
			$this->assertSame('SELECT * FROM User WHERE Username = ?', QueryWatch::Shape("SELECT * FROM User WHERE Username = 'it''s \\'me\\''"), 'quotes inside a string');
			$this->assertSame('SELECT * FROM Entry WHERE Title = ?', QueryWatch::Shape('SELECT * FROM Entry WHERE Title = "x"'));
			$this->assertSame('SELECT * FROM Entry WHERE id = ? LIMIT ?, ?', QueryWatch::Shape('SELECT * FROM Entry WHERE id = ? LIMIT 0, 25'), 'a bound ? stays a ?');
			$this->assertSame('SELECT t1.id, Entry2.Code FROM `t1` WHERE x = ?', QueryWatch::Shape('SELECT t1.id, Entry2.Code FROM `t1` WHERE x = -3.5'), 'numbers in names stay');

			$this->assertNotSame(
				QueryWatch::Signature(['issuetype'=>'SlowQuery', 'shape'=>'SELECT ?']),
				QueryWatch::Signature(['issuetype'=>'UnindexedQuery', 'shape'=>'SELECT ?']),
				'slow and unindexed are separate tickets for one shape'
			);
			$this->assertSame(64, strlen(QueryWatch::Signature(['issuetype'=>'SlowQuery', 'shape'=>'SELECT ?'])), 'fits Signature char(64)');
		}

		public function testTheThreshold() {
			$this->assertFalse(QueryWatch::IsSlow(['nanoseconds'=>199999999, 'milliseconds'=>200]));
			$this->assertFalse(QueryWatch::IsSlow(['nanoseconds'=>200000000, 'milliseconds'=>200]), 'exactly the threshold is not over it');
			$this->assertTrue(QueryWatch::IsSlow(['nanoseconds'=>200000001, 'milliseconds'=>200]));

			$globals = new QueryWatchTestGlobals();
			$this->assertSame(200.0, QueryWatch::SlowMilliseconds(['globals'=>$globals]));
			$globals->slow = 50;
			$this->assertSame(50.0, QueryWatch::SlowMilliseconds(['globals'=>$globals]));
			$this->assertSame(200, QueryWatch::SlowMilliseconds(['globals'=>new stdClass()]), 'a site whose globals predate the watch');
		}

		public function testOffUnlessTheWarmSwitchesItOn() {
			putenv('GGCMS_QUERY_WATCH');
			$globals = new QueryWatchTestGlobals();
			$this->assertFalse(QueryWatch::Enabled(['globals'=>$globals]));
			$this->assertFalse(QueryWatch::Enabled(['globals'=>new stdClass()]));
			$this->assertFalse(QueryWatch::Enabled(['globals'=>NULL]));

			putenv('GGCMS_QUERY_WATCH=0');
			$this->assertFalse(QueryWatch::Enabled(['globals'=>$globals]), '--no-query-watch');

			putenv('GGCMS_QUERY_WATCH=1');
			$this->assertTrue(QueryWatch::Enabled(['globals'=>NULL]), 'the warm');

			putenv('GGCMS_QUERY_WATCH');
			$globals->enabled = TRUE;
			$this->assertTrue(QueryWatch::Enabled(['globals'=>$globals]), 'a site that asks for it');

			$shared = file_get_contents(__DIR__ . '/../../../../etc/ggcms/clonefrom.php');
			$this->assertMatchesRegularExpression('/function QueryWatch_Enabled\(\) \{\s*return FALSE;/', $shared, 'the shared default is off');
		}

		public function testReadingTheExplain() {
			$explain = [
				['id'=>1, 'select_type'=>'SIMPLE', 'table'=>'Entry', 'type'=>'ALL', 'rows'=>9000],
				['id'=>1, 'select_type'=>'SIMPLE', 'table'=>'Image', 'type'=>'ref', 'rows'=>1],
				['id'=>1, 'select_type'=>'SIMPLE', 'table'=>'Tag', 'type'=>'ALL', 'rows'=>40],
				['id'=>1, 'select_type'=>'SIMPLE', 'table'=>'a', 'type'=>'ALL', 'rows'=>2500],
				['id'=>1, 'select_type'=>'SIMPLE', 'table'=>'s', 'type'=>'ALL', 'rows'=>200],
				['id'=>1, 'select_type'=>'PRIMARY', 'table'=>'<derived2>', 'type'=>'ALL', 'rows'=>50000],
				['id'=>1, 'select_type'=>'SIMPLE', 'table'=>'Small', 'type'=>'ALL', 'rows'=>5000],
				['id'=>1, 'select_type'=>'SIMPLE', 'table'=>'Edge', 'type'=>'all', 'rows'=>1],
			];
			$table_rows = ['Entry'=>12011, 'Image'=>2942, 'Tag'=>40, 'Small'=>1000, 'Edge'=>1001];

			$this->assertSame([
				['table'=>'Entry', 'rows'=>12011],
				['table'=>'a', 'rows'=>2500],
				['table'=>'Edge', 'rows'=>1001],
			], QueryWatch::UnindexedScans(['explain'=>$explain, 'tablerows'=>$table_rows]));

			$this->assertSame([], QueryWatch::UnindexedScans(['explain'=>[], 'tablerows'=>$table_rows]));
			$this->assertSame([], QueryWatch::UnindexedScans(['explain'=>[['table'=>'Entry', 'type'=>'index', 'rows'=>12011]], 'tablerows'=>$table_rows]), 'an index scan is an index');
		}

		public function testTheWatchNeverWatchesItself() {
			QueryWatch::$suspended = TRUE;
			$db_access = new stdClass();	# anything it touched would fail loudly
			QueryWatch::Saw(['db_access'=>$db_access, 'query'=>'SELECT 1', 'nanoseconds'=>999000000000]);
			$this->assertSame([], QueryWatch::$explained);
		}
	}

?>
