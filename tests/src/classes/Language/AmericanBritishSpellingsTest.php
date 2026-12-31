<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The Americanizer turns British spellings into American ones, and leaves
		a good American word, or a different word, as it is.  The second test
		holds the pairs taken out of the word list in December 2026.
	*/

	class AmericanBritishSpellingsTest extends GGCMSTestCase {
		public static $americanizer = NULL;	# one for every test here: its word list can only be loaded once in a process

		protected function setUp(): void {
			parent::setUp();

			if(!self::$americanizer) {
				$this->requireEngine(['file'=>'classes/Language/AmericanBritishSpellings.php']);
				self::$americanizer = new AmericanBritishSpellings([]);
			}
		}

		public function americanize($text) {
			return self::$americanizer->SwapBritishSpellingsForAmericanSpellings(['text'=>$text]);
		}

		public function testBritishBecomesAmerican() {
			$this->assertSame('Labor, COLOR, center, defense and organization; the caliph is systemized; chili and chilies', $this->americanize('Labour, COLOUR, centre, defence and organisation; the khalif is systemised; chilli and chillies'));
			$this->assertSame('eu vou vender', $this->americanize('eu vou vender'));
		}

		public function testAmericanWordsStay() {
			$text = 'B&ouml;hm-Bawerk was loath to enslave Chile; a non-partisan Calif. farmer systematized the humus; Dicky prepended a line; neglig&eacute;; Fred and Poe';

			$this->assertSame($text, $this->americanize($text));
		}
	}
?>
