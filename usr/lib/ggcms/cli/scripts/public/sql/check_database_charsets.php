#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Lists every database, table and text column that is not utf8mb4.
		See CharsetChecker.  Prints the ALTER that would fix each one, and
		does not run it.

			php check_database_charsets.php
			php check_database_charsets.php earthfluent.com
			php check_database_charsets.php --database=revoltlib

		Or from a checkout, against whatever MySQL that PHP is set up for:

			GGCMS_CONFIG_REPO=/path/to/GreenGluonCMS_Unhireable \
			GGCMS_WORK_DIR=/path/to/scratch \
			php check_database_charsets.php
	*/

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Database/CharsetChecker.php');

	$charset_checker = new CharsetChecker([
		'argv'=>$argv,
	]);

	exit($charset_checker->checkCharsets() === FALSE ? 1 : 0);

?>
