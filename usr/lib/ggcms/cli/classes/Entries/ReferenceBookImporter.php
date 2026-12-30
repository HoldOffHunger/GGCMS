<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	clireq('traits/CLIAccess.php');
	clireq('traits/DBAccess.php');
	clireq('traits/DomainValidation.php');
	clireq('traits/ErrorCLI.php');

	clireq('classes/Entries/ReferenceBook.php');

	/*
		Makes the books of a site's Reference branch from a books file
		(J-952): one entry and one Publication row for each book the site
		cites and does not hold.  import_academic_references.php makes
		citations, never books; this makes books, never citations.

		The file is JSON lines, one book each:

		  {"Code": "anarchist-portraits-avrich-1988", "Title": "Anarchist Portraits",
		   "Subtitle": "", "Authors": "Paul Avrich", "Editors": "", "Translators": "",
		   "Publisher": "Princeton University Press", "Edition": "", "Year": "1988",
		   "ISBN": "9780691006093"}

		The Reference branch is the child coded "reference" of the site's
		root, as AcademicReferenceImporter::referenceBooks() finds it.  A
		site that has none gets one on the first applied run.

		Dry by default.  A book is one entry per code under the branch: a
		new one is inserted, a changed one updated, an identical one left
		alone, so running it twice changes nothing the second time.  A book
		is a catalog card and never holds the book's text.
	*/

	class ReferenceBookImporter {
		use CLIAccess;
		use DBAccess;
		use DomainValidation;
		use ErrorCLI;

		public $books_location;
		public $limit;
		public $apply;
		public $counts;
		public $skipped;

		public function bannerMessageText() {
			return 'Import Reference Books';
		}

		public function confirmDomainText() {
			return 'Importing reference books to: ';
		}

			// Entry point
			// -----------------------------------------------

		public function importReferenceBooks() {
			$this->bannerMessage();
			$this->setHandle();

			if(!$this->setDomain()) {
				return $this->cancelAction(['message'=>'Invalid domain.  Please submit a FQDN in the form of `example.com`.']);
			}

			$this->setOptions();

			if(!is_file($this->books_location)) {
				return $this->cancelAction(['message'=>'No books file at ' . $this->books_location . '.  Pass --books= to point at one.']);
			}

			$this->setMySQLArgs();

			if(!$this->db_link || $this->db_link->connect_errno) {
				return $this->cancelAction(['message'=>'Could not connect to the ' . $this->host . ' database.']);
			}

			$root = $this->rootEntry();

			if(!$root) {
				return $this->cancelAction(['message'=>'No root entry coded ' . $this->domain . ' on this site.']);
			}

			$branch = $this->referenceBranch(['root'=>$root]);

			if(!$branch && $this->apply) {
				$branch = $this->makeReferenceBranch(['root'=>$root]);
				print('Made the Reference branch, entry ' . $branch . '.' . PHP_EOL . PHP_EOL);
			} elseif(!$branch) {
				print('This site has no Reference branch; an applied run makes one.' . PHP_EOL . PHP_EOL);
			}

			$this->importBooks(['branch'=>$branch]);
			$this->reportResults();

			return TRUE;
		}

			// Options
			// -----------------------------------------------

		public function setOptions() {
			$this->books_location = $this->option(['name'=>'books', 'default'=>'']);
			$this->limit = max(1, (int)$this->option(['name'=>'limit', 'default'=>'20']));
			$this->apply = in_array('--apply', $this->argv);

			print('Books : ' . $this->books_location . PHP_EOL);
			print('Limit : ' . $this->limit . PHP_EOL);
			print('Mode  : ' . ($this->apply ? 'APPLY -- writes to the database' : 'dry run -- nothing is written') . PHP_EOL);
			print(PHP_EOL);

			return TRUE;
		}

		public function option($args) {
			foreach($this->argv as $argument) {
				if(strpos($argument, '--' . $args['name'] . '=') === 0) {
					return substr($argument, strlen($args['name']) + 3);
				}
			}

			return $args['default'];
		}

			// The branch
			// -----------------------------------------------

			/*
				The site's root is the entry coded as the domain that is no
				one's child.  RevoltLib has other parentless entries, old
				test ones, so the code is asked for as well.
			*/

		public function rootEntry() {
			$statement = $this->db_link->prepare(
				'SELECT Root.id FROM Entry Root WHERE LOWER(Root.Code) = LOWER(?) ' .
				'AND NOT EXISTS (SELECT 1 FROM Assignment Above WHERE Above.Childid = Root.id) ORDER BY Root.id LIMIT 1'
			);
			$statement->bind_param('s', $this->domain);
			$statement->execute();
			$row = $statement->get_result()->fetch_assoc();

			return $row ? (int)$row['id'] : 0;
		}

		public function referenceBranch($args) {
			return $this->childCoded(['parent'=>$args['root'], 'code'=>'reference']);
		}

		public function childCoded($args) {
			$statement = $this->db_link->prepare(
				'SELECT Child.id FROM Entry Child JOIN Assignment ToChild ON ToChild.Childid = Child.id ' .
				'WHERE ToChild.Parentid = ? AND Child.Code = ? ORDER BY Child.id LIMIT 1'
			);
			$statement->bind_param('is', $args['parent'], $args['code']);
			$statement->execute();
			$row = $statement->get_result()->fetch_assoc();

			return $row ? (int)$row['id'] : 0;
		}

		public function makeReferenceBranch($args) {
			return $this->insertEntry(['parent'=>$args['root'], 'row'=>[
				'Title'=>'Reference',
				'Subtitle'=>'',
				'ListTitle'=>'Reference',
				'ListTitleSortKey'=>'Reference',
				'Code'=>'reference',
				'Publish'=>1,
			]]);
		}

			// Importing
			// -----------------------------------------------

		public function importBooks($args) {
			$this->counts = ['inserted'=>0, 'updated'=>0, 'unchanged'=>0, 'skipped'=>0];
			$this->skipped = [];
			$taken = 0;

			foreach(file($this->books_location, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
				$book = json_decode($line, TRUE);

				if(!is_array($book)) {
					continue;
				}

				if($taken >= $this->limit) {
					break;
				}

				$taken++;

				$this->importBook(['book'=>$book, 'branch'=>$args['branch']]);
			}

			return TRUE;
		}

		public function importBook($args) {
			$book = $args['book'];
			$reference_book = new ReferenceBook([]);
			$refusal = $reference_book->Refusal(['book'=>$book]);

			if(strlen($refusal)) {
				$this->counts['skipped']++;

				if(count($this->skipped) < 20) {
					$this->skipped[] = ($book['Code'] ?? ($book['Title'] ?? '?')) . ': ' . $refusal;
				}

				return FALSE;
			}

			$rows = $reference_book->Rows(['book'=>$book]);
			$entry_id = $args['branch'] ? $this->childCoded(['parent'=>$args['branch'], 'code'=>$rows['entry']['Code']]) : 0;

			if(!$entry_id) {
				if($this->apply) {
					$entry_id = $this->insertEntry(['parent'=>$args['branch'], 'row'=>$rows['entry']]);
					$this->writePublication(['entryid'=>$entry_id, 'row'=>$rows['publication'], 'id'=>0]);
				}

				$this->counts['inserted']++;
				return TRUE;
			}

			$live = ['entry'=>$this->liveRow(['table'=>'Entry', 'field'=>'id', 'id'=>$entry_id]), 'publication'=>$this->liveRow(['table'=>'Publication', 'field'=>'Entryid', 'id'=>$entry_id])];

			if(!$reference_book->Changed(['rows'=>$rows, 'live'=>$live])) {
				$this->counts['unchanged']++;
				return TRUE;
			}

			if($this->apply) {
				$this->updateEntry(['id'=>$entry_id, 'row'=>$rows['entry']]);
				$this->writePublication(['entryid'=>$entry_id, 'row'=>$rows['publication'], 'id'=>$live['publication'] ? (int)$live['publication']['id'] : 0]);
			}

			$this->counts['updated']++;

			return TRUE;
		}

			// Table is one of two names written above, never a caller's text
		public function liveRow($args) {
			$statement = $this->db_link->prepare('SELECT * FROM ' . $args['table'] . ' WHERE ' . $args['field'] . ' = ? ORDER BY id LIMIT 1');
			$statement->bind_param('i', $args['id']);
			$statement->execute();

			return $statement->get_result()->fetch_assoc();
		}

			// Writing
			// -----------------------------------------------

			// An entry and its place under its parent, in one transaction
		public function insertEntry($args) {
			$row = $args['row'];
			$fields = array_keys($row);
			$values = array_values($row);

			$this->db_link->begin_transaction();

			$statement = $this->db_link->prepare(
				'INSERT INTO Entry (' . implode(', ', $fields) . ', OriginalCreationDate, LastModificationDate) VALUES (' .
				implode(', ', array_fill(0, count($fields), '?')) . ', NOW(), NOW())'
			);
			$statement->bind_param(str_repeat('s', count($values)), ...$values);

			if(!$statement->execute()) {
				$this->db_link->rollback();
				return 0;
			}

			$entry_id = (int)$this->db_link->insert_id;

			$statement = $this->db_link->prepare('INSERT INTO Assignment (Parentid, Childid, OriginalCreationDate, LastModificationDate) VALUES (?, ?, NOW(), NOW())');
			$statement->bind_param('ii', $args['parent'], $entry_id);

			if(!$statement->execute()) {
				$this->db_link->rollback();
				return 0;
			}

			$this->db_link->commit();

			return $entry_id;
		}

		public function updateEntry($args) {
			$row = $args['row'];
			$values = array_values($row);
			$values[] = $args['id'];

			$statement = $this->db_link->prepare('UPDATE Entry SET ' . implode(' = ?, ', array_keys($row)) . ' = ?, LastModificationDate = NOW() WHERE id = ?');
			$statement->bind_param(str_repeat('s', count($values)), ...$values);

			return $statement->execute();
		}

		public function writePublication($args) {
			$row = $args['row'];
			$fields = array_keys($row);
			$values = array_values($row);

			if($args['id']) {
				$sql = 'UPDATE Publication SET ' . implode(' = ?, ', $fields) . ' = ?, LastModificationDate = NOW() WHERE id = ?';
				$values[] = $args['id'];
			} else {
				$sql = 'INSERT INTO Publication (' . implode(', ', $fields) . ', Entryid, OriginalCreationDate, LastModificationDate) VALUES (' .
					implode(', ', array_fill(0, count($fields), '?')) . ', ?, NOW(), NOW())';
				$values[] = $args['entryid'];
			}

			$statement = $this->db_link->prepare($sql);
			$statement->bind_param(str_repeat('s', count($values)), ...$values);

			return $statement->execute();
		}

			// Reporting
			// -----------------------------------------------

		public function reportResults() {
			if(count($this->skipped)) {
				print('Skipped (the first ' . count($this->skipped) . '):' . PHP_EOL);

				foreach($this->skipped as $line) {
					print('  ' . $line . PHP_EOL);
				}

				print(PHP_EOL);
			}

			$verb = $this->apply ? '' : 'would be ';

			print($this->counts['inserted'] . ' ' . $verb . 'inserted, ' . $this->counts['updated'] . ' ' . $verb . 'updated, ');
			print($this->counts['unchanged'] . ' unchanged, ' . $this->counts['skipped'] . ' skipped.' . PHP_EOL . PHP_EOL);

			return TRUE;
		}
	}

?>
