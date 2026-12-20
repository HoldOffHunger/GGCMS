<?php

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
	}

?>
