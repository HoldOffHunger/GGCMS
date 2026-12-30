<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			What an entry page offers a reader beyond its sections: a "Back to
			top" link, sections they can fold away, and long lists shortened
			behind a "Show all" button.  Each is a site's switch in its view
			globals (etc/ggcms/clonefrom/scripts/view.php, EntryPage_*), and
			off by default, so a page is unchanged until its site asks.

			The page is cached once for everyone, so nothing per reader is
			printed here: the script tag carries the site's settings, the
			same for every reader, and entry-sections.js remembers a reader's
			folded sections in their own browser.

			reading-page.php calls it.  A template of its own can too:

				ggreq('modules/html/entry-sections.php');
				$sections = new module_entrysections(['that'=>$this]);
				$sections->DisplayBackToTop();
				$sections->DisplayScript();
		*/

	class module_entrysections extends module_spacing {
		public $that;

		public function __construct($args) {
			$this->that = $args['that'];
		}

			/*
				A switch's answer from the view globals, or its default where
				the site's globals have no such method -- an older copy of
				the shared file, or a script other than view.php.
			*/

			// EntryPageSetting()
			// Tests: EntrySectionsTest::testEntryPageSetting()
			// Test file: tests/src/modules/html/EntrySectionsTest.php
		public function EntryPageSetting($args) {
			$name = $args['name'];
			$default = $args['default'];

			$handler = $this->that->handler ?? NULL;
			$script_globals = $handler->abstractglobals->script ?? NULL;

			if(!is_object($script_globals) || !method_exists($script_globals, 'EntryPage_' . $name)) {
				return $default;
			}

			return $script_globals->{'EntryPage_' . $name}();
		}

			// DisplayBackToTop()
			// Tests: EntrySectionsTest::testDisplayBackToTop()
			// Test file: tests/src/modules/html/EntrySectionsTest.php
		public function DisplayBackToTop() {
			if(!$this->EntryPageSetting(['name'=>'BackToTop', 'default'=>FALSE])) {
				return FALSE;
			}

			print('<p class="back-to-top"><a class="to-top" href="#top">Back to top</a></p>');

			return TRUE;
		}

			/*
				The script, once, with the site's settings on the tag.  Not
				at all where neither setting is on.
			*/

			// DisplayScript()
			// Tests: EntrySectionsTest::testDisplayScript()
			// Test file: tests/src/modules/html/EntrySectionsTest.php
		public function DisplayScript() {
			$collapsible = (bool) $this->EntryPageSetting(['name'=>'CollapsibleSections', 'default'=>FALSE]);
			$short_lists = max(0, (int) $this->EntryPageSetting(['name'=>'ShortLists', 'default'=>0]));

			if(!$collapsible && !$short_lists) {
				return FALSE;
			}

			print('<script src="/javascript/entry-sections.js" data-collapsible="' . ggattr($collapsible ? '1' : '0') . '" data-short-lists="' . ggattr((string) $short_lists) . '" defer></script>');

			return TRUE;
		}
	}

?>
