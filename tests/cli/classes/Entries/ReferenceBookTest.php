<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		ReferenceBook decides whether a book of a books file can be made
		and what its rows hold (J-952).  Nothing in it asks the database.
	*/

	class ReferenceBookTest extends GGCMSTestCase {
		public function book($with = []) {
			return array_merge([
				'Code'=>'anarchist-portraits-avrich-1988', 'Title'=>'Anarchist Portraits', 'Authors'=>'Paul Avrich',
				'Publisher'=>'Princeton University Press', 'Year'=>'1988', 'ISBN'=>'9780691006093',
			], $with);
		}

		public function referenceBook() {
			$this->requireCLI(['file'=>'classes/Entries/ReferenceBook.php']);

			return new ReferenceBook([]);
		}

		public function testABookWithATitleACodeAndAWriterCanBeMade() {
			$this->assertSame('', $this->referenceBook()->Refusal(['book'=>$this->book()]));
				// An edited collection has editors and no authors
			$this->assertSame('', $this->referenceBook()->Refusal(['book'=>$this->book(['Authors'=>'', 'Editors'=>'Daniel Guérin'])]));
		}

		public function testABookThatCannotBeMadeSaysWhy() {
			$this->assertSame('no Title', $this->referenceBook()->Refusal(['book'=>$this->book(['Title'=>' '])]));
			$this->assertSame('no Authors and no Editors', $this->referenceBook()->Refusal(['book'=>$this->book(['Authors'=>''])]));
			$this->assertSame('its Code "Anarchist Portraits" is not lowercase words joined by hyphens', $this->referenceBook()->Refusal(['book'=>$this->book(['Code'=>'Anarchist Portraits'])]));
			$this->assertSame('its Code is the Reference branch\'s own', $this->referenceBook()->Refusal(['book'=>$this->book(['Code'=>'reference'])]));
		}

		public function testTheRowsAreACatalogCardAndNothingMore() {
			$rows = $this->referenceBook()->Rows(['book'=>$this->book(['Title'=>' The Slow Burning Fuse ', 'Text'=>'the whole book', 'Publisher'=>str_repeat('p', 300)])]);

			$this->assertSame(['Title', 'Subtitle', 'ListTitle', 'ListTitleSortKey', 'Code', 'Publish'], array_keys($rows['entry']));
			$this->assertSame('The Slow Burning Fuse', $rows['entry']['Title']);
			$this->assertSame('Slow Burning Fuse, The', $rows['entry']['ListTitle']);
			$this->assertSame('Slow Burning Fuse The', $rows['entry']['ListTitleSortKey']);
			$this->assertSame(['Authors', 'Editors', 'Translators', 'Publisher', 'Edition', 'Year', 'ISBN'], array_keys($rows['publication']));
			$this->assertSame(255, mb_strlen($rows['publication']['Publisher']));
			$this->assertSame('', $rows['publication']['Editors']);
		}

		public function testASortKeyDropsMarksAndAccents() {
			$this->assertSame('Élisée Reclus: “An Anarchist”', $this->referenceBook()->ListTitle(['title'=>'Élisée Reclus: “An Anarchist”']));
			$this->assertSame('Elisee Reclus An Anarchist', $this->referenceBook()->ListTitleSortKey(['title'=>'Élisée Reclus: “An Anarchist”']));
		}

		public function testABookIsChangedOnlyWhenTheSiteHoldsSomethingElse() {
			$reference_book = $this->referenceBook();
			$rows = $reference_book->Rows(['book'=>$this->book()]);

			$this->assertFalse($reference_book->Changed(['rows'=>$rows, 'live'=>['entry'=>$rows['entry'] + ['id'=>9], 'publication'=>$rows['publication'] + ['id'=>4]]]));
			$this->assertTrue($reference_book->Changed(['rows'=>$rows, 'live'=>['entry'=>$rows['entry'], 'publication'=>array_merge($rows['publication'], ['Year'=>'1990'])]]));
				// An entry made without its Publication row is finished on the next run
			$this->assertTrue($reference_book->Changed(['rows'=>$rows, 'live'=>['entry'=>$rows['entry'], 'publication'=>NULL]]));
		}
	}

?>
