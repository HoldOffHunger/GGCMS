<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	use PHPUnit\Framework\Attributes\PreserveGlobalState;
	use PHPUnit\Framework\Attributes\RunInSeparateProcess;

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
				'globals'=>$args['globals'] ?? new class {
					public function CompanyName() { return 'Autonomous Holdings'; }
					public function GoverningLawPlace() { return 'Pawtucket, RI'; }
				},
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

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testOffIsA404() {
			foreach([NULL, new class {}, new class { public function FooterLinksToCompany() { return FALSE; } }] as $site) {
				$company = $this->company(['site'=>$site]);
				$this->assertFalse($company->CompanySwitchedOn());
				$this->assertFalse($company->display(), 'display() FALSE is the 404');
			}
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testNoCompanyNameIsA404() {
			foreach([new class {}, new class { public function CompanyName() { return ''; } }] as $globals) {
				$company = $this->company(['site'=>$this->switchedOn(), 'globals'=>$globals]);
				$this->assertSame('', $company->CompanyName());
				$this->assertFalse($company->display());
			}
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testOnNamesTheBusinessFromTheAbstractGlobals() {
			$company = $this->company(['site'=>$this->switchedOn()]);
			$this->assertTrue($company->CompanySwitchedOn());
			$this->assertSame('Autonomous Holdings', $company->CompanyName());
			$this->assertSame('Company', $company->GetHTMLFormatData_Title());

			$page = $this->render($company);
			$this->assertStringContainsString('<h1>Company</h1>', $page);
			$this->assertStringContainsString('<p>These sites are run by Autonomous Holdings.</p>', $page);
			$this->assertStringContainsString('<p>These sites are run by Autonomous Holdings.</p><p>The sites are academic and educational: they offer language courses, a library of books, and software.</p><p>The terms of service', $page, 'Ben, 20 Dec 2026: what the sites are, between who runs them and the terms');
			$this->assertStringContainsString('<p>The terms of service are governed by the law of Pawtucket, RI.</p>', $page, 'the place the terms name, from the abstract globals');
			$this->assertStringNotContainsString('one-person', $page, 'Ben, 20 Dec 2026: the terms and privacy pages don\'t say it, so neither does this');
			$this->assertStringNotContainsString('San Francisco', $page);
			$this->assertStringContainsString('To reach Autonomous Holdings, use the <a href="/contact.php">contact page</a>.', $page);
			$this->assertStringNotContainsString('careers.php', $page, 'no careers link until that page is on');
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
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

		public function testEverySiteInheritsTheOneCompanyNameAndGoverningLawPlace() {
			$file = getenv('GGCMS_CONFIG_REPO') . '/etc/ggcms/clonefrom.php';
			$this->assertFileExists($file);
			$defaults = file_get_contents($file);
			$this->assertMatchesRegularExpression("/function CompanyName\\(\\) \\{\\s*return 'Autonomous Holdings';/", $defaults);
			$this->assertMatchesRegularExpression("/function GoverningLawPlace\\(\\) \\{\\s*return 'Pawtucket, RI';/", $defaults);
			foreach(glob(getenv('GGCMS_CONFIG_REPO') . '/etc/ggcms/*.php') as $site_file) {
				if(basename($site_file) !== 'clonefrom.php') {
					foreach(['CompanyName', 'GoverningLawPlace'] as $field) {
						$this->assertStringNotContainsString('function ' . $field, file_get_contents($site_file), basename($site_file) . ' must not override ' . $field . '()');
					}
				}
			}
		}
	}

?>
