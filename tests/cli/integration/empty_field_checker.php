<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	// Run explicitly against a disposable local MySQL instance.
	if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-fixture'
		|| !in_array(ini_get('mysqli.default_host'), ['', 'localhost', '127.0.0.1', '::1'], TRUE)) {
		fwrite(STDERR, "Usage: php empty_field_checker.php --local-fixture\n");
		exit(1);
	}
	require(__DIR__ . '/../../../usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	clireq('classes/Database/EmptyFieldChecker.php');

	$database = 'fixtureemptyfields' . bin2hex(random_bytes(6));
	$db = ggcms_mysqli();
	$db->query('CREATE DATABASE ' . $database);
	try {
		$db->select_db($database);
		$db->query('CREATE TABLE Entry (id INT PRIMARY KEY, Subtitle VARCHAR(30), ListTitle VARCHAR(30), Hidden VARCHAR(30))');
		$db->query('CREATE TABLE Tag (Entryid INT, Tag VARCHAR(30))');
		$db->query('CREATE TABLE Definition (Entryid INT, Term VARCHAR(30))');
		$db->query("INSERT INTO Entry VALUES (1, 'A', 'Default', NULL), (2, 'A', 'Default', NULL),
			(3, '\t', 'Default', NULL), (4, NULL, 'Default', NULL)");
		$db->query("INSERT INTO Tag VALUES (1, 'public'), (1, 'public'), (2, 'other'), (99, 'orphan')");
		$db->query("INSERT INTO Definition VALUES (1, 'hidden')");

		$checker = new EmptyFieldChecker(['argv'=>['fixture']]);
		$checker->domain = $database . '.com';
		$checker->db_link = $db;
		$checker->arguments = ['of'=>'all', 'table'=>'', 'field'=>'', 'threshold'=>100, 'min'=>1, 'all'=>FALSE];
		$args = ['database'=>$database, 'fields'=>['Subtitle'=>TRUE, 'ListTitle'=>TRUE, 'Hidden'=>FALSE]];
		$all = array_column($checker->inspectSite($args), NULL, 'subject');
		$expected = [
			'Tag'=>[2, 2, 'Needs love', ''],
			'Entry.Subtitle'=>[2, 2, 'Needs love', 'A'],
			'Entry.ListTitle'=>[4, 0, 'Probably unused', 'Default'],
		];
		foreach($expected as $subject => $counts) {
			$row = $all[$subject];
			if([$row['full'], $row['empty'], $row['bucket'], $row['mode']] !== $counts) {
				throw new RuntimeException('Wrong result for ' . $subject);
			}
		}
		if(isset($all['Entry.Hidden']) || isset($all['Definition']) || isset($all['Tag.Entryid'])) {
			throw new RuntimeException('Disabled or structural fields appeared in the report.');
		}
		$checker->arguments['table'] = 'Entry';
		$checker->arguments['field'] = 'Subtitle';
		$checker->arguments['min'] = 3;
		$rows = $checker->inspectSite($args);
		if(array_column($rows, 'subject') !== ['Entry.Subtitle']) {
			throw new RuntimeException('The table or field filter did not narrow the scan.');
		}
		ob_start();
		$checker->printFindings(['rows'=>$rows]);
		if(str_contains(ob_get_clean(), 'Entry.Subtitle')) {
			throw new RuntimeException('The minimum missing count did not filter the report.');
		}
		print("Empty-field MySQL fixture passed.\n");
	} finally {
		$db->query('DROP DATABASE ' . $database);
	}
