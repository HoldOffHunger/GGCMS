<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		module_indexshelves: a section divided into shelves (RevoltLib's
		Anarchism).  The counts it adds up, what it says of works on no
		shelf, and the stacks drawn only from shelves that hold something.
	*/

	require_once(GGCMS_DIR . 'modules/spacing.php');
	require_once(GGCMS_DIR . 'modules/html/index-shelves.php');

	class IndexShelvesTest extends PHPUnit\Framework\TestCase {
		private function Shelves($args) {
			$that = new stdClass;
			$that->entry = ['id'=>4, 'ChildAction'=>''];
			$that->children = ['as they were'];
			$that->children_count = $args['children_count'];

			$shelves = new module_indexshelves(['that'=>$that, 'header'=>'The shelves', 'entrysort'=>NULL]);

			foreach($args['shelves'] as $id => $count) {
				$works = [];

				if($count > 0) {
					$works[] = ['id'=>$id * 100, 'Code'=>'work-' . $id, 'Title'=>'Work ' . $id, 'image'=>[], 'association'=>[], 'quote'=>[], 'textbody'=>[], 'description'=>[]];
				}

				$shelves->shelves[] = ['id'=>$id, 'Code'=>'shelf-' . $id, 'Title'=>'Shelf ' . $id, 'Subtitle'=>'', 'image'=>[], 'description'=>[], 'children'=>$works];
				$shelves->counts[$id] = $count;
			}

			return $shelves;
		}

		private function Printed($args) {
			ob_start();
			$args['shelves']->{$args['method']}();

			return ob_get_clean();
		}

		public function testCounts() {
			$shelves = $this->Shelves(['children_count'=>12, 'shelves'=>[1=>365, 2=>0]]);

			$this->assertSame(365, $shelves->WorkCount());
			$this->assertSame(10, $shelves->UnshelvedCount());
		}

		public function testCardsSayHowManyWorks() {
			$printed = $this->Printed(['shelves'=>$this->Shelves(['children_count'=>2, 'shelves'=>[1=>1365, 2=>1]]), 'method'=>'Display']);

			$this->assertStringContainsString('1,365 works', $printed);
			$this->assertStringContainsString('>1 work<', $printed);
			$this->assertStringNotContainsString('not yet on a shelf', $printed);
		}

		public function testUnshelvedWorksKeepALink() {
			$printed = $this->Printed(['shelves'=>$this->Shelves(['children_count'=>5, 'shelves'=>[1=>3]]), 'method'=>'Display']);

			$this->assertStringContainsString('Browse 4 more, not yet on a shelf', $printed);
		}

		public function testNoShelvesPrintsNothing() {
			$this->assertSame('', $this->Printed(['shelves'=>$this->Shelves(['children_count'=>5, 'shelves'=>[]]), 'method'=>'Display']));
		}

		public function testStacksSkipEmptyShelvesAndLeaveTheChildrenAlone() {
			$counts = array_fill_keys(range(1, 28), 0);
			$counts[29] = 365;
			$shelves = $this->Shelves(['children_count'=>29, 'shelves'=>$counts]);
			$shelves->that->cleanser_object = NULL;
			$printed = $this->Printed(['shelves'=>$shelves, 'method'=>'DisplayStacks']);

			$this->assertStringContainsString('shelf-29/work-29/view.php', $printed);
			$this->assertSame(['as they were'], $shelves->that->children);
		}
	}

?>
