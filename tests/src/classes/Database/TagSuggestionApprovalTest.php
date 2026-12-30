<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class TagSuggestionApprovalTestDatabase {
		public $suggestion = ['id'=>7, 'Entryid'=>20, 'Userid'=>5, 'Suggestion'=>'Anarchism', 'SuggestionType'=>'Tag', 'Approved'=>0, 'Rejected'=>0];
		public $entry = ['id'=>20, 'TagLanguage'=>'en'];
		public $entry_tags = ['strikes'];
		public $site_tags = ['anarchism', 'strikes'];
		public $lock_free = TRUE;
		public $beaten = FALSE;
		public $log = [];
		public $meanwhile;		# what another administrator does while this one waits for the lock

		public function RunQuery($args) {
			$sql = $args['sql'];

			if(str_contains($sql, 'GET_LOCK')) {
				$this->log[] = 'lock ' . $args['args'][0];

				if($this->meanwhile) {
					($this->meanwhile)($this);
				}

				return [['Held'=>(int)$this->lock_free]];
			}

			if(str_contains($sql, 'RELEASE_LOCK')) {
				$this->log[] = 'unlock';
				return [['Released'=>1]];
			}

			if(str_contains($sql, 'FROM Suggestion')) {
				return $args['args'] === [7] ? [$this->suggestion] : [];
			}

			if(str_contains($sql, 'COUNT(*) AS Uses')) {
				return array_map(fn($tag) => ['Tag'=>$tag, 'Uses'=>1], $this->site_tags);
			}

			if(str_starts_with($sql, 'SELECT Tag FROM Tag')) {
				return array_map(fn($tag) => ['Tag'=>$tag], $this->entry_tags);
			}

			if(str_contains($sql, 'FROM Entry')) {
				return $this->entry ? [$this->entry] : [];
			}

			return [['id'=>3]];
		}

		public function UpdateRecord($args) {
			if($this->beaten) {
				return [];
			}

			$this->log[] = 'mark ' . $args['type'] . ' ' . json_encode($args['update']);
			$this->suggestion = $args['update'] + $this->suggestion;

			return [$this->suggestion];
		}
	}

	class TagSuggestionApprovalTest extends GGCMSTestCase {
		public $imported = [];

		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Database/TagSuggestionApproval.php']);
			DBAccess::$page_cache_plan = NULL;
			DBAccess::$keep_page_cache = FALSE;
		}

		protected function tearDown(): void {
			DBAccess::$page_cache_plan = NULL;
			DBAccess::$keep_page_cache = FALSE;

			parent::tearDown();
		}

		private function approval($args = [], $adds = TRUE) {
			$database = new TagSuggestionApprovalTestDatabase();

			foreach($args as $key => $value) {
				$database->$key = $value;
			}

			return new TagSuggestionApproval([
				'handler'=>(object)['db_access'=>$database, 'language'=>(object)['default_language_code'=>'de']],
				'orm'=>new class { public function GetEntryCodePaths($args) { return [['people', 'a-text'], ['writings', 'old', 'a-text']]; } },
				'importer'=>fn() => new class($this, $database, $adds) {
					public function __construct(public $test, public $database, public $adds) {}

					public function RunImport($args) {
						DBAccess::$keep_page_cache = TRUE;		# as the belt does
						$record = json_decode($args['content'], TRUE)[0];
						$this->test->imported[] = $args + ['record'=>$record];
						$this->database->log[] = 'import ' . $record['Tag_Tag'];

						if($this->adds === 'throws') {
							throw new RuntimeException('the belt broke');
						}

						if(!$this->adds) {
							return ['fileerrors'=>[], 'rows'=>[['outcome'=>'Error', 'details'=>['It is <b>locked</b>.']]]];
						}

						$this->database->entry_tags[] = $record['Tag_Tag'];

						return ['fileerrors'=>[], 'rows'=>[['outcome'=>'Changed', 'details'=>[]]]];
					}
				},
			]);
		}

		private function decide($approval, $decision, $id = 7) {
			return $approval->Decide(['suggestionid'=>$id, 'decision'=>$decision]);
		}

		public function testApprovingAddsTheTagAndThenMarksIt() {
			$approval = $this->approval();
			$database = $approval->handler->db_access;

			$this->assertTrue($this->decide($approval, 'Accept'));
			$this->assertTrue($approval->changed);
			$this->assertSame(['lock tag-approve-20', 'import anarchism', 'mark Suggestion {"Approved":1,"Rejected":0}', 'unlock'], $database->log, 'in the spelling the site uses');
			$this->assertSame(['Entry_id'=>'20', 'Tag_Tag'=>'anarchism', 'Tag_Language'=>'en'], $this->imported[0]['record']);
			$this->assertTrue($this->imported[0]['apply']);
			$this->assertTrue($this->imported[0]['keepcache'], 'or the whole site would be cleared');
			$this->assertFalse(DBAccess::$keep_page_cache, 'and the switch is put back, or nothing would be');

			$this->assertTrue($this->decide($approval, 'Accept'), 'twice');
			$this->assertFalse($approval->changed);
			$this->assertCount(1, $this->imported);

			$this->decide($this->approval(['entry'=>['id'=>20, 'TagLanguage'=>NULL], 'entry_tags'=>[]]), 'Accept');
			$this->assertSame('de', $this->imported[1]['record']['Tag_Language'], 'the first tag on an entry is in the site\'s language');
		}

		public function testTwoAdministratorsAtOnceAddItOnce() {
			$approval = $this->approval(['meanwhile'=>function($database) {
				$database->entry_tags[] = 'anarchism';
				$database->suggestion['Approved'] = 1;
			}]);

			$this->assertTrue($this->decide($approval, 'Accept'));
			$this->assertFalse($approval->changed);
			$this->assertSame([], $this->imported);

			$approval = $this->approval(['meanwhile'=>fn($database) => $database->suggestion = NULL]);
			$approval->handler->db_access->suggestion = ['id'=>7, 'Entryid'=>20, 'SuggestionType'=>'Tag', 'Approved'=>0, 'Rejected'=>0];
			$this->assertFalse($this->decide($approval, 'Accept'), 'deleted meanwhile');

			$approval = $this->approval(['lock_free'=>FALSE]);
			$this->assertFalse($this->decide($approval, 'Accept'));
			$this->assertStringContainsString('still being saved', $approval->reason);
			$this->assertSame([], $this->imported);
		}

		public function testATwinAlreadyOnTheEntryIsNotAddedAgain() {
			$approval = $this->approval(['entry_tags'=>["\u{00C1}narchism"]]);

			$this->assertTrue($this->decide($approval, 'Accept'));
			$this->assertTrue($approval->changed);
			$this->assertSame([], $this->imported);
			$this->assertNull(DBAccess::$page_cache_plan, 'and no page changed');
		}

		public function testATagThatCannotBeAddedStillWaits() {
			foreach([[[], FALSE, 'It is locked.'], [['entry'=>NULL], TRUE, 'is gone'], [['suggestion'=>['Suggestion'=>' '] + (new TagSuggestionApprovalTestDatabase())->suggestion], TRUE, 'no tag'], [['beaten'=>TRUE], TRUE, 'could not be saved']] as [$args, $adds, $reason]) {
				$approval = $this->approval($args, $adds);

				$this->assertFalse($this->decide($approval, 'Accept'));
				$this->assertFalse($approval->changed);
				$this->assertStringContainsString($reason, $approval->reason);
				$this->assertSame(0, $approval->handler->db_access->suggestion['Approved']);
				$this->assertSame('unlock', end($approval->handler->db_access->log));
			}

			$approval = $this->approval([], 'throws');

			try {
				$this->decide($approval, 'Accept');
				$this->fail('a fault is not hidden');
			} catch(RuntimeException $exception) {
				$this->assertSame('the belt broke', $exception->getMessage());
			}

			$this->assertFalse(DBAccess::$keep_page_cache);
			$this->assertSame('unlock', end($approval->handler->db_access->log));
		}

		public function testRefusingAddsNothing() {
			$approval = $this->approval();

			$this->assertTrue($this->decide($approval, 'Reject'));
			$this->assertSame(1, $approval->handler->db_access->suggestion['Rejected']);
			$this->assertTrue($this->decide($approval, 'Clear'));
			$this->assertSame(0, $approval->handler->db_access->suggestion['Rejected']);
			$this->assertSame([], $this->imported);
			$this->assertNull(DBAccess::$page_cache_plan);

			$this->decide($approval, 'Accept');

			foreach(['Reject', 'Clear'] as $decision) {
				$this->assertFalse($this->decide($approval, $decision), 'an added tag is taken off by editing the entry');
				$this->assertSame(1, $approval->handler->db_access->suggestion['Approved']);
			}
		}

		public function testThePlanIsTheEntryAndEverySectionAboveIt() {
			$approval = $this->approval();
			DBAccess::$page_cache_plan = [['path'=>'/another/', 'reach'=>'page']];
			$this->decide($approval, 'Accept');
			$paths = array_column(DBAccess::$page_cache_plan, 'path');
			sort($paths);

			$this->assertSame(['/', '/another/', '/people/', '/people/a-text/', '/writings/', '/writings/old/', '/writings/old/a-text/'], $paths);
			$this->assertSame(['page'], array_values(array_unique(array_column(DBAccess::$page_cache_plan, 'reach'))));
		}

		public function testWhatIsNotADecisionOnATagChangesNothing() {
			$approval = $this->approval();

			foreach(['accept', '', ['Accept'], NULL, 'Delete'] as $decision) {
				$this->assertFalse($this->decide($approval, $decision));
			}

			$this->assertFalse($this->decide($approval, 'Accept', 8));
			$this->assertFalse($this->decide($approval, 'Accept', '8 OR 1=1'));

			$approval->handler->db_access->suggestion['SuggestionType'] = 'URL';
			$this->assertFalse($this->decide($approval, 'Accept'), 'a suggested link is not a tag');
			$this->assertSame([], $approval->handler->db_access->log);
		}
	}

?>
