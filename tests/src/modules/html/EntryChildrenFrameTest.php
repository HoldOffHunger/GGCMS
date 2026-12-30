<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			A book with more chapters than maxChildren() lists them in a frame,
			which loads the headless browse view.  From 4 to 17 Dec 2026 the
			frame's src held &amp;amp;, the server read "amp;action", never saw
			action=browse, and drew the whole entry page inside the frame, with
			its own frame, all the way down (J-627, after f17344c0).  The lint
			(J-626) catches that cause; this catches the effect, whatever the
			cause next time: the frame's URL, read as a browser reads it, must
			carry its parameters by their real names.
		*/

	class EntryChildrenFrameTest extends GGCMSTestCase {
			// Not in setUp: the browse view loads these itself, with require, which can't load a class twice

		public function requireModules() {
			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-children.php']);
			$this->requireEngine(['file'=>'modules/html/entry-associated.php']);
		}

			// A page with more of everything than its limits, so both modules draw a frame

		public function page() {
			return new class {
				public $children = [['id'=>1]];
				public $children_count = 120;
				public $counts = ['children'=>120, 'textbody'=>1, 'associated'=>80];
				public $child_record_stats = ['LastModificationDate'=>'2026-12-17 20:02:24', 'ChildRecordCount'=>120, 'ChildWordCount'=>0];
				public $associated_record_stats = ['LastModificationDate'=>'2026-12-17 20:02:24', 'AssociatedRecordCount'=>80, 'AssociatedWordCount'=>0];
				public $record_list = [['Code'=>'books'], ['Code'=>'mutual-aid']];
				public $entry = ['associated'=>[['id'=>2]]];

				public function maxChildren() { return 100; }
				public function maxAssociated() { return 50; }
			};
		}

		public function rendered($callback) {
			ob_start();
			$callback();
			return ob_get_clean();
		}

			// The frame's URL as a browser follows it: the attribute decoded once, then the query string split

		public function frameQuery($html) {
			$this->assertSame(1, preg_match_all('/<iframe\b[^>]*\bsrc="([^"]*)"/', $html, $found), 'one frame');

			$url = html_entity_decode($found[1][0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
			parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

			foreach(array_keys($query) as $name) {
				$this->assertStringStartsNotWith('amp;', $name, 'a parameter escaped twice: ' . $url);
			}

			return ['path'=>parse_url($url, PHP_URL_PATH), 'query'=>$query];
		}

		public function testTheChapterFrameLoadsTheChapterList() {
			$this->requireModules();
			$module = new module_entrychildren(['that'=>$this->page(), 'header'=>'Chapters', 'entrysort'=>NULL]);

			$html = $this->rendered(fn() => $module->Display_Entries(['entries'=>[['id'=>1]], 'count'=>120, 'stats'=>TRUE, 'alts'=>TRUE,
				'datefield'=>NULL, 'url_prefix'=>NULL, 'url_action'=>NULL]));
			$frame = $this->frameQuery($html);

			$this->assertSame('/books/mutual-aid/view.php', $frame['path']);
			$this->assertSame(['headless'=>'1', 'action'=>'browse'], $frame['query']);
		}

		public function testTheAssociatedFrameLoadsTheAssociatedList() {
			$this->requireModules();
			$module = new module_entryassociated(['that'=>$this->page(), 'header'=>'Works', 'entrysort'=>NULL, 'entrylist'=>NULL, 'iframe'=>'always']);

			$html = $this->rendered(fn() => $module->Display(['header'=>'Works', 'parents'=>'1', 'item_title'=>'Tom & Jerry', 'hide_stats'=>TRUE]));
			$frame = $this->frameQuery($html);

			$this->assertSame('/books/mutual-aid/view.php', $frame['path']);
			$this->assertSame(['action'=>'browseAssociated', 'parents'=>'1', 'item_title'=>'Tom & Jerry'], $frame['query']);
		}

			// The frame's page: the headless browse view lists the chapters and holds no frame of its own.
			// Its own process, so the modules it loads with require are loaded for the first time.

		#[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
		public function testTheHeadlessBrowseViewDrawsNoFrame() {
			$page = new class {
				public $entry = ['id'=>1, 'Title'=>'Mutual Aid', 'Code'=>'mutual-aid', 'ChildAdjective'=>'', 'ChildNounPlural'=>'Chapters', 'associated'=>[], 'eventdate'=>[]];
				public $children = [];
				public $children_count = 120;
				public $counts = ['children'=>120, 'textbody'=>1, 'associated'=>0];
				public $record_list = [['id'=>5, 'Code'=>'books', 'eventdate'=>[]], ['id'=>1, 'Code'=>'mutual-aid', 'eventdate'=>[]]];
				public $master_record = ['image'=>[]];
				public $object_list = [];
				public $parent = NULL;
				public $tag_counts = [];
				public $header_title_text = 'Mutual Aid';
				public $desired_action = 'browse';
				public $page = 1;
				public $perpage = 100;
				public $total_pages = 2;
				public $tag = '';
				public $entry_count = 120;
				public $child_record_start_index = 0;
				public $child_record_end_index = 99;
				public $custom_per_page_selected = FALSE;
				public $handler;
				public $language_object;

				public function __construct() {
					$this->handler = (object)['globals'=>NULL];
				}

				public $domain_object;
				public $authentication_object;

				public function Param($name) { return $name === 'headless' ? '1' : NULL; }
				public function maxChildren() { return 100; }

				public function render() {
					ob_start();
					try {
						include(GGCMS_DIR . 'templates/default/view/browse.php');
					} finally {
						$html = ob_get_clean();
					}
					return $html;
				}
			};

			$html = $page->render();

				// Rendered headless (the script that sends a visitor outside the frame back to the page), and no frame inside

			$this->assertStringContainsString("document.location = 'view.php#children'", $html);
			$this->assertStringContainsString('browse-bar', $html);
			$this->assertStringNotContainsString('<iframe', $html);
		}
	}

?>
