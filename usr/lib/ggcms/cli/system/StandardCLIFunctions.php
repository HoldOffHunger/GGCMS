<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			Once only.  Every caller loads a class, a trait or a library, and
			a second plain require of a trait is a fatal redeclaration.  No
			single script loaded two classes sharing a trait, so it never
			showed until the test suite did: HumanAnalytics and BackupAll both
			pull in CLIAccess, and the suite died silently in
			BackupAllDatabasesTest.
		*/

	function clireq($filename) {
		return require_once(GGCMS_CLI_DIR . $filename);
	}
	
	function cli_isfile($filename) {
		return is_file(GGCMS_CLI_DIR . $filename);
	}
	
?>