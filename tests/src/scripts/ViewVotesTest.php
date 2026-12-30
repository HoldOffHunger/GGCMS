<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		view.php's vote actions against an in-memory LikeDislike table: a vote
		is never deleted, so undoing and voting again keeps the date it was
		first cast, and every count reads active votes only.  The account
		behind the session can be any kind: the actions see only User.id.
	*/

		# Its own process: view.php loads the scripts' DBFunctions trait with require, as robots.php, search.php and
		# user-preferences.php do, so a second script in one PHP process dies redeclaring it
	#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	class ViewVotesTest extends GGCMSTestCase {
		private function View($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/view.php']);

			$view = $this->getMockBuilder('view')
				->disableOriginalConstructor()
				->onlyMethods(['SetORMBasics'])
				->getMock();
			$view->expects($this->never())->method('SetORMBasics');	# the entry is set below
			$view->orm = TRUE;
			$view->entry = ['id'=>31];
			$view->handler = (object)[
				'authentication'=>(object)['user_session'=>['User.id'=>$args['userid']]],
				'db_access'=>$args['db'] ?? new ViewVotesFixtureDB,
			];

			return $view;
		}

		public function testUndoAndRedoKeepTheFirstDate() {
			$db = new ViewVotesFixtureDB;
			$view = $this->View(['userid'=>7, 'db'=>$db]);

			$db->now = '2026-12-01 10:00:00';
			$this->assertSame(['Success'=>1], $view->upvote());
			$db->now = '2026-12-02 10:00:00';
			$this->assertSame(['Success'=>1], $view->downvote());
			$db->now = '2026-12-03 10:00:00';
			$this->assertSame(['Success'=>1], $view->undodownvote());

			$this->assertCount(1, $db->rows, 'undoing keeps the row');
			$this->assertSame(0, $db->rows[1]['Active']);
			$this->assertSame(['likes'=>0, 'dislikes'=>0], $view->GetEntryLikesDislikesCount([]), 'a withdrawn vote is not counted');

			$db->now = '2026-12-04 10:00:00';
			$this->assertSame(['Success'=>1], $view->upvote());

			$this->assertCount(1, $db->rows, 'voting again reuses the row');
			$this->assertSame(['id'=>1, 'Userid'=>7, 'Entryid'=>31, 'LikeOrDislike'=>1, 'Active'=>1,
				'OriginalCreationDate'=>'2026-12-01 10:00:00', 'LastModificationDate'=>'2026-12-04 10:00:00'], $db->rows[1]);
			$this->assertSame(['likes'=>1, 'dislikes'=>0], $view->GetEntryLikesDislikesCount([]));
		}

		public function testUndoingTwiceTouchesNothing() {
			$db = new ViewVotesFixtureDB;
			$view = $this->View(['userid'=>7, 'db'=>$db]);

			$view->upvote();
			$view->undoupvote();
			$updates = $db->updates;

			$this->assertSame(['Success'=>1], $view->undoupvote());
			$this->assertSame($updates, $db->updates);
		}

		public function testCountsAcrossReaders() {
			$db = new ViewVotesFixtureDB;

				// 7 signed in with a password, 8 through Google: to the vote they are only ids
			$this->View(['userid'=>7, 'db'=>$db])->upvote();
			$this->View(['userid'=>8, 'db'=>$db])->downvote();
			$this->View(['userid'=>9, 'db'=>$db])->upvote();
			$this->View(['userid'=>9, 'db'=>$db])->undoupvote();

			$view = $this->View(['userid'=>7, 'db'=>$db]);
			$this->assertSame(['likes'=>1, 'dislikes'=>1], $view->GetEntryLikesDislikesCount([]));
			$this->assertCount(1, $view->getEntryLikesAndDislikes(), 'the list of likers leaves out a withdrawn like');

			$view = $this->View(['userid'=>9, 'db'=>$db]);
			$view->SetLikeDislikeRecords();
			$this->assertNull($view->user_likedislike, 'a withdrawn vote does not show as pressed');
		}

			/*
				Two votes from one reader on one entry, racing (R-254.1, finding
				1): both look and find nothing, the other request's insert lands
				first, and this one's is refused by LikeDislike's UserEntry key.
				mysqli throws the refusal; the vote takes the row that won and
				sets it to this vote.
			*/

		public function testAVoteThatLosesARaceTakesTheWinnersRow() {
			$db = new ViewVotesFixtureDB;
			$db->racer = ['Userid'=>7, 'Entryid'=>31, 'LikeOrDislike'=>0];

			$this->assertSame(['Success'=>1], $this->View(['userid'=>7, 'db'=>$db])->upvote());
			$this->assertCount(1, $db->rows);
			$this->assertSame(1, $db->rows[1]['LikeOrDislike']);
			$this->assertSame(1, $db->rows[1]['Active']);
		}

		public function testAnInsertRefusedForAnotherReasonStillThrows() {
			$db = new ViewVotesFixtureDB;
			$db->refuse_with = 1205;

			$this->expectException(mysqli_sql_exception::class);
			$this->View(['userid'=>7, 'db'=>$db])->upvote();
		}

		public function testSignedOutCannotVote() {
			$db = new ViewVotesFixtureDB;

			$this->assertSame(['Success'=>0], $this->View(['userid'=>0, 'db'=>$db])->upvote());
			$this->assertSame([], $db->rows);
		}
	}

	class ViewVotesFixtureDB {
		public $rows = [];
		public $updates = 0;
		public $now = '2026-12-01 00:00:00';
		public $racer = NULL;		# a row another request inserts just before this one's
		public $refuse_with = 0;

		public function GetRecords($args) {
			$found = array_values(array_filter($this->rows, function($row) use ($args) {
				foreach($args['definition'] as $field => $value) {
					if($row[$field] != $value) {
						return FALSE;
					}
				}

				return TRUE;
			}));

			if(isset($args['select'])) {
				return [['count'=>count($found)]];
			}

			return $found;
		}

		public function CreateRecord($args) {
			if($this->refuse_with) {
				throw new mysqli_sql_exception('Lock wait timeout exceeded', $this->refuse_with);
			}

			if($this->racer) {
				$racer = $this->racer;
				$this->racer = NULL;
				$this->CreateRecord(['definition'=>$racer]);
			}

				// UserEntry: one row per reader and entry, refused as mysqli refuses it
			foreach($this->rows as $row) {
				if($row['Userid'] == $args['definition']['Userid'] && $row['Entryid'] == $args['definition']['Entryid']) {
					throw new mysqli_sql_exception("Duplicate entry for key 'LikeDislike.UserEntry'", 1062);
				}
			}

			$id = count($this->rows) + 1;

			$this->rows[$id] = ['id'=>$id] + $args['definition'] + ['Active'=>1, 'OriginalCreationDate'=>$this->now, 'LastModificationDate'=>$this->now];

			return $this->rows[$id];
		}

		public function UpdateRecord($args) {
			$this->updates++;
			$id = $args['where']['id'];

			foreach($args['update'] as $field => $value) {
				$this->rows[$id][$field] = $value;
			}

			$this->rows[$id]['LastModificationDate'] = $this->now;

			return [];
		}
	}

?>
