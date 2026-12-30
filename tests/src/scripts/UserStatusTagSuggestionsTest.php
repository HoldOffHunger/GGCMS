<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class UserStatusTagSuggestionsTest extends GGCMSTestCase {
		public $decided = [];

		private function page() {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);

			foreach(['DBFunctions', 'SimpleErrors', 'SimpleForms', 'SimpleLookupLists', 'SimpleORM', 'SimpleSocialMedia', 'DBAdminFunctions'] as $trait) {
				if(!trait_exists($trait, FALSE)) {
					ggreq('traits/scripts/' . $trait . '.php');
				}
			}

				// Their own requires are plain ones, and another test may have loaded these traits already
			foreach(['view', 'userstatus'] as $script) {
				if(!class_exists($script, FALSE)) {
					eval('?>' . preg_replace('/^\s*ggreq\(\'(?:traits|scripts)\/.*$/m', '', file_get_contents(GGCMS_DIR . 'scripts/' . $script . '.php')));
				}
			}

			$this->requireEngine(['file'=>'classes/Database/TagSuggestionApproval.php']);

			$approval = new class($this) {
				public $changed = TRUE;
				public $reason = 'why not';
				public function __construct(public $test) {}
				public function Decide($args) { $this->test->decided[] = $args; return $args['decision'] !== 'Nonsense'; }
			};

			$page = new class($approval) extends userstatus {
				public $approval;
				public function __construct($approval) { $this->approval = $approval; }
				public function TagSuggestionApproval() { return $this->approval; }
			};

			return $page;
		}

		public function testDecisionsNeedAPostAndItsToken() {
			foreach([NULL, '', 'wrong', ['right']] as $sent) {
				$page = $this->page();
				$_POST = ['review_token'=>$sent, 'decision'=>[7=>'Accept']];
				$this->assertFalse($page->SaveTagDecisions(['userid'=>1, 'token'=>'right']));
				$this->assertStringContainsString('expired', $page->tag_suggestions_messages[0]);
			}

			$this->assertSame([], $this->decided);
			http_response_code(200);

			$page = $this->page();
			$_POST = ['review_token'=>'right', 'decision'=>[7=>'Accept', 8=>'', 9=>'Reject', 10=>'Nonsense']];
			$this->assertTrue($page->SaveTagDecisions(['userid'=>1, 'token'=>'right']));
			$this->assertSame([7, 9, 10], array_column($this->decided, 'suggestionid'), 'one left waiting is not decided');
			$this->assertSame(['2 decisions saved.', 'Suggestion 10: why not'], $page->tag_suggestions_messages);

			$_POST = ['review_token'=>'right', 'decision'=>'Accept'];
			$this->assertTrue($page->SaveTagDecisions(['userid'=>1, 'token'=>'right']), 'nonsense decides nothing');
		}

		public function testTheOtherListsLeaveTagsAlone() {
			$page = $this->page();

			$this->assertSame([['id'=>1, 'SuggestionType'=>'URL'], ['id'=>3]], $page->WithoutTagSuggestions(['records'=>[['id'=>1, 'SuggestionType'=>'URL'], ['id'=>2, 'SuggestionType'=>'Tag'], ['id'=>3]]]));
			$this->assertSame(['line'=>4], $page->WithoutTagSuggestions(['records'=>['line'=>4]]), 'a failure is passed on');
			$this->assertSame([], $page->WithoutTagSuggestions(['records'=>[]]));
		}

		public function testTheReviewListReadsTheAddress() {
			$page = $this->page();
			$page->tag_suggestions_list = 'added';

			$tags = new class {
				public $asked = [];
				public function Rows($args) { $this->asked[] = $args['sql']; return [['Total'=>1, 'IPAddress'=>'203.0.113.9']]; }
			};

			$this->assertSame('203.0.113.9', $page->SetTagSuggestions(['tags'=>$tags])[0]['IPAddress']);
			$this->assertStringContainsString('Suggestion.IPAddress', $tags->asked[1]);
		}

			// Loaded by userstatus.php after view.php has brought half its traits.  In a process of its own, since other tests load parts of the belt one by one
		#[PHPUnit\Framework\Attributes\RunInSeparateProcess]
		public function testTheImporterCanBeLoadedBesideAnotherScript() {
			$this->page();

			if(!class_exists('importer', FALSE)) {
				ggreq('scripts/importer.php');
			}

			$this->assertTrue(class_exists('importer', FALSE));
			$this->assertTrue(class_exists('importerrow', FALSE));
		}
	}

?>
