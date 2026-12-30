<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	clireq('traits/DBAccess.php');
	clireq('traits/DomainValidation.php');
	clireq('traits/CLIAccess.php');
	clireq('traits/TitleFaults.php');

	/*
		Entries whose title, list title or code looks wrong, each with why.
		traits/TitleFaults.php holds the checks and what each one looks for.

		It reads and reports.  Every query is a SELECT, and there is no flag
		that changes an entry.
	*/

	class TitleChecker {
		use DBAccess;
		use DomainValidation;
		use CLIAccess;
		use TitleFaults;

		public $arguments;

			// Entry Point
			// -----------------------------------------------

		public function checkTitles() {
			if(!$this->setArguments()) {
				$this->printUsage();

				return FALSE;
			}

			if($this->arguments['help']) {
				return $this->printUsage();
			}

			$this->bannerMessage();

			$passed = TRUE;

			foreach($this->arguments['all_sites'] ? $this->everySite() : [$this->arguments['site']] as $domain) {
				$this->domain = $domain;
				$this->host = explode('.', $domain)[0];

				print($domain . PHP_EOL);

				$passed = $this->checkSite() && $passed;

				print(PHP_EOL);
			}

			return $passed;
		}

		public function bannerMessageText() {
			return 'Title Checker';
		}

			// Arguments
			// -----------------------------------------------

			// Each check, and what its count is of.
		public function checkNames() {
			return [
				'trailing-article'=>'titles with an article after them, or ending in one',
				'subtitle-in-title'=>'titles a colon or full stop splits, with no subtitle',
				'title-in-body'=>'texts that begin with their own title',
				'numbered-chapter'=>'titles with a padded number',
				'curly-quotes'=>'list titles with curly quote marks',
				'empty-list-title'=>'blank list titles',
				'code-length'=>'codes too long or malformed',
				'author-in-title'=>'titles that name their own author',
				'lost-letters'=>'titles missing characters',
			];
		}

			/*
				An argument it doesn't know stops it: --check=title, ignored,
				would print nothing, which reads as a clean bill.
			*/

		public function setArguments() {
			$arguments = [
				'checks'=>array_keys($this->checkNames()),
				'site'=>'',
				'all_sites'=>FALSE,
				'limit'=>10,
				'all'=>FALSE,
				'summary'=>FALSE,
				'published'=>FALSE,
				'with_subtitle'=>FALSE,
				'max_code_length'=>0,
				'help'=>FALSE,
			];

			$sites = [];
			$refused = [];

			foreach(array_slice($this->argv, 1) as $argument) {
				if($argument === '--all-sites') {
					$arguments['all_sites'] = TRUE;
				} else if($argument === '--all') {
					$arguments['all'] = TRUE;
				} else if($argument === '--summary') {
					$arguments['summary'] = TRUE;
				} else if($argument === '--published') {
					$arguments['published'] = TRUE;
				} else if($argument === '--with-subtitle') {
					$arguments['with_subtitle'] = TRUE;
				} else if($argument === '--help' || $argument === '-h') {
					$arguments['help'] = TRUE;
				} else if(str_starts_with($argument, '--check=')) {
					$arguments['checks'] = explode(',', substr($argument, 8));

					if(array_diff($arguments['checks'], array_keys($this->checkNames()))) {
						$refused[] = $argument;
					}
				} else if(preg_match('/^--limit=([1-9][0-9]{0,6})$/D', $argument, $match)) {
					$arguments['limit'] = (int)$match[1];
				} else if(preg_match('/^--max-code-length=([1-9][0-9]{0,2})$/D', $argument, $match)) {
					$arguments['max_code_length'] = (int)$match[1];
				} else if(str_starts_with($argument, '--site=')) {
					$sites[] = substr($argument, 7);
				} else if(!str_starts_with($argument, '-') && strlen($argument)) {
					$sites[] = $argument;
				} else {
					$refused[] = $argument;
				}
			}

			if(!$arguments['help'] && !$refused) {
				if(!$sites && !$arguments['all_sites']) {
					print('No site named.' . PHP_EOL);

					$this->arguments = $arguments;

					return FALSE;
				} else if(count($sites) !== ($arguments['all_sites'] ? 0 : 1)) {
					$refused[] = implode(' ', $sites) . ' (one site, or --all-sites)';
				} else if($sites && !($arguments['site'] = $this->configuredSite(['name'=>$sites[0]]))) {
					$refused[] = $sites[0] . ' (no such site is configured)';
				}
			}

				// Seventeen sites' lists are nobody's reading; one site's are asked for by name.
			if($arguments['all_sites']) {
				$arguments['summary'] = TRUE;
			}

			$this->arguments = $arguments;

			foreach($refused as $argument) {
				print('Not understood: ' . $this->printable(['text'=>$argument]) . PHP_EOL);
			}

			return !$refused;
		}

		public function printUsage() {
			print(PHP_EOL);
			print('GGCMS - Title Checker' . PHP_EOL . PHP_EOL);
			print('  check_titles.php --site=SITE|--all-sites [--check=CHECK[,CHECK]] [--summary]' . PHP_EOL);
			print('                   [--limit=10] [--all] [--published] [--with-subtitle]' . PHP_EOL);
			print('                   [--max-code-length=N]' . PHP_EOL . PHP_EOL);

			foreach($this->checkNames() as $check=>$description) {
				print('  ' . str_pad($check, 19) . $description . PHP_EOL);
			}

			print(PHP_EOL);
			print('  --site=               revoltlib or revoltlib.com' . PHP_EOL);
			print('  --all-sites           every site, counts only' . PHP_EOL);
			print('  --summary             counts without the lists' . PHP_EOL);
			print('  --limit=N             lines in each list, 10 by default; --all for every one' . PHP_EOL);
			print('  --published           leave out unpublished entries' . PHP_EOL);
			print('  --with-subtitle       subtitle-in-title: also titles whose subtitle is filled' . PHP_EOL);
			print('  --max-code-length=N   instead of the site\'s MaxEntryCodeLength()' . PHP_EOL . PHP_EOL);
			print('  Reads and reports.  Nothing is changed.' . PHP_EOL . PHP_EOL);

			return TRUE;
		}

			// Sites
			// -----------------------------------------------

		public function everySite() {
			$sites = [];

			foreach(glob(GGCMS_CONFIG_DIR . '*.*.php') as $file) {
				$sites[] = $this->reversedDomain(['domain'=>basename($file, '.php')]);
			}

			sort($sites);

			return $sites;
		}

		public function reversedDomain($args) {
			return implode('.', array_reverse(explode('.', $args['domain'])));
		}

		public function configuredSite($args) {
			$name = strtolower($args['name']);

			foreach($this->everySite() as $domain) {
				if($name === $domain || $name === explode('.', $domain)[0]) {
					return $domain;
				}
			}

			return '';
		}

			/*
				The site's own MaxEntryCodeLength(), or clonefrom's, or 80 where
				neither file has one yet.  The files are read, not loaded, for the
				reason in traits/ChildTypeSwitches.php: every site's declares the
				same class, and --all-sites reads them all.
			*/

		public function maximumCodeLength() {
			if($this->arguments['max_code_length']) {
				return $this->arguments['max_code_length'];
			}

			foreach([$this->reversedDomain(['domain'=>$this->domain]) . '.php', 'clonefrom.php'] as $file) {
				$path = GGCMS_CONFIG_DIR . $file;

				if(is_file($path) && preg_match('/function\s+MaxEntryCodeLength\s*\(\s*\)\s*\{\s*return\s+([0-9]+)\s*;/i', php_strip_whitespace($path), $match)) {
					return (int)$match[1];
				}
			}

			return 80;
		}

			/*
				Returns FALSE when something wanted couldn't be read, so a timer
				hears of it.  The checks that could be made still are.
			*/

		public function checkSite() {
			$passed = TRUE;
			$checks = $this->arguments['checks'];

			try {
				$this->setMySQLArgs();
				$this->db_link->set_charset('utf8mb4');

				$entries = $this->loadEntries();
			} catch(mysqli_sql_exception $error) {
				print('  Database not read: ' . $error->getMessage() . PHP_EOL);

				return FALSE;
			}

			print('  ' . ($this->arguments['published'] ? 'Published entries' : 'Entries') . ' read: ' . number_format(count($entries)) . PHP_EOL);

			$clear = [];

			foreach(array_keys($this->checkNames()) as $check) {
				if(!in_array($check, $checks, TRUE)) {
					continue;
				}

				try {
					$findings = $this->findingsFor(['check'=>$check, 'entries'=>$entries]);

					if($findings) {
						$this->reportCheck(['check'=>$check, 'entries'=>$entries, 'findings'=>$findings]);
					} else {
						$clear[] = $check;
					}
				} catch(mysqli_sql_exception $error) {
					print('  ' . str_pad($check, 19) . 'not read: ' . $error->getMessage() . PHP_EOL);

					$passed = FALSE;
				}
			}

			if($clear) {
				print('  Nothing found: ' . implode(', ', $clear) . PHP_EOL);
			}

			return $passed;
		}

			// Reading
			// -----------------------------------------------

		public function loadEntries() {
			$query = 'SELECT id, Title, Subtitle, ListTitle, Code, Publish FROM Entry';

			if($this->arguments['published']) {
				$query .= ' WHERE Publish = 1';
			}

			return array_column($this->runQuery(['query'=>$query . ' ORDER BY id']), NULL, 'id');
		}

		public function loadAuthors() {
			$rows = $this->runQuery([
				'query'=>"SELECT DISTINCT a.Entryid, p.id, p.Title, p.ListTitle FROM Association AS a
					JOIN Entry AS p ON p.id = a.ChosenEntryid
					WHERE a.Type = 'Author' OR a.SubType = 'Author' ORDER BY a.Entryid, p.id",
			]);

			$authors = [];

			foreach($rows as $row) {
				$authors[$row['Entryid']][] = $row;
			}

			return $authors;
		}

			/*
				The opening of every text, some hundreds at a time.  RevoltLib's
				run to 400 megabytes, and a title is looked for only at the top.
			*/

		public function findTitlesInBodies($args) {
			$entries = $args['entries'];
			$findings = [];
			$last = 0;

			while($rows = $this->runQuery([
				'query'=>'SELECT id, Entryid, LEFT(Text, 3000) AS Opening FROM TextBody WHERE id > ' . (int)$last . ' ORDER BY id LIMIT 500',
			])) {
				foreach($rows as $row) {
					$entry = $entries[$row['Entryid']] ?? FALSE;

					if($entry && !isset($findings[$entry['id']])) {
						$reasons = $this->titleInBody(['entry'=>$entry, 'opening'=>$row['Opening']]);

						if($reasons) {
							$findings[$entry['id']] = $reasons;
						}
					}
				}

				$last = end($rows)['id'];
			}

			ksort($findings);

			return $findings;
		}

			// Checking
			// -----------------------------------------------

			// Entry id to the reasons it is suspect.
		public function findingsFor($args) {
			$check = $args['check'];

			if($check === 'title-in-body') {
				return $this->findTitlesInBodies($args);
			}

			$authors = $check === 'author-in-title' ? $this->loadAuthors() : [];
			$maximum = $check === 'code-length' ? $this->maximumCodeLength() : 0;
			$findings = [];

			foreach($args['entries'] as $id=>$entry) {
				$reasons = match($check) {
					'trailing-article'=>$this->trailingArticle(['entry'=>$entry]),
					'subtitle-in-title'=>$this->subtitleInTitle(['entry'=>$entry]),
					'numbered-chapter'=>$this->numberedChapter(['entry'=>$entry]),
					'curly-quotes'=>$this->curlyQuotes(['entry'=>$entry]),
					'empty-list-title'=>$this->emptyListTitle(['entry'=>$entry]),
					'code-length'=>$this->codeLength(['entry'=>$entry, 'maximum'=>$maximum, 'domain'=>$this->domain]),
					'author-in-title'=>$this->authorInTitle(['entry'=>$entry, 'authors'=>$authors[$id] ?? []]),
					'lost-letters'=>$this->lostLetters(['entry'=>$entry]),
				};

				if($reasons) {
					$findings[$id] = $reasons;
				}
			}

			return $findings;
		}

			// Reporting
			// -----------------------------------------------

		public function reportCheck($args) {
			$check = $args['check'];
			$entries = $args['entries'];
			$findings = $args['findings'];
			$note = '';

				// Nothing can move into a subtitle that is filled, so those are counted and not listed.
			if($check === 'subtitle-in-title' && !$this->arguments['with_subtitle']) {
				$movable = array_filter($findings, fn($id) => $this->storedText(['text'=>$entries[$id]['Subtitle']]) === '', ARRAY_FILTER_USE_KEY);

				if(count($movable) < count($findings)) {
					$note = '; ' . number_format(count($findings) - count($movable)) . ' more have a subtitle already, --with-subtitle for those';
				}

				$findings = $movable;
			}

			if($check === 'code-length') {
				$note = ', the longest allowed being ' . $this->maximumCodeLength();
			}

			$description = $this->checkNames()[$check];

			if($check === 'subtitle-in-title' && $this->arguments['with_subtitle']) {
				$description = 'titles a colon or full stop splits, with a subtitle or without';
			}

			print('  ' . str_pad($check, 19) . number_format(count($findings)) . ' ' . $description . $note . PHP_EOL);

			if($this->arguments['summary']) {
				return TRUE;
			}

			$shown = $this->arguments['all'] ? $findings : array_slice($findings, 0, $this->arguments['limit'], TRUE);

			foreach($shown as $id=>$reasons) {
				$entry = $entries[$id];

				print('    ' . $id . "\t" . $this->printable(['text'=>$entry['Title']])
					. ($entry['Publish'] ? '' : ' (unpublished)')
					. ($check === 'code-length' ? "\t" . $this->printable(['text'=>$entry['Code']]) : '')
					. "\t" . $this->printable(['text'=>implode('; ', $reasons)]) . PHP_EOL);
			}

			if(count($shown) < count($findings)) {
				print('    Showing ' . count($shown) . ' of ' . number_format(count($findings)) . '; --all for the rest.' . PHP_EOL);
			}

			return TRUE;
		}

			// A tab or a control character in a title would break the line it is printed on.
		public function printable($args) {
			return trim(preg_replace('/[\p{Cc}\s]+/u', ' ', mb_scrub((string)$args['text'], 'UTF-8')));
		}
	}

?>
