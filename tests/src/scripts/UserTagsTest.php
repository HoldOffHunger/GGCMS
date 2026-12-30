<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class UserTagsTest extends GGCMSTestCase {
		public $asked = [];

		public function page() {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'classes/Database/TagSuggestions.php']);
			$this->requireEngine(['file'=>'scripts/user-tags.php']);

			$page = $this->newWithoutConstructor(['class'=>'usertags']);
			$page->entry = ['id'=>20, 'Title'=>'A Text'];

			return $page;
		}

		private function take($page, $post) {
			$_POST = $post;

			return $page->TakeSuggestion(['userid'=>5, 'token'=>'right', 'tags'=>new class($this) {
				public function __construct(public $test) {}
				public function Suggest($args) { $this->test->asked[] = $args; return ['status'=>'suggested', 'tag'=>$args['tag']]; }
			}]);
		}

		public function testASuggestionNeedsItsToken() {
			foreach([[], ['tags_token'=>''], ['tags_token'=>'wrong'], ['tags_token'=>['right']]] as $post) {
				$page = $this->page();
				$this->assertSame('expired', $this->take($page, $post + ['tag'=>'anarchism'])['status']);
				$this->assertSame('anarchism', $page->tag_attempt, 'what they typed is kept');
			}

			$this->assertSame([], $this->asked);
			http_response_code(200);
		}

		public function testWhichButtonWasPressed() {
			foreach([
				[['tag'=>'typed'], 'typed', FALSE],
				[['tag'=>'typed', 'new_tag'=>'meant'], 'meant', TRUE],
				[['picked_tag'=>'picked'], 'picked', FALSE],
				[['picked_tag'=>'picked', 'new_tag'=>'meant'], 'picked', FALSE],
				[['tag'=>['typed']], '', FALSE],
				[['new_tag'=>['meant']], '', FALSE],
				[[], '', FALSE],
			] as [$post, $tag, $new]) {
				$this->take($this->page(), $post + ['tags_token'=>'right']);
				$this->assertSame(['userid'=>5, 'entryid'=>20, 'tag'=>$tag, 'new'=>$new], end($this->asked));
			}
		}

		public function testAnEntryNobodyCanReadTakesNoTags() {
			$page = $this->page();

			foreach([[[], TRUE], [[['Publish'=>1], ['Publish'=>1]], TRUE], [[['Publish'=>0], ['Publish'=>1]], FALSE], [[['Publish'=>1], ['Publish'=>0]], FALSE]] as [$records, $open]) {
				$page->record_list = $records;
				$this->assertSame($open, $page->EntryIsOpen());
			}
		}

		public function testEveryAnswerHasItsWords() {
			$page = $this->page();
			$page->per_day = 10;

			foreach(['suggested', 'new', 'on_entry', 'already_suggested', 'limit', 'failed', 'expired'] as $status) {
				$page->result = ['status'=>$status, 'tag'=>'x'];
				$this->assertNotSame('', $page->ResultMessage(), $status);
			}

			foreach(['empty', 'too_long', 'several', 'characters', 'link'] as $problem) {
				$page->result = ['status'=>'refused', 'problem'=>$problem, 'tag'=>'x'];
				$this->assertNotSame('', $page->ResultMessage(), $problem);
			}

			$page->result = [];
			$this->assertSame('', $page->ResultMessage());
		}
	}

?>
