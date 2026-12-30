<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Run explicitly against a disposable local MySQL instance.

			GGCMS_CONFIG_REPO=... GGCMS_WORK_DIR=... php image_file_checker.php --local-fixture

		A site is laid out under GGCMS_WORK_DIR/data/tests/ImageFileChecker/
		and a database made and dropped, so no real site's is read.
	*/

	if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-fixture'
		|| !in_array(ini_get('mysqli.default_host'), ['', 'localhost', '127.0.0.1', '::1'], TRUE)) {
		fwrite(STDERR, "Usage: php image_file_checker.php --local-fixture\n");
		exit(1);
	}

	require(__DIR__ . '/../../../usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	clireq('classes/Images/ImageFileChecker.php');

	class FixtureImageFileChecker extends ImageFileChecker {
		public function sitesDirectory() {
			return GGCMS_DATA_DIR . 'tests/ImageFileChecker/';
		}

		public function everySite() {
			return [$this->fixture_domain, 'nofixturedatabase.invalid'];
		}

		public $fixture_domain;
	}

	function runFixture($domain, $flags) {
		$checker = new FixtureImageFileChecker(['argv'=>['fixture', ...$flags]]);
		$checker->fixture_domain = $domain;
		ob_start();

		try {
			$passed = $checker->checkImageFiles();
		} finally {
			$output = ob_get_clean();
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

	$database = 'fixtureimagefiles' . bin2hex(random_bytes(6));
	$domain = $database . '.com';
	$site = GGCMS_DATA_DIR . 'tests/ImageFileChecker/' . $domain;

	$jpeg = "\xFF\xD8\xFF\xC0\0\x0B\x08\0\1\0\1\1\1\x11\0\xFF\xDA\0\x08123456pixels\xFF\xD9";
	$frame = ',' . "\0\0\0\0\1\0\1\0\0\2\2aa\0";
	$gif = "GIF89a\1\0\1\0\0\0\0";
	$accented = "3-Gor\u{2019}kii-\u{041C}.JPG";

	$files = [
		'www/image/a/b/1-shared.jpg'=>$jpeg,
		'www/image/a/b/1-shared-icon.jpg'=>$jpeg,
		'www/image/a/b/2-text.jpg'=>'not a picture',
		'www/image/a/b/2-cut.jpg'=>substr($jpeg, 0, -2),
		'www/image/a/b/2-empty.jpg'=>'',
		'www/image/a/b/' . $accented=>$jpeg,
		'www/image/a/b/4-still.gif'=>$gif . $frame . ';',
		'www/image/a/b/4-still-icon.jpg'=>$jpeg,
		'www/image/a/b/5-moving.GIF'=>$gif . $frame . $frame . ';',
		'www/image/a/b/5-moving.jpg'=>'',
		'www/image/a/b/no-extension'=>$jpeg,
		'www/image/a/b/drawing.svg'=>'<svg/>',
		'www/image/a/b/really-webp.jpg'=>'RIFF' . pack('V', 24) . 'WEBPVP8 ' . pack('V', 12) . 'twelve bytes',
		'www/image/a/b/hollow.png'=>"\x89PNG\r\n\x1A\n" . hex2bin('0000000049454e44ae426082'),
		'www/elsewhere/empty.txt'=>'',
		'www/elsewhere/notes.txt'=>'words, and not in the image folder',
	];

	foreach($files as $name=>$bytes) {
		if(!is_dir(dirname($site . '/' . $name))) {
			mkdir(dirname($site . '/' . $name), 0755, TRUE);
		}

		file_put_contents($site . '/' . $name, $bytes);
	}

	$before = [];
	foreach($files as $name=>$bytes) {
		$before[$name] = [md5_file($site . '/' . $name), filemtime($site . '/' . $name)];
	}

	$db = ggcms_mysqli();
	$db->query('CREATE DATABASE ' . $database . ' CHARACTER SET utf8mb4');

	try {
		$db->select_db($database);
		$db->set_charset('utf8mb4');
		$db->query('CREATE TABLE Image (id INT PRIMARY KEY, Entryid INT, Title VARCHAR(255), Description VARCHAR(255),
			FileName VARCHAR(255), StandardFileName VARCHAR(255), IconFileName VARCHAR(255), FileDirectory VARCHAR(255))');
		$db->query('CREATE TABLE Tag (id INT AUTO_INCREMENT PRIMARY KEY, Entryid INT, Tag VARCHAR(255))');
		$db->query("INSERT INTO Tag (Entryid, Tag) VALUES (1, 'poster'), (1, 'print'), (3, ' ')");
		$db->query("INSERT INTO Image VALUES
			(10, 1, 'A poster', 'Woodcut', '1-shared.jpg', '', '1-shared-icon.jpg', 'ab'),
			(11, 2, '', 'Woodcut', '1-shared.jpg', '', '1-shared-icon.jpg', 'ab'),
			(12, 3, '&nbsp; ', '\t', '" . $db->real_escape_string($accented) . "', '', '', 'ab'),
			(13, 1, '0', 'Zero is a title', '4-still.gif', '', '4-still-icon.jpg', 'ab'),
			(14, 1, 'No folder', 'A row that names no path', '9-nowhere.jpg', '', '', '')");

		[$passed, $output] = runFixture($domain, [$domain]);

		if($passed !== TRUE) {
			throw new RuntimeException("A whole run did not pass.\n" . $output);
		}

		expectLines($output, [
			'zero-bytes    3 empty of 16 files',
			"www/elsewhere/empty.txt\t0 B\tno row names it",
			'not-an-image  1 not an image, 2 cut short, of 12 files',
			"png cut short\twww/image/a/b/hollow.png",
			"holds text/plain\twww/image/a/b/2-text.jpg",
			"jpeg cut short\twww/image/a/b/2-cut.jpg",
			'gifs          2 GIF files: 1 animated (1 with every frame the same), 1 with no JPEG beside them (1 pictures)',
			"animated, 2 frames, all the same\twww/image/a/b/5-moving.GIF",
			"no JPEG\twww/image/a/b/5-moving.GIF",
			'by-type       jpeg 6, gif 2, not an image 1, svg 1, png 1, webp 1; 2 named as another type',
			"holds jpeg\twww/image/a/b/no-extension",
			"holds webp\twww/image/a/b/really-webp.jpg",
			'undescribed   2 of 5 images: 2 no title, 1 no description, 2 on an untagged entry, 1 all three',
			"image 11\tentry 2\tno title, tags\t1-shared.jpg",
			"image 12\tentry 3\tno title, description, tags\t" . $accented,
		], ['notes.txt', '4-still.gif' . "\t", 'image 13', 'image 14']);

			// The shared file counts once, as an original, and the accented name finds its row.
		if(!preg_match('/^    jpeg\s+2\s+0\s+2\s+2\s+6\s/m', $output)) {
			throw new RuntimeException("Wrong jpeg row in by-type.\n" . $output);
		}

		$db->query("UPDATE Image SET FileName = 'really-webp.jpg' WHERE id IN (10, 11)");
		expectLines(runFixture($domain, [$domain, '--check=by-type'])[1], ["holds webp\twww/image/a/b/really-webp.jpg\t32 B\tentry 1, 2"], ['zero-bytes', 'undescribed']);

		expectLines(runFixture($domain, ['--missing=description', '--check=undescribed', $domain])[1], ['image 12'], ['image 11', 'gifs']);
		expectLines(runFixture($domain, [$domain, '--check=zero-bytes', '--limit=1'])[1], ['Showing 1 of 3; --all for the rest.']);
		expectLines(runFixture($domain, [$domain, '--check=zero-bytes', '--limit=1', '--all'])[1], ['2-empty.jpg', '5-moving.jpg'], ['Showing']);

			// Every site: counts and no lists; the site that can't be read fails the run without stopping it.
		[$passed, $output] = runFixture($domain, ['--all-sites']);
		expectLines($output, [$domain, '3 empty of 16 files', 'nofixturedatabase.invalid', 'Database not read', 'No files here'], ['2-cut.jpg']);

		if($passed !== FALSE) {
			throw new RuntimeException('A site that could not be read did not fail the run.');
		}

		foreach([['--check=gif'], ['--check='], ['--limit=0'], ['--limit=x'], ['--delete'], ['--missing=name'], ['--all-sites'], ['other.com']] as $flags) {
			[$passed, $output] = runFixture($domain, [$domain, ...$flags]);

			if($passed !== FALSE) {
				throw new RuntimeException('Accepted: ' . implode(' ', $flags));
			}

			expectLines($output, ['Not understood: '], ['zero-bytes    3']);
		}

		$db->query('DROP TABLE Image');
		expectLines(runFixture($domain, [$domain, '--summary'])[1], ['jpeg 6', 'undescribed   0 of 0 images']);

		clearstatcache();
		foreach($files as $name=>$bytes) {
			if($before[$name] !== [md5_file($site . '/' . $name), filemtime($site . '/' . $name)]) {
				throw new RuntimeException('Changed by a read-only tool: ' . $name);
			}
		}

		print("Image file checker fixture passed.\n");
	} finally {
		$db->query('DROP DATABASE ' . $database);

		foreach(array_keys($files) as $name) {
			unlink($site . '/' . $name);
		}

		foreach(['/www/image/a/b', '/www/image/a', '/www/image', '/www/elsewhere', '/www', ''] as $directory) {
			rmdir($site . $directory);
		}
	}

?>
