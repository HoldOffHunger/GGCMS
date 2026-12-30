<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class basicscript extends baseformat {
		public $navigation;
		
			// Page Configuration
			// ------------------------------------------------
		
		public function setPageConfiguration() {
			$this->navigation = FALSE;
			
			return TRUE;
		}
		
			// HTML Spacing
			// -----------------------------------------------
		
		public function DisplaySingleTab() {
			print("\t");
		}
		
		public function DisplaySingleReturn() {
			print("\n");
		}
		
		public function DisplayDoubleReturns() {
			print("\n");
			print("\n");
		}
	}

?>