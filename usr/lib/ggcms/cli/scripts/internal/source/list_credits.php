#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The open-source code GGCMS ships, with versions and licences.  See
		SourceCredits.  Read only.

			list_credits.php            what ships to visitors and the server
			list_credits.php --all      with the test tooling too
			list_credits.php --json

			--root=/path/to/checkout    read another checkout; the default
			                            is the one this script is in, or
			                            the installed tree on a host
	*/

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
		$root = $ggcms_repo_root;
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
		$root = '/';
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Source/SourceCredits.php');

	$all = FALSE;
	$json = FALSE;

	foreach(array_slice($argv, 1) as $argument) {
		if($argument === '--all') {
			$all = TRUE;
		} else if($argument === '--json') {
			$json = TRUE;
		} else if(str_starts_with($argument, '--root=')) {
			$root = substr($argument, 7);
		} else {
			fwrite(STDERR, 'Unknown argument: ' . $argument . PHP_EOL);
			exit(2);
		}
	}

	$credits = (new SourceCredits())->credits(['root'=>$root]);
	if(!$all) {
		$credits = array_values(array_filter($credits, fn($credit) => $credit['use'] === 'ships'));
	}

	if($json) {
		print(json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
		exit(0);
	}

	foreach($credits as $credit) {
		printf("%-9s %-36s %-9s %-14s %s\n", $credit['kind'], $credit['name'], $credit['version'] !== '' ? $credit['version'] : '-', $credit['licence'] !== '' ? $credit['licence'] : '-', $credit['where']);
	}

?>
