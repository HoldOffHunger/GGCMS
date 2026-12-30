<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	clireq('traits/CLIAccess.php');
	clireq('traits/DBAccess.php');
	clireq('traits/DomainValidation.php');
	clireq('traits/ErrorCLI.php');
	clireq('classes/Entries/CodeReservation.php');

	/*
		Adds EntryCodeReservation rows from a file, so old addresses lead to
		their entries (J-249).  CodeReservation explains why the belt can't
		do this and decides each row; this reads the file and the database
		and writes.

		The file is tab-separated, with a header:

		  Entryid	Code	Assignmentid
		  3061	anarchism/notes-[feb-1887]

		Assignmentid may be left out or empty when the entry has one place.

		Dry by default, twenty rows by default.  The row written is the row
		the belt writes in SimpleORM::BackupEntryCodeReservation_
		BackupSingleReservation() -- Entryid, Assignmentid, Code -- with both
		dates stamped as the database layer stamps them on an insert.  No page
		changes, so nothing is flushed from the page cache.  Every id written
		is printed, so a run can be undone row for row.
	*/

	class CodeReservationWriter {
		use CLIAccess;
		use DBAccess;
		use DomainValidation;
		use ErrorCLI;

		public $reservations_location;
		public $limit;
		public $apply;
		public $rows;
		public $counts;
		public $shown;
		public $written;

		public function bannerMessageText() {
			return 'Add Code Reservations';
		}

		public function confirmDomainText() {
			return 'Adding code reservations to: ';
		}

			// Entry point
			// -----------------------------------------------

		public function addCodeReservations() {
			$this->bannerMessage();
			$this->setHandle();

			if(!$this->setDomain()) {
				return $this->cancelAction(['message'=>'Invalid domain.  Please submit a FQDN in the form of `example.com`.']);
			}

			$this->setOptions();

			if(!is_file($this->reservations_location)) {
				return $this->cancelAction(['message'=>'No reservations file at ' . $this->reservations_location . '.  Pass --reservations= to point at one.']);
			}

			$this->rows = $this->readReservations();

			if($this->rows === NULL) {
				return $this->cancelAction(['message'=>'The file needs a header line naming Entryid and Code.']);
			}

			$this->setMySQLArgs();

			if(!$this->db_link || $this->db_link->connect_errno) {
				return $this->cancelAction(['message'=>'Could not connect to the ' . $this->host . ' database.']);
			}

				// A code like støen must arrive as UTF-8, or it is saved as `?` -- how Ōsugi Sakae's code lost its letters
			$this->db_link->set_charset('utf8mb4');

			$this->addRows();
			$this->reportResults();

			return TRUE;
		}

			// Options
			// -----------------------------------------------

		public function setOptions() {
			$this->reservations_location = $this->option(['name'=>'reservations', 'default'=>'']);
			$this->limit = (int)$this->option(['name'=>'limit', 'default'=>'20']);
			$this->apply = $this->flag(['name'=>'apply']);

			if($this->limit < 0) {
				$this->limit = 0;
			}

			print('Reservations : ' . $this->reservations_location . PHP_EOL);
			print('Limit        : ' . ($this->limit ? $this->limit : 'every row') . PHP_EOL);
			print('Mode         : ' . ($this->apply ? 'APPLY -- writes to the database' : 'dry run -- nothing is written') . PHP_EOL);
			print(PHP_EOL);

			return TRUE;
		}

		public function option($args) {
			$name = $args['name'];
			$default = $args['default'];

			foreach($this->argv as $argument) {
				if(strpos($argument, '--' . $name . '=') === 0) {
					return substr($argument, strlen($name) + 3);
				}
			}

			return $default;
		}

		public function flag($args) {
			return in_array('--' . $args['name'], $this->argv);
		}

			// The file
			// -----------------------------------------------

		public function readReservations() {
			$lines = file($this->reservations_location, FILE_IGNORE_NEW_LINES);
			$header = array_map('trim', explode("\t", (string)array_shift($lines)));

			if(!in_array('Entryid', $header, TRUE) || !in_array('Code', $header, TRUE)) {
				return NULL;
			}

			$rows = [];

			foreach($lines as $line) {
				$line = rtrim($line, "\r");

				if($line === '') {
					continue;
				}

				$rows[] = array_combine($header, array_slice(array_pad(explode("\t", $line), count($header), ''), 0, count($header)));

				if($this->limit && (count($rows) >= $this->limit)) {
					break;
				}
			}

			return $rows;
		}

			// Adding
			// -----------------------------------------------

		public function addRows() {
			$decider = new CodeReservation([]);
			$seen = [];

			$this->counts = [];
			$this->shown = 0;
			$this->written = [];

			foreach($this->rows as $row) {
				$entryid = (int)CodeReservation::Id($row['Entryid'] ?? '');	// 0 for a malformed id: Decide refuses it
				$code = $decider->Normalise(['code'=>$row['Code']]);

				$decision = $decider->Decide([
					'row'=>$row,
					'seen'=>$seen,
					'entry_exists'=>$entryid > 0 && $this->entryExists(['id'=>$entryid]),
					'assignments'=>$entryid > 0 ? $this->assignments(['entryid'=>$entryid]) : [],
					'live_code'=>($code !== NULL) && (strpos($code, '/') === FALSE) && $this->liveCode(['code'=>$code]),
					'reservations'=>$code !== NULL ? $this->reservations(['code'=>$code]) : [],
				]);

				$outcome = $decision['outcome'];
				$this->counts[$outcome] = ($this->counts[$outcome] ?? 0) + 1;

				if($code !== NULL) {
					$seen[] = $code;
				}

				if(($outcome === 'insert') && $this->apply) {
					$id = $this->writeReservation(['entryid'=>$entryid, 'assignmentid'=>$decision['assignmentid'], 'code'=>$decision['code']]);

					if($id) {
						$this->written[] = $id;
					} else {
						$this->counts['failed'] = ($this->counts['failed'] ?? 0) + 1;
						$outcome = 'failed';
					}
				}

				$this->showRow(['entryid'=>$entryid, 'code'=>$decision['code'], 'outcome'=>$outcome]);
			}

			return TRUE;
		}

		public function entryExists($args) {
			$statement = $this->db_link->prepare('SELECT id FROM Entry WHERE id = ?');
			$statement->bind_param('i', $args['id']);
			$statement->execute();

			return (bool)$statement->get_result()->fetch_assoc();
		}

		public function assignments($args) {
			$statement = $this->db_link->prepare('SELECT id FROM Assignment WHERE Childid = ? ORDER BY id');
			$statement->bind_param('i', $args['entryid']);
			$statement->execute();

			return array_column($statement->get_result()->fetch_all(MYSQLI_ASSOC), 'id');
		}

		public function liveCode($args) {
			$statement = $this->db_link->prepare('SELECT id FROM Entry WHERE Code = ? LIMIT 1');
			$statement->bind_param('s', $args['code']);
			$statement->execute();

			return (bool)$statement->get_result()->fetch_assoc();
		}

			// The same comparison the handler makes when it looks a code up, so a row counted as free is free to it too
		public function reservations($args) {
			$statement = $this->db_link->prepare('SELECT Entryid, Assignmentid FROM EntryCodeReservation WHERE Code = ?');
			$statement->bind_param('s', $args['code']);
			$statement->execute();

			return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
		}

		public function writeReservation($args) {
			$statement = $this->db_link->prepare(
				'INSERT INTO EntryCodeReservation (Entryid, Assignmentid, Code, OriginalCreationDate, LastModificationDate) VALUES (?, ?, ?, NOW(), NOW())'
			);
			$statement->bind_param('iis', $args['entryid'], $args['assignmentid'], $args['code']);

			if(!$statement->execute()) {
				return 0;
			}

			return (int)$this->db_link->insert_id;
		}

			// Reporting
			// -----------------------------------------------

		public function showRow($args) {
			if($this->shown >= 50) {
				return FALSE;
			}

			$this->shown++;
			print(str_pad($args['outcome'], 17) . 'entry ' . str_pad($args['entryid'], 8) . $args['code'] . PHP_EOL);

			return TRUE;
		}

		public function reportResults() {
			print(PHP_EOL);

			if($this->shown < count($this->rows)) {
				print('(first 50 rows shown)' . PHP_EOL . PHP_EOL);
			}

			ksort($this->counts);

			foreach($this->counts as $outcome => $count) {
				print(str_pad($outcome, 17) . $count . PHP_EOL);
			}

			print(PHP_EOL);

			if($this->apply) {
				print('Written: ' . count($this->written) . ' reservation(s)' . PHP_EOL);

				if(count($this->written)) {
					print('Ids: ' . implode(',', $this->written) . PHP_EOL);
				}
			} else {
				print('Dry run: nothing was written.  Pass --apply to write the ' . ($this->counts['insert'] ?? 0) . ' marked insert.' . PHP_EOL);
			}

			print(PHP_EOL);

			return TRUE;
		}
	}

?>
