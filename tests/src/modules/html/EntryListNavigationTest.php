<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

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
				public $browse_sorts = ['title', 'newest'];
				public $browse_sort = 'title';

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

			// The page's order goes with it to the next page, unless it's the first the site offers (J-257)
		public function testPageURL() {
			$that = new class {
				public $desired_action = 'browse';
				public $perpage = 30;
				public $browse_sorts = ['title', 'newest'];
				public $browse_sort = 'newest';

				public function Param($name) { return FALSE; }
			};

			$navigation = new module_entrylistnavigation(['that'=>$that]);
			$this->assertSame('view.php?action=browse&page=2&perpage=30&sort=newest', $navigation->PageURL(['page'=>2, 'list'=>[]]));

			$that->browse_sort = 'title';
			$this->assertSame('view.php?action=browse&page=2&perpage=30', $navigation->PageURL(['page'=>2, 'list'=>[]]));

			$that->browse_sorts = NULL;
			$that->browse_sort = NULL;
			$this->assertSame('view.php?action=browse&page=2&perpage=30', $navigation->PageURL(['page'=>2, 'list'=>[]]), 'a page that never set an order');
		}
	}

?>
