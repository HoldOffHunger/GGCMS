<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
	use PHPUnit\Framework\TestCase;

	require('/var/www/ggcms_install_directories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	
	require('/usr/lib/ggcms/tests/traits/Files/TestFile.php');
	testreq('traits/MySQL/DBAccess/GetRecordDescription.php');
	
	class GetRecordDescriptionTest extends TestCase {
		use GetRecordDescriptionTrait;
	}
?>