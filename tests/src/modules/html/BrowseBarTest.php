<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			The bar over a browse page (J-257): the order menu shows only
			where the site offers more than one order, and the form still
			shows for the order alone on a list too short for page sizes.
		*/

	class BrowseBarTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/browse-bar.php']);
		}

		private function page($args) {
			$page = new class {
				public $entry_count = 480;
				public $total_pages = 16;
				public $perpage = 30;
				public $child_record_start_index = 1;
				public $child_record_end_index = 30;
				public $custom_per_page_selected = FALSE;
				public $browse_sorts = ['title'];
				public $browse_sort = 'title';
			};

			foreach($args as $key => $value) {
				$page->$key = $value;
			}

			return $page;
		}

		private function bar($args) {
			$bar = new module_browsebar(['that'=>$this->page($args)]);

			ob_start();
			$bar->DisplayPerPage();
			return ob_get_clean();
		}

		public function testDisplayPerPage() {
				// today's: sizes, no order menu
			$html = $this->bar([]);
			$this->assertStringContainsString('<select id="perpage" name="perpage">', $html);
			$this->assertStringNotContainsString('name="sort"', $html);

				// a site offering orders
			$html = $this->bar(['browse_sorts'=>['title', 'newest', 'likes'], 'browse_sort'=>'likes']);
			$this->assertStringContainsString('<option value="likes" selected>Most liked</option>', $html);
			$this->assertStringContainsString('<option value="newest">Newest</option>', $html);
			$this->assertStringContainsString('name="perpage"', $html);

				// too few for sizes, but more than one to order: the order alone, keeping the size
			$html = $this->bar(['entry_count'=>5, 'total_pages'=>1, 'browse_sorts'=>['title', 'oldest']]);
			$this->assertStringContainsString('<option value="oldest">Blast from the past</option>', $html);
			$this->assertStringContainsString('<input type="hidden" name="perpage" value="30">', $html);
			$this->assertStringNotContainsString('<select id="perpage"', $html);

				// too few for either: nothing, as before
			$this->assertSame('', $this->bar(['entry_count'=>5, 'total_pages'=>1]));
			$this->assertSame('', $this->bar(['entry_count'=>1, 'total_pages'=>1, 'browse_sorts'=>['title', 'oldest']]));
		}

		public function testSortLabels() {
			$bar = new module_browsebar(['that'=>$this->page([])]);

			$this->assertSame(['title', 'newest', 'oldest', 'likes', 'comments'], array_keys($bar->SortLabels()));
		}
	}

?>
