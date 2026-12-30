<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		CodeReservation decides each row of a reservations file: an old
		address that should lead to an entry (J-249).  The database's answers
		are handed in, so every outcome is tested without one.
	*/

	class CodeReservationTest extends GGCMSTestCase {
		public function decider() {
			$this->requireCLI(['file'=>'classes/Entries/CodeReservation.php']);

			return new CodeReservation([]);
		}

		public function decide($row, $lookups = []) {
			return $this->decider()->Decide($lookups + [
				'row'=>$row,
				'seen'=>[],
				'entry_exists'=>TRUE,
				'assignments'=>[3065],
				'live_code'=>FALSE,
				'reservations'=>[],
			]);
		}

		public function testNormaliseTakesThePathAsTheHandlerAsksForIt() {
			$decider = $this->decider();

			$this->assertSame('anarchism/notes-[feb-1887]', $decider->Normalise(['code'=>'/anarchism/notes-[feb-1887]/view.php']));
			$this->assertSame('anarchism/notes-[feb-1887]', $decider->Normalise(['code'=>'/anarchism/notes-[feb-1887]/']));
			$this->assertSame('anarchism/notes-[feb-1887]', $decider->Normalise(['code'=>'anarchism/notes-[feb-1887]/modify.php']));
			$this->assertSame('people/mariel-cristina-støen', $decider->Normalise(['code'=>'people/mariel-cristina-støen']));
			$this->assertSame('part-18,-chapter-2', $decider->Normalise(['code'=>'part-18,-chapter-2']));
		}

		public function testNormaliseRefusesWhatCanNeverBeAPath() {
			$decider = $this->decider();

			foreach(['', '/', 'view.php', 'notes-??-1887', 'notes#1', 'two words', "tab\there", 'a//b', str_repeat('x', 511)] as $code) {
				$this->assertNull($decider->Normalise(['code'=>$code]), var_export($code, TRUE));
			}

			$this->assertSame(str_repeat('ø', 510), $decider->Normalise(['code'=>str_repeat('ø', 510)]), 'the limit is in letters, not bytes');
		}

		public function testANewOldAddressIsInserted() {
			$decision = $this->decide(['Entryid'=>'3061', 'Code'=>'/anarchism/notes-[feb-1887]/view.php']);

			$this->assertSame(['outcome'=>'insert', 'code'=>'anarchism/notes-[feb-1887]', 'assignmentid'=>3065], $decision);
		}

		public function testAReservationForTheSameEntryIsLeftAlone() {
			$decision = $this->decide(['Entryid'=>'3061', 'Code'=>'anarchism/notes-[feb-1887]'], ['reservations'=>[['Entryid'=>'3061', 'Assignmentid'=>'3065']]]);

			$this->assertSame('same', $decision['outcome']);
		}

		public function testAReservationForAnotherEntryIsNeverMoved() {
			$decision = $this->decide(['Entryid'=>'3061', 'Code'=>'conclusion'], ['reservations'=>[['Entryid'=>'900', 'Assignmentid'=>'901']]]);

			$this->assertSame('taken', $decision['outcome']);
		}

		public function testABareLiveCodeIsLeftToTheMatchingCodeRedirect() {
			$this->assertSame('live', $this->decide(['Entryid'=>'3061', 'Code'=>'conclusion'], ['live_code'=>TRUE])['outcome']);
			$this->assertSame('insert', $this->decide(['Entryid'=>'3061', 'Code'=>'old-book/conclusion'], ['live_code'=>TRUE])['outcome'], 'a path is never a live bare code');
		}

		public function testTheEntryAndItsPlaceMustBeKnown() {
			$this->assertSame('no entry', $this->decide(['Entryid'=>'1', 'Code'=>'a'], ['entry_exists'=>FALSE])['outcome']);
			$this->assertSame('no assignment', $this->decide(['Entryid'=>'1', 'Code'=>'a'], ['assignments'=>[]])['outcome']);
			$this->assertSame('which assignment', $this->decide(['Entryid'=>'1', 'Code'=>'a'], ['assignments'=>[5, 6]])['outcome']);
			$this->assertSame('which assignment', $this->decide(['Entryid'=>'1', 'Code'=>'a', 'Assignmentid'=>'7'], ['assignments'=>[5, 6]])['outcome']);

			$decision = $this->decide(['Entryid'=>'1', 'Code'=>'a', 'Assignmentid'=>'6'], ['assignments'=>[5, 6]]);
			$this->assertSame(['insert', 6], [$decision['outcome'], $decision['assignmentid']]);
		}

		public function testACodeRepeatedInTheFileIsTakenOnce() {
			$this->assertSame('repeated', $this->decide(['Entryid'=>'2', 'Code'=>'/a/b/'], ['seen'=>['a/b']])['outcome']);
		}

		public function testAnIdThatIsNotAWholeNumberIsRefused() {
			// "104oops" must never be read as entry 104 (R-249.2, Lola)
			foreach(['104oops', '0', '-104', '1e3', '0x68', ' ', '', '104.0', '0104'] as $entryid) {
				$this->assertSame('bad id', $this->decide(['Entryid'=>$entryid, 'Code'=>'conclusion'])['outcome'], var_export($entryid, TRUE));
			}

			$this->assertSame('bad id', $this->decide(['Entryid'=>'3061', 'Assignmentid'=>'3065oops', 'Code'=>'conclusion'])['outcome']);
			$this->assertSame('insert', $this->decide(['Entryid'=>'3061', 'Assignmentid'=>'3065', 'Code'=>'conclusion'])['outcome']);
			$this->assertSame('insert', $this->decide(['Entryid'=>'3061', 'Assignmentid'=>'', 'Code'=>'conclusion'])['outcome']);
		}

		public function testABadCodeSaysWhatItWas() {
			$this->assertSame(['outcome'=>'bad code', 'code'=>'notes-??'], $this->decide(['Entryid'=>'3061', 'Code'=>'notes-??']));
		}
	}

?>
