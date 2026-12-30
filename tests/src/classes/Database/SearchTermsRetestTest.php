<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-267's try-to-break pass (19 December 2026): suggestions the nightly
		file should never carry, and do. Each fails on b5544f6e.
	*/

	class SearchTermsRetestTest extends GGCMSTestCase {
		public function terms() {
			$this->requireEngine(['file'=>'classes/Database/SearchTerms.php']);
			$this->requireEngine(['file'=>'classes/Language/Words/BadWords_en.php']);

			return [new SearchTerms([]), (new BadWords_en())->Words()];
		}

			// The job's Step 2: drop "anything that looks like a URL".
			// Only ten endings are caught, and nothing with a path.

		public function testAddressesWithOtherEndingsAreNotSuggested() {
			[$terms, $bad_words] = $this->terms();

			foreach(['bit.ly/abc', 't.me/spamchannel', 'freecasino.bet', 'example.edu/page'] as $address) {
				$this->assertFalse($terms->IsSuggestable(['term'=>$address, 'badwords'=>$bad_words]), $address . ' looks like an address and was suggested');
			}
		}

			// The word splitter keeps apostrophes, so a listed word with 's
			// is a different word.

		public function testPossessiveOfABadWordIsNotSuggested() {
			[$terms, $bad_words] = $this->terms();

			$this->assertArrayHasKey('motherfucker', $bad_words);
			$this->assertFalse($terms->IsSuggestable(['term'=>"motherfucker's", 'badwords'=>$bad_words]));
		}
	}

?>
