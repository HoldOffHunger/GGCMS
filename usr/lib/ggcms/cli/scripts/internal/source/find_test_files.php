#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Test, experiment and scratch files left among the code.  See
		LeftoverFiles.  Read only.  Exits 0 when it finds none, 1 when it
		names any.

			find_test_files.php                  this host's deployed trees
			find_test_files.php --root=/opt/ggcms,/opt/ggcms-config
			find_test_files.php --json

		From a checkout (GGCMS_CONFIG_REPO set) it reads the engine checkout
		and the configuration repository instead.
	*/

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
		$roots = [$ggcms_repo_root, getenv('GGCMS_CONFIG_REPO')];
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
		$roots = ['/usr/lib/ggcms', '/etc/ggcms', '/var/www/html'];
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Source/LeftoverFiles.php');

	$json = FALSE;

	foreach(array_slice($argv, 1) as $argument) {
		if($argument === '--json') {
			$json = TRUE;
		} else if(str_starts_with($argument, '--root=')) {
			$roots = array_values(array_filter(array_map('trim', explode(',', substr($argument, 7))), 'strlen'));
		} else {
			fwrite(STDERR, 'Unknown argument: ' . $argument . PHP_EOL);
			exit(2);
		}
	}

	$findings = (new LeftoverFiles())->findings(['roots'=>$roots]);

	if($json) {
		print(json_encode($findings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
	} else {
		foreach($findings as $finding) {
			print($finding['path'] . '  (' . $finding['reason'] . ')' . PHP_EOL);
		}
	}

	exit($findings === [] ? 0 : 1);

?>
