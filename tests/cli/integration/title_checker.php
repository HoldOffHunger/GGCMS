<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Run explicitly against a disposable local MySQL instance.

			GGCMS_CONFIG_REPO=... GGCMS_WORK_DIR=... php title_checker.php --local-fixture

		A database is made and dropped, so no real site's is read.
	*/

	if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-fixture'
		|| !in_array(ini_get('mysqli.default_host'), ['', 'localhost', '127.0.0.1', '::1'], TRUE)) {
		fwrite(STDERR, "Usage: php title_checker.php --local-fixture\n");
		exit(1);
	}

	require(__DIR__ . '/../../../usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	clireq('classes/Entries/TitleChecker.php');

	class FixtureTitleChecker extends TitleChecker {
		public $fixture_domain;
		public $queries = [];

		public function everySite() {
			return [$this->fixture_domain, 'nofixturedatabase.invalid'];
		}

		public function runQuery($args) {
			$this->queries[] = $args['query'];

			return parent::runQuery($args);
		}
	}

	function runFixture($domain, $flags) {
		$checker = new FixtureTitleChecker(['argv'=>['fixture', ...$flags]]);
		$checker->fixture_domain = $domain;
		ob_start();

		try {
			$passed = $checker->checkTitles();
		} finally {
			$output = ob_get_clean();
		}

		foreach($checker->queries as $query) {
			if(!preg_match('/^\s*SELECT\b/', $query)) {
				throw new RuntimeException('Not a SELECT: ' . $query);
			}
		}

		return [$passed, $output];
	}

	function expectLines($output, $expected, $unexpected = []) {
		foreach($expected as $line) {
			if(!str_contains($output, $line)) {
				throw new RuntimeException('Expected: ' . $line . "\n" . $output);
			}
		}

		foreach($unexpected as $line) {
			if(str_contains($output, $line)) {
				throw new RuntimeException('Unexpected: ' . $line . "\n" . $output);
			}
		}
	}

	$database = 'fixturetitles' . bin2hex(random_bytes(6));
	$domain = $database . '.com';

	$db = ggcms_mysqli();
	$db->query('CREATE DATABASE ' . $database . ' CHARACTER SET utf8mb4');

	try {
		$db->select_db($database);
		$db->set_charset('utf8mb4');
		$db->query('CREATE TABLE Entry (id INT PRIMARY KEY, Title VARCHAR(255), Subtitle VARCHAR(255), ListTitle VARCHAR(255),
			Code VARCHAR(255), Publish TINYINT)');
		$db->query('CREATE TABLE TextBody (id INT PRIMARY KEY, Entryid INT, Text LONGTEXT)');
		$db->query('CREATE TABLE Association (id INT AUTO_INCREMENT PRIMARY KEY, Entryid INT, ChosenEntryid INT, Type VARCHAR(255), SubType VARCHAR(255))');
		$db->query("INSERT INTO Entry VALUES
			(1, 'Fixture', '', 'Fixture', '" . $domain . "', 1),
			(2, 'Emma Goldman', '', 'Goldman, Emma', 'emma-goldman', 1),
			(3, 'Letter from Emma Goldman', '', 'Letter from Emma Goldman', 'letter-from-emma-goldman', 1),
			(4, 'Bread Book, The', '', '', 'bread-book-', 0),
			(5, 'Ethics: Origins', '&nbsp;', 'Ethics: Origins', 'ethics-origins', 1),
			(6, 'Power: A View', 'Filled', 'Power: View, A', 'power-a-view', 1),
			(7, 'Chapter 01', '', 'The &ldquo;First&#8221; Chapter', 'chapter-01', 1),
			(8, 'Ricardo Flores Mag', '', 'Magón, Ricardo Flores', 'ricardo-flores-magon', 1),
			(9, 'Emma\tGoldman, Translated', '', 'x', 'emma-goldman-translated', 1)");
		$db->query("INSERT INTO Association (Entryid, ChosenEntryid, Type, SubType) VALUES
			(3, 2, 'Role', 'Author'), (3, 2, 'Role', 'Author'), (9, 2, 'Role', 'Translator'), (5, 999, 'Role', 'Author')");
		$db->query("INSERT INTO TextBody VALUES
			(1, 7, '<p>Not here</p>'), (2, 7, '<h1>Chapter 01</h1><p>But here</p>'), (3, 7, '<h1>Chapter 01</h1>'), (4, 777, 'no entry')");

			// Past one batch of texts, the last entry's is still read.
		$filler = [];

		for($i = 10; $i < 600; $i++) {
			$filler[] = '(' . $i . ", 3, '<p>words</p>')";
		}

		$db->query('INSERT INTO TextBody VALUES ' . implode(', ', $filler));
		$db->query("INSERT INTO TextBody VALUES (1000, 5, '<h2>ETHICS<br>Origins</h2>" . str_repeat('long ', 5000) . "')");

		$before = $db->query('CHECKSUM TABLE Entry, TextBody, Association')->fetch_all();

		[$passed, $output] = runFixture($domain, ['--site=' . $database]);

		if($passed !== TRUE) {
			throw new RuntimeException("A whole run did not pass.\n" . $output);
		}

		expectLines($output, [
			'Entries read: 9',
			'trailing-article   1 ',
			"4\tBread Book, The (unpublished)\tthe title has its article after it: \", The\"",
			'subtitle-in-title  1 titles a colon or full stop splits, with no subtitle; 1 more have a subtitle already',
			"5\tEthics: Origins\ta colon",
			'title-in-body      2 ',
			"5\tEthics: Origins\tthe text begins \"ETHICS / Origins\"",
			"7\tChapter 01\tthe text begins \"Chapter 01\"",
			'numbered-chapter   1 ',
			'curly-quotes       1 ',
			"7\tChapter 01\tthe list title has “ ”",
			"empty-list-title   1 ",
			'code-length        1 codes too long or malformed, the longest allowed being 80',
			"4\tBread Book, The (unpublished)\tbread-book-\tends with a hyphen",
			'author-in-title    1 ',
			"3\tLetter from Emma Goldman\tnames its author: Emma Goldman\n",
			'lost-letters       1 ',
			"8\tRicardo Flores Mag\tthe title is cut short: the list title has \"Magón\"",
		], ['Power', 'Nothing found', 'Translated']);

		expectLines(runFixture($domain, [$domain, '--check=subtitle-in-title', '--with-subtitle'])[1], ['2 titles a colon', "6\tPower: A View"], ['trailing-article']);
		expectLines(runFixture($domain, [$domain, '--check=code-length', '--max-code-length=20', '--limit=1'])[1], ['the longest allowed being 20', '24 characters, over 20', 'Showing 1 of 3; --all for the rest.']);
		expectLines(runFixture($domain, [$domain, '--check=code-length', '--max-code-length=20', '--limit=1', '--all'])[1], ['emma-goldman-translated'], ['Showing']);
		expectLines(runFixture($domain, [$domain, '--published', '--check=trailing-article,lost-letters'])[1], ['Published entries read: 8', 'Nothing found: trailing-article'], ['Bread']);
		expectLines(runFixture($domain, [$domain, '--summary'])[1], ['numbered-chapter   1 '], ["7\tChapter"]);

			// Every site: counts and no lists; the site that can't be read fails the run without stopping it.
		[$passed, $output] = runFixture($domain, ['--all-sites']);
		expectLines($output, [$domain, 'lost-letters       1 ', 'nofixturedatabase.invalid', 'Database not read'], ["8\tRicardo"]);

		if($passed !== FALSE) {
			throw new RuntimeException('A site that could not be read did not fail the run.');
		}

		foreach([['--check=title'], ['--check='], ['--limit=0'], ['--limit=x'], ['--max-code-length=0'], ['--apply'], ['--all-sites'], ['other.com']] as $flags) {
			[$passed, $output] = runFixture($domain, [$domain, ...$flags]);

			if($passed !== FALSE) {
				throw new RuntimeException('Accepted: ' . implode(' ', $flags));
			}

			expectLines($output, ['Not understood: '], ['Entries read']);
		}

		foreach([[], ['--site='], ['--site=nosuchsite.com']] as $flags) {
			[$passed, $output] = runFixture($domain, $flags);

			if($passed !== FALSE) {
				throw new RuntimeException('Ran with no real site: ' . implode(' ', $flags));
			}
		}

		if($before !== $db->query('CHECKSUM TABLE Entry, TextBody, Association')->fetch_all()) {
			throw new RuntimeException('Changed by a read-only tool.');
		}

			// A site with no texts table: the check that needs it says so, and the rest still run.
		$db->query('DROP TABLE TextBody');
		[$passed, $output] = runFixture($domain, [$domain, '--summary']);
		expectLines($output, ['title-in-body      not read: ', 'lost-letters       1 ']);

		if($passed !== FALSE) {
			throw new RuntimeException('A check that could not be made did not fail the run.');
		}

		print("Title checker fixture passed.\n");
	} finally {
		$db->query('DROP DATABASE ' . $database);
	}

?>
