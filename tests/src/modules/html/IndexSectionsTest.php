<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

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

		public function testCountNote() {
			$this->requireModules();

			$counted = new module_indexsections(['that'=>$this->page(['counts'=>TRUE], ['textbodies'=>8118, 'likes'=>1, 'images'=>0])]);
			$this->assertSame('8,118 texts', $counted->CountNote(['key'=>'textbodies']));
			$this->assertSame('1 upvote', $counted->CountNote(['key'=>'likes']));
			$this->assertSame('0 pictures', $counted->CountNote(['key'=>'images']));
			$this->assertSame('', $counted->CountNote(['key'=>'quotes']), 'not counted');
			$this->assertSame('', $counted->CountNote(['key'=>'']), 'a section with no count');

			$uncounted = new module_indexsections(['that'=>$this->page()]);
			$this->assertSame('', $uncounted->CountNote(['key'=>'textbodies']));
		}

		public function testCountNoteHeadsTheSectionOnlyWhenCounted() {
			$this->requireModules();

			$before = new module_indexsections(['that'=>$this->page()]);
			$this->assertSame(
				'<section class="block index-section tags"><h2 class="block-title">Tagged</h2>',
				$this->rendered(fn() => $before->Open(['class'=>'tags', 'header'=>'Tagged', 'count'=>'tags'])),
				'off, the heading is as it was'
			);

			$after = new module_indexsections(['that'=>$this->page(['counts'=>TRUE], ['tags'=>19192])]);
			$this->assertSame(
				'<section class="block index-section tags"><div class="block-head"><h2 class="block-title">Tagged</h2><p class="block-note">19,192 tags</p></div>',
				$this->rendered(fn() => $after->Open(['class'=>'tags', 'header'=>'Tagged', 'count'=>'tags']))
			);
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

		public function testDisplayEventText() {
			$this->requireModules();

			$page = $this->page();
			$eventdate = $page->eventdates_random[0];

			$before = new module_indexsections(['that'=>$page]);
			$this->assertSame(
				'<a class="timeline-text" href="anarchy/view.php">Publication of Anarchy.</a>',
				$this->rendered(fn() => $before->DisplayEventText(['eventdate'=>$eventdate, 'url'=>'anarchy/view.php'])),
				'off, the date reads as it did'
			);

			$after = new module_indexsections(['that'=>$this->page(['authors'=>TRUE])]);
			$this->assertSame(
				'<span class="timeline-text"><a href="anarchy/view.php">Publication of Anarchy</a>, by <a href="/people/errico-malatesta-1853-1932/view.php">Errico Malatesta</a>.</span>',
				$this->rendered(fn() => $after->DisplayEventText(['eventdate'=>$eventdate, 'url'=>'anarchy/view.php']))
			);

			$zero = ['author'=>['Title'=>'Zero', 'Code'=>'0']] + $eventdate;
			$this->assertStringContainsString(', by <a href="/people/0/view.php">Zero</a>.', $this->rendered(fn() => $after->DisplayEventText(['eventdate'=>$zero, 'url'=>'anarchy/view.php'])));

			unset($eventdate['author']);
			$this->assertSame(
				'<a class="timeline-text" href="anarchy/view.php">Publication of Anarchy.</a>',
				$this->rendered(fn() => $after->DisplayEventText(['eventdate'=>$eventdate, 'url'=>'anarchy/view.php'])),
				'no author found, no byline'
			);

			$people = new module_indexsections(['that'=>$this->page(['authors'=>TRUE]), 'eventstyle'=>'people']);
			$this->assertStringNotContainsString(', by ', $this->rendered(fn() => $people->DisplayEventText(['eventdate'=>$page->eventdates_random[0], 'url'=>'x/view.php'])), 'a person\'s own dates name no author');
		}
	}

?>
