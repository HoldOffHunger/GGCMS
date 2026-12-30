<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Runs simulate_error.php against a site made for the purpose: its own
		database and its own configuration folder, both removed at the end.
		Nothing reaches a real site's error queue.  Run explicitly against a
		disposable local MySQL instance that has clonefrom:

			GGCMS_CONFIG_REPO=/path/to/GreenGluonCMS_Unhireable GGCMS_WORK_DIR=/path/to/scratch \
			php tests/cli/integration/error_simulator.php --local-fixture
	*/

	if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-fixture'
		|| !in_array(ini_get('mysqli.default_host'), ['', 'localhost', '127.0.0.1', '::1'], TRUE)) {
		fwrite(STDERR, "Usage: php error_simulator.php --local-fixture\n");
		exit(1);
	}

	require(__DIR__ . '/../../../usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	ggreq('classes/System/Environment.php');

	$site = 'fixtureerrors' . bin2hex(random_bytes(6));
	$domain = $site . '.com';
	$fixture = GGCMS_DATA_DIR . 'tests/' . $site;
	$config = $fixture . '/repo/etc/ggcms/';
	$logs = $fixture . '/work/log/' . $domain;

	function check($args) {
		if(!$args['passed']) {
			throw new RuntimeException($args['what'] . PHP_EOL . ($args['output'] ?? ''));
		}

		print('ok  ' . $args['what'] . PHP_EOL);
	}

	function simulate($args) {
		$environment = array_merge(getenv(), [
			'GGCMS_CONFIG_REPO'=>$args['fixture'] . '/repo',
			'GGCMS_WORK_DIR'=>$args['fixture'] . '/work',
			Environment::VARIABLE=>$args['environment'] ?? 'int',
		]);
		$command = array_merge([getenv('GGCMS_PHP') ?: PHP_BINARY, GGCMS_CLI_DIR . 'scripts/internal/errors/simulate_error.php'], $args['arguments']);
		$process = proc_open($command, [1=>['pipe', 'w'], 2=>['redirect', 1]], $pipes, NULL, $environment);
		$output = stream_get_contents($pipes[1]);

		return ['output'=>$output, 'code'=>proc_close($process)];
	}

	function counts($db) {
		$counts = [];

		foreach(['InternalServerError', 'InternalServerErrorInstance', 'InternalServerIssue', 'InternalServerIssueInstance'] as $table) {
			$counts[] = (int)$db->query('SELECT COUNT(*) FROM ' . $table)->fetch_row()[0];
		}

		return $counts;
	}

	$db = ggcms_mysqli();
	$db->query('CREATE DATABASE ' . $site . ' CHARACTER SET utf8mb4');

	try {
		$db->select_db($site);

		foreach(['InternalServerError', 'InternalServerErrorInstance', 'InternalServerIssue', 'InternalServerIssueInstance', 'Entry', 'Permalink', 'User', 'UserAdmin', 'UserSession'] as $table) {
			if($db->query("SHOW TABLES FROM clonefrom LIKE '" . $table . "'")->num_rows) {
				$db->query('CREATE TABLE ' . $table . ' LIKE clonefrom.' . $table);
			}
		}

		mkdir($config, 0755, TRUE);
		mkdir($logs, 0755, TRUE);
		symlink(GGCMS_CONFIG_DIR . 'clonefrom', $config . 'clonefrom');
		copy(GGCMS_CONFIG_DIR . 'clonefrom.php', $config . 'clonefrom.php');
		file_put_contents($config . 'com.' . $site . '.php', "<?php\n\tclass globals extends defaultglobals {\n\t\tpublic function useDBFileCache() { return FALSE; }\n\t}\n?>\n");

		$asked = ['--domain=' . $domain, '--type=all'];

		$result = simulate(['fixture'=>$fixture, 'arguments'=>$asked]);
		check(['what'=>'every type is answered as it should be', 'passed'=>$result['code'] === 0 && !str_contains($result['output'], 'WRONG') && substr_count($result['output'], 'as it should be') + substr_count($result['output'], 'not tested') === 11, 'output'=>$result['output']]);
		check(['what'=>'nothing is written without --record', 'passed'=>counts($db) === [0, 0, 0, 0] && !is_file($logs . '/error-report.key')]);

		foreach([[], ['--on-production=another.com'], ['--record']] as $extra) {
			$result = simulate(['fixture'=>$fixture, 'arguments'=>array_merge($asked, $extra), 'environment'=>'production']);
			check(['what'=>'production refuses ' . (implode(' ', $extra) ?: 'the plain command'), 'passed'=>$result['code'] === 1 && str_contains($result['output'], 'This is production') && counts($db) === [0, 0, 0, 0], 'output'=>$result['output']]);
		}

		$result = simulate(['fixture'=>$fixture, 'arguments'=>array_merge(['--domain=' . $domain, '--type=exception', '--on-production=' . $domain]), 'environment'=>'production']);
		check(['what'=>'production answers when the site is named', 'passed'=>$result['code'] === 0 && counts($db) === [0, 0, 0, 0], 'output'=>$result['output']]);

			// Out of memory, a page that showed PHP's own message answered 200.  Handler::Construct_ProductionSite() decides that.
		$result = simulate(['fixture'=>$fixture, 'arguments'=>['--domain=' . $domain, '--type=memory', '--show', '--on-production=' . $domain], 'environment'=>'production']);
		check(['what'=>'a production page out of memory is a 500 and shows no PHP message', 'passed'=>$result['code'] === 0 && (str_contains($result['output'], 'not tested') || !str_contains($result['output'], 'Allowed memory size')), 'output'=>$result['output']]);

			// int can't raise the timeout, nor its PHP 8.1 the memory one: seven errors, less those
		$result = simulate(['fixture'=>$fixture, 'arguments'=>array_merge($asked, ['--record'])]);
		$errors = 7 - substr_count($result['output'], 'not tested');
		check(['what'=>'--record writes ' . $errors . ' errors and one issue', 'passed'=>$result['code'] === 0 && counts($db) === [$errors, $errors, 1, 1], 'output'=>$result['output'] . json_encode(counts($db))]);

		$rows = $db->query('SELECT id, Script FROM InternalServerError')->fetch_all(MYSQLI_ASSOC);
		check(['what'=>'the tickets name the simulator, and the report names the tickets', 'passed'=>array_unique(array_column($rows, 'Script')) === ['simulate_error'] && !array_filter($rows, fn($row) => !str_contains($result['output'], 'InternalServerError ' . $row['id'] . ' ('))]);

		$result = simulate(['fixture'=>$fixture, 'arguments'=>['--domain=' . $domain, '--type=database', '--record', '--show']]);
		check(['what'=>'the same error again is the same ticket', 'passed'=>counts($db) === [$errors, $errors + 1, 1, 1] && (int)$db->query('SELECT MAX(IncidentCount) FROM InternalServerError')->fetch_row()[0] === 2, 'output'=>$result['output']]);
		check(['what'=>'a recorded error\'s page has the report form', 'passed'=>str_contains($result['output'], 'action="/errorreport.php"'), 'output'=>$result['output']]);
		check(['what'=>'the form\'s key belongs to the log folder\'s owner', 'passed'=>is_file($logs . '/error-report.key') && fileowner($logs . '/error-report.key') === fileowner($logs)]);

		$db->query('DROP TABLE InternalServerErrorInstance, InternalServerError');
		$result = simulate(['fixture'=>$fixture, 'arguments'=>['--domain=' . $domain, '--type=exception', '--record']]);
		check(['what'=>'a queue that cannot be written to is reported as a fault', 'passed'=>$result['code'] === 1 && str_contains($result['output'], 'WRONG'), 'output'=>$result['output']]);

		print('Error simulator fixture passed.' . PHP_EOL);
	} finally {
		$db->query('DROP DATABASE ' . $site);

			// Built here from random letters, and the links inside are removed as links
		if(preg_match('#/tests/fixtureerrors[0-9a-f]{12}\z#', $fixture) && is_dir($fixture)) {
			foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fixture, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
				($item->isDir() && !$item->isLink()) ? rmdir($item->getPathname()) : unlink($item->getPathname());
			}

			rmdir($fixture);
		}
	}

?>
