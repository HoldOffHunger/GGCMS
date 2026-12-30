<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The judgements AssociationHealthChecker makes once the rows are in,
		on made-up rows: each kind of problem is caught, and a healthy row,
		or a row of a Type that needs no SubType, is not.  The queries are
		checked by running the tool against Fumiko's copies.
	*/

	class AssociationHealthCheckerTest extends GGCMSTestCase {
		public function newChecker($args = []) {
			$this->requireCLI(['file'=>'classes/Entries/AssociationHealthChecker.php']);

			$checker = new AssociationHealthChecker([
				'argv'=>$args['argv'] ?? ['check_associations.php'],
			]);

			ob_start();
			$checker->setArguments();
			ob_end_clean();

			return $checker;
		}

		public function pairs() {
			return [
				'Role'=>['Author', 'Translator'],
				'Writing'=>[''],
			];
		}

		public function row($args) {
			return $args + [
				'Entryid'=>10,
				'ChosenEntryid'=>20,
				'Type'=>'Role',
				'SubType'=>'Author',
				'EntryFound'=>10,
				'EntryTitle'=>'A Made-Up Pamphlet',
				'EntryCode'=>'a-made-up-pamphlet',
				'ChosenTitle'=>'Ann Example',
				'ChosenCode'=>'ann-example',
			];
		}

		public function problems($findings) {
			$problems = [];

			foreach($findings as $finding) {
				$problems[] = $finding['id'] . ' ' . $finding['problem'];
			}

			return $problems;
		}

		public function testSetArguments() {
			$checker = $this->newChecker(['argv'=>['check_associations.php', '--site=examplelib.com, examplezine', '--summary', '--json']]);

			$this->assertSame(['examplelib', 'examplezine'], $checker->arguments['site']);
			$this->assertTrue($checker->arguments['summary']);
			$this->assertTrue($checker->arguments['json']);
			$this->assertFalse($checker->arguments['all']);
		}

		public function testFindProblemsPassesHealthyRows() {
			$checker = $this->newChecker();

			$rows = [
				$this->row(['id'=>1]),
				$this->row(['id'=>2, 'SubType'=>'Translator', 'ChosenEntryid'=>21]),
				$this->row(['id'=>3, 'Type'=>'Writing', 'SubType'=>'']),
			];

			$this->assertSame([], $checker->findProblems(['rows'=>$rows, 'pairs'=>$this->pairs()]));
			$this->assertSame(1, $checker->countNoSubTypeNeeded(['rows'=>$rows, 'pairs'=>$this->pairs()]));
		}

		public function testFindProblemsCatchesEachKind() {
			$checker = $this->newChecker();

			$rows = [
				$this->row(['id'=>1]),
				$this->row(['id'=>2, 'Type'=>'', 'ChosenEntryid'=>22]),
				$this->row(['id'=>3, 'SubType'=>'', 'ChosenEntryid'=>23]),
				$this->row(['id'=>4, 'SubType'=>'Autor', 'ChosenEntryid'=>24]),
				$this->row(['id'=>5, 'Entryid'=>99, 'EntryFound'=>NULL, 'EntryTitle'=>NULL, 'EntryCode'=>NULL, 'ChosenEntryid'=>25]),
				$this->row(['id'=>6]),
			];

			$findings = $checker->findProblems(['rows'=>$rows, 'pairs'=>$this->pairs()]);

			$this->assertSame([
				'2 blank type',
				'3 blank subtype',
				'4 unknown pair',
				'5 missing entry',
				'6 duplicate',
			], $this->problems($findings));

			$this->assertSame('(blank)/Author', $findings[0]['pair']);
			$this->assertSame('entry 10 "A Made-Up Pamphlet" (a-made-up-pamphlet)', $findings[0]['entry']);
			$this->assertSame('entry 22 "Ann Example" (ann-example)', $findings[0]['chosen']);
			$this->assertSame('not in the list of good pairs', $findings[2]['note']);
			$this->assertSame('entry 99 (none)', $findings[3]['entry']);
			$this->assertSame('the same as association 1', $findings[4]['note']);

			$counts = $checker->countProblems(['findings'=>$findings]);

			$this->assertSame(['blank type'=>1, 'blank subtype'=>1, 'unknown pair'=>1, 'missing entry'=>1, 'duplicate'=>1], $counts);
		}

		public function testPairProblemNamesTheNearMiss() {
			$checker = $this->newChecker();

			foreach([['role', 'Author'], ['Role', 'author'], [' Role', 'Author'], ['Role', 'Author '], ['writing', '']] as $pair) {
				$problem = $checker->pairProblem(['row'=>['Type'=>$pair[0], 'SubType'=>$pair[1]], 'pairs'=>$this->pairs()]);

				$this->assertSame('unknown pair', $problem['problem'], implode('/', $pair));
				$this->assertStringStartsWith('looks like ', $problem['note'], implode('/', $pair));
			}

			$problem = $checker->pairProblem(['row'=>['Type'=>'Role', 'SubType'=>'Author '], 'pairs'=>$this->pairs()]);

			$this->assertSame('looks like Role/Author', $problem['note']);
			$this->assertSame('Role/"Author "', $checker->describePair(['Type'=>'Role', 'SubType'=>'Author ']));
		}

		public function testPairProblemTreatsSpacesAsBlank() {
			$checker = $this->newChecker();

			$this->assertSame('blank type', $checker->pairProblem(['row'=>['Type'=>'  ', 'SubType'=>'Author'], 'pairs'=>$this->pairs()])['problem']);
			$this->assertSame('blank subtype', $checker->pairProblem(['row'=>['Type'=>'Role', 'SubType'=>' '], 'pairs'=>$this->pairs()])['problem']);
		}

			/*
				A row with two things wrong is two findings, and a duplicate of
				an unhealthy row is still reported as a duplicate.
			*/

		public function testFindProblemsReportsEveryProblemOfARow() {
			$checker = $this->newChecker();

			$rows = [
				$this->row(['id'=>7, 'Type'=>'', 'EntryFound'=>NULL]),
				$this->row(['id'=>8, 'Type'=>'', 'EntryFound'=>NULL]),
			];

			$this->assertSame([
				'7 blank type',
				'7 missing entry',
				'8 blank type',
				'8 missing entry',
				'8 duplicate',
			], $this->problems($checker->findProblems(['rows'=>$rows, 'pairs'=>$this->pairs()])));
		}

		public function testGetPairsReadsTheSharedList() {
			$checker = $this->newChecker();

			$pairs = $checker->getPairs(['database'=>'examplelib']);

			$this->assertIsArray($pairs);
			$this->assertContains('Author', $pairs['Role']);
			$this->assertSame([''], $pairs['Writing']);
		}

		public function testPrintTextSummary() {
			$checker = $this->newChecker(['argv'=>['check_associations.php', '--all', '--summary']]);

			$rows = [
				$this->row(['id'=>1]),
				$this->row(['id'=>2, 'Type'=>'']),
				$this->row(['id'=>3, 'Type'=>'Writing', 'SubType'=>'']),
			];

			ob_start();
			$checker->printText(['reports'=>[
				['site'=>'examplelib', 'associations'=>3, 'findings'=>$checker->findProblems(['rows'=>$rows, 'pairs'=>$this->pairs()]), 'nosubtype'=>1],
				['site'=>'examplezine', 'associations'=>0, 'findings'=>[], 'nosubtype'=>0],
			]]);
			$output = ob_get_clean();

			$this->assertStringContainsString('examplelib: 3 association(s); blank type 1, blank subtype 0, unknown pair 0, missing entry 0, duplicate 0', $output);
			$this->assertStringContainsString('healthy with no SubType, by the list of good pairs: 1', $output);
			$this->assertStringContainsString('No associations: examplezine', $output);
			$this->assertStringNotContainsString('association 2,', $output);
			$this->assertStringContainsString('2 site(s) checked; 1 finding(s).', $output);
		}
	}

?>
