<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('scripts/view.php');

		/*
			What other writers said of an entry, all of it (J-952).  The
			entry's own page shows the first eight historical citations and
			links here where there are more; this page lists every one.

			It runs at any entry's address, as every script does --
			/anarchism/the-greats/god-and-the-state/citations.php -- so it is
			made once and no site needs anything for it.  An entry with no
			citation to show is a 404.  One with eight or fewer is answered
			but linked from nowhere, and kept out of the index: its own page
			already says all of it.
		*/

	class citations extends view {
		use DBFunctions;
		use SimpleErrors;
		use SimpleForms;
		use SimpleLookupLists;
		use SimpleORM;
		use SimpleSocialMedia;

		public $historical_citations;
		public $header_title_text;

			// Security Data

		public function IsSecure() {
			return FALSE;
		}

		public function RequiresLogin() {
			return FALSE;
		}

			// Display()
			// ---------------------------------------------

		public function Display() {
			$this->SetORMBasics();
			$this->SetRecordTree();

			if(!$this->ValidateOrm()) {
				return FALSE;	# 404
			}

			$this->FormatEntryInformation();

			if(!$this->canUserAccess()) {
				return FALSE;
			}

			if(!count($this->HistoricalCitations()->Citations())) {
				return FALSE;	# 404: nothing has been said of it yet
			}

			$this->FormatErrors();

			return TRUE;
		}

			// The module that reads the entry's citations, made once: the template and the robots line both ask it.

		public function HistoricalCitations() {
			if(!$this->historical_citations) {
					// once each: the template asks for modules of its own after this, and ggreq() is a plain require
				require_once(GGCMS_DIR . 'modules/spacing.php');
				require_once(GGCMS_DIR . 'modules/html/entry-historical-citations.php');

				$this->historical_citations = new module_entryhistoricalcitations(['that'=>$this]);
			}

			return $this->historical_citations;
		}

			// "What others said of God and the State", for the page's title and its heading

		public function CitationsTitle() {
			return 'What others said of ' . $this->entry['Title'];
		}

		public function GetHTMLFormatData_Title() {
			parent::GetHTMLFormatData_Title();

			if($this->entry && $this->entry['id']) {
				return $this->header_title_text = $this->CitationsTitle();
			}

			return $this->header_title_text;
		}

			/*
				Indexed only where the page says more than the entry's own
				does.  The links on it are followed either way.
			*/

		public function GetHTMLFormatData_Robots() {
			if($this->entry && $this->entry['id'] && $this->HistoricalCitations()->HasMoreThanShown()) {
				return parent::GetHTMLFormatData_Robots();
			}

			return 'noindex, follow';
		}
	}

?>