<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	trait Apache {
		public function defaultWebServerUser() {
			return 'www-data';
		}
		
		public function defaultWebServerUserMode() {
			return '0744';
		}
	}
 
?>