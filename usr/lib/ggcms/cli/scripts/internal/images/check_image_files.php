#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// A checkout names its configuration repository; an installed copy has the two files.
	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Images/ImageFileChecker.php');

	$image_file_checker = new ImageFileChecker([
		'argv'=>$argv,
	]);

	exit($image_file_checker->checkImageFiles() ? 0 : 1);

?>
