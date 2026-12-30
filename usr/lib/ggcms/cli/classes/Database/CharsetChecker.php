<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	if(!trait_exists('CLIAccess')) {
		clireq('traits/CLIAccess.php');
	}

	/*
		Reports every database, table and text column that is not utf8mb4.

		Installation.md requires utf8mb4. The dumped schema is still utf8mb3,
		and DBAccess never calls set_charset, so a latin1 or three-byte column
		can sit there with nothing in the command line to name it. This check
		names it. The ALTER that would fix a database or a table is printed
		and never run; changing the data is a later job.

		A column passes when its character set is utf8mb4 and its collation
		starts with utf8mb4_. utf8mb3 is UTF-8, and it is still listed, because
		the goal of J-92 is utf8mb4 rather than "any UTF-8". The printed ALTER
		uses utf8mb4_0900_ai_ci, the collation Installation.md names. A column
		already on another utf8mb4 collation is not listed.

		binary, varbinary and the blob types are skipped, and so is any column
		whose character set is binary or empty. enum and set are text: a latin1
		enum is the same bug as a latin1 varchar.

		One ALTER DATABASE when the database default is wrong. One
		ALTER TABLE ... CONVERT TO per table whose own default is wrong or
		which has a text column that is wrong. CONVERT TO is what Triage.md
		names, and it rewrites every text column in the table.
	*/

	class CharsetChecker {
		use CLIAccess;

		public $arguments;
		public $db_link;
		public $query_error;

			// Entry Point
			// -----------------------------------------------

		public function checkCharsets() {
			$this->query_error = '';
			$this->setArguments();

			if($this->arguments['help']) {
				return $this->printUsage();
			}

			if(!$this->connect()) {
				print('No database connection. ' . $this->query_error . "\n");

				return FALSE;
			}

			$snapshot = $this->readSnapshot();

			if($snapshot === NULL) {
				print('The check could not be read. ' . $this->query_error . "\n");

				return FALSE;
			}

			$connection = $this->connectionSettings();

			if($connection === NULL) {
				print('The connection settings could not be read. ' . $this->query_error . "\n");

				return FALSE;
			}

			$assessment = $this->assess([
				'schemas'=>$snapshot['schemas'],
				'tables'=>$snapshot['tables'],
				'columns'=>$snapshot['columns'],
				'database'=>$this->arguments['database'],
			]);

			print($this->render([
				'assessment'=>$assessment,
				'connection'=>$connection,
			]));

			return TRUE;
		}

			// Arguments
			// -----------------------------------------------

			// setArguments()
			// Tests: CharsetCheckerTest::testSetArguments()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function setArguments() {
			$arguments = [
				'database'=>'',
				'help'=>FALSE,
			];

			$positional = '';

			foreach($this->argv as $index => $argument) {
				if($index === 0) {
					continue;
				}

				if($argument === '--help' || $argument === '-h') {
					$arguments['help'] = TRUE;
				} else if(substr($argument, 0, 11) === '--database=') {
					$arguments['database'] = $this->databaseName(['value'=>substr($argument, 11)]);
				} else if(substr($argument, 0, 2) !== '--' && $positional === '') {
					$positional = $this->databaseName(['value'=>$argument]);
				}
			}

			if($arguments['database'] === '' && $positional !== '') {
				$arguments['database'] = $positional;
			}

			return $this->arguments = $arguments;
		}

			// databaseName()
			// Tests: CharsetCheckerTest::testDatabaseName()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function databaseName($args) {
			$value = strtolower(trim((string)$args['value']));

			if($value === '') {
				return '';
			}

			$labels = explode('.', $value);

			return $this->escape(['value'=>$labels[0]]);
		}

		public function printUsage() {
			print("\n");
			print('GGCMS - Database Charset Check' . "\n\n");
			print('  check_database_charsets.php [domain]' . "\n");
			print('  check_database_charsets.php [--database=NAME]' . "\n\n");
			print('  Lists every database, table and text column that is not utf8mb4.' . "\n");
			print('  binary columns are skipped. The ALTER that would fix each one is printed' . "\n");
			print('  and is not run.' . "\n\n");
			print('  With no database, every database except MySQL\'s own is checked.' . "\n");
			print('  A domain uses its first label: earthfluent.com is the earthfluent database.' . "\n\n");

			return TRUE;
		}

			// Connection
			// -----------------------------------------------

		public function connect() {
			try {
				$this->db_link = ggcms_mysqli();
			} catch (Throwable $exception) {
				$this->db_link = NULL;
				$this->query_error = $exception->getMessage();

				return FALSE;
			}

			if(!($this->db_link instanceof mysqli) || $this->db_link->connect_errno) {
				$this->query_error = ($this->db_link && $this->db_link->connect_error) ? $this->db_link->connect_error : 'No connection could be opened.';

				return FALSE;
			}

			return TRUE;
		}

		public function connectionSettings() {
			$rows = $this->runQuery([
				'query'=>'SHOW VARIABLES WHERE Variable_name IN ("character_set_client", "character_set_connection", "character_set_results", "character_set_server")',
			]);

			if($rows === NULL) {
				return NULL;
			}

			$settings = [
				'character_set_client'=>'',
				'character_set_connection'=>'',
				'character_set_results'=>'',
				'character_set_server'=>'',
			];

			foreach($rows as $row) {
				$parsed = $this->variableRow(['row'=>$row]);

				if(isset($settings[$parsed['name']])) {
					$settings[$parsed['name']] = $parsed['value'];
				}
			}

			return $settings;
		}

		public function variableRow($args) {
			$name = '';
			$value = '';

			foreach($args['row'] as $key => $field) {
				if(strcasecmp($key, 'Variable_name') === 0) {
					$name = strtolower((string)$field);
				} else if(strcasecmp($key, 'Value') === 0) {
					$value = (string)$field;
				}
			}

			return [
				'name'=>$name,
				'value'=>$value,
			];
		}

			// Reading
			// -----------------------------------------------

		public function readSnapshot() {
			$database = $this->arguments['database'];

			$schemas = $this->runQuery(['query'=>$this->schemaQuery(['database'=>$database])]);

			if($schemas === NULL) {
				return NULL;
			}

			$tables = $this->runQuery(['query'=>$this->tableQuery(['database'=>$database])]);

			if($tables === NULL) {
				return NULL;
			}

			$columns = $this->runQuery(['query'=>$this->columnQuery(['database'=>$database])]);

			if($columns === NULL) {
				return NULL;
			}

			return [
				'schemas'=>$schemas,
				'tables'=>$tables,
				'columns'=>$columns,
			];
		}

			// schemaQuery()
			// Tests: CharsetCheckerTest::testSchemaQuery()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function schemaQuery($args) {
			$sql = 'SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA';

			if($args['database'] !== '') {
				$sql .= ' WHERE SCHEMA_NAME = "' . $args['database'] . '"';
			}

			return $sql . ' ORDER BY SCHEMA_NAME';
		}

		public function tableQuery($args) {
			$sql = 'SELECT t.TABLE_SCHEMA, t.TABLE_NAME, t.TABLE_COLLATION, c.CHARACTER_SET_NAME'
				. ' FROM information_schema.TABLES AS t'
				. ' LEFT JOIN information_schema.COLLATIONS AS c ON c.COLLATION_NAME = t.TABLE_COLLATION'
				. ' WHERE t.TABLE_TYPE = "BASE TABLE"';

			if($args['database'] !== '') {
				$sql .= ' AND t.TABLE_SCHEMA = "' . $args['database'] . '"';
			}

			return $sql . ' ORDER BY t.TABLE_SCHEMA, t.TABLE_NAME';
		}

		public function columnQuery($args) {
			$sql = 'SELECT TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME, DATA_TYPE, CHARACTER_SET_NAME, COLLATION_NAME'
				. ' FROM information_schema.COLUMNS'
				. ' WHERE CHARACTER_SET_NAME IS NOT NULL';

			if($args['database'] !== '') {
				$sql .= ' AND TABLE_SCHEMA = "' . $args['database'] . '"';
			}

			return $sql . ' ORDER BY TABLE_SCHEMA, TABLE_NAME, ORDINAL_POSITION';
		}

		public function runQuery($args) {
			if(!($this->db_link instanceof mysqli)) {
				$this->query_error = 'No connection could be opened.';

				return NULL;
			}

			try {
				$result = $this->db_link->query($args['query']);
			} catch (Throwable $exception) {
				$this->query_error = $exception->getMessage();

				return NULL;
			}

			if($result === FALSE) {
				$this->query_error = $this->db_link->error;

				return NULL;
			}

			if($result === TRUE) {
				return [];
			}

			return $result->fetch_all(MYSQLI_ASSOC);
		}

			// Judging
			// -----------------------------------------------

			// isAcceptable()
			// Tests: CharsetCheckerTest::testIsAcceptable()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function isAcceptable($args) {
			$charset = strtolower((string)$args['charset']);
			$collation = strtolower((string)$args['collation']);

			if($charset !== 'utf8mb4') {
				return FALSE;
			}

			return strncmp($collation, 'utf8mb4_', 8) === 0;
		}

			// isTextColumn()
			// Tests: CharsetCheckerTest::testIsTextColumn()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function isTextColumn($args) {
			$charset = strtolower((string)$args['charset']);
			$type = strtolower((string)$args['data_type']);

			if($charset === '' || $charset === 'binary') {
				return FALSE;
			}

			$binary = [
				'binary'=>TRUE,
				'varbinary'=>TRUE,
				'blob'=>TRUE,
				'tinyblob'=>TRUE,
				'mediumblob'=>TRUE,
				'longblob'=>TRUE,
			];

			if(isset($binary[$type])) {
				return FALSE;
			}

			return TRUE;
		}

		public function skipDatabases() {
			return [
				'information_schema'=>TRUE,
				'performance_schema'=>TRUE,
				'mysql'=>TRUE,
				'sys'=>TRUE,
				'defaultdb'=>TRUE,
			];
		}

		public function wantsDatabase($args) {
			if(isset($args['skip'][$args['database']])) {
				return FALSE;
			}

			if($args['wanted'] !== '' && $args['database'] !== $args['wanted']) {
				return FALSE;
			}

			return TRUE;
		}

		public function blankDatabase($args) {
			$charset = $args['charset'];
			$collation = $args['collation'];
			$known = $charset !== '' || $collation !== '';

			return [
				'database'=>$args['database'],
				'charset'=>$charset,
				'collation'=>$collation,
				'database_ok'=>$known ? $this->isAcceptable([
					'charset'=>$charset,
					'collation'=>$collation,
				]) : TRUE,
				'tables'=>[],
				'column_count'=>0,
				'table_default_count'=>0,
				'charset_counts'=>[],
			];
		}

			// assess()
			// Tests: CharsetCheckerTest::testAssess()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function assess($args) {
			$wanted = isset($args['database']) ? $args['database'] : '';
			$skip = $this->skipDatabases();
			$databases = [];
			$skipped = [];

			foreach($args['schemas'] as $schema) {
				$name = $schema['SCHEMA_NAME'];

				if(isset($skip[$name])) {
					$skipped[$name] = TRUE;
					continue;
				}

				if(!$this->wantsDatabase(['database'=>$name, 'wanted'=>$wanted, 'skip'=>$skip])) {
					continue;
				}

				$databases[$name] = $this->blankDatabase([
					'database'=>$name,
					'charset'=>$schema['DEFAULT_CHARACTER_SET_NAME'],
					'collation'=>$schema['DEFAULT_COLLATION_NAME'],
				]);
			}

			foreach($args['tables'] as $table) {
				$name = $table['TABLE_SCHEMA'];

				if(isset($skip[$name])) {
					$skipped[$name] = TRUE;
					continue;
				}

				if(!$this->wantsDatabase(['database'=>$name, 'wanted'=>$wanted, 'skip'=>$skip])) {
					continue;
				}

				if(!isset($databases[$name])) {
					$databases[$name] = $this->blankDatabase([
						'database'=>$name,
						'charset'=>'',
						'collation'=>'',
					]);
				}

				$databases[$name]['tables'][$table['TABLE_NAME']] = [
					'table'=>$table['TABLE_NAME'],
					'charset'=>$table['CHARACTER_SET_NAME'],
					'collation'=>$table['TABLE_COLLATION'],
					'table_ok'=>$this->isAcceptable([
						'charset'=>$table['CHARACTER_SET_NAME'],
						'collation'=>$table['TABLE_COLLATION'],
					]),
					'columns'=>[],
				];
			}

			foreach($args['columns'] as $column) {
				if(!$this->isTextColumn([
					'charset'=>$column['CHARACTER_SET_NAME'],
					'data_type'=>$column['DATA_TYPE'],
				])) {
					continue;
				}

				$name = $column['TABLE_SCHEMA'];

				if(isset($skip[$name])) {
					$skipped[$name] = TRUE;
					continue;
				}

				if(!$this->wantsDatabase(['database'=>$name, 'wanted'=>$wanted, 'skip'=>$skip])) {
					continue;
				}

				if($this->isAcceptable([
					'charset'=>$column['CHARACTER_SET_NAME'],
					'collation'=>$column['COLLATION_NAME'],
				])) {
					continue;
				}

				if(!isset($databases[$name])) {
					$databases[$name] = $this->blankDatabase([
						'database'=>$name,
						'charset'=>'',
						'collation'=>'',
					]);
				}

				$table_name = $column['TABLE_NAME'];

				if(!isset($databases[$name]['tables'][$table_name])) {
					$databases[$name]['tables'][$table_name] = [
						'table'=>$table_name,
						'charset'=>'',
						'collation'=>'',
						'table_ok'=>TRUE,
						'columns'=>[],
					];
				}

				$databases[$name]['tables'][$table_name]['columns'][] = [
					'column'=>$column['COLUMN_NAME'],
					'data_type'=>$column['DATA_TYPE'],
					'charset'=>$column['CHARACTER_SET_NAME'],
					'collation'=>$column['COLLATION_NAME'],
				];
			}

			$column_count = 0;
			$database_default_count = 0;
			$table_default_count = 0;

			foreach($databases as $name => $database) {
				ksort($databases[$name]['tables']);

				if(!$database['database_ok']) {
					$database_default_count++;
				}

				$database_columns = 0;
				$database_table_defaults = 0;
				$database_charsets = [];

				foreach($databases[$name]['tables'] as $table) {
					if(!$table['table_ok']) {
						$table_default_count++;
						$database_table_defaults++;
					}

					foreach($table['columns'] as $column) {
						$column_count++;
						$database_columns++;
						$charset = strtolower((string)$column['charset']);

						if(!isset($database_charsets[$charset])) {
							$database_charsets[$charset] = 0;
						}

						$database_charsets[$charset]++;
					}
				}

				ksort($database_charsets);

				$databases[$name]['column_count'] = $database_columns;
				$databases[$name]['table_default_count'] = $database_table_defaults;
				$databases[$name]['charset_counts'] = $database_charsets;
			}

			ksort($databases);
			ksort($skipped);

			return [
				'databases'=>$databases,
				'column_count'=>$column_count,
				'database_default_count'=>$database_default_count,
				'table_default_count'=>$table_default_count,
				'wanted'=>$wanted,
				'found_wanted'=>$wanted === '' || isset($databases[$wanted]),
				'skipped'=>array_keys($skipped),
			];
		}

			// alterForDatabase()
			// Tests: CharsetCheckerTest::testAlterForDatabase()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function alterForDatabase($args) {
			$database = $this->escape(['value'=>$args['database']]);

			return 'ALTER DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;';
		}

			// alterForTable()
			// Tests: CharsetCheckerTest::testAlterForTable()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function alterForTable($args) {
			$database = $this->escape(['value'=>$args['database']]);
			$table = $this->escape(['value'=>$args['table']]);

			return 'ALTER TABLE `' . $database . '`.`' . $table . '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;';
		}

			// summaryLine()
			// Tests: CharsetCheckerTest::testSummaryLine()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function summaryLine($args) {
			$assessment = $args['assessment'];
			$columns = $assessment['column_count'];
			$databases = $assessment['database_default_count'];
			$tables = $assessment['table_default_count'];

			if($columns === 0 && $databases === 0 && $tables === 0) {
				return 'all clear';
			}

			if($columns > 0) {
				return $columns . ' column' . ($columns === 1 ? '' : 's') . ' to fix';
			}

			$parts = [];

			if($databases > 0) {
				$parts[] = $databases . ' database default' . ($databases === 1 ? '' : 's');
			}

			if($tables > 0) {
				$parts[] = $tables . ' table default' . ($tables === 1 ? '' : 's');
			}

			return '0 columns to fix; ' . implode(' and ', $parts) . (($databases + $tables) === 1 ? ' is not utf8mb4' : ' are not utf8mb4');
		}

		public function databaseSummary($args) {
			$database = $args['database'];
			$count = $database['column_count'];
			$line = $database['database'] . ': ' . $count . ' column' . ($count === 1 ? '' : 's') . ' to fix';

			if($database['charset_counts']) {
				$parts = [];

				foreach($database['charset_counts'] as $charset => $charset_count) {
					$parts[] = $charset_count . ' ' . $charset;
				}

				$line .= ' (' . implode(', ', $parts) . ')';
			}

			return $line;
		}

		public function databaseIsClear($args) {
			$database = $args['database'];

			return $database['database_ok'] && $database['column_count'] === 0 && $database['table_default_count'] === 0;
		}

			// render()
			// Tests: CharsetCheckerTest::testRender()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function render($args) {
			$assessment = $args['assessment'];
			$connection = $args['connection'];
			$lines = [];

			$lines[] = 'connection, as GGCMS connects (set_charset is not called)';

			foreach(['character_set_client', 'character_set_connection', 'character_set_results', 'character_set_server'] as $name) {
				$value = (isset($connection[$name]) && $connection[$name] !== '') ? $connection[$name] : '(not reported)';
				$lines[] = '  ' . $name . '  ' . $value;
			}

			$lines[] = '';

			if($assessment['wanted'] !== '' && !$assessment['found_wanted']) {
				if(isset($this->skipDatabases()[$assessment['wanted']])) {
					$lines[] = $assessment['wanted'] . ' is a system database and is not checked.';
				} else {
					$lines[] = 'No database matched ' . $assessment['wanted'] . '.';
				}

				$lines[] = '';

				return implode("\n", $lines);
			}

			if(!$assessment['databases']) {
				$lines[] = 'No databases matched.';
				$lines[] = '';

				return implode("\n", $lines);
			}

			if($assessment['wanted'] === '' && $assessment['skipped']) {
				$lines[] = 'Passed over system databases: ' . implode(', ', $assessment['skipped']) . '.';
				$lines[] = '';
			}

			$printed_alter = FALSE;

			foreach($assessment['databases'] as $database) {
				if($this->databaseIsClear(['database'=>$database])) {
					$lines[] = $database['database'] . ': all clear';
					$lines[] = '';
					continue;
				}

				$lines[] = $this->databaseSummary(['database'=>$database]);

				if(!$database['database_ok']) {
					$lines[] = '  database default ' . $database['charset'] . ' ' . $database['collation'];
					$lines[] = '  ' . $this->alterForDatabase(['database'=>$database['database']]);
					$printed_alter = TRUE;
				}

				foreach($database['tables'] as $table) {
					if($table['table_ok'] && !$table['columns']) {
						continue;
					}

					$lines[] = '  ' . $table['table'];

					if(!$table['table_ok']) {
						$lines[] = '    table default ' . $table['charset'] . ' ' . $table['collation'];
					}

					foreach($table['columns'] as $column) {
						$lines[] = '    ' . $column['column'] . ' ' . $column['data_type'] . ' ' . $column['charset'] . ' ' . $column['collation'];
					}

					$lines[] = '    ' . $this->alterForTable([
						'database'=>$database['database'],
						'table'=>$table['table'],
					]);
					$printed_alter = TRUE;
				}

				$lines[] = '';
			}

			$lines[] = $this->summaryLine(['assessment'=>$assessment]);

			if($printed_alter) {
				$lines[] = 'Printed only. Nothing was altered.';
			}

			$lines[] = '';

			return implode("\n", $lines);
		}

			/*
				Identifiers cannot be bound as parameters, so they are reduced
				to a plain name and wrapped in backticks, as SchemaChecker does.
			*/

			// escape()
			// Tests: CharsetCheckerTest::testDatabaseName()
			// Test file: tests/cli/classes/Database/CharsetCheckerTest.php
		public function escape($args) {
			return preg_replace('/[^A-Za-z0-9_]/', '', (string)$args['value']);
		}
	}

?>
