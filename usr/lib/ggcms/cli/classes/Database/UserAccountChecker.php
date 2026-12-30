<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			Each require is made only when its name is not yet declared, as
			ChildRecordCoverage does, because the tests load the engine first
			and a second require of a trait or function is fatal.  It keeps its
			own link and query helpers for the same reason.
		*/

	if(!function_exists('arr2textTable')) {
		depreq('arr2textTable/arr2textTable.php');
	}

	if(!trait_exists('CLIAccess')) {
		clireq('traits/CLIAccess.php');
	}

	/*
		Duplicate and broken user accounts, on one site or all of them.

		RevoltLib had two pairs of accounts with the same email address, each
		pair made in the same second (28 Nov 2020, 22 Oct 2021).  Google
		sign-in looked the address up and then inserted, and nothing stopped
		two requests arriving together from both finding nothing and both
		inserting.  This finds such pairs, says how each came about, and with
		--merge moves everything one account owns onto the other.

		Reported, for each site:

		  duplicate emails      the same address, ignoring case
		  duplicate usernames   the same username, ignoring case
		  no name               neither a username nor an email address
		  cannot sign in        neither a password nor an email Google could
		                        sign in with
		  orphans               votes, comments, sessions and the rest whose
		                        account is gone

		Nothing is written without --apply, and --apply only merges.  No email
		address is printed: accounts are named by id, so the output can go
		into a review or a log.
	*/

	class UserAccountChecker {
		use CLIAccess;

		public $arguments;
		public $db_link;

			// Seconds apart within which two accounts with one address were
			// made together: a double sign-in rather than a person signing up twice
		const TOGETHER_SECONDS = 5;

			// Entry Point
			// -----------------------------------------------

		public function checkUserAccounts() {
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

			if($this->arguments['merge']) {
				if(count($sites) !== 1) {
					print('--merge needs exactly one --site.' . PHP_EOL);

					return FALSE;
				}

				return $this->merge(['database'=>$sites[0]]);
			}

			$found = 0;

			foreach($sites as $site) {
				$found += $this->reportSite(['database'=>$site]);
			}

			print(PHP_EOL . count($sites) . ' site(s) checked; ' . $found . ' finding(s).' . PHP_EOL);

			return TRUE;
		}

			// Arguments
			// -----------------------------------------------

		public function setArguments() {
			$this->arguments = [
				'site'=>[],
				'all'=>FALSE,
				'merge'=>[],
				'apply'=>FALSE,
				'help'=>FALSE,
			];

			foreach($this->argv as $argument) {
				if($argument === '--all') {
					$this->arguments['all'] = TRUE;
				} else if($argument === '--apply') {
					$this->arguments['apply'] = TRUE;
				} else if($argument === '--help' || $argument === '-h') {
					$this->arguments['help'] = TRUE;
				} else if(substr($argument, 0, 7) === '--site=') {
					$this->arguments['site'] = $this->listArgument(['value'=>substr($argument, 7)]);
				} else if(substr($argument, 0, 8) === '--merge=') {
					$ids = array_map('intval', $this->listArgument(['value'=>substr($argument, 8)]));

					if(count($ids) === 2 && $ids[0] > 0 && $ids[1] > 0 && $ids[0] !== $ids[1]) {
						$this->arguments['merge'] = ['keep'=>$ids[0], 'drop'=>$ids[1]];
					} else {
						print('--merge takes two different account ids: --merge=KEEPID,DROPID' . PHP_EOL);
						$this->arguments['help'] = TRUE;
					}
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
			print('Duplicate and broken user accounts.' . PHP_EOL . PHP_EOL);
			print('  check_user_accounts.php --site=revoltlib[,earthfluent]   one site, or a few' . PHP_EOL);
			print('  check_user_accounts.php --all                           every site' . PHP_EOL);
			print('  check_user_accounts.php --site=revoltlib --merge=KEEPID,DROPID [--apply]' . PHP_EOL . PHP_EOL);
			print('  --merge   moves everything DROPID owns onto KEEPID and deletes DROPID.' . PHP_EOL);
			print('            A dry run unless --apply is given.' . PHP_EOL . PHP_EOL);
			print('  Accounts are named by id; no email address is printed.' . PHP_EOL);

			return TRUE;
		}

			// Sites
			// -----------------------------------------------

			/*
				A site is a database with a User table and a com.<name>.php
				configuration, as ClonefromPush has it, which keeps out
				clonefrom and the copies kept beside a site (revoltlib_j4):
				they would report the same pairs again.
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

				if(!$this->isSiteDatabase(['database'=>$database]) || !$this->hasTable(['database'=>$database, 'table'=>'User'])) {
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

		public function hasColumn($args) {
			$rows = $this->runQuery([
				'query'=>'SELECT COUNT(*) AS ColumnCount FROM information_schema.columns WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
				'values'=>[$args['database'], $args['table'], $args['column']],
			]);

			return (int)$rows[0]['ColumnCount'] > 0;
		}

			/*
				Every table that names an account, and the column that does.
				A row with 0 there belongs to nobody on purpose (an anonymous
				suggestion), so it is never an orphan.

				RecordChange is left out: its Userid holds the UserSession id,
				not the account's (ChangeRecordsBackup writes user_session['id']),
				so it reaches an account through its session, which a merge
				moves.  Counted as accounts, RevoltLib's 23,885 change records
				all looked orphaned.
			*/

		public function ownerTables() {
			return [
				'UserSession'=>'Userid',
				'UserAdmin'=>'Userid',
				'LikeDislike'=>'Userid',
				'Comment'=>'Userid',
				'Suggestion'=>'Userid',
				'UserHiddenHouseAd'=>'Userid',
				'UserTrustedDevice'=>'Userid',
				'EntryPermission'=>'Userid',
				'UserPermission'=>'Usernameid',
			];
		}

		public function presentOwnerTables($args) {
			$tables = [];

			foreach($this->ownerTables() as $table => $column) {
				if($this->hasTable(['database'=>$args['database'], 'table'=>$table])) {
					$tables[$table] = $column;
				}
			}

			return $tables;
		}

			// One Site
			// -----------------------------------------------

		public function reportSite($args) {
			$database = $args['database'];
			$q = '`' . $database . '`';
			$owner_tables = $this->presentOwnerTables(['database'=>$database]);

			$accounts = $this->runQuery([
				'query'=>'SELECT id, Username, EmailAddress, PasswordHash, HEX(Password) AS PasswordHex, OriginalCreationDate FROM ' . $q . '.User ORDER BY id',
			]);

			$findings = $this->findProblems([
				'accounts'=>$accounts,
				'owned'=>$this->ownedCounts(['database'=>$database, 'tables'=>$owner_tables]),
				'admins'=>$this->adminIds(['database'=>$database, 'tables'=>$owner_tables]),
				'orphans'=>$this->orphanCounts(['database'=>$database, 'tables'=>$owner_tables]),
			]);

			print($database . ': ' . count($accounts) . ' account(s)' . ($findings ? '' : ', nothing found') . PHP_EOL);

			foreach($findings as $finding) {
				print('  ' . $finding . PHP_EOL);
			}

			return count($findings);
		}

			/*
				The judgement, kept apart from the queries so it can be tested
				without a database.  Returns one line per finding.
			*/

		public function findProblems($args) {
			$accounts = $args['accounts'];
			$owned = $args['owned'];
			$admins = $args['admins'];
			$orphans = $args['orphans'];

			$findings = [];

			foreach(['EmailAddress'=>'email', 'Username'=>'username'] as $field => $noun) {
				foreach($this->groupDuplicates(['accounts'=>$accounts, 'field'=>$field]) as $group) {
					$findings[] = $this->describeDuplicates(['group'=>$group, 'noun'=>$noun, 'owned'=>$owned, 'admins'=>$admins]);
				}
			}

			foreach($accounts as $account) {
				$has_name = trim((string)$account['Username']) !== '';
				$has_email = trim((string)$account['EmailAddress']) !== '';

				if(!$has_name && !$has_email) {
					$findings[] = 'no name: account ' . $account['id'] . ' has neither a username nor an email address';
				} else if(!$this->hasPassword(['account'=>$account]) && !$this->isGoogleShaped(['email'=>$account['EmailAddress']])) {
					$findings[] = 'cannot sign in: account ' . $account['id'] . ' has no password and no email address Google could sign in with';
				}
			}

			foreach($orphans as $table => $count) {
				if($count > 0) {
					$findings[] = 'orphans: ' . $count . ' ' . $table . ' row(s) belong to an account that is gone';
				}
			}

			return $findings;
		}

		public function groupDuplicates($args) {
			$groups = [];

			foreach($args['accounts'] as $account) {
				$key = mb_strtolower(trim((string)$account[$args['field']]));

				if($key !== '') {
					$groups[$key][] = $account;
				}
			}

			return array_values(array_filter($groups, function($group) { return count($group) > 1; }));
		}

		public function describeDuplicates($args) {
			$group = $args['group'];

			$parts = [];
			$times = [];

			foreach($group as $account) {
				$id = (int)$account['id'];
				$owns = [];

				foreach($args['owned'][$id] ?? [] as $table => $count) {
					if($count > 0) {
						$owns[] = $count . ' ' . $table;
					}
				}

				if(isset($args['admins'][$id])) {
					$owns[] = 'admin';
				}

				$parts[] = 'account ' . $id . ' (made ' . $account['OriginalCreationDate'] . '; ' . ($owns ? implode(', ', $owns) : 'owns nothing') . ')';
				$times[] = strtotime($account['OriginalCreationDate']);
			}

			$line = 'duplicate ' . $args['noun'] . ': ' . implode(' and ', $parts);

			if(max($times) - min($times) <= self::TOGETHER_SECONDS) {
				$line .= ' -- made together: double sign-in';
			}

			$keep = $this->suggestKeep(['group'=>$group, 'owned'=>$args['owned']]);
			$drops = array_diff(array_map(function($account) { return (int)$account['id']; }, $group), [$keep]);

			foreach($drops as $drop) {
				$line .= PHP_EOL . '    to merge: --merge=' . $keep . ',' . $drop;
			}

			return $line;
		}

			/*
				Which account of a pair to keep, by the job's default: the one
				with a session, and the older if neither or both have one.
			*/

		public function suggestKeep($args) {
			$group = $args['group'];

			usort($group, function($a, $b) use ($args) {
				$a_session = ($args['owned'][(int)$a['id']]['UserSession'] ?? 0) > 0;
				$b_session = ($args['owned'][(int)$b['id']]['UserSession'] ?? 0) > 0;

				if($a_session !== $b_session) {
					return $a_session ? -1 : 1;
				}

				return (int)$a['id'] <=> (int)$b['id'];
			});

			return (int)$group[0]['id'];
		}

		public function hasPassword($args) {
			$account = $args['account'];

			if(trim((string)($account['PasswordHash'] ?? '')) !== '') {
				return TRUE;
			}

				// The column's default is '0' and 31 zero bytes, and an account
				// never given a password holds that or nothing
			$hex = strtoupper((string)($account['PasswordHex'] ?? ''));

			return trim($hex, '0') !== '' && $hex !== '3' . str_repeat('0', 63);
		}

		public function isGoogleShaped($args) {
			return (bool)preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', trim((string)$args['email']));
		}

			// Counts
			// -----------------------------------------------

		public function ownedCounts($args) {
			$q = '`' . $args['database'] . '`';
			$owned = [];

			foreach($args['tables'] as $table => $column) {
				if($table === 'UserAdmin') {
					continue;
				}

				foreach($this->runQuery(['query'=>'SELECT ' . $column . ' AS Owner, COUNT(*) AS RowCount FROM ' . $q . '.' . $table . ' WHERE ' . $column . ' <> 0 GROUP BY ' . $column]) as $row) {
					$owned[(int)$row['Owner']][$table] = (int)$row['RowCount'];
				}
			}

			return $owned;
		}

		public function adminIds($args) {
			if(!isset($args['tables']['UserAdmin'])) {
				return [];
			}

			$admins = [];

			foreach($this->runQuery(['query'=>'SELECT DISTINCT Userid FROM `' . $args['database'] . '`.UserAdmin']) as $row) {
				$admins[(int)$row['Userid']] = TRUE;
			}

			return $admins;
		}

		public function orphanCounts($args) {
			$q = '`' . $args['database'] . '`';
			$orphans = [];

			foreach($args['tables'] as $table => $column) {
				$rows = $this->runQuery([
					'query'=>'SELECT COUNT(*) AS Orphans FROM ' . $q . '.' . $table . ' t LEFT JOIN ' . $q . '.User u ON u.id = t.' . $column . ' WHERE t.' . $column . ' <> 0 AND u.id IS NULL',
				]);

				$orphans[$table] = (int)$rows[0]['Orphans'];
			}

			return $orphans;
		}

			// Merge
			// -----------------------------------------------

			/*
				Everything the dropped account owns moves to the kept one, in
				one transaction, then the dropped account is deleted.  Where
				both hold a row that may exist only once -- a vote on the same
				entry, an admin row, a hidden house ad -- the kept account's row
				stays, a vote keeps the earlier of the two first dates, and the
				dropped account's copy goes.  An address or username the kept
				account lacks is copied over once the dropped account is gone.
			*/

		public function merge($args) {
			$database = $args['database'];
			$q = '`' . $database . '`';
			$keep = $this->arguments['merge']['keep'];
			$drop = $this->arguments['merge']['drop'];
			$apply = $this->arguments['apply'];

			$accounts = $this->runQuery([
				'query'=>'SELECT id, Username, EmailAddress FROM ' . $q . '.User WHERE id IN (?, ?)',
				'values'=>[$keep, $drop],
			]);

			$by_id = [];

			foreach($accounts as $account) {
				$by_id[(int)$account['id']] = $account;
			}

			if(!isset($by_id[$keep]) || !isset($by_id[$drop])) {
				print($database . ': account ' . (isset($by_id[$keep]) ? $drop : $keep) . ' does not exist.  Nothing done.' . PHP_EOL);

				return FALSE;
			}

			$statements = $this->mergeStatements([
				'database'=>$database,
				'keep'=>$keep,
				'drop'=>$drop,
				'keepaccount'=>$by_id[$keep],
				'dropaccount'=>$by_id[$drop],
				'tables'=>$this->presentOwnerTables(['database'=>$database]),
				'likeactive'=>$this->hasColumn(['database'=>$database, 'table'=>'LikeDislike', 'column'=>'Active']),
			]);

			print($database . ': merge account ' . $drop . ' into account ' . $keep . ($apply ? '' : ' (dry run)') . PHP_EOL);

			foreach($statements as $statement) {
				$count = $this->runQuery(['query'=>$statement['count'], 'values'=>$statement['countvalues'] ?? $statement['values']])[0]['RowCount'] ?? 0;
				print('  ' . $statement['label'] . ': ' . $count . ' row(s)' . PHP_EOL);
			}

			if(!$apply) {
				print('Nothing written.  Add --apply to merge.' . PHP_EOL);

				return TRUE;
			}

				// A multi-table DELETE resolves its target alias against the
				// default database even when every table is named in full
			$this->db_link->select_db($database);
			$this->db_link->begin_transaction();

			try {
				foreach($statements as $statement) {
					$this->runStatement(['query'=>$statement['sql'], 'values'=>$statement['values']]);
				}

				$this->db_link->commit();
			} catch(Throwable $exception) {
				$this->db_link->rollback();
				print('Merge failed and was rolled back: ' . $exception->getMessage() . PHP_EOL);

				return FALSE;
			}

			print('Merged.  Account ' . $drop . ' is gone; everything it owned is account ' . $keep . '\'s.' . PHP_EOL);

			return TRUE;
		}

			/*
				Each step as a count (for the dry run) and the statement that
				does it, in the order they run.
			*/

		public function mergeStatements($args) {
			$q = '`' . $args['database'] . '`';
			$keep = $args['keep'];
			$drop = $args['drop'];
			$tables = $args['tables'];
			$steps = [];

				// Rows that may exist only once per account, and what makes them the same
			$once = [
				'LikeDislike'=>'Entryid',
				'UserAdmin'=>NULL,
				'UserHiddenHouseAd'=>'AdCode',
			];

				/*
					A withdrawn vote kept over the dropped account's live one
					would take a vote off the page (R-254.1), so the kept vote
					takes the live one first.  Before J-254's patch there is no
					Active column, and every vote is live.
				*/

			if(isset($tables['LikeDislike']) && !empty($args['likeactive'])) {
				$steps[] = [
					'label'=>'votes on an entry both voted on where only the dropped vote is live, the kept vote taking it',
					'count'=>'SELECT COUNT(*) AS RowCount FROM ' . $q . '.LikeDislike k JOIN ' . $q . '.LikeDislike d ON d.Entryid = k.Entryid WHERE k.Userid = ? AND d.Userid = ? AND k.Active = 0 AND d.Active = 1',
					'sql'=>'UPDATE ' . $q . '.LikeDislike k JOIN ' . $q . '.LikeDislike d ON d.Entryid = k.Entryid SET k.LikeOrDislike = d.LikeOrDislike, k.Active = 1 WHERE k.Userid = ? AND d.Userid = ? AND k.Active = 0 AND d.Active = 1',
					'values'=>[$keep, $drop],
				];
			}

			if(isset($tables['LikeDislike'])) {
				$steps[] = [
					'label'=>'votes on an entry both voted on, the kept vote taking the earlier first date',
					'count'=>'SELECT COUNT(*) AS RowCount FROM ' . $q . '.LikeDislike k JOIN ' . $q . '.LikeDislike d ON d.Entryid = k.Entryid WHERE k.Userid = ? AND d.Userid = ?',
					'sql'=>'UPDATE ' . $q . '.LikeDislike k JOIN ' . $q . '.LikeDislike d ON d.Entryid = k.Entryid SET k.OriginalCreationDate = LEAST(k.OriginalCreationDate, d.OriginalCreationDate) WHERE k.Userid = ? AND d.Userid = ?',
					'values'=>[$keep, $drop],
				];
			}

			foreach($once as $table => $same) {
				if(!isset($tables[$table])) {
					continue;
				}

				$match = $same ? ' AND k.' . $same . ' = d.' . $same : '';

				$steps[] = [
					'label'=>$table . ' rows both accounts hold, the dropped copy deleted',
					'count'=>'SELECT COUNT(*) AS RowCount FROM ' . $q . '.' . $table . ' d JOIN ' . $q . '.' . $table . ' k ON k.Userid = ?' . $match . ' WHERE d.Userid = ?',
					'sql'=>'DELETE d FROM ' . $q . '.' . $table . ' d JOIN ' . $q . '.' . $table . ' k ON k.Userid = ?' . $match . ' WHERE d.Userid = ?',
					'values'=>[$keep, $drop],
				];
			}

			foreach($tables as $table => $column) {
				$steps[] = [
					'label'=>$table . ' rows moved',
					'count'=>'SELECT COUNT(*) AS RowCount FROM ' . $q . '.' . $table . ' WHERE ' . $column . ' = ?',
					'sql'=>'UPDATE ' . $q . '.' . $table . ' SET ' . $column . ' = ? WHERE ' . $column . ' = ?',
					'values'=>[$keep, $drop],
					'countvalues'=>[$drop],
				];
			}

			$steps[] = [
				'label'=>'account ' . $drop . ' deleted',
				'count'=>'SELECT COUNT(*) AS RowCount FROM ' . $q . '.User WHERE id = ?',
				'sql'=>'DELETE FROM ' . $q . '.User WHERE id = ?',
				'values'=>[$drop],
			];

				/*
					Only once the dropped account is gone: while it still holds
					its address, User's email key refuses a second copy
					(R-254.1).  So the value is copied, not joined.
				*/

			foreach(['EmailAddress', 'Username'] as $field) {
				if(trim((string)$args['keepaccount'][$field]) === '' && trim((string)$args['dropaccount'][$field]) !== '') {
					$steps[] = [
						'label'=>$field . ' copied to the kept account',
						'count'=>'SELECT 1 AS RowCount',
						'sql'=>'UPDATE ' . $q . '.User SET ' . $field . ' = ? WHERE id = ?',
						'values'=>[(string)$args['dropaccount'][$field], $keep],
						'countvalues'=>[],
					];
				}
			}

			return $steps;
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

		public function runStatement($args) {
			$statement = $this->db_link->prepare($args['query']);

			if(!$statement) {
				throw new RuntimeException($this->db_link->error);
			}

			$values = $args['values'];
			$statement->bind_param(str_repeat('s', count($values)), ...array_map('strval', $values));

			if(!$statement->execute()) {
				throw new RuntimeException($statement->error);
			}

			return $statement->affected_rows;
		}
	}

?>
