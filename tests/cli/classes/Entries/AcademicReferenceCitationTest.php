<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		AcademicReferenceCitation decides where a citation's source is and
		what its row holds (J-952).  The database's answers are handed in,
		so each outcome is tested without one.
	*/

	class AcademicReferenceCitationTest extends GGCMSTestCase {
		public function source($citation, $source_exists = TRUE) {
			$this->requireCLI(['file'=>'classes/Entries/AcademicReferenceCitation.php']);

			return (new AcademicReferenceCitation([]))->Source([
				'citation'=>$citation,
				'books'=>['the-oxford-spanish-dictionary'=>75901],
				'source_exists'=>$source_exists,
			]);
		}

		public function testABookIsFoundByItsCodeAndALibraryTextByItsEntryId() {
			$this->assertSame(75901, $this->source(['Entryid'=>68, 'ReferenceCode'=>'the-oxford-spanish-dictionary'])['id']);
			$this->assertSame(1560, $this->source(['Entryid'=>657, 'ReferenceEntryid'=>1560])['id']);
		}

		public function testASourceThatCannotBeFoundSaysWhy() {
				// A code that names no book is never rescued by an entry id beside it
			$this->assertSame('no book coded "larousse" under the Reference branch', $this->source(['Entryid'=>68, 'ReferenceCode'=>'larousse', 'ReferenceEntryid'=>1560])['reason']);
			$this->assertSame('no ReferenceCode and no ReferenceEntryid', $this->source(['Entryid'=>657])['reason']);
			$this->assertSame('its source is the entry itself', $this->source(['Entryid'=>657, 'ReferenceEntryid'=>657])['reason']);
			$this->assertSame('no source entry 9', $this->source(['Entryid'=>657, 'ReferenceEntryid'=>9], FALSE)['reason']);
			$this->assertSame(0, $this->source(['Entryid'=>657, 'ReferenceEntryid'=>9], FALSE)['id']);
		}

		public function testTheRowCarriesTheHeadingWriteUpAndQuoteEachCutToItsColumn() {
			$this->requireCLI(['file'=>'classes/Entries/AcademicReferenceCitation.php']);

			$row = (new AcademicReferenceCitation([]))->Row(['book'=>1560, 'citation'=>[
				'Entryid'=>657, 'Verdict'=>'mentions', 'Heading'=>' Russell finds the chaos telling ',
				'WriteUp'=>str_repeat('w', 1100), 'Quote'=>'In this work he represents belief in God.',
			]]);

			$this->assertSame(657, $row['Entryid']);
			$this->assertSame(1560, $row['ReferenceEntryid']);
			$this->assertSame('Russell finds the chaos telling', $row['Heading']);
			$this->assertSame(1024, mb_strlen($row['WriteUp']));
			$this->assertSame('In this work he represents belief in God.', $row['Quote']);
			$this->assertSame('', $row['Note']);
					// None given is no priority
			$this->assertSame(0, $row['Priority']);
		}

		public function testTheRowCarriesAPriorityAndNeverANegativeOne() {
			$this->requireCLI(['file'=>'classes/Entries/AcademicReferenceCitation.php']);

			$citation = ['Entryid'=>657, 'Verdict'=>'mentions', 'Heading'=>'h', 'Quote'=>'q'];
			$importer = new AcademicReferenceCitation([]);

			$this->assertSame(2, $importer->Row(['book'=>1560, 'citation'=>$citation + ['Priority'=>'2']])['Priority']);
			$this->assertSame(0, $importer->Row(['book'=>1560, 'citation'=>$citation + ['Priority'=>-5]])['Priority']);
			$this->assertSame(0, $importer->Row(['book'=>1560, 'citation'=>$citation + ['Priority'=>'first']])['Priority']);
		}
	}

?>
