<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	use PHPUnit\Framework\Attributes\PreserveGlobalState;
	use PHPUnit\Framework\Attributes\RunInSeparateProcess;

	class CareersTest extends GGCMSTestCase {
			/*
				J-459: careers.php is a page only for a site that switches it on;
				anywhere else its address is a 404, never an empty page.  The page
				says plainly that nothing is open.
			*/

		private function careers($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/careers.php']);
			$careers = $this->newWithoutConstructor(['class'=>'careers']);
			$careers->handler = (object)['abstractglobals'=>(object)['site'=>$args['site']]];
			$careers->script_format_lower = 'html';
			$careers->object_list = [];
			return $careers;
		}

		private function render($careers) {
				// The template runs as the page, so its $this is the careers script
			$render = function() {
				ob_start();
				include(GGCMS_DIR . 'templates/default/careers/display.php');
				return ob_get_clean();
			};
			return Closure::bind($render, $careers, $careers)();
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testOffIsA404() {
			foreach([NULL, new class {}, new class { public function FooterLinksToCareers() { return FALSE; } }] as $site) {
				$careers = $this->careers(['site'=>$site]);
				$this->assertFalse($careers->CareersSwitchedOn());
				$this->assertFalse($careers->display(), 'display() FALSE is the 404');
			}
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testOnShowsTheHonestDefault() {
			$careers = $this->careers(['site'=>new class { public function FooterLinksToCareers() { return TRUE; } }]);
			$this->assertTrue($careers->CareersSwitchedOn());
			$this->assertSame('Careers', $careers->GetHTMLFormatData_Title());

			$page = $this->render($careers);
			$this->assertStringContainsString('<h1>Careers</h1>', $page);
			$this->assertStringContainsString('There are no open positions right now.', $page);
			$this->assertStringContainsString('<a href="/contact.php">contact page</a>', $page);
			$this->assertStringNotContainsString('company.php', $page, 'no company link until that page is on');
			$this->assertDoesNotMatchRegularExpression('/hiring|apply now|join our team/i', $page);
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testASiteMayGiveItsOwnWordsAndLinkToItsCompanyPage() {
			$site = new class {
				public function FooterLinksToCareers() { return TRUE; }
				public function FooterLinksToCompany() { return TRUE; }
				public function CareersIntro() { return ['heading'=>'Work with us', 'paragraphs'=>['Nothing open <yet>.']]; }
			};
			$page = $this->render($this->careers(['site'=>$site]));
			$this->assertStringContainsString('<h1>Work with us</h1>', $page);
			$this->assertStringContainsString('<p>Nothing open &lt;yet&gt;.</p>', $page);
			$this->assertStringContainsString('<a href="/company.php">company page</a>', $page);
		}
	}

?>
