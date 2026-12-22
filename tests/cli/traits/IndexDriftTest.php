<?php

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
				'primary'=>'UNIQUE BTREE (id)',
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

			// wordweight's InternalServerErrorOld, as it was on 22 Dec 2026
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
	}

?>
