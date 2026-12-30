<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			The require is made only when the trait is not yet declared, as
			UserAccountChecker does, because the tests load the engine first
			and a second require of a trait is fatal.  It keeps its own query
			helper for the same reason.
		*/

	if(!trait_exists('CLIAccess')) {
		clireq('traits/CLIAccess.php');
	}

	/*
		Unhealthy Association rows, on one site or all of them.

		An Association ties one entry to another -- a work to its author, a
		show to its artist -- and its Type and SubType say what the tie means.
		Nothing checked them.  The Edit page offers as choices whatever is
		already in the table, so a blank or a misspelling, once saved, is
		offered back to everyone after.  Reported, for each site:

		  blank type        no Type at all
		  blank subtype     no SubType, for a Type that needs one
		  unknown pair      a Type and SubType the site's list does not hold,
		                    with the known pair it resembles when it differs
		                    only by case or surrounding spaces
		  missing entry     an Entryid that names no entry
		  duplicate         the same Entryid, ChosenEntryid, Type and SubType
		                    as an earlier row

		The list of good pairs is configuration, AssociationPairs() in
		etc/ggcms/clonefrom/associations/pairs.php, so a site can add its own
		without a code change.  A ChosenEntryid that names no entry is
		check_orphan_entries.php's to report, not this tool's.

		Read-only: SELECT only, and it never fixes.  A repair is a file for
		import_entries.php, applied separately.
	*/

	class AssociationHealthChecker {
		use CLIAccess;

		public $arguments;
		public $db_link;

			// Every problem this reports, in the order it reports them
		const PROBLEMS = [
			'blank type',
			'blank subtype',
			'unknown pair',
			'missing entry',
			'duplicate',
		];

			// Entry Point
			// -----------------------------------------------

		public function checkAssociations() {
			$this->setArguments();

			if($this->arguments['help'] || (!$this->arguments['all'] && !$this->arguments['site'])) {
				return $this->printUsage();
			}

			$this->db_link = ggcms_mysqli();

			$sites = $this->getSites();

			if(!$sites) {
				print('No site matched.  Try --site=NAME, or --all.' . PHP_EOL);

				return FALSE;
			}

			$reports = [];

			foreach($sites as $site) {
				$pairs = $this->getPairs(['database'=>$site]);

				if($pairs === FALSE) {
					print('Could not read the list of good pairs for ' . $site . ' (etc/ggcms/clonefrom/associations/pairs.php).  Nothing checked.' . PHP_EOL);

					return FALSE;
				}

				$rows = $this->getRows(['database'=>$site]);

				$reports[] = [
					'site'=>$site,
					'associations'=>count($rows),
					'findings'=>$this->findProblems(['rows'=>$rows, 'pairs'=>$pairs]),
					'nosubtype'=>$this->countNoSubTypeNeeded(['rows'=>$rows, 'pairs'=>$pairs]),
				];
			}

			if($this->arguments['json']) {
				$this->printJSON(['reports'=>$reports]);
			} else {
				$this->printText(['reports'=>$reports]);
			}

			return TRUE;
		}

			// Arguments
			// -----------------------------------------------

		public function setArguments() {
			$this->arguments = [
				'site'=>[],
				'all'=>FALSE,
				'summary'=>FALSE,
				'json'=>FALSE,
				'help'=>FALSE,
			];

			foreach($this->argv as $argument) {
				if($argument === '--all') {
					$this->arguments['all'] = TRUE;
				} else if($argument === '--summary') {
					$this->arguments['summary'] = TRUE;
				} else if($argument === '--json') {
					$this->arguments['json'] = TRUE;
				} else if($argument === '--help' || $argument === '-h') {
					$this->arguments['help'] = TRUE;
				} else if(substr($argument, 0, 7) === '--site=') {
					$this->arguments['site'] = $this->listArgument(['value'=>substr($argument, 7)]);
				}
			}

			foreach($this->arguments['site'] as $index => $site) {
				$this->arguments['site'][$index] = preg_replace('/\.com$/', '', $site);
			}

			return TRUE;
		}

		public function listArgument($args) {
			return array_values(array_filter(array_map('trim', explode(',', $args['value'])), 'strlen'));
		}

		public function printUsage() {
			print('Unhealthy Association rows.  Reads only; never fixes.' . PHP_EOL . PHP_EOL);
			print('  check_associations.php --site=examplelib[,examplezine]   one site, or a few' . PHP_EOL);
			print('  check_associations.php --all                            every site' . PHP_EOL . PHP_EOL);
			print('  --summary   counts per site per problem, without the rows' . PHP_EOL);
			print('  --json      one object per site' . PHP_EOL . PHP_EOL);
			print('  Problems: blank type, blank subtype, unknown pair, missing entry, duplicate.' . PHP_EOL);
			print('  Good pairs: AssociationPairs() in etc/ggcms/clonefrom/associations/pairs.php.' . PHP_EOL);

			return TRUE;
		}

			// Sites
			// -----------------------------------------------

			/*
				A site is a database with an Association table and a
				com.<name>.php configuration, as UserAccountChecker has it,
				which keeps out clonefrom and the copies kept beside a site:
				they would report the same rows again.
			*/

		public function getSites() {
			$wanted = array_flip($this->arguments['site']);
			$sites = [];

			foreach($this->runQuery(['query'=>'SHOW DATABASES']) as $row) {
				$database = array_values($row)[0];

				if($database === 'clonefrom' || !preg_match('/^[a-z0-9_]+$/', $database)) {
					continue;
				}

				if($wanted && !isset($wanted[$database])) {
					continue;
				}

				if(!$this->isSiteDatabase(['database'=>$database]) || !$this->hasTable(['database'=>$database, 'table'=>'Association'])) {
					continue;
				}

				$sites[] = $database;
			}

			sort($sites);

			return $sites;
		}

		public function isSiteDatabase($args) {
			return is_file(GGCMS_CONFIG_DIR . 'com.' . $args['database'] . '.php');
		}

		public function hasTable($args) {
			$rows = $this->runQuery([
				'query'=>'SELECT COUNT(*) AS TableCount FROM information_schema.tables WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
				'values'=>[$args['database'], $args['table']],
			]);

			return (int)$rows[0]['TableCount'] > 0;
		}

			// The List of Good Pairs
			// -----------------------------------------------

			/*
				clonefrom's file, from the configuration directory, or from the
				engine's own etc/ when run from a checkout whose configuration
				repository does not carry it (deploy.sh copies the engine's
				etc/ggcms/ to the host before the site configuration).
			*/

		public function sharedPairsLocation() {
			$locations = [
				GGCMS_CONFIG_DIR . 'clonefrom/associations/pairs.php',
				rtrim(dirname(GGCMS_DIR, 4), '/') . '/etc/ggcms/clonefrom/associations/pairs.php',
			];

			foreach($locations as $location) {
				if(is_file($location)) {
					return $location;
				}
			}

			return FALSE;
		}

			/*
				Asked of a separate php process per site, as BackupTrait asks
				for NightlyDatabaseBackup(), because every domain override
				declares the same class name -- right for the engine, where one
				request serves one domain, and fatal here, where one process
				walks all of them.  The domain is taken to be <database>.com,
				as ChildTypeSwitches takes it.
			*/

		public function getPairs($args) {
			$shared_location = $this->sharedPairsLocation();

			if($shared_location === FALSE) {
				return FALSE;
			}

			$domain_location = GGCMS_CONFIG_DIR . 'com.' . $args['database'] . '/associations/pairs.php';

			$code = 'require ' . var_export($shared_location, TRUE) . '; $classname = "AbstractGlobals_Associations_pairs";';

			if(is_file($domain_location)) {
				$code .= ' require ' . var_export($domain_location, TRUE) . '; $classname .= "_override";';
			}

			$code .= ' $globals = new $classname; print(json_encode($globals->AssociationPairs()));';

			$output = [];
			$exit_code = 0;

			exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>/dev/null', $output, $exit_code);

			$pairs = json_decode(implode('', $output), TRUE);

			if($exit_code !== 0 || !is_array($pairs)) {
				return FALSE;
			}

			return $pairs;
		}

			// Rows
			// -----------------------------------------------

		public function getRows($args) {
			$q = '`' . $args['database'] . '`';

			return $this->runQuery([
				'query'=>'SELECT a.id, a.Entryid, a.ChosenEntryid, a.Type, a.SubType,
					e.id AS EntryFound, e.Title AS EntryTitle, e.Code AS EntryCode,
					c.Title AS ChosenTitle, c.Code AS ChosenCode
					FROM ' . $q . '.Association AS a
					LEFT JOIN ' . $q . '.Entry AS e ON e.id = a.Entryid
					LEFT JOIN ' . $q . '.Entry AS c ON c.id = a.ChosenEntryid
					ORDER BY a.id',
			]);
		}

			// Judgement
			// -----------------------------------------------

			/*
				Kept apart from the queries so it can be tested without a
				database.  Returns one finding per problem per row: a row with
				a blank Type and a missing entry is two findings.
			*/

		public function findProblems($args) {
			$rows = $args['rows'];
			$pairs = $args['pairs'];

			$findings = [];
			$seen = [];

			foreach($rows as $row) {
				$pair_problem = $this->pairProblem(['row'=>$row, 'pairs'=>$pairs]);

				if($pair_problem) {
					$findings[] = $this->finding(['row'=>$row] + $pair_problem);
				}

				if(empty($row['EntryFound'])) {
					$findings[] = $this->finding(['row'=>$row, 'problem'=>'missing entry', 'note'=>'Entryid ' . (int)$row['Entryid'] . ' names no entry']);
				}

				$key = implode("\0", [(int)$row['Entryid'], (int)$row['ChosenEntryid'], (string)$row['Type'], (string)$row['SubType']]);

				if(isset($seen[$key])) {
					$findings[] = $this->finding(['row'=>$row, 'problem'=>'duplicate', 'note'=>'the same as association ' . $seen[$key]]);
				} else {
					$seen[$key] = (int)$row['id'];
				}
			}

			return $findings;
		}

			/*
				What, if anything, is wrong with a row's Type and SubType, or
				FALSE.  A blank Type says nothing else about the pair, so it is
				the only problem reported for it.
			*/

		public function pairProblem($args) {
			$row = $args['row'];
			$pairs = $args['pairs'];

			$type = (string)$row['Type'];
			$subtype = (string)$row['SubType'];

			if(trim($type) === '') {
				return ['problem'=>'blank type'];
			}

			if(isset($pairs[$type]) && in_array($subtype, $pairs[$type], TRUE)) {
				return FALSE;
			}

			if(trim($subtype) === '' && isset($pairs[$type])) {
				return ['problem'=>'blank subtype', 'note'=>$type . ' needs a SubType'];
			}

			$near = $this->nearPair(['type'=>$type, 'subtype'=>$subtype, 'pairs'=>$pairs]);

			return [
				'problem'=>'unknown pair',
				'note'=>$near ? 'looks like ' . $this->describePair($near) : 'not in the list of good pairs',
			];
		}

			/*
				The known pair a row's pair matches once case and surrounding
				spaces are set aside, or FALSE.
			*/

		public function nearPair($args) {
			$type = mb_strtolower(trim($args['type']));
			$subtype = mb_strtolower(trim($args['subtype']));

			foreach($args['pairs'] as $known_type => $known_subtypes) {
				if(mb_strtolower(trim($known_type)) !== $type) {
					continue;
				}

				foreach($known_subtypes as $known_subtype) {
					if(mb_strtolower(trim($known_subtype)) === $subtype) {
						return ['Type'=>$known_type, 'SubType'=>$known_subtype];
					}
				}
			}

			return FALSE;
		}

			/*
				Rows that are healthy only because their Type needs no SubType,
				counted so the summary shows the rule was applied rather than
				the rows overlooked.
			*/

		public function countNoSubTypeNeeded($args) {
			$count = 0;

			foreach($args['rows'] as $row) {
				$type = (string)$row['Type'];

				if(trim($type) !== '' && (string)$row['SubType'] === '' && isset($args['pairs'][$type]) && in_array('', $args['pairs'][$type], TRUE)) {
					$count++;
				}
			}

			return $count;
		}

		public function finding($args) {
			$row = $args['row'];

			return [
				'problem'=>$args['problem'],
				'id'=>(int)$row['id'],
				'pair'=>$this->describePair(['Type'=>$row['Type'], 'SubType'=>$row['SubType']]),
				'entry'=>$this->describeEntry(['id'=>$row['Entryid'], 'title'=>$row['EntryTitle'] ?? NULL, 'code'=>$row['EntryCode'] ?? NULL]),
				'chosen'=>$this->describeEntry(['id'=>$row['ChosenEntryid'], 'title'=>$row['ChosenTitle'] ?? NULL, 'code'=>$row['ChosenCode'] ?? NULL]),
				'note'=>$args['note'] ?? '',
			];
		}

			/*
				Blank shown as (blank), and a value with surrounding spaces in
				quotes, so "Author " can be told from "Author" in the output.
			*/

		public function describePair($args) {
			$parts = [];

			foreach([(string)$args['Type'], (string)$args['SubType']] as $value) {
				if($value === '') {
					$parts[] = '(blank)';
				} else if(trim($value) !== $value) {
					$parts[] = '"' . $value . '"';
				} else {
					$parts[] = $value;
				}
			}

			return implode('/', $parts);
		}

		public function describeEntry($args) {
			$id = (int)$args['id'];

			if($args['title'] === NULL && $args['code'] === NULL) {
				return 'entry ' . $id . ' (none)';
			}

			return 'entry ' . $id . ' "' . $this->oneLine(['text'=>$args['title']]) . '" (' . $this->oneLine(['text'=>$args['code']]) . ')';
		}

		public function oneLine($args) {
			return str_replace(["\r", "\n", "\t"], ' ', (string)$args['text']);
		}

		public function countProblems($args) {
			$counts = array_fill_keys(self::PROBLEMS, 0);

			foreach($args['findings'] as $finding) {
				$counts[$finding['problem']]++;
			}

			return $counts;
		}

			// Output
			// -----------------------------------------------

			/*
				Most sites hold no associations at all, and a line of zeros
				for each would bury the few that do, so they share one line.
			*/

		public function printText($args) {
			$total = 0;
			$empty = [];

			foreach($args['reports'] as $report) {
				if($report['associations'] === 0) {
					$empty[] = $report['site'];

					continue;
				}

				$counts = $this->countProblems(['findings'=>$report['findings']]);
				$found = count($report['findings']);
				$total += $found;

				$parts = [];

				foreach($counts as $problem => $count) {
					$parts[] = $problem . ' ' . $count;
				}

				print($report['site'] . ': ' . $report['associations'] . ' association(s); ' . implode(', ', $parts) . PHP_EOL);

				if($report['nosubtype']) {
					print('  healthy with no SubType, by the list of good pairs: ' . $report['nosubtype'] . PHP_EOL);
				}

				if($this->arguments['summary']) {
					continue;
				}

				foreach($report['findings'] as $finding) {
					print('  ' . $finding['problem'] . ': association ' . $finding['id'] . ', ' . $finding['pair'] . ', '
						. $finding['entry'] . ' -> ' . $finding['chosen'] . ($finding['note'] !== '' ? ' -- ' . $finding['note'] : '') . PHP_EOL);
				}
			}

			if($empty) {
				print('No associations: ' . implode(', ', $empty) . PHP_EOL);
			}

			print(PHP_EOL . count($args['reports']) . ' site(s) checked; ' . $total . ' finding(s).' . PHP_EOL);

			return TRUE;
		}

		public function printJSON($args) {
			$output = [];

			foreach($args['reports'] as $report) {
				$site = [
					'site'=>$report['site'],
					'associations'=>$report['associations'],
					'counts'=>$this->countProblems(['findings'=>$report['findings']]),
					'nosubtype'=>$report['nosubtype'],
				];

				if(!$this->arguments['summary']) {
					$site['findings'] = $report['findings'];
				}

				$output[] = $site;
			}

			print(json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL);

			return TRUE;
		}

			// Queries
			// -----------------------------------------------

		public function runQuery($args) {
			$values = $args['values'] ?? [];

			if(!$values) {
				$result = $this->db_link->query($args['query']);

				return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
			}

			$statement = $this->db_link->prepare($args['query']);
			$statement->bind_param(str_repeat('s', count($values)), ...array_map('strval', $values));
			$statement->execute();
			$result = $statement->get_result();

			return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
		}
	}

?>
