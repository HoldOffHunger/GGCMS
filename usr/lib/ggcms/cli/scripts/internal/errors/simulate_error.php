#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Breaks a page on purpose and says what the engine did about it.  See
		ErrorSimulator.  Writes nothing unless given --record, and refuses on
		production unless the site is named twice.

			php simulate_error.php --domain=example.com --type=all
			php simulate_error.php --domain=example.com --type=database --show

		Or from a checkout, against whatever MySQL that PHP is set up for:

			GGCMS_CONFIG_REPO=/path/to/GreenGluonCMS_Unhireable \
			GGCMS_WORK_DIR=/path/to/scratch \
			php simulate_error.php --domain=example.com --type=all
	*/

	if(PHP_SAPI !== 'cli') {
		exit(1);
	}

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	ggreq('classes/System/Environment.php');

	require(GGCMS_CLI_DIR . 'classes/Errors/ErrorSimulator.php');

	$error_simulator = new ErrorSimulator([
		'argv'=>$argv,
		'script'=>__FILE__,
	]);

	exit($error_simulator->simulate() === FALSE ? 1 : 0);

?>
