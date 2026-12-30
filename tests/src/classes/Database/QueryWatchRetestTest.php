<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'classes/Database/QueryWatch.php');

		/*
			J-492's try-to-break pass (19 Dec 2026).  DBAccess calls
			QueryWatch::Saw() inside FillArraysFromDB(), before it returns, and
			CreateRecord() and CreateCountedRecord() read
			mysqli_insert_id($this->db_link) only after it returns.  A slow
			INSERT makes Saw() write its own InternalServerIssue and Instance
			rows in between, on the same link, so the caller reads the watch's
			insert id instead of its own.  This fails until the watch stops
			writing between a caller's INSERT and its read of the id.
		*/

	class QueryWatchRetestDBAccess {
		public $handler;
		public $writes = [];

		public function __construct() {
			$this->handler = new stdClass();
			$this->handler->globals = NULL;
		}

		public function CreateCountedRecord($args) {
			$this->writes[] = $args['definition']['IssueType'];
			return 99;
		}
	}

	class QueryWatchRetestTest extends GGCMSTestCase {
		protected function tearDown(): void {
			QueryWatch::$suspended = FALSE;
			QueryWatch::$explained = [];
			QueryWatch::$table_rows = NULL;
			QueryWatch::$pending = [];

			parent::tearDown();
		}

		public function testASlowInsertIsNotFollowedByTheWatchsOwnInsert() {
			$db_access = new QueryWatchRetestDBAccess();

			QueryWatch::Saw([
				'db_access'=>$db_access,
				'query'=>'INSERT INTO Comment (Entryid, Comments, OriginalCreationDate, LastModificationDate) VALUES (?, ?, NOW(), NOW())',
				'nanoseconds'=>250 * 1000000,
				'sqlbindstring'=>'is',
				'values'=>[7, 'hello'],
			]);

			$this->assertSame([], $db_access->writes, 'the watch wrote before the caller could read its insert id');

			QueryWatch::Flush();

			$this->assertSame(['SlowQuery'], $db_access->writes, 'the page finished and the ticket was never written');
			$this->assertSame([], QueryWatch::$pending);
		}

			// Lola's try-to-break pass (20 Dec 2026): a decimal written without a
			// leading zero kept its digits, so .25 and .75 made two shapes.

		public function testDecimalsWithoutALeadingZeroAreOneShape() {
			$this->assertSame(
				QueryWatch::Shape('SELECT * FROM t WHERE score > .25'),
				QueryWatch::Shape('SELECT * FROM t WHERE score > .75')
			);
			$this->assertSame('SELECT * FROM t WHERE score > ? AND rank < ?', QueryWatch::Shape('SELECT * FROM t WHERE score > .25 AND rank < -.5'));
			$this->assertSame('SELECT * FROM t WHERE score > ? AND w = ?', QueryWatch::Shape('SELECT * FROM t WHERE score > 1. AND w = .5e3'));
			$this->assertSame('SELECT t.a, t2.b FROM t, t2 WHERE t.a = ?', QueryWatch::Shape('SELECT t.a, t2.b FROM t, t2 WHERE t.a = 0.25'), 'a name after a dot stays');
		}

			// Lola's combined pass (20 Dec 2026): a hexadecimal literal kept its
			// digits, so 0x41 and 0x42 made two shapes and two tickets.

		public function testHexadecimalLiteralsAreOneShape() {
			$this->assertSame(
				QueryWatch::Shape('SELECT a.x FROM a WHERE a.y > 0x41'),
				QueryWatch::Shape('SELECT a.x FROM a WHERE a.y > 0x42')
			);
			$this->assertSame('SELECT a.x FROM a WHERE a.y > ?', QueryWatch::Shape('SELECT a.x FROM a WHERE a.y > 0x41'));
			$this->assertSame('SELECT * FROM t WHERE h = ? OR h = ?', QueryWatch::Shape("SELECT * FROM t WHERE h = X'4A' OR h = 0xFF"));
			$this->assertSame('SELECT max FROM t0x1 WHERE ix = ?', QueryWatch::Shape("SELECT max FROM t0x1 WHERE ix = 'a'"), 'names stay');
		}
	}

?>
