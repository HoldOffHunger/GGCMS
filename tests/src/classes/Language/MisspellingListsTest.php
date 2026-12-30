<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The two misspelling lists the Wikipedia typo hunts feed (J-548): a slip
		found in real use goes into the main list's letter files, one searched
		for and never found goes into the UltraRare file.  Both are generated,
		so these check that what was generated still loads.
	*/

	class MisspellingListsTest extends GGCMSTestCase {
		public function testTheMainListLoadsWithAHuntsSlipUnderItsCorrection() {
			$this->requireEngine(['file'=>'classes/Language/EnglishMisspellings.php']);
			$list = new EnglishMisspellings([]);

			$this->assertContains('opportunties', $list->misspellings['opportunities']);
			$this->assertGreaterThan(200000, count($list->GetWords_Misspelled()));
		}

		public function testTheUltraRareFileLoadsEveryPair() {
			$this->requireEngine(['file'=>'classes/Language/UltraRareEnglishMisspellingDetector.php']);
			$path = GGCMS_DIR . 'classes/Language/Words/UltraRareEnglishMisspellings.tsv';
			$lines = count(file($path, FILE_SKIP_EMPTY_LINES));

			$detector = new UltraRareEnglishMisspellingDetector(['path'=>$path]);

			$this->assertCount($lines - 1, $detector->GetWords_Misspelled());
			$this->assertContains('verificasion', $detector->misspellings['verification']);
		}
	}

?>
