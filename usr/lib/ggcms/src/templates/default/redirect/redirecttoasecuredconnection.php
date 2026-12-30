<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

			// Display
		
		// -------------------------------------------------------------
		
		ggreq('modules/html/entry-header.php');
		ggreq('modules/html/entry-index-header.php');
		$entryindexheader = new module_entryindexheader([
			'that'=>$this,
			'main_text'=>'Redirecting to a Secured Connection',
		]);
		
		$entryindexheader->Display();

?>