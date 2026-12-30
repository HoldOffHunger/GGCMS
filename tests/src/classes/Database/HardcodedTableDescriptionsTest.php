<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The descriptions DBAccess binds by, held against the schema new sites are
		built from.  A column missing here is bound as a string and left out of
		every GetRecords() select; a type left behind is a wrong answer to anyone
		who asks how much it holds.
	*/

	class HardcodedTableDescriptionsTest extends GGCMSTestCase {
		public function descriptions() {
			$this->requireEngine(['file'=>'classes/Database/HardcodedTableDescriptions.php']);

			return new HardcodedTableDescriptions([]);
		}

			// table => [column => type], from each CREATE TABLE of clonefrom.sql
		public function schema() {
			preg_match_all('/^CREATE TABLE `(\w+)` \((.*?)^\) ENGINE=/ms', file_get_contents(GGCMS_CLI_DIR . 'sql/clonefrom.sql'), $tables, PREG_SET_ORDER);

			$schema = [];

			foreach($tables as $table) {
				preg_match_all('/^\s+`(\w+)` (\w+(?:\([^)]*\))?)/m', $table[2], $columns, PREG_SET_ORDER);

				foreach($columns as $column) {
					$schema[$table[1]][$column[1]] = $column[2];
				}
			}

			return $schema;
		}

		public function testEveryDescriptionMatchesTheSchema() {
			$descriptions = $this->descriptions();
			$compared = 0;

			foreach($this->schema() as $table => $columns) {
				$function = 'HardcodedTable_' . $table;

				if(!method_exists($descriptions, $function)) {
					continue;		# DBAccess::GetRecordDescription() asks the database for the rest
				}

				$described = $descriptions->$function();

				$this->assertEquals($columns, array_combine(array_keys($described), array_column($described, 'Type')), $table);		# in whatever order

				foreach($described as $column => $description) {
					$this->assertSame(explode('(', $description['Type'])[0], $description['TypeBase'], $table . '.' . $column);
				}

				$compared++;
			}

			$this->assertGreaterThan(30, $compared);
		}

			// Every entry's child table has the two columns the ORM reads it by
		public function testEveryChildTableIsDescribed() {
			$this->requireEngine(['file'=>'classes/Database/ORM.php']);

			$descriptions = $this->descriptions();
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);

			foreach($orm->GetChildRecordTypes() as $table) {
				$described = $descriptions->{'HardcodedTable_' . $table}();

				$this->assertArrayHasKey('id', $described, $table);
				$this->assertArrayHasKey('Entryid', $described, $table);
			}
		}
	}

?>
