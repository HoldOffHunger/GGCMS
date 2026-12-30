#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// From a checkout, with GGCMS_CONFIG_REPO and GGCMS_WORK_DIR set, against whatever MySQL that PHP is set up for
	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Entries/AcademicReferenceImporter.php');

	$academic_reference_importer = new AcademicReferenceImporter([
		'argv'=>$argv,
	]);

	$academic_reference_importer->importAcademicReferences();

?>
