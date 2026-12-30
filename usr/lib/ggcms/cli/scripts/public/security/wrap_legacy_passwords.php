#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_DIR . 'classes/Security/Authentication.php');
	require(GGCMS_CLI_DIR . 'classes/Security/LegacyPasswordWrapper.php');

	exit((new LegacyPasswordWrapper)->Run(['argv'=>$argv]));
