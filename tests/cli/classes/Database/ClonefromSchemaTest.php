<?php

	/*
		The schema new sites are built from, held against what J-444's
		conversion makes of the live ones.  CONVERT TO CHARACTER SET utf8mb4
		widens a TEXT to MEDIUMTEXT and a MEDIUMTEXT to LONGTEXT, so that each
		still holds as many characters as before; a clonefrom.sql that kept
		the old types gave a new site a different schema from every converted
		one (J-444's try-to-break pass, 19 Dec 2026).  Read from the file, so
		nothing reaches MySQL.
	*/

	class ClonefromSchemaTest extends GGCMSTestCase {
		public function schema() {
			$location = dirname(__DIR__, 4) . '/usr/lib/ggcms/cli/sql/clonefrom.sql';

			$this->assertFileExists($location);

			return file_get_contents($location);
		}

			// table => [column => type], from each CREATE TABLE
		public function columns() {
			preg_match_all('/^CREATE TABLE `(\w+)` \((.*?)^\) ENGINE=/ms', $this->schema(), $tables, PREG_SET_ORDER);

			$columns = [];

			foreach($tables as $table) {
				preg_match_all('/^\s+`(\w+)` (\w+)/m', $table[2], $matches, PREG_SET_ORDER);

				foreach($matches as $match) {
					$columns[$table[1]][$match[1]] = strtolower($match[2]);
				}
			}

			return $columns;
		}

		public function testEveryTableIsUtf8mb4() {
			$schema = $this->schema();

			$this->assertSame(0, preg_match_all('/CHARSET=(?!utf8mb4\b)/', $schema), 'a table that is not utf8mb4');
			$this->assertSame(substr_count($schema, 'CREATE TABLE'), substr_count($schema, 'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci'));
		}

		public function testTextColumnsAreWidenedAsTheConversionWidensThem() {
			$columns = $this->columns();

			$widened = [
				'Comment'=>['Comment'=>'mediumtext'],
				'Definition'=>['Definition'=>'mediumtext'],
				'InternalServerIssue'=>['ServerVariable'=>'mediumtext', 'PostVariable'=>'mediumtext', 'GetVariable'=>'mediumtext'],
				'TextBody'=>['Text'=>'longtext'],
			];

			foreach(['InternalServerError', 'InternalServerErrorOld'] as $table) {
				foreach(['ErrorMessage', 'ServerVariable', 'PostVariable', 'GetVariable', 'EnvironmentVariables'] as $column) {
					$widened[$table][$column] = 'mediumtext';
				}
			}

			foreach($widened as $table => $types) {
				foreach($types as $column => $type) {
					$this->assertSame($type, $columns[$table][$column] ?? NULL, $table . '.' . $column);
				}
			}
		}

			/*
				Already utf8mb4 before J-444, so the conversion left it as it
				was: a wider type here would differ from the live sites the
				other way.
			*/

		public function testAColumnThatWasAlreadyUtf8mb4KeepsItsType() {
			$columns = $this->columns();

			$this->assertSame('text', $columns['InternalServerErrorInstance']['UserReport'] ?? NULL);
		}
	}

?>
