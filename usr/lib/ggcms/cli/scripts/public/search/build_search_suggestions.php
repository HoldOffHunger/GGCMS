#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Each site's popular searches, for the search boxes' type-ahead
		(J-267). See cli/classes/Search/SearchSuggestionsBuilder.php.

			build_search_suggestions.php --host=revoltlib.com
			build_search_suggestions.php --all
	*/

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	require(GGCMS_CLI_DIR . 'classes/Search/SearchSuggestionsBuilder.php');

	$builder = new SearchSuggestionsBuilder([
		'argv'=>$argv,
	]);

	exit($builder->Run());

?>
