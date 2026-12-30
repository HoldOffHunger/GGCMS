<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	clireq('traits/ByteDisplay.php');
	clireq('traits/DBAccess.php');
	clireq('traits/DomainValidation.php');
	clireq('traits/CLIAccess.php');
	clireq('traits/ImageContents.php');
	clireq('traits/ImageFiles.php');

	/*
		What the other image tools don't ask of the image files.

		scan_images.php reconciles names: which files no row names, and which
		rows name no file.  Both sides can agree perfectly about a file that is
		empty, or that holds the web page a download returned in place of a
		picture.  This one opens the files.

		  zero-bytes    empty files, anywhere under the site's data
		  not-an-image  files under image/ whose contents aren't an image, and
		                images that stop before their end
		  gifs          animated GIFs, and GIFs with no JPEG beside them
		  by-type       files by what they hold, for each variant
		  undescribed   Image rows with no title or description, or whose
		                entry has no tags

		Images have no tags of their own in GGCMS; Tag belongs to the entry.

		It reads and reports.  Nothing is deleted, moved or rewritten, and
		there is no flag that would.
	*/

	class ImageFileChecker {
		use ByteDisplay;
		use DBAccess;
		use DomainValidation;
		use CLIAccess;
		use ImageContents;
		use ImageFiles;

		public $arguments;

			// Entry Point
			// -----------------------------------------------

		public function checkImageFiles() {
			if(!$this->setArguments()) {
				$this->printUsage();

				return FALSE;
			}

			if($this->arguments['help']) {
				return $this->printUsage();
			}

			$this->setHandle();
			$this->bannerMessage();

			if($this->arguments['all_sites']) {
				return $this->checkEverySite();
			}

			$this->argv = array_merge([$this->argv[0]], $this->arguments['domains']);

			if(!$this->setDomain() || !preg_match('/^[a-z0-9-]+(?:\.[a-z0-9-]+)+$/D', $this->domain)) {
				return $this->cancelAction([
					'message'=>'Invalid domain.  Please submit a FQDN in the form of `example.com`.',
				]);
			}

			return $this->checkSite();
		}

			// Arguments
			// -----------------------------------------------

		public function checkNames() {
			return ['zero-bytes', 'not-an-image', 'gifs', 'by-type', 'undescribed'];
		}

			/*
				An argument it doesn't know stops it.  --check=gif, ignored,
				would print nothing at all, which reads as a clean bill.
			*/

		public function setArguments() {
			$arguments = [
				'checks'=>$this->checkNames(),
				'missing'=>[],
				'limit'=>25,
				'all'=>FALSE,
				'all_sites'=>FALSE,
				'summary'=>FALSE,
				'help'=>FALSE,
				'domains'=>[],
			];

			$refused = [];

			foreach(array_slice($this->argv, 1) as $argument) {
				if($argument === '--all') {
					$arguments['all'] = TRUE;
				} else if($argument === '--all-sites') {
					$arguments['all_sites'] = TRUE;
				} else if($argument === '--summary') {
					$arguments['summary'] = TRUE;
				} else if($argument === '--help' || $argument === '-h') {
					$arguments['help'] = TRUE;
				} else if($argument === '--check=all') {
					$arguments['checks'] = $this->checkNames();
				} else if(str_starts_with($argument, '--check=')) {
					$arguments['checks'] = explode(',', substr($argument, 8));

					if(array_diff($arguments['checks'], $this->checkNames())) {
						$refused[] = $argument;
					}
				} else if(str_starts_with($argument, '--missing=')) {
					$arguments['missing'] = explode(',', substr($argument, 10));

					if(array_diff($arguments['missing'], ['title', 'description', 'tags'])) {
						$refused[] = $argument;
					}
				} else if(preg_match('/^--limit=([1-9][0-9]{0,6})$/D', $argument, $match)) {
					$arguments['limit'] = (int)$match[1];
				} else if(!str_starts_with($argument, '-') && strlen($argument)) {
					$arguments['domains'][] = strtolower($argument);
				} else {
					$refused[] = $argument;
				}
			}

			if(count($arguments['domains']) > ($arguments['all_sites'] ? 0 : 1)) {
				$refused[] = implode(' ', $arguments['domains']) . ' (one site, or --all-sites)';
			}

			$this->arguments = $arguments;

			foreach($refused as $argument) {
				print('Not understood: ' . $this->printable(['text'=>$argument]) . PHP_EOL);
			}

			return !$refused;
		}

		public function wantsCheck($args) {
			return in_array($args['check'], $this->arguments['checks'], TRUE);
		}

		public function printUsage() {
			print(PHP_EOL);
			print('GGCMS - Image File Checker' . PHP_EOL . PHP_EOL);
			print('  check_image_files.php DOMAIN|--all-sites [--check=CHECK[,CHECK]] [--summary]' . PHP_EOL);
			print('                        [--missing=title,description,tags] [--limit=25] [--all]' . PHP_EOL . PHP_EOL);
			print('  zero-bytes    empty files, anywhere under the site\'s data' . PHP_EOL);
			print('  not-an-image  files whose contents aren\'t an image, and images cut short' . PHP_EOL);
			print('  gifs          animated GIFs, and GIFs with no JPEG beside them' . PHP_EOL);
			print('  by-type       files by what they hold, for each variant' . PHP_EOL);
			print('  undescribed   images with no title or description, or on an untagged entry' . PHP_EOL . PHP_EOL);
			print('  --summary     counts without the lists; --all-sites always prints counts' . PHP_EOL);
			print('  --missing=    list only undescribed images missing one of these' . PHP_EOL);
			print('  --limit=N     lines in each list, 25 by default; --all for every one' . PHP_EOL . PHP_EOL);
			print('  Reads and reports.  Nothing is deleted or changed.' . PHP_EOL . PHP_EOL);

			return TRUE;
		}

			// Sites
			// -----------------------------------------------

		public function sitesDirectory() {
			return '/srv/ggcms/';
		}

		public function siteDirectory() {
			return $this->sitesDirectory() . $this->domain . '/';
		}

		public function imageDirectory() {
			return $this->siteDirectory() . 'www/image/';
		}

			/*
				Every configured site, and every folder of site data whether a
				configuration still names it or not: a leftover folder is where
				leftover files are.
			*/

		public function everySite() {
			$sites = [];

			foreach(glob(GGCMS_CONFIG_DIR . '*.*.php') as $file) {
				$sites[implode('.', array_reverse(explode('.', basename($file, '.php'))))] = TRUE;
			}

			foreach(glob($this->sitesDirectory() . '*.*', GLOB_ONLYDIR) as $directory) {
				$sites[basename($directory)] = TRUE;
			}

			ksort($sites);

			return array_keys($sites);
		}

		public function checkEverySite() {
			$this->arguments['summary'] = TRUE;
			$passed = TRUE;

			foreach($this->everySite() as $domain) {
				$this->domain = $domain;
				$this->host = explode('.', $domain)[0];

				print($domain . PHP_EOL);

				$passed = $this->checkSite() && $passed;
			}

			return $passed;
		}

			/*
				A site whose database is missing still has its files checked,
				and the other way about.  Returns FALSE when something wanted
				couldn't be read, so a timer hears of it.
			*/

		public function checkSite() {
			$passed = TRUE;
			$rows = [];

			if(array_diff($this->arguments['checks'], ['zero-bytes'])) {
				try {
					$this->setMySQLArgs();
					$rows = $this->loadDescribedImageRows();
				} catch(mysqli_sql_exception $error) {
					print('  Database not read: ' . $error->getMessage() . PHP_EOL);

					$rows = NULL;
					$passed = FALSE;
				}
			}

			if(array_diff($this->arguments['checks'], ['undescribed'])) {
				if(is_dir($this->siteDirectory())) {
					$passed = $this->checkFiles(['rows'=>$rows ?? []]) && $passed;
				} else {
					print('  No files here: ' . $this->siteDirectory() . PHP_EOL);
				}
			}

			if($rows !== NULL && $this->wantsCheck(['check'=>'undescribed'])) {
				$this->reportUndescribed(['rows'=>$rows]);
			}

			print(PHP_EOL);

			return $passed;
		}

			// The database side
			// -----------------------------------------------

			/*
				utf8mb4 before the query, or a name with an accent in it comes
				back in another encoding and matches no file on disk.
			*/

		public function loadDescribedImageRows() {
			$this->db_link->set_charset('utf8mb4');

			if(!$this->runQuery(['query'=>'SHOW TABLES LIKE "Image"'])) {
				return [];
			}

			$query = 'SELECT id, Entryid, Title, Description, FileName, StandardFileName, IconFileName, FileDirectory, ';
			$query .= 'EXISTS (SELECT 1 FROM Tag WHERE Tag.Entryid = Image.Entryid AND TRIM(Tag.Tag) <> "") AS Tagged ';
			$query .= 'FROM Image ORDER BY id';

			return $this->runQuery(['query'=>$query]);
		}

			/*
				File to the rows that name it.  Two entries can share one image,
				so this keeps every row, where ImageFiles::buildExpectedFileMap()
				keeps the last.
			*/

		public function mapFilesToRows($args) {
			$named = [];

			foreach($args['rows'] as $row) {
				foreach($this->variantNames() as $variant) {
					$path = $this->imagePathForVariant(['row'=>$row, 'variant'=>$variant]);

					if(strlen($path) === 0) {
						continue;
					}

					$named[$path]['entries'][(int)$row['Entryid']] = TRUE;

						// Original, standard, icon: the first a file serves as is the one it counts under.
					$named[$path]['variant'] = $named[$path]['variant'] ?? $variant;
				}
			}

			return $named;
		}

			// The files
			// -----------------------------------------------

		public function checkFiles($args) {
			$walked = $this->walkEveryFile([
				'directory'=>$this->siteDirectory(),
			]);

			$named = $this->mapFilesToRows(['rows'=>$args['rows']]);
			$reads_images = (bool)array_intersect($this->arguments['checks'], ['not-an-image', 'gifs', 'by-type']);

			$empty = [];
			$images = [];
			$unread = $walked['unreadable'];

			foreach($walked['files'] as $file) {
				$file['entries'] = array_keys($named[$file['path']]['entries'] ?? []);
				$file['variant'] = $named[$file['path']]['variant'] ?? 'unnamed';

				if($file['size'] === 0) {
					$empty[] = $file;

					continue;
				}

				if(!$reads_images || !str_starts_with($file['path'], $this->imageDirectory())) {
					continue;
				}

				$inspected = $this->inspectImageFile([
					'path'=>$file['path'],
					'size'=>$file['size'],
					'ending'=>$this->wantsCheck(['check'=>'not-an-image']),
				]);

				if($inspected === FALSE) {
					$unread[] = $file['path'];

					continue;
				}

				$images[] = $file + $inspected;
			}

			if($this->wantsCheck(['check'=>'zero-bytes'])) {
				$this->printCheck([
					'check'=>'zero-bytes',
					'text'=>count($empty) . ' empty of ' . count($walked['files']) . ' files',
				]);

				$this->printList(['lines'=>array_map([$this, 'fileLine'], $empty)]);
			}

			if($this->wantsCheck(['check'=>'not-an-image'])) {
				$this->reportNotImages(['images'=>$images]);
			}

			if($this->wantsCheck(['check'=>'gifs'])) {
				$this->reportGIFs(['images'=>$images]);
			}

			if($this->wantsCheck(['check'=>'by-type'])) {
				$this->reportTypes(['images'=>$images]);
			}

			if($unread) {
				print('  Not read, so not checked: ' . count($unread) . PHP_EOL);

				$this->printList(['lines'=>array_map(function($path) {
					return $this->shownPath(['path'=>$path]);
				}, $unread)]);
			}

			return !$unread;
		}

		public function reportNotImages($args) {
			$foreign = [];
			$short = [];

			foreach($args['images'] as $image) {
				if($image['kind'] === '') {
					$foreign[] = 'holds ' . mime_content_type($image['path']) . "\t" . $this->fileLine($image);
				} else if($image['whole'] === FALSE) {
					$short[] = $image['kind'] . ' cut short' . "\t" . $this->fileLine($image);
				}
			}

			$this->printCheck([
				'check'=>'not-an-image',
				'text'=>count($foreign) . ' not an image, ' . count($short) . ' cut short, of '
					. count($args['images']) . ' files with anything in them',
			]);

			$this->printList(['lines'=>$foreign]);
			$this->printList(['lines'=>$short]);

			return TRUE;
		}

			/*
				A GIF by its contents, and a JPEG beside it by its contents:
				an empty photo.jpg is no use to a page that can't use the GIF.
			*/

		public function reportGIFs($args) {
			$gifs = [];
			$jpegs = [];

			foreach($args['images'] as $image) {
				if($image['kind'] === 'gif') {
					$gifs[] = $image;
				} else if($image['kind'] === 'jpeg') {
					$jpegs[$this->pictureName(['path'=>$image['path']])] = TRUE;
				}
			}

			$animated = [];
			$alone = [];
			$alone_pictures = [];
			$alike = 0;

			foreach($gifs as $gif) {
				if($gif['frames'] > 1) {
					$alike += (int)$gif['alike'];
					$animated[] = 'animated, ' . $gif['frames'] . ' frames' . ($gif['alike'] ? ', all the same' : '')
						. "\t" . $this->fileLine($gif);
				}

				$picture = $this->pictureName(['path'=>$gif['path']]);

				if(!isset($jpegs[$picture])) {
					$alone_pictures[$picture] = TRUE;
					$alone[] = 'no JPEG' . "\t" . $this->fileLine($gif);
				}
			}

			$this->printCheck([
				'check'=>'gifs',
				'text'=>count($gifs) . ' GIF files: ' . count($animated) . ' animated'
					. ($alike ? ' (' . $alike . ' with every frame the same)' : '') . ', '
					. count($alone) . ' with no JPEG beside them (' . count($alone_pictures) . ' pictures)',
			]);

			$this->printList(['lines'=>$animated]);
			$this->printList(['lines'=>$alone]);

			return TRUE;
		}

			/*
				Counted from the files on every run, never from a stored total.
				Each file counts once, however many rows share it, so the
				columns add up to the files on disk.
			*/

		public function reportTypes($args) {
			$columns = ['original', 'standard', 'icon', 'unnamed'];
			$extensions = $this->extensionsByKind();

			$types = [];
			$misnamed = [];

			foreach($args['images'] as $image) {
				$type = $image['kind'] === '' ? 'not an image' : $image['kind'];

				if(!isset($types[$type])) {
					$types[$type] = array_fill_keys($columns, 0) + ['files'=>0, 'bytes'=>0];
				}

				$types[$type][$image['variant']]++;
				$types[$type]['files']++;
				$types[$type]['bytes'] += $image['size'];

				if($image['kind'] !== '') {
					$extension = $this->extensionOf(['path'=>basename($image['path'])]);

					if(!in_array($extension, $extensions[$image['kind']], TRUE)) {
						$misnamed[] = 'holds ' . $image['kind'] . "\t" . $this->fileLine($image);
					}
				}
			}

			uasort($types, function($first, $second) {
				return $second['files'] <=> $first['files'];
			});

			$counts = [];

			foreach($types as $type=>$count) {
				$counts[] = $type . ' ' . $count['files'];
			}

			$this->printCheck([
				'check'=>'by-type',
				'text'=>($counts ? implode(', ', $counts) : 'no image files') . '; ' . count($misnamed) . ' named as another type',
			]);

			if($this->arguments['summary'] || !$types) {
				return TRUE;
			}

			printf('    %-14s%10s%10s%10s%10s%10s%12s' . PHP_EOL, 'Holds', ...array_map('ucfirst', $columns), ...['Files', 'Bytes']);

			foreach($types as $type=>$count) {
				printf('    %-14s%10d%10d%10d%10d%10d%12s' . PHP_EOL, $type, $count['original'], $count['standard'],
					$count['icon'], $count['unnamed'], $count['files'], $this->formatBytes(['number'=>$count['bytes']]));
			}

			print(PHP_EOL);

			$this->printList(['lines'=>$misnamed]);

			return TRUE;
		}

			// The words
			// -----------------------------------------------

		public function reportUndescribed($args) {
			$missing_counts = ['title'=>0, 'description'=>0, 'tags'=>0];
			$any = 0;
			$every = 0;
			$lines = [];

			foreach($args['rows'] as $row) {
				$missing = array_keys(array_filter([
					'title'=>$this->isBlank(['text'=>$row['Title']]),
					'description'=>$this->isBlank(['text'=>$row['Description']]),
					'tags'=>!$row['Tagged'],
				]));

				if(!$missing) {
					continue;
				}

				$any++;
				$every += (int)(count($missing) === 3);

				foreach($missing as $field) {
					$missing_counts[$field]++;
				}

				if($this->arguments['missing'] && !array_intersect($this->arguments['missing'], $missing)) {
					continue;
				}

				$lines[] = 'image ' . $row['id'] . "\t" . 'entry ' . $row['Entryid'] . "\t" . 'no ' . implode(', ', $missing)
					. "\t" . $this->printable(['text'=>$row['FileName']]);
			}

			$this->printCheck([
				'check'=>'undescribed',
				'text'=>$any . ' of ' . count($args['rows']) . ' images: ' . $missing_counts['title'] . ' no title, '
					. $missing_counts['description'] . ' no description, ' . $missing_counts['tags'] . ' on an untagged entry, '
					. $every . ' all three',
			]);

			$this->printList(['lines'=>$lines]);

			return TRUE;
		}

			// Spaces of any width are blank, and so is &nbsp;.
		public function isBlank($args) {
			$text = str_ireplace('&nbsp;', ' ', (string)$args['text']);

			return trim($text) === '' || preg_match('/^[\s\p{Z}\p{Cf}]*$/u', $text) === 1;
		}

			// Printing
			// -----------------------------------------------

		public function printCheck($args) {
			print('  ' . str_pad($args['check'], 14) . $args['text'] . PHP_EOL);

			return TRUE;
		}

		public function printList($args) {
			$lines = $args['lines'];

			if($this->arguments['summary'] || !$lines) {
				return TRUE;
			}

			$shown = $this->arguments['all'] ? $lines : array_slice($lines, 0, $this->arguments['limit']);

			foreach($shown as $line) {
				print('    ' . $line . PHP_EOL);
			}

			if(count($shown) < count($lines)) {
				print('    Showing ' . count($shown) . ' of ' . count($lines) . '; --all for the rest.' . PHP_EOL);
			}

			print(PHP_EOL);

			return TRUE;
		}

		public function fileLine($file) {
			$entries = $file['entries'] ? 'entry ' . implode(', ', $file['entries']) : 'no row names it';

			return $this->shownPath(['path'=>$file['path']]) . "\t" . $this->formatBytes(['number'=>$file['size']]) . "\t" . $entries;
		}

		public function shownPath($args) {
			$path = $args['path'];
			$root = $this->siteDirectory();

			return $this->printable([
				'text'=>str_starts_with($path, $root) ? substr($path, strlen($root)) : $path,
			]);
		}

			// A file name may hold a tab, a newline or an escape sequence; a line of the report may not.
		public function printable($args) {
			return preg_replace('/[\x00-\x1F\x7F]/', '?', (string)$args['text']);
		}

			// Script-Level Functions
			// -----------------------------------------------

		public function bannerMessageText() {
			return 'Image File Checker';
		}

		public function confirmDomainText() {
			return 'Checking image files for: ';
		}
	}

?>
