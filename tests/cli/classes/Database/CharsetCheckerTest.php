<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Which columns CharsetChecker calls out, and the ALTER it prints.
		The rows stand in for information_schema, so nothing reaches MySQL.
	*/

	class CharsetCheckerTest extends GGCMSTestCase {
		public function newChecker($args = []) {
			$this->requireCLI(['file'=>'classes/Database/CharsetChecker.php']);

			$checker = new CharsetChecker([
				'argv'=>$args['argv'] ?? ['check_database_charsets.php'],
			]);

			$checker->setArguments();

			return $checker;
		}

		public function fixture() {
			return [
				'schemas'=>[
					['SCHEMA_NAME'=>'earthfluent', 'DEFAULT_CHARACTER_SET_NAME'=>'utf8mb4', 'DEFAULT_COLLATION_NAME'=>'utf8mb4_0900_ai_ci'],
					['SCHEMA_NAME'=>'revoltlib', 'DEFAULT_CHARACTER_SET_NAME'=>'utf8mb3', 'DEFAULT_COLLATION_NAME'=>'utf8mb3_general_ci'],
					['SCHEMA_NAME'=>'sortwords', 'DEFAULT_CHARACTER_SET_NAME'=>'utf8mb3', 'DEFAULT_COLLATION_NAME'=>'utf8mb3_general_ci'],
					['SCHEMA_NAME'=>'mysql', 'DEFAULT_CHARACTER_SET_NAME'=>'latin1', 'DEFAULT_COLLATION_NAME'=>'latin1_swedish_ci'],
				],
				'tables'=>[
					['TABLE_SCHEMA'=>'earthfluent', 'TABLE_NAME'=>'Entry', 'TABLE_COLLATION'=>'utf8mb4_0900_ai_ci', 'CHARACTER_SET_NAME'=>'utf8mb4'],
					['TABLE_SCHEMA'=>'revoltlib', 'TABLE_NAME'=>'Entry', 'TABLE_COLLATION'=>'utf8mb3_general_ci', 'CHARACTER_SET_NAME'=>'utf8mb3'],
					['TABLE_SCHEMA'=>'revoltlib', 'TABLE_NAME'=>'Token', 'TABLE_COLLATION'=>'utf8mb4_0900_ai_ci', 'CHARACTER_SET_NAME'=>'utf8mb4'],
					['TABLE_SCHEMA'=>'sortwords', 'TABLE_NAME'=>'Entry', 'TABLE_COLLATION'=>'utf8mb4_0900_ai_ci', 'CHARACTER_SET_NAME'=>'utf8mb4'],
					['TABLE_SCHEMA'=>'mysql', 'TABLE_NAME'=>'user', 'TABLE_COLLATION'=>'latin1_swedish_ci', 'CHARACTER_SET_NAME'=>'latin1'],
				],
				'columns'=>[
					['TABLE_SCHEMA'=>'earthfluent', 'TABLE_NAME'=>'Entry', 'COLUMN_NAME'=>'Title', 'DATA_TYPE'=>'varchar', 'CHARACTER_SET_NAME'=>'utf8mb4', 'COLLATION_NAME'=>'utf8mb4_0900_ai_ci'],
					['TABLE_SCHEMA'=>'earthfluent', 'TABLE_NAME'=>'Entry', 'COLUMN_NAME'=>'Note', 'DATA_TYPE'=>'varchar', 'CHARACTER_SET_NAME'=>'utf8mb4', 'COLLATION_NAME'=>'utf8mb4_general_ci'],
					['TABLE_SCHEMA'=>'revoltlib', 'TABLE_NAME'=>'Entry', 'COLUMN_NAME'=>'Title', 'DATA_TYPE'=>'varchar', 'CHARACTER_SET_NAME'=>'utf8mb3', 'COLLATION_NAME'=>'utf8mb3_general_ci'],
					['TABLE_SCHEMA'=>'revoltlib', 'TABLE_NAME'=>'Entry', 'COLUMN_NAME'=>'Text', 'DATA_TYPE'=>'text', 'CHARACTER_SET_NAME'=>'latin1', 'COLLATION_NAME'=>'latin1_swedish_ci'],
					['TABLE_SCHEMA'=>'revoltlib', 'TABLE_NAME'=>'Entry', 'COLUMN_NAME'=>'Verdict', 'DATA_TYPE'=>'enum', 'CHARACTER_SET_NAME'=>'utf8mb3', 'COLLATION_NAME'=>'utf8mb3_general_ci'],
					['TABLE_SCHEMA'=>'revoltlib', 'TABLE_NAME'=>'Token', 'COLUMN_NAME'=>'Hash', 'DATA_TYPE'=>'binary', 'CHARACTER_SET_NAME'=>'binary', 'COLLATION_NAME'=>'binary'],
					['TABLE_SCHEMA'=>'revoltlib', 'TABLE_NAME'=>'Entry', 'COLUMN_NAME'=>'id', 'DATA_TYPE'=>'int', 'CHARACTER_SET_NAME'=>NULL, 'COLLATION_NAME'=>NULL],
					['TABLE_SCHEMA'=>'sortwords', 'TABLE_NAME'=>'Entry', 'COLUMN_NAME'=>'Title', 'DATA_TYPE'=>'varchar', 'CHARACTER_SET_NAME'=>'utf8mb4', 'COLLATION_NAME'=>'utf8mb4_0900_ai_ci'],
					['TABLE_SCHEMA'=>'mysql', 'TABLE_NAME'=>'user', 'COLUMN_NAME'=>'User', 'DATA_TYPE'=>'char', 'CHARACTER_SET_NAME'=>'latin1', 'COLLATION_NAME'=>'latin1_swedish_ci'],
				],
			];
		}

		public function testSetArguments() {
			$checker = $this->newChecker(['argv'=>['check_database_charsets.php', 'earthfluent.com', '--database=revoltlib"; DROP', '--help']]);

			$this->assertSame('revoltlibdrop', $checker->arguments['database']);
			$this->assertTrue($checker->arguments['help']);

			$positional = $this->newChecker(['argv'=>['check_database_charsets.php', 'EarthFluent.com']]);

			$this->assertSame('earthfluent', $positional->arguments['database']);
			$this->assertFalse($positional->arguments['help']);
		}

		public function testDatabaseName() {
			$checker = $this->newChecker();

			$this->assertSame('earthfluent', $checker->databaseName(['value'=>'EarthFluent.com']));
			$this->assertSame('revoltlib', $checker->databaseName(['value'=>'revoltlib']));
			$this->assertSame('revoltlibdrop', $checker->databaseName(['value'=>'revoltlib`; DROP']));
			$this->assertSame('', $checker->databaseName(['value'=>'']));
		}

		public function testSchemaQuery() {
			$checker = $this->newChecker(['argv'=>['check_database_charsets.php', '--database=revoltlib"; DROP']]);

			$this->assertSame(
				'SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = "revoltlibdrop" ORDER BY SCHEMA_NAME',
				$checker->schemaQuery(['database'=>$checker->arguments['database']])
			);
			$this->assertStringNotContainsString('WHERE', $checker->schemaQuery(['database'=>'']));
		}

		public function testIsAcceptable() {
			$checker = $this->newChecker();

			$this->assertTrue($checker->isAcceptable(['charset'=>'utf8mb4', 'collation'=>'utf8mb4_0900_ai_ci']));
			$this->assertTrue($checker->isAcceptable(['charset'=>'utf8mb4', 'collation'=>'utf8mb4_general_ci']));
			$this->assertFalse($checker->isAcceptable(['charset'=>'utf8mb3', 'collation'=>'utf8mb3_general_ci']));
			$this->assertFalse($checker->isAcceptable(['charset'=>'utf8', 'collation'=>'utf8_general_ci']));
			$this->assertFalse($checker->isAcceptable(['charset'=>'latin1', 'collation'=>'latin1_swedish_ci']));
			$this->assertFalse($checker->isAcceptable(['charset'=>'utf8mb4', 'collation'=>'']));
		}

		public function testIsTextColumn() {
			$checker = $this->newChecker();

			$this->assertTrue($checker->isTextColumn(['charset'=>'utf8mb4', 'data_type'=>'varchar']));
			$this->assertTrue($checker->isTextColumn(['charset'=>'utf8mb3', 'data_type'=>'text']));
			$this->assertTrue($checker->isTextColumn(['charset'=>'latin1', 'data_type'=>'enum']));
			$this->assertTrue($checker->isTextColumn(['charset'=>'utf8mb4', 'data_type'=>'set']));
			$this->assertFalse($checker->isTextColumn(['charset'=>'binary', 'data_type'=>'binary']));
			$this->assertFalse($checker->isTextColumn(['charset'=>'binary', 'data_type'=>'blob']));
			$this->assertFalse($checker->isTextColumn(['charset'=>NULL, 'data_type'=>'int']));
			$this->assertFalse($checker->isTextColumn(['charset'=>'', 'data_type'=>'varchar']));
		}

		public function testAssess() {
			$checker = $this->newChecker();
			$fixture = $this->fixture();
			$assessment = $checker->assess($fixture + ['database'=>'']);

			$this->assertSame(3, $assessment['column_count']);
			$this->assertSame(2, $assessment['database_default_count']);
			$this->assertSame(1, $assessment['table_default_count']);
			$this->assertSame(['mysql'], $assessment['skipped']);
			$this->assertArrayNotHasKey('mysql', $assessment['databases']);

			$revoltlib = $assessment['databases']['revoltlib'];

			$this->assertSame(3, $revoltlib['column_count']);
			$this->assertSame(['latin1'=>1, 'utf8mb3'=>2], $revoltlib['charset_counts']);
			$this->assertFalse($revoltlib['database_ok']);
			$this->assertFalse($revoltlib['tables']['Entry']['table_ok']);
			$this->assertCount(3, $revoltlib['tables']['Entry']['columns']);
			$this->assertTrue($revoltlib['tables']['Token']['table_ok']);
			$this->assertSame([], $revoltlib['tables']['Token']['columns']);

			$this->assertSame(0, $assessment['databases']['sortwords']['column_count']);
			$this->assertFalse($assessment['databases']['sortwords']['database_ok']);
			$this->assertTrue($assessment['databases']['earthfluent']['database_ok']);
			$this->assertSame(0, $assessment['databases']['earthfluent']['column_count']);

			$one = $checker->assess($fixture + ['database'=>'earthfluent']);

			$this->assertSame(['earthfluent'], array_keys($one['databases']));
			$this->assertSame(0, $one['column_count']);
			$this->assertTrue($one['found_wanted']);

			$missing = $checker->assess($fixture + ['database'=>'nosuch']);

			$this->assertFalse($missing['found_wanted']);
			$this->assertSame([], $missing['databases']);
		}

		public function testSummaryLine() {
			$checker = $this->newChecker();

			$this->assertSame('all clear', $checker->summaryLine(['assessment'=>[
				'column_count'=>0,
				'database_default_count'=>0,
				'table_default_count'=>0,
			]]));
			$this->assertSame('1 column to fix', $checker->summaryLine(['assessment'=>[
				'column_count'=>1,
				'database_default_count'=>4,
				'table_default_count'=>4,
			]]));
			$this->assertSame('2 columns to fix', $checker->summaryLine(['assessment'=>[
				'column_count'=>2,
				'database_default_count'=>0,
				'table_default_count'=>0,
			]]));
			$this->assertSame('0 columns to fix; 1 database default is not utf8mb4', $checker->summaryLine(['assessment'=>[
				'column_count'=>0,
				'database_default_count'=>1,
				'table_default_count'=>0,
			]]));
			$this->assertSame('0 columns to fix; 2 table defaults are not utf8mb4', $checker->summaryLine(['assessment'=>[
				'column_count'=>0,
				'database_default_count'=>0,
				'table_default_count'=>2,
			]]));
			$this->assertSame('0 columns to fix; 1 database default and 1 table default are not utf8mb4', $checker->summaryLine(['assessment'=>[
				'column_count'=>0,
				'database_default_count'=>1,
				'table_default_count'=>1,
			]]));
		}

		public function testAlterForDatabase() {
			$checker = $this->newChecker();

			$this->assertSame(
				'ALTER DATABASE `revoltlibDROP` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;',
				$checker->alterForDatabase(['database'=>'revoltlib`; DROP'])
			);
		}

		public function testAlterForTable() {
			$checker = $this->newChecker();

			$this->assertSame(
				'ALTER TABLE `revoltlib`.`Entry` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;',
				$checker->alterForTable(['database'=>'revoltlib', 'table'=>'Entry`;'])
			);
		}

		public function testRender() {
			$checker = $this->newChecker();
			$assessment = $checker->assess($this->fixture() + ['database'=>'']);
			$report = $checker->render([
				'assessment'=>$assessment,
				'connection'=>[
					'character_set_client'=>'utf8mb4',
					'character_set_connection'=>'utf8mb4',
					'character_set_results'=>'',
					'character_set_server'=>'latin1',
				],
			]);

			$this->assertStringContainsString('connection, as GGCMS connects (set_charset is not called)', $report);
			$this->assertStringContainsString('  character_set_client  utf8mb4', $report);
			$this->assertStringContainsString('  character_set_results  (not reported)', $report);
			$this->assertStringContainsString('  character_set_server  latin1', $report);
			$this->assertStringContainsString('Passed over system databases: mysql.', $report);
			$this->assertStringContainsString('earthfluent: all clear', $report);
			$this->assertStringContainsString('revoltlib: 3 columns to fix (1 latin1, 2 utf8mb3)', $report);
			$this->assertStringContainsString('    Title varchar utf8mb3 utf8mb3_general_ci', $report);
			$this->assertStringContainsString('    Text text latin1 latin1_swedish_ci', $report);
			$this->assertStringContainsString('    Verdict enum utf8mb3 utf8mb3_general_ci', $report);
			$this->assertStringContainsString('ALTER DATABASE `revoltlib` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;', $report);
			$this->assertStringContainsString('ALTER TABLE `revoltlib`.`Entry` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;', $report);
			$this->assertStringContainsString('sortwords: 0 columns to fix', $report);
			$this->assertStringContainsString('ALTER DATABASE `sortwords` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;', $report);
			$this->assertStringContainsString("3 columns to fix\nPrinted only. Nothing was altered.", $report);
			$this->assertStringNotContainsString('Token', $report);
			$this->assertStringNotContainsString('Hash', $report);
			$this->assertStringNotContainsString('User char', $report);
			$this->assertStringNotContainsString('ALTER TABLE `sortwords`', $report);
			$this->assertStringNotContainsString('ALTER TABLE `earthfluent`', $report);
			$this->assertStringNotContainsString('Note varchar', $report);

			$empty = $checker->render([
				'assessment'=>$checker->assess([
					'schemas'=>[],
					'tables'=>[],
					'columns'=>[],
					'database'=>'',
				]),
				'connection'=>[
					'character_set_client'=>'utf8mb4',
					'character_set_connection'=>'utf8mb4',
					'character_set_results'=>'utf8mb4',
					'character_set_server'=>'utf8mb4',
				],
			]);

			$this->assertStringContainsString('No databases matched.', $empty);
			$this->assertStringNotContainsString('all clear', $empty);

			$system = $checker->render([
				'assessment'=>$checker->assess($this->fixture() + ['database'=>'mysql']),
				'connection'=>[
					'character_set_client'=>'utf8mb4',
					'character_set_connection'=>'utf8mb4',
					'character_set_results'=>'utf8mb4',
					'character_set_server'=>'utf8mb4',
				],
			]);

			$this->assertStringContainsString('mysql is a system database and is not checked.', $system);
			$this->assertStringNotContainsString('all clear', $system);
		}
	}

?>
