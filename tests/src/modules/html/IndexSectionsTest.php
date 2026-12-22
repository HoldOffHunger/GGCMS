<?php

		/*
			A collection's index page (J-256): the switches from a site's
			abstract globals that add counts to the random sections' headings,
			leave rarer tags out of the cloud, and name a work's author on its
			date.  Each is off by default, and off must print the page exactly
			as it was, so every test draws the same section both ways.
		*/

		// A site's globals written with the J-256 switches, set as given
	class IndexSectionsTestGlobals {
		public $settings;

		public function __construct($settings) {
			$this->settings = $settings;
		}

		public function AssociationSectionCode() { return 'people'; }
		public function IndexSectionCounts() { return $this->settings['counts'] ?? FALSE; }
		public function IndexTagMinimumCount() { return $this->settings['tagminimum'] ?? 0; }
		public function IndexEventDateAuthors() { return $this->settings['authors'] ?? FALSE; }
	}

	class IndexSectionsTest extends GGCMSTestCase {
		public function requireModules() {
			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/index-sections.php']);
		}

			// A site's globals: none of the J-256 switches, as a site written before them; or the ones given

		public function globals($settings) {
			if($settings === NULL) {
				return new class {
					public function AssociationSectionCode() { return 'people'; }
				};
			}

			return new IndexSectionsTestGlobals($settings);
		}

			// The page the module reads: two tags, two dates, and the counts the script would have set

		public function page($settings = NULL, $counts = NULL) {
			$page = new class {
				public $handler;
				public $tags_random = [['Tag'=>'communes'], ['Tag'=>'miss goldman']];
				public $tag_counts = ['communes'=>33, 'miss goldman'=>1];
				public $eventdates_random = [];
				public $index_section_counts;

				public function EntryAssociationURL($args) {
					return '/' . $args['section'] . '/' . $args['code'] . '/view.php';
				}
			};

			$page->handler = new stdClass();
			$page->handler->globals = $this->globals($settings);
			$page->index_section_counts = $counts;
			$page->eventdates_random = [
				[
					'Entryid'=>7, 'Title'=>'Publication', 'EventDateTime'=>'1891-01-01 00:00:00',
					'Entry.Code'=>'anarchy', 'Entry.Title'=>'Anarchy', 'Entry.Subtitle'=>'',
					'author'=>['Title'=>'Errico Malatesta', 'Code'=>'errico-malatesta-1853-1932'],
				],
			];

			return $page;
		}

		public function rendered($callback) {
			ob_start();
			$callback();
			return ob_get_clean();
		}

		public function testSetting() {
			$this->requireModules();

			$old_site = new module_indexsections(['that'=>$this->page()]);
			$this->assertSame(0, $old_site->Setting(['name'=>'IndexTagMinimumCount', 'default'=>0]), 'globals without the switch get the default');

			$new_site = new module_indexsections(['that'=>$this->page(['tagminimum'=>5])]);
			$this->assertSame(5, $new_site->Setting(['name'=>'IndexTagMinimumCount', 'default'=>0]));
		}

		public function testTagsToShow() {
			$this->requireModules();

			$all = new module_indexsections(['that'=>$this->page()]);
			$this->assertSame(['communes', 'miss goldman'], array_column($all->TagsToShow(), 'Tag'), 'off, every tag');

			$two = new module_indexsections(['that'=>$this->page(['tagminimum'=>2])]);
			$this->assertSame(['communes'], array_column($two->TagsToShow(), 'Tag'));

			$many = new module_indexsections(['that'=>$this->page(['tagminimum'=>50])]);
			$this->assertSame([], $many->TagsToShow());
			$this->assertSame('', $this->rendered(fn() => $many->DisplayTags(['header'=>'Tagged'])), 'no tags left, no section');
		}
	}

?>
