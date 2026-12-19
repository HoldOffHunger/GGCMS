<?php

	/*
		BadWords_en (J-267): words kept out of the search box's suggestions.

		Only the suggestions. Every word can still be searched, and found:
		RevoltLib's texts quote rough language on purpose.

		Source: "List of Dirty, Naughty, Obscene, and Otherwise Bad Words"
		(LDNOOBW), the English list,
		https://github.com/LDNOOBW/List-of-Dirty-Naughty-Obscene-and-Otherwise-Bad-Words
		Licence: Creative Commons Attribution 4.0 International (CC BY 4.0),
		https://creativecommons.org/licenses/by/4.0/

		One word or phrase a line in the list below, lower case, as the
		source has them. Empty until that list is brought in: until then
		the suggestions are filtered for numbers, addresses and emails only.
	*/

	class BadWords_en {
		public function Words() {
			$words = [];

			foreach(preg_split('/\R/u', trim($this->WordList())) as $word) {
				$word = trim(mb_strtolower($word, 'UTF-8'));

				if($word !== '') {
					$words[$word] = TRUE;
				}
			}

			return $words;
		}

		public function WordList() {
			return <<<'WORDS'
WORDS;
		}
	}

?>
