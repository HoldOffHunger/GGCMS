<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_CLI_DIR . 'traits/IndexDrift.php');

	class IndexDriftTestSubject {
		use IndexDrift;
	}

	class IndexDriftTest extends GGCMSTestCase {
			// One STATISTICS row per column, as MySQL gives them
		private function rows($args) {
			$rows = [];

			foreach($args['columns'] as $position => $column) {
				$rows[] = array_merge([
					'TABLE_NAME'=>$args['table'] ?? 'Comment',
					'INDEX_NAME'=>$args['name'],
					'NON_UNIQUE'=>$args['non_unique'] ?? 1,
					'SEQ_IN_INDEX'=>$position + 1,
					'COLUMN_NAME'=>$column,
					'COLLATION'=>'A',
					'SUB_PART'=>NULL,
					'INDEX_TYPE'=>$args['type'] ?? 'BTREE',
					'IS_VISIBLE'=>'YES',
					'EXPRESSION'=>NULL,
				], $args['change'] ?? []);
			}

			return $rows;
		}

		private function indexes($args) {
			$rows = [];

			foreach($args as $index) {
				$rows = array_merge($rows, $this->rows($index));
			}

			return (new IndexDriftTestSubject())->indexesByTable(['rows'=>$rows])['Comment'] ?? [];
		}

		private function problems($args) {
			return (new IndexDriftTestSubject())->indexProblems([
				'present'=>$this->indexes($args['present']),
				'reference'=>$this->indexes($args['reference']),
				'reference_name'=>'clonefrom',
			]);
		}

		private function sorted($problems) {
			ksort($problems);

			return $problems;
		}

		public function testIndexesByTable() {
			$indexes = $this->indexes([
				['name'=>'Two', 'columns'=>['A', 'B']],
				['name'=>'PRIMARY', 'columns'=>['id'], 'non_unique'=>0],
				['name'=>'Short', 'columns'=>['Body'], 'change'=>['SUB_PART'=>255]],
				['name'=>'Text', 'columns'=>['Body'], 'type'=>'FULLTEXT', 'change'=>['COLLATION'=>NULL]],
				['name'=>'Newest', 'columns'=>['Day'], 'change'=>['COLLATION'=>'D']],
				['name'=>'Email', 'columns'=>[NULL], 'non_unique'=>'0', 'change'=>['EXPRESSION'=>'nullif(`Email`,\'\')']],
				['name'=>'Off', 'columns'=>['A'], 'change'=>['IS_VISIBLE'=>'NO']],
			]);

			$this->assertSame([
				'two'=>'BTREE (A, B)',
				'primary'=>'PRIMARY KEY BTREE (id)',
				'short'=>'BTREE (Body(255))',
				'text'=>'FULLTEXT (Body)',
				'newest'=>'BTREE (Day DESC)',
				'email'=>'UNIQUE BTREE ((nullif(`Email`,\'\')))',
				'off'=>'BTREE (A) INVISIBLE',
			], array_map(function($index) { return $index['definition']; }, $indexes));

				// The columns' order comes from SEQ_IN_INDEX, not from the order the rows arrive in
			$rows = array_reverse($this->rows(['name'=>'Two', 'columns'=>['A', 'B']]));
			$this->assertSame('BTREE (A, B)', (new IndexDriftTestSubject())->indexesByTable(['rows'=>$rows])['Comment']['two']['definition']);

			$this->assertSame([], (new IndexDriftTestSubject())->indexesByTable(['rows'=>[]]));
		}

		public function testIndexProblems() {
			$primary = ['name'=>'PRIMARY', 'columns'=>['id'], 'non_unique'=>0];
			$reference = [$primary, ['name'=>'Rejected', 'columns'=>['Rejected']]];

			$this->assertSame([], $this->problems(['reference'=>$reference, 'present'=>$reference]));

				// The same index under another name, or another case of its own, does the job
			$this->assertSame([], $this->problems(['reference'=>$reference, 'present'=>[$primary, ['name'=>'WasRejected', 'columns'=>['Rejected']]]]));
			$this->assertSame([], $this->problems(['reference'=>$reference, 'present'=>[$primary, ['name'=>'rejected', 'columns'=>['Rejected']]]]));

			$this->assertSame(
				['Rejected'=>'missing -- BTREE (Rejected) in clonefrom'],
				$this->problems(['reference'=>$reference, 'present'=>[$primary]])
			);

				// A table that has lost every index, the primary key too
			$this->assertSame(['PRIMARY', 'Rejected'], array_keys($this->problems(['reference'=>$reference, 'present'=>[]])));

			$this->assertSame(
				['Rejected'=>'differs -- BTREE (Rejected(255)) here, BTREE (Rejected) in clonefrom'],
				$this->problems(['reference'=>$reference, 'present'=>[$primary, ['name'=>'Rejected', 'columns'=>['Rejected'], 'change'=>['SUB_PART'=>255]]]])
			);

				// Switched off, an index is as good as missing
			$this->assertStringStartsWith('differs', $this->problems([
				'reference'=>$reference,
				'present'=>[$primary, ['name'=>'Rejected', 'columns'=>['Rejected'], 'change'=>['IS_VISIBLE'=>'NO']]],
			])['Rejected']);

			$this->assertSame(
				['DisplayOrder'=>'unknown -- BTREE (DisplayOrder), absent from clonefrom'],
				$this->problems(['reference'=>$reference, 'present'=>array_merge($reference, [['name'=>'DisplayOrder', 'columns'=>['DisplayOrder']]])])
			);
		}

			// A unique index holds a table's rows apart, and still isn't its primary key
		public function testIndexProblemsKeepsThePrimaryKeyApart() {
			$primary = ['name'=>'PRIMARY', 'columns'=>['id'], 'non_unique'=>0];
			$unique = ['name'=>'unique_id', 'columns'=>['id'], 'non_unique'=>0];
			$code = ['name'=>'Code', 'columns'=>['Code'], 'non_unique'=>0];

			$this->assertSame([
				'PRIMARY'=>'missing -- PRIMARY KEY BTREE (id) in clonefrom',
				'unique_id'=>'unknown -- UNIQUE BTREE (id), absent from clonefrom',
			], $this->problems(['reference'=>[$primary], 'present'=>[$unique]]));

			$this->assertSame(
				['PRIMARY'=>'missing -- PRIMARY KEY BTREE (id) in clonefrom'],
				$this->problems(['reference'=>[$primary, $unique], 'present'=>[$unique]])
			);

				// The primary key moved to another column, with a unique index left on the old one
			$this->assertSame(
				'differs -- PRIMARY KEY BTREE (Code) here, PRIMARY KEY BTREE (id) in clonefrom',
				$this->problems(['reference'=>[$primary], 'present'=>[array_merge($primary, ['columns'=>['Code']]), $unique]])['PRIMARY'] ?? ''
			);

				// The other way about, a primary key does all a unique index does; what's reported is that clonefrom has none
			$this->assertSame(
				['PRIMARY'=>'unknown -- PRIMARY KEY BTREE (id), absent from clonefrom'],
				$this->problems(['reference'=>[$unique], 'present'=>[$primary]])
			);

				// So dropping the index called a duplicate doesn't then make it missing
			$both = ['reference'=>[$primary, $unique], 'present'=>[$primary, $unique]];
			$this->assertSame(['unique_id'=>'duplicate -- UNIQUE BTREE (id), the same as PRIMARY'], $this->problems($both));
			$this->assertSame([], $this->problems(['present'=>[$primary]] + $both));

				// Two ordinary unique indexes are the same whatever they're called
			$this->assertSame([], $this->problems(['reference'=>[$primary, $code], 'present'=>[$primary, ['name'=>'ByCode'] + $code]]));
		}

			// clonefrom's index under another name mustn't hide what its own name is used for here
		public function testIndexProblemsReportsANameUsedForSomethingElse() {
			$this->assertSame(
				['rejected'=>'unknown -- BTREE (Approved), absent from clonefrom'],
				$this->problems([
					'reference'=>[['name'=>'Rejected', 'columns'=>['Rejected']]],
					'present'=>[['name'=>'WasRejected', 'columns'=>['Rejected']], ['name'=>'rejected', 'columns'=>['Approved']]],
				])
			);

				// Reported once as differing, whatever the case of its name
			$this->assertSame(
				['Rejected'=>'differs -- BTREE (Approved) here, BTREE (Rejected) in clonefrom'],
				$this->problems([
					'reference'=>[['name'=>'Rejected', 'columns'=>['Rejected']]],
					'present'=>[['name'=>'rejected', 'columns'=>['Approved']]],
				])
			);

				// Nor is it only a duplicate, when clonefrom's index of that name is missing
			$this->assertSame(
				['Code'=>'unknown -- UNIQUE BTREE (Approved), absent from clonefrom', 'Rejected'=>'differs -- BTREE (Approved) here, BTREE (Rejected) in clonefrom'],
				$this->sorted($this->problems([
					'reference'=>[['name'=>'Rejected', 'columns'=>['Rejected']]],
					'present'=>[['name'=>'Rejected', 'columns'=>['Approved']], ['name'=>'Code', 'columns'=>['Approved'], 'non_unique'=>0]],
				]))
			);
		}

			// wordweight's InternalServerErrorOld, as it was on 22 Dec 2026
		public function testIndexProblemsNeverKeepsAnInvisibleIndexInstead() {
			$invisible = ['IS_VISIBLE'=>'NO'];
			$working = ['name'=>'Zed', 'columns'=>['Code']];

				// No read uses the invisible one, so it is the one too many, whatever sorts first
			$this->assertEquals(['Again'=>'duplicate -- BTREE (Code) INVISIBLE, the same as Zed'], $this->problems([
				'reference'=>[],
				'present'=>[['name'=>'Again', 'columns'=>['Code'], 'change'=>$invisible], $working],
			]));

				// An invisible unique index still refuses a repeat, and the other still serves reads: both are needed
			$this->assertSame([], $this->problems([
				'reference'=>[],
				'present'=>[['name'=>'Again', 'columns'=>['Code'], 'non_unique'=>0, 'change'=>$invisible], $working],
			]));

				// But one that refuses repeats is enough, and an invisible index that does neither is always too many
			$this->assertEquals([
				'U2'=>'duplicate -- UNIQUE BTREE (Code) INVISIBLE, the same as U1',
				'U3'=>'duplicate -- UNIQUE BTREE (Code) INVISIBLE, the same as U1',
				'Plain'=>'duplicate -- BTREE (Code) INVISIBLE, the same as Zed',
			], $this->problems([
				'reference'=>[],
				'present'=>[
					['name'=>'U3', 'columns'=>['Code'], 'non_unique'=>0, 'change'=>$invisible],
					['name'=>'Plain', 'columns'=>['Code'], 'change'=>$invisible],
					['name'=>'U2', 'columns'=>['Code'], 'non_unique'=>0, 'change'=>$invisible],
					$working,
					['name'=>'U1', 'columns'=>['Code'], 'non_unique'=>0, 'change'=>$invisible],
				],
			]));
		}

		public function testIndexProblemsReportsADuplicateOnce() {
			$reference = [['name'=>'Resolved', 'columns'=>['Resolved']]];

			$this->assertEquals([
				'Resolved_2'=>'duplicate -- BTREE (Resolved), the same as Resolved',
				'Resolved_3'=>'duplicate -- BTREE (Resolved), the same as Resolved',
			], $this->problems([
				'reference'=>$reference,
				'present'=>[['name'=>'Resolved_3', 'columns'=>['Resolved']], ['name'=>'Resolved_2', 'columns'=>['Resolved']], ['name'=>'Resolved', 'columns'=>['Resolved']]],
			]));

				// Kept: the one clonefrom names, whatever sorts first; but a unique one before either
			$this->assertSame(['Again'], array_keys($this->problems([
				'reference'=>$reference,
				'present'=>[['name'=>'Again', 'columns'=>['Resolved']], ['name'=>'Resolved', 'columns'=>['Resolved']]],
			])));
			$this->assertSame(['Copy'], array_keys($this->problems([
				'reference'=>[],
				'present'=>[['name'=>'Copy', 'columns'=>['Code']], ['name'=>'Zed', 'columns'=>['Code'], 'non_unique'=>0]],
			])));

				// The same columns under another type, or in another order, are another index
			$this->assertSame([], $this->problems([
				'reference'=>[],
				'present'=>[
					['name'=>'A', 'columns'=>['X', 'Y']],
					['name'=>'B', 'columns'=>['Y', 'X']],
					['name'=>'C', 'columns'=>['X', 'Y'], 'type'=>'FULLTEXT'],
				],
			]));
		}

			// Lola's third case (R-270.1): a comma, a bracket or a word in a column's name is not the index's own
		public function testIndexProblemsReadsEachColumnApart() {
			foreach([
				[['A, B'], ['A', 'B']],
				[['A DESC'], ['A']],
				[['A(10)'], ['A']],
				[['(A)'], ['A']],
				[['A`, `B'], ['A', 'B']],
				[['A, B', 'C'], ['A', 'B, C']],
			] as list($one, $other)) {
				$label = json_encode([$one, $other]);

				$this->assertSame([], $this->problems([
					'reference'=>[],
					'present'=>[['name'=>'one', 'columns'=>$one], ['name'=>'other', 'columns'=>$other]],
				]), $label);

					// And a site whose index is on the other columns does not have clonefrom's
				$this->assertStringStartsWith('differs', $this->problems([
					'reference'=>[['name'=>'one', 'columns'=>$one]],
					'present'=>[['name'=>'one', 'columns'=>$other]],
				])['one'] ?? 'nothing', $label);
			}

			$this->assertEquals(['two'=>'duplicate -- BTREE (`A, B`), the same as one'], $this->problems([
				'reference'=>[],
				'present'=>[['name'=>'one', 'columns'=>['A, B']], ['name'=>'two', 'columns'=>['A, B']]],
			]));
		}
	}

?>
