<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	trait SimpleAPI {
		public $search_engine;
		
		public function SetAPI() {
			ggreq('classes/API/SearchEngine.php');
			
			$this->search_engine = new SearchEngine();
			
			return TRUE;
		}
	}
?>