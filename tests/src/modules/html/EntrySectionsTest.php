<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			An entry page's "Back to top", folding sections and shortened
			lists (J-259): each a site's switch in its view globals, off
			unless the site asks, and nothing per reader in the page.
		*/

	class EntrySectionsTest_ViewGlobals {
		public $settings;

		public function EntryPage_BackToTop() {
			return $this->settings['BackToTop'];
		}

		public function EntryPage_CollapsibleSections() {
			return $this->settings['CollapsibleSections'];
		}

		public function EntryPage_ShortLists() {
			return $this->settings['ShortLists'];
		}
	}

	class EntrySectionsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-sections.php']);
		}

		public function subject($args) {
			$script_globals = NULL;

			if($args['settings'] !== NULL) {
				$script_globals = new EntrySectionsTest_ViewGlobals();
				$script_globals->settings = $args['settings'] + [
					'BackToTop'=>FALSE,
					'CollapsibleSections'=>FALSE,
					'ShortLists'=>0,
				];
			}

			return new module_entrysections([
				'that'=>(object) [
					'handler'=>(object) ['abstractglobals'=>(object) ['script'=>$script_globals]],
				],
			]);
		}

		public function printed($args) {
			ob_start();
			$args['module']->{$args['method']}();

			return ob_get_clean();
		}

		public function testEntryPageSetting() {
			$sections = $this->subject(['settings'=>['ShortLists'=>3]]);
			$this->assertSame(3, $sections->EntryPageSetting(['name'=>'ShortLists', 'default'=>0]));

				// A switch the site's globals do not have, and no globals at all.

			$this->assertSame('default', $sections->EntryPageSetting(['name'=>'NoSuchSwitch', 'default'=>'default']));
			$this->assertSame(0, $this->subject(['settings'=>NULL])->EntryPageSetting(['name'=>'ShortLists', 'default'=>0]));
		}

		public function testDisplayBackToTop() {
			$this->assertSame('', $this->printed(['module'=>$this->subject(['settings'=>[]]), 'method'=>'DisplayBackToTop']));
			$this->assertSame('', $this->printed(['module'=>$this->subject(['settings'=>NULL]), 'method'=>'DisplayBackToTop']));
			$this->assertSame('<p class="back-to-top"><a class="to-top" href="#top">Back to top</a></p>', $this->printed(['module'=>$this->subject(['settings'=>['BackToTop'=>TRUE]]), 'method'=>'DisplayBackToTop']));
		}

		public function testDisplayScript() {
			$this->assertSame('', $this->printed(['module'=>$this->subject(['settings'=>[]]), 'method'=>'DisplayScript']));
			$this->assertSame('', $this->printed(['module'=>$this->subject(['settings'=>NULL]), 'method'=>'DisplayScript']));

			$this->assertSame(
				'<script src="/javascript/entry-sections.js" data-collapsible="1" data-short-lists="0" defer></script>',
				$this->printed(['module'=>$this->subject(['settings'=>['CollapsibleSections'=>TRUE]]), 'method'=>'DisplayScript'])
			);

			$this->assertSame(
				'<script src="/javascript/entry-sections.js" data-collapsible="0" data-short-lists="3" defer></script>',
				$this->printed(['module'=>$this->subject(['settings'=>['ShortLists'=>'3']]), 'method'=>'DisplayScript'])
			);

				// A negative count is no count.

			$this->assertSame('', $this->printed(['module'=>$this->subject(['settings'=>['ShortLists'=>-2]]), 'method'=>'DisplayScript']));
		}
	}

?>
