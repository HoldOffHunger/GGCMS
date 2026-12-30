<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		check_schema.php --check=indexes against two databases made for the
		purpose, one standing in for clonefrom.  Run explicitly against a
		disposable local MySQL instance:

			GGCMS_CONFIG_REPO=/path/to/GreenGluonCMS_Unhireable GGCMS_WORK_DIR=/path/to/scratch \
			php tests/cli/integration/schema_indexes.php --local-fixture
	*/

	if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-fixture'
		|| !in_array(ini_get('mysqli.default_host'), ['', 'localhost', '127.0.0.1', '::1'], TRUE)) {
		fwrite(STDERR, "Usage: php schema_indexes.php --local-fixture\n");
		exit(1);
	}

	require(__DIR__ . '/../../../usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	clireq('classes/Database/SchemaChecker.php');

	class FixtureSchemaChecker extends SchemaChecker {
		public static $reference = '';

		public function referenceDatabase() {
			return self::$reference;
		}

			// No site's configuration is read here, and a second checker in one process couldn't load it again
		public function setGlobals() {
			return TRUE;
		}
	}

	function output($arguments) {
		ob_start();
		(new FixtureSchemaChecker(['argv'=>array_merge(['check_schema.php'], $arguments)]))->checkSchema();

		return ob_get_clean();
	}

	function expect($what, $passed, $output) {
		if(!$passed) {
			throw new RuntimeException($what . PHP_EOL . $output);
		}

		print('ok  ' . $what . PHP_EOL);
	}

	$site = 'fixtureindexes' . bin2hex(random_bytes(6));
	FixtureSchemaChecker::$reference = $site . '_reference';

	$db = ggcms_mysqli();
	$db->query('CREATE DATABASE ' . $site);
	$db->query('CREATE DATABASE ' . FixtureSchemaChecker::$reference);

	try {
		$db->select_db(FixtureSchemaChecker::$reference);
		$db->query('CREATE TABLE TextBody (id INT AUTO_INCREMENT PRIMARY KEY, Entryid INT, Text MEDIUMTEXT, KEY Entryid (Entryid), FULLTEXT KEY Text (Text))');
		$db->query('CREATE TABLE Bare (id INT AUTO_INCREMENT PRIMARY KEY, Code VARCHAR(30), KEY Code (Code))');
		$db->query("CREATE TABLE User (id INT AUTO_INCREMENT PRIMARY KEY, EmailAddress VARCHAR(90), UNIQUE KEY EmailAddress ((NULLIF(EmailAddress, _utf8mb3''))))");

		$db->select_db($site);

		foreach(['TextBody', 'Bare', 'User'] as $table) {
			$db->query('CREATE TABLE ' . $table . ' LIKE ' . FixtureSchemaChecker::$reference . '.' . $table);
		}

		$asked = ['--database=' . $site, '--check=indexes'];

		$output = output($asked);
		expect('a table made LIKE the reference has nothing to report', str_contains($output, 'nothing to report'), $output);
		$output = output(array_merge($asked, ['--all']));
		expect('--all says what matched', str_contains($output, '3 tables') && str_contains($output, 'match'), $output);

		$db->query('ALTER TABLE TextBody DROP INDEX Text, ADD INDEX (Entryid)');
		$db->query('ALTER TABLE Bare MODIFY id INT, DROP PRIMARY KEY, DROP INDEX Code');
		$db->query('ALTER TABLE User MODIFY id INT NOT NULL, DROP PRIMARY KEY, ADD UNIQUE KEY unique_id (id)');
		$db->query('CREATE TABLE Extra (id INT PRIMARY KEY, Code INT, KEY Code (Code))');
		$output = output($asked);

		foreach([
			'TextBody.Text | missing -- FULLTEXT (Text)',
			'TextBody.Entryid_2 | duplicate -- BTREE (Entryid), the same as Entryid',
			'Bare.PRIMARY | missing -- PRIMARY KEY BTREE (id)',
			'User.PRIMARY | missing -- PRIMARY KEY BTREE (id)',
			'User.unique_id | unknown -- UNIQUE BTREE (id)',
			'Bare.Code | missing -- BTREE (Code)',
			'6 findings across 1 databases',
		] as $line) {
			expect('reports ' . $line, str_contains(preg_replace('/ +/', ' ', $output), $line), $output);
		}

		$output = output(['--database=' . $site . 'x', '--check=indexes']);
		expect('a database that isn\'t there is refused', str_contains($output, 'No databases matched'), $output);
		$output = output(['--database=' . $site, '--check=index']);
		expect('a check that isn\'t there is refused', str_contains($output, 'No check is called index'), $output);

		print('Schema index fixture passed.' . PHP_EOL);
	} finally {
		$db->query('DROP DATABASE ' . $site);
		$db->query('DROP DATABASE ' . FixtureSchemaChecker::$reference);
	}

?>
