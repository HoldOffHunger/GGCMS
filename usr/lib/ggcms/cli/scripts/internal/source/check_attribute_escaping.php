#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Names every HTML attribute built by concatenation whose value is not
		escaped. See AttributeEscaping. Prints each one and exits non-zero
		when it finds any. A clean run prints nothing.

		From a checkout:

			GGCMS_CONFIG_REPO=/path/to/GreenGluonCMS_Unhireable \
			GGCMS_WORK_DIR=/path/to/scratch \
			php check_attribute_escaping.php

		The private repository's templates are read when that checkout holds
		them. An installed copy already has those templates under the engine
		tree, so they are not read twice.
	*/

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Source/AttributeEscaping.php');

	$checker = new AttributeEscaping();
	$findings = $checker->findings(['roots'=>$checker->sourceRoots()]);

	foreach($findings as $finding) {
		print($finding . PHP_EOL);
	}

	exit($findings === [] ? 0 : 1);

?>
