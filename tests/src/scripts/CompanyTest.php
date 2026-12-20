<?php

	class CompanyTest extends GGCMSTestCase {
			/*
				J-460: company.php is a page only for a site that switches it on,
				and names the business from CompanyName() in the abstract globals.
				Off, or with no name, the address is a 404, never an empty page.
			*/

		private function company($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/company.php']);
			$company = $this->newWithoutConstructor(['class'=>'company']);
			$company->handler = (object)[
				'abstractglobals'=>(object)['site'=>$args['site']],
				'globals'=>$args['globals'] ?? new class { public function CompanyName() { return 'Autonomous Holdings'; } },
			];
			$company->script_format_lower = 'html';
			$company->object_list = [];
			return $company;
		}

		private function render($company) {
				// The template runs as the page, so its $this is the company script
			$render = function() {
				ob_start();
				include(GGCMS_DIR . 'templates/default/company/display.php');
				return ob_get_clean();
			};
			return Closure::bind($render, $company, $company)();
		}

		private function switchedOn() {
			return new class { public function FooterLinksToCompany() { return TRUE; } };
		}

		public function testOffIsA404() {
			foreach([NULL, new class {}, new class { public function FooterLinksToCompany() { return FALSE; } }] as $site) {
				$company = $this->company(['site'=>$site]);
				$this->assertFalse($company->CompanySwitchedOn());
				$this->assertFalse($company->display(), 'display() FALSE is the 404');
			}
		}

		public function testNoCompanyNameIsA404() {
			foreach([new class {}, new class { public function CompanyName() { return ''; } }] as $globals) {
				$company = $this->company(['site'=>$this->switchedOn(), 'globals'=>$globals]);
				$this->assertSame('', $company->CompanyName());
				$this->assertFalse($company->display());
			}
		}

		public function testOnNamesTheBusinessFromTheAbstractGlobals() {
			$company = $this->company(['site'=>$this->switchedOn()]);
			$this->assertTrue($company->CompanySwitchedOn());
			$this->assertSame('Autonomous Holdings', $company->CompanyName());
			$this->assertSame('Company', $company->GetHTMLFormatData_Title());

			$page = $this->render($company);
			$this->assertStringContainsString('<h1>Company</h1>', $page);
			$this->assertStringContainsString('<p>These sites are run by Autonomous Holdings.</p>', $page);
			$this->assertStringContainsString('San Francisco, California, USA', $page, 'the place the terms already name');
			$this->assertStringContainsString('To reach Autonomous Holdings, use the <a href="/contact.php">contact page</a>.', $page);
			$this->assertStringNotContainsString('careers.php', $page, 'no careers link until that page is on');
		}

		public function testASiteMayGiveItsOwnWordsAndLinkToItsCareersPage() {
			$site = new class {
				public function FooterLinksToCompany() { return TRUE; }
				public function FooterLinksToCareers() { return TRUE; }
				public function CompanyIntro() { return ['heading'=>'About us', 'paragraphs'=>['Run <well>.']]; }
			};
			$page = $this->render($this->company(['site'=>$site, 'globals'=>new class { public function CompanyName() { return 'A & B'; } }]));
			$this->assertStringContainsString('<h1>About us</h1>', $page);
			$this->assertStringContainsString('<p>Run &lt;well&gt;.</p>', $page);
			$this->assertStringContainsString('To reach A &amp; B,', $page);
			$this->assertStringContainsString('<a href="/careers.php">careers page</a>', $page);
		}

		public function testEverySiteInheritsTheOneCompanyName() {
			$file = getenv('GGCMS_CONFIG_REPO') . '/etc/ggcms/clonefrom.php';
			$this->assertFileExists($file);
			$this->assertMatchesRegularExpression("/function CompanyName\\(\\) \\{\\s*return 'Autonomous Holdings';/", file_get_contents($file));
			foreach(glob(getenv('GGCMS_CONFIG_REPO') . '/etc/ggcms/*.php') as $site_file) {
				if(basename($site_file) !== 'clonefrom.php') {
					$this->assertStringNotContainsString('function CompanyName', file_get_contents($site_file), basename($site_file) . ' must not override it');
				}
			}
		}
	}

?>
