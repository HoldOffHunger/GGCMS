<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class OnlineCoursesNavigationTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/navigation.php']);
		}

		private function links($args) {
			$navigation = new module_navigation([
				'globals'=>new class {
					public $mainmenu;

					public function __construct() {
						$this->mainmenu = array_fill_keys(
							['home', 'about', 'updates', 'search', 'contact', 'languages', 'privacypolicy'],
							['enabled'=>FALSE]
						);
					}

					public function MainMenu_Enabled_News() { return FALSE; }
					public function MainMenu_Enabled_Feeds() { return FALSE; }
					public function SiteLinks_ExtraURL() { return ''; }
				},
				'languageobject'=>NULL,
				'domainobject'=>new class($args) {
					public $handler;

					public function __construct($args) {
						$this->handler = (object)['abstractglobals'=>(object)['site'=>$args['site']]];
					}

					public function GetPrimaryDomain($args) { return 'https://example.test'; }
				},
			]);

			return $navigation->DisplayBottomNavigation_Links(['thispage'=>'Home']);
		}

		public function testOnlineCoursesLinkDefaultsToHidden() {
			$site = new class {
				public function FooterLinksToOnlineCourses() { return FALSE; }
			};
			$this->assertSame('', $this->links(['site'=>$site]));
			$this->assertSame('', $this->links(['site'=>NULL]));
		}

		public function testOnlineCoursesLinkAppearsForAnOptedInSite() {
			$site = new class {
				public function FooterLinksToOnlineCourses() { return TRUE; }
			};
			$this->assertSame('<a href="/online-courses.php">Online courses</a>', $this->links(['site'=>$site]));
		}
	}

?>
