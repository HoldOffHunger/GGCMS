<?php

	class EntryListNavigationTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-list-navigation.php']);
		}

		private function pager() {
			$that = new class {
				public $total_pages = 5;
				public $page = 2;
				public $perpage = 20;
				public $desired_action = 'browseByTag';
				public $tag = 'anarchism';

				public function Param($name) { return FALSE; }
			};

			$navigation = new module_entrylistnavigation(['that'=>$that]);

			ob_start();
			$navigation->Display(['list_author'=>1]);
			return ob_get_clean();
		}

		// The pager's links were escaped twice from 4 Dec 2026 (48556309), printing &amp;amp;page=2, so every
		// Previous, Next and page number led back to page 1 (found by J-626's try-to-break pass, 20 Dec 2026)
		public function testPageLinksAreEscapedOnce() {
			$html = $this->pager();

			$this->assertStringNotContainsString('&amp;amp;', $html);
			$this->assertStringContainsString('href="view.php?action=browseByTag&amp;tag=anarchism&amp;page=3&amp;perpage=20&amp;list_author=1"', $html);
		}
	}

?>
