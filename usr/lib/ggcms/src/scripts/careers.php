<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('traits/scripts/DBFunctions.php');
	ggreq('traits/scripts/SimpleORM.php');

	class careers extends basicscript {
		use DBFunctions;
		use SimpleORM;

			/*
				J-459: a careers page a site switches on in its abstract globals
				with FooterLinksToCareers().  It says plainly that nothing is open,
				so it never suggests a position exists.  Off, the address is a 404
				rather than an empty page.
			*/

		public function IsSecure() {
			return FALSE;
		}

		public function RequiresLogin() {
			return FALSE;
		}

		public function CareersSwitchedOn() {
			$site = $this->handler->abstractglobals->site ?? NULL;
			return is_callable([$site, 'FooterLinksToCareers']) && $site->FooterLinksToCareers();
		}

		public function display() {
			if($this->object_list || $this->script_format_lower !== 'html' || !$this->CareersSwitchedOn()) {
				return FALSE;	# 404
			}

			$this->SetORM();
			$this->SetMasterRecord();

			return TRUE;
		}

		public function GetHTMLFormatData_Title() {
			return 'Careers';
		}
	}

?>
