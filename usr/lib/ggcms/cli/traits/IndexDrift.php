<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Compares one database's indexes with another's.

		Its own trait, rather than more of SchemaChecker, because SchemaChecker
		uses the DBAccess trait and so can't be loaded beside the engine, which
		is how the tests load everything.  Nothing here asks the database
		anything: it is given information_schema.STATISTICS rows.

		An index is compared by what it does (its type, uniqueness, columns,
		prefix lengths and order), and only then by its name.  A site whose
		index does clonefrom's job under another name isn't missing anything.

		A primary key is the exception: it is one by its name, which MySQL lets
		no other index have, and a unique index on the same columns doesn't do
		its job.  It may be NULL, and nothing takes it for the row's identity.
	*/

	trait IndexDrift {

			// indexesByTable()
			// Tests: IndexDriftTest::testIndexesByTable()
			// Test file: tests/cli/traits/IndexDriftTest.php
			/*
				STATISTICS holds a row per indexed column.  This makes them
				[table][index name] => ['definition'=>..., 'unique'=>...,
				'columns'=>...], the name keyed in lower case because MySQL
				doesn't tell `publish` from `Publish`.
			*/

		public function indexesByTable($args) {
			$parts = [];

			foreach($args['rows'] as $row) {
				$column = $row['COLUMN_NAME'] ?? NULL;

					// These strings are compared, so a name that could be read as anything but one column is quoted:
					// a column called "A, B" is not the columns A and B
				if($column !== NULL && !preg_match('/^[\w$]+$/Du', $column)) {
					$column = '`' . str_replace('`', '``', $column) . '`';
				}

				if($column === NULL) {
					$column = '(' . ($row['EXPRESSION'] ?? '') . ')';		# an index on an expression names no column
				}

				if(!empty($row['SUB_PART'])) {
					$column .= '(' . $row['SUB_PART'] . ')';
				}

				if(($row['COLLATION'] ?? '') === 'D') {
					$column .= ' DESC';
				}

				$index = &$parts[$row['TABLE_NAME']][strtolower($row['INDEX_NAME'])];
				$index['name'] = $row['INDEX_NAME'];
				$index['type'] = $row['INDEX_TYPE'];
				$index['unique'] = !(int)$row['NON_UNIQUE'];
				$index['visible'] = ($row['IS_VISIBLE'] ?? 'YES') !== 'NO';
				$index['columns'][(int)$row['SEQ_IN_INDEX']] = $column;
				unset($index);
			}

			foreach($parts as $table => $indexes) {
				foreach($indexes as $key => $index) {
					ksort($index['columns']);

					$columns = $index['type'] . ' (' . implode(', ', $index['columns']) . ')';
					$kind = $key === 'primary' ? 'PRIMARY KEY ' : ($index['unique'] ? 'UNIQUE ' : '');

					$parts[$table][$key] = [
						'name'=>$index['name'],
						'unique'=>$index['unique'],
						'visible'=>$index['visible'],
						'columns'=>$columns,
							// An invisible index is kept up to date and never used, so it doesn't do its job
						'definition'=>$kind . $columns . ($index['visible'] ? '' : ' INVISIBLE'),
					];
				}
			}

			return $parts;
		}

			// indexProblems()
			// Tests: IndexDriftTest::testIndexProblems(), IndexDriftTest::testIndexProblemsReportsADuplicateOnce(),
			// IndexDriftTest::testIndexProblemsKeepsThePrimaryKeyApart(), IndexDriftTest::testIndexProblemsReportsANameUsedForSomethingElse(),
			// IndexDriftTest::testIndexProblemsNeverKeepsAnInvisibleIndexInstead()
			// Test file: tests/cli/traits/IndexDriftTest.php
			/*
				What one table's indexes have wrong, as [index name => finding].
				'reference' is the same table's indexes in the reference
				database, or an empty list to look for duplicates alone.
			*/

		public function indexProblems($args) {
			$present = $args['present'];
			$reference = $args['reference'];
			$reference_name = $args['reference_name'];

			$problems = [];

			$present_definitions = array_column($present, 'definition');
			$reference_definitions = array_column($reference, 'definition');

				// A primary key does all that a unique index on its columns does, though not the other way about
			if(isset($present['primary'])) {
				$present_definitions[] = 'UNIQUE ' . $present['primary']['columns'];
			}

			foreach($reference as $key => $index) {
				if(in_array($index['definition'], $present_definitions, TRUE)) {
					continue;
				}

				if(isset($present[$key])) {
					$problems[$index['name']] = 'differs -- ' . $present[$key]['definition'] . ' here, ' . $index['definition'] . ' in ' . $reference_name;
				} else {
					$problems[$index['name']] = 'missing -- ' . $index['definition'] . ' in ' . $reference_name;
				}
			}

			$duplicates = $this->duplicateIndexes(['present'=>$present, 'reference'=>$reference]);

			foreach($present as $key => $index) {
					// Already reported, as differing
				if(isset($reference[$key]) && isset($problems[$reference[$key]['name']])) {
					continue;
				}

				if(isset($duplicates[$key])) {
					$problems[$index['name']] = 'duplicate -- ' . $index['definition'] . ', the same as ' . $duplicates[$key];
					continue;
				}

				if(!$reference || in_array($index['definition'], $reference_definitions, TRUE)) {
					continue;
				}

				$problems[$index['name']] = 'unknown -- ' . $index['definition'] . ', absent from ' . $reference_name;
			}

			return $problems;
		}

			/*
				[index key => the name of the index it repeats].  ALTER TABLE
				ADD INDEX with no name, run twice, leaves Resolved, Resolved_2
				and Resolved_3, and every write then keeps all three.  The one
				kept is one that reads can use, so not an invisible one; then
				the unique one, since it also enforces something; then the one
				clonefrom names; then the first.
			*/

		public function duplicateIndexes($args) {
			$groups = [];

			foreach($args['present'] as $key => $index) {
				$groups[$index['columns']][] = $key;
			}

			$duplicates = [];

			foreach($groups as $keys) {
				usort($keys, function($left, $right) use ($args) {
					foreach([$right, $left] as $position => $key) {
						$rank[$position] = [$key === 'primary', $args['present'][$key]['visible'], $args['present'][$key]['unique'], isset($args['reference'][$key])];
					}

					return ($rank[0] <=> $rank[1]) ?: strnatcmp($left, $right);
				});

				$kept = $keys[0];
				$enforcing = $args['present'][$kept]['unique'] ? $kept : NULL;

				foreach(array_slice($keys, 1) as $key) {
						// An invisible unique index still refuses a repeat, which the visible one kept doesn't, so one of those stays too
					if($args['present'][$key]['unique'] && $enforcing === NULL) {
						$enforcing = $key;
						continue;
					}

						// Two unique indexes, or a primary key and a unique one, are still one too many
					$duplicates[$key] = $args['present'][$args['present'][$key]['unique'] ? $enforcing : $kept]['name'];
				}
			}

			return $duplicates;
		}
	}

?>
