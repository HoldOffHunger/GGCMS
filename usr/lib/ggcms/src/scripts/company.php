<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('traits/scripts/DBFunctions.php');
	ggreq('traits/scripts/SimpleORM.php');

	class company extends basicscript {
		use DBFunctions;
		use SimpleORM;

			/*
				J-460: a page about the business that runs the sites, which a site
				switches on in its abstract globals with FooterLinksToCompany().
				The name is CompanyName() in the abstract globals, one for every
				site (Ben, 20 Dec 2026).  Off, the address is a 404 rather than an
				empty page.
			*/

		public function IsSecure() {
			return FALSE;
		}

		public function RequiresLogin() {
			return FALSE;
		}

		public function CompanySwitchedOn() {
			$site = $this->handler->abstractglobals->site ?? NULL;
			return is_callable([$site, 'FooterLinksToCompany']) && $site->FooterLinksToCompany();
		}

		public function CompanyName() {
			$globals = $this->handler->globals ?? NULL;
			return is_callable([$globals, 'CompanyName']) ? (string)$globals->CompanyName() : '';
		}

		public function GoverningLawPlace() {
			$globals = $this->handler->globals ?? NULL;
			return is_callable([$globals, 'GoverningLawPlace']) ? (string)$globals->GoverningLawPlace() : '';
		}

		public function display() {
			if($this->object_list || $this->script_format_lower !== 'html' || !$this->CompanySwitchedOn() || $this->CompanyName() === '') {
				return FALSE;	# 404
			}

			$this->SetORM();
			$this->SetMasterRecord();

			return TRUE;
		}

		public function GetHTMLFormatData_Title() {
			return 'Company';
		}
	}

?>
