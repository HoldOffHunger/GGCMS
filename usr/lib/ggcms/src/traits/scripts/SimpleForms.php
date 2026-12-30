<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	trait SimpleForms {	
		public $values;
		public $navigation;
		public $StatusDataArray;
		public $SubmittedValue;
		public $SubmittedValuePrintable;
		
				# GenerateEntryListTitle ()
			# GIVEN :
		#	A Test: An Other  Test -- The Last Test, Part 14, Section 138, Sub-Section Theta 55
			# RETURNS :
		#	Test, A: Other Test, An -- Last Test, Part 00014, Section 00138, Sub-Section Theta 00055, The
		public function GenerateCode($args) {
			$entry = $args['entry'];
			
			if(!$entry || !$entry['id']) {
				$entry = $this->entry;
			}
			
			$title = $entry['Code'];
			
			if($this->Param('autoincrement-title')) {
				$this->SetLastAdd(['entry'=>$this->parent]);
				
				$last_entry = $this->last_added_entry;
				
				if(!$last_entry) {
					return '1';
				}
				
				return ($last_entry['Code'] + 1);
			}
			
			return $title;
		}
		
		public function GenerateTitle($args) {
			$entry = $args['entry'];
			
			if(!$entry || !$entry['id']) {
				$entry = $this->entry;
			}
			
			$title = $entry['Title'];
			
			if(!$title && $this->Param('autoincrement-title')) {
				$this->SetLastAdd(['entry'=>$this->parent]);
				
				$last_entry = $this->last_added_entry;
				
				if(!$last_entry) {
					return '1';
				}
				
				return ($last_entry['Title'] + 1);
			}
			
			return $title;
		}
	
		public function GenerateEntryListTitle($args) {
			$entry = $args['entry'];
			
			if(!$entry || !$entry['id']) {
				$entry = $this->entry;
			}
			
			$list_title = $entry['Title'];
			
			if(!$list_title && $this->Param('autoincrement-title')) {
				$this->SetLastAdd(['entry'=>$this->parent]);
				
				$last_entry = $this->last_added_entry;
				
				if(!$last_entry) {
					return '1';
				}
				
				return ($last_entry['ListTitle'] + 1);
			}
			
			return $this->GenerateEntryListTitle_SubTitle(['title'=>$list_title]);
		}
	
		public function GenerateEntryListTitleSortKey($args) {
			$entry = $args['entry'];
			
			if(!$entry || !$entry['id']) {
				$entry = $this->entry;
			}
			
			$list_title = $entry['ListTitle'];
			
			if(!$list_title) {
				$list_title = $entry['Title'];
			}
			
			if(!$list_title && $this->Param('autoincrement-title')) {
				$this->SetLastAdd(['entry'=>$this->parent]);
				
				$last_entry = $this->last_added_entry;
				
				if(!$last_entry) {
					$list_title =  '1';
				}
				
				$list_title = ($last_entry['ListTitle'] + 1);
			}
			
			$list_title = str_replace('“', '', $list_title);
			$list_title = str_replace('”', '', $list_title);
			$list_title = str_replace('"', '', $list_title);
			
			$list_title = preg_replace('/[\x{0300}-\x{036f}]/u','',normalizer_normalize($list_title, Normalizer::FORM_D));
			
			return $this->GenerateEntryListTitle_FullSubTitle(['title'=>$list_title]);
		}
		
		public function GenerateEntryListTitle_ExpandNumbers($args) {
			$list_title = $args['title'];
			
			$expand = 10;
			
			$list_pieces = explode(' ', $list_title);
			$list_pieces_count = count($list_pieces);
			
			$acceptable_pieces = [
				',',
				'!',
				'?',
				'.',
			];
			
			$acceptable_pieces_count = count($acceptable_pieces);
			
			for($i = 0; $i < $list_pieces_count; $i++) {
				$list_piece = $list_pieces[$i];
				
				for($j = 0; $j < $acceptable_pieces_count; $j++) {
					$acceptable_piece = $acceptable_pieces[$j];
					
					$list_pieces_explosion = explode($acceptable_piece, $list_piece);
					$list_pieces_explosion_count = count($list_pieces_explosion);
					
					for($k = 0; $k < $list_pieces_explosion_count; $k++) {
						$list_pieces_explosion_subpiece = $list_pieces_explosion[$k];
						
						if(is_numeric($list_pieces_explosion_subpiece)) {
							$list_pieces_explosion_subpiece_int = (int)$list_pieces_explosion_subpiece;
							
							if($list_pieces_explosion_subpiece == $list_pieces_explosion_subpiece_int && strlen($list_pieces_explosion_subpiece_int) < $expand) {
							#	print("BT: equal?" . $list_piece . ' | ' . $list_piece_int . '|<BR><BR>');
								$new_list_pieces_explosion_subpiece = str_pad($list_pieces_explosion_subpiece, $expand, '0', STR_PAD_LEFT);
								
								$list_pieces_explosion[$k] = $new_list_pieces_explosion_subpiece;
							}
						}
					}
					
					$list_piece = implode($acceptable_piece, $list_pieces_explosion);
				}
				
				$list_pieces[$i] = $list_piece;
			}
			
			$list_title = implode(' ', $list_pieces);
			
			return $list_title;
		}
		
		public function GenerateEntryListTitle_FullSubTitle($args) {
			$list_title = $args['title'];
			
			$list_title = str_replace(',', '', $list_title);
			$list_title = preg_replace('/\s+/', ' ', $list_title);
			
			$list_title = $this->GenerateEntryListTitle_ExpandNumbers(['title'=>$list_title]);
			
			return $this->GenerateEntryListTitle_SubTitle(['title'=>$list_title]);
		}
		
		public function GenerateEntryListTitle_SubTitle($args) {
			$list_title = $args['title'];
			
			$list_title = preg_replace('/\s+/', ' ', $list_title);
			
			$special_delimiter = ' _~!~_ ';
			
			$title_operators = [
				'a',
				'an',
				'the',
			];
			$title_operators_count = count($title_operators);
			
			$explosion_operators = [
				' -- ',
				' - ',
				': ',
			];
			$explosion_operators_count = count($explosion_operators);
			
			$all_list_title_pieces = [$list_title];
			$all_list_title_piece_count = count($all_list_title_pieces);
			
			for($i = 0; $i < $explosion_operators_count; $i++) {
				$explosion_operator = $explosion_operators[$i];
				
				$new_all_list = [];
				
				for($j = 0; $j < $all_list_title_piece_count; $j++) {
					$list_title_piece = $all_list_title_pieces[$j];
					
					$new_title_pieces = explode($explosion_operator, $list_title_piece);
					$new_title_pieces_count = count($new_title_pieces);
					
					if($new_title_pieces_count <= 1) {
						$new_all_list[] = $list_title_piece;
					} else {
						for($k = 0; $k < $new_title_pieces_count; $k++) {
							$new_title_piece = $new_title_pieces[$k];
							if($k + 1 < $new_title_pieces_count) {
								$new_all_list[] = $new_title_piece . $special_delimiter . $explosion_operator;
							} else {
								$new_all_list[] = $new_title_piece;
							}
						}
					}
				}
				
				$all_list_title_pieces = $new_all_list;
				$all_list_title_piece_count = count($all_list_title_pieces);
			}
			
			$full_title_text = '';
			
			for($i = 0; $i < $all_list_title_piece_count; $i++) {
				$list_piece = $all_list_title_pieces[$i];
				
				$list_piece_subpieces = explode(' ', $list_piece);
				$first_list_subpiece = $list_piece_subpieces[0];
				$first_list_subpiece_comparable = strtolower($first_list_subpiece);
				
				$found = 0;
				
				for($j = 0; $j < $title_operators_count; $j++) {
					$title_operator = $title_operators[$j];
					
					if($title_operator == $first_list_subpiece_comparable) {
						$found = 1;
						$j = $title_operators_count;
					}
				}
				
				if($found) {
					$first_title_piece_subpiece = $list_piece_subpieces[0];
					unset($list_piece_subpieces[0]);
				}
			
				$new_title_piece = implode(' ', $list_piece_subpieces);
				
				$new_title_piece_reexplode = explode($special_delimiter, $new_title_piece);
				$new_title_piece_reexplode_count = count($new_title_piece_reexplode);
				
				$phrase_separator = FALSE;
				if($new_title_piece_reexplode_count > 1) {
					$phrase_separator = $new_title_piece_reexplode[$new_title_piece_reexplode_count - 1];
					
					unset($new_title_piece_reexplode[$new_title_piece_reexplode_count - 1]);
				}
				$new_title_piece = implode($special_delimiter, $new_title_piece_reexplode);
				
				if($found) {
					$new_title_piece .= ', ' . $first_title_piece_subpiece;
				}
				
				if($phrase_separator) {
					$new_title_piece .= $phrase_separator;
				}
				
				$full_title_text .= $new_title_piece;
			}
			
			return ucfirst($full_title_text);
		}
		
		public function GenerateEntryCode($args = []) {
			$values = isset($args['titlewords'])
				? [implode(' ', $args['titlewords'])]		# the title and subtitle with words chopped, from GenerateUnblockedEntryCode()
				: [$this->entry['Title'], $this->entry['Subtitle']];
			
			foreach($this->tag as $tag) {
				$values[] = $tag['Tag'];
			}
			
			$values[] = $this->quote[0]['Quote'];
			$values[] = $this->description[0]['Description'];
			
			return $this->GenerateURLCodeFromValues(['values'=>$values]);
		}
			
			/*
				A generated code that a sibling already holds, unblocked before
				validation sees it.  The generator stops at 40 or 50 characters,
				so two titles that differ only at the end -- "Honesty is the Best
				Policy, Or, The Inconvenience of Stealing, Part 1" and "... Part
				2" -- once got one code, and the second entry could never be
				reached.  Here the words both titles share are chopped, one at a
				time, until the first word that differs fits under the cap.  When
				no word differs ("Workers Councils" beside "Workers' Councils"),
				the code is left as it was and validation says "already in use",
				as it always has.  Only a generated code is unblocked: a code a
				person typed is theirs.
			*/
		public function GenerateUnblockedEntryCode() {
			$code = $this->GenerateEntryCode();
			
			if(!$this->isUserAdmin()) {
				return $code;		# a submission's code already ends in its user and the time
			}
			
			$words = $this->EntryCodeWords(['text'=>$this->entry['Title'] . ' ' . $this->entry['Subtitle']]);
			
			while($holder = $this->EntryCodeHolder(['code'=>$code])) {
				$chop = $this->EntryCodeWordsToChop(['words'=>$words, 'holder'=>$holder]);

				if(!$chop) {
					return $code;
				}

				foreach($chop as $index) {		# highest first, so the lower indexes stay put
					array_splice($words, $index, 1);
				}

				$code = $this->GenerateEntryCode(['titlewords'=>$words]);
			}
			
			return $code;
		}
			
			/*
				Which words to chop, as indexes into words, highest first; none
				when nothing can go.  Every word before the first one the holder's
				title lacks is shared.  All the shared filler goes at once, then
				content words one at a time, rightmost first -- but never the
				first word, which names the thing, nor the one just before the
				difference, which keeps "part" with "1" and "by" with "r n bain".
			*/
		public function EntryCodeWordsToChop($args) {
			$words = $args['words'];
			$holder_words = array_flip($this->EntryCodeWords(['text'=>$args['holder']['Title'] . ' ' . $args['holder']['Subtitle']]));
			
			$difference = FALSE;
			
			foreach($words as $index=>$word) {
				if(!isset($holder_words[$word])) {
					$difference = $index;
					break;
				}
			}
			
			if($difference === FALSE || $difference < 3) {
				return [];		# nothing differs, or only the first two words stand before the difference
			}

			$choppable = range($difference - 2, 1);

			$filler = array_values(array_filter($choppable, fn($index) => $this->isWordCommon(['word'=>$words[$index]])));

			return $filler ?: [$choppable[0]];
		}
			
			// A title's words as the generator writes them: lowercase, unaccented, no punctuation
		public function EntryCodeWords($args) {
			$value = $this->GenerateURLCodeFromValue_FormatValue(['value'=>str_replace(['—', '–'], '-', $args['text'])]);
			$words = [];
			
			foreach(preg_split('/[\s]+/', $value) as $word) {
				if(strlen($word) && $word !== '-') {
					$words[] = preg_replace('/[\x{0300}-\x{036f}]/u', '', normalizer_normalize($word, Normalizer::FORM_D));
				}
			}
			
			return $words;
		}
		
		public function GenerateURLCodeFromValues_MaxLength() {
			if($this->entry_unset['id'] !== $this->master_record['id'] && $this->entry_unset['association'] && $this->entry_unset['association'][0] && $this->entry_unset['association'][0]['entry'] && $this->entry_unset['association'][0]['entry']['ListTitle'] && $this->entry_unset['association'][0]['entry']['id'] !== $this->master_record['id']) {
				$test_piece = implode('-', $this->values);
				$second_test_piece = $this->entry_unset['association'][0]['entry']['Title'];
				#print($second_test_piece);
				#print(!strpos($test_piece, $second_test_piece));
				if(strpos($test_piece, $this->entry_unset['association'][0]['entry']['Code'], 0) === FALSE && strpos($test_piece, $second_test_piece, 0) === FALSE) {
					return 40;
				}
			}
		
			return 50;
		}
		
		public function GenerateURLCodeFromValues($args) {
			$values = $args['values'];
			$this->values = $values;
			
			$pieces = [];
			
			$current_length = -1;
			
			$max_length = $this->GenerateURLCodeFromValues_MaxLength();
			$total_length = strlen(implode('-', $values));
			
			if($total_length > ceil($max_length * 1.1)) {
				$mode = 'strip-leading-and-trailing-articles';
			} else {
				$mode = 'standard';
			}
			
			for($i = 0; $i < count($values); $i++) {
				$value = $values[$i];
				$value = str_replace(['—', '–'], '-', $value);
				
				$generate_value_code = $this->GenerateURLCodeFromValue([
					'value'=>$value,
					'current_length'=>$current_length,
					'pieces'=>$pieces,
					'mode'=>$mode,
					'latin_already'=>count($pieces) > 0,
				]);
				
				$current_length = $generate_value_code['current_length'];
				$pieces = $generate_value_code['pieces'];
				
				if($current_length === $max_length) {
					$i = count($values);
				}
			}
			
			#print_r($this->entry_unset['association']);
		#	print ("BT: " . $this->entry_unset['association'][0]['entry']['id'] . "|<BR><BR>");
		#	print("BT: " . $this->master_record['id']  . "|<BR><BR>");
			if($this->entry_unset['association'] && $this->entry_unset['association'][0] && $this->entry_unset['association'][0]['entry'] && $this->entry_unset['association'][0]['entry']['ListTitle'] && $this->entry_unset['association'][0]['entry']['id'] !== $this->master_record['id']) {
				$test_piece = implode('-', $pieces);
				$second_test_piece = mb_strtolower(str_replace([' ', ',',], ['-', '',], $this->entry_unset['association'][0]['entry']['Title']));
				#print($second_test_piece);
				#print(!strpos($test_piece, $second_test_piece));
				if(strpos($test_piece, $this->entry_unset['association'][0]['entry']['Code'], 0) === FALSE && strpos($test_piece, $second_test_piece, 0) === FALSE) {
					$author_title = $this->entry_unset['association'][0]['entry']['ListTitle'];
	
					$generate_value_code = $this->GenerateURLCodeFromValue([
						'value'=>$author_title,
						'current_length'=>$current_length,
						'pieces'=>$pieces,
						'max_length'=>70,
						'latin_already'=>count($pieces) > 0,
					]);
					
					$current_length = $generate_value_code['current_length'];
					$pieces = $generate_value_code['pieces'];
				}
			}
			
			$dates = $this->eventdate;
			$date_count = count($this->eventdate);
			
			$birth_day = FALSE;
			$death_day = FALSE;
			$publication_day = FALSE;
			
			for($i = 0; $i < $date_count; $i++) {
				$event_date = $this->eventdate[$i];
				
				if($event_date['Title'] === 'Birth Day') {
					$birth_day = $event_date['EventDate'];
				}
				
				if($event_date['Title'] === 'Death Day') {
					$death_day = $event_date['EventDate'];
				}
				
				if($event_date['Title'] === 'Publication') {
					$publication_day = $event_date['EventDate'];
				}
				
				if($event_date['Title'] === 'Written' && !$publication_day) {
					$publication_day = $event_date['EventDate'];
				}
			}
			
			$publication_year = explode('-', $publication_day)[0];
			if($publication_day && end($pieces) !== $publication_day) {
				$pieces[] = $publication_year;
			}
			
			$birth_year = explode('-', $birth_day)[0];
			if($birth_day && end($pieces) !== $birth_year) {
				$pieces[] = $birth_year;
			}
			
			$death_year = explode('-', $death_day)[0];
			if($death_day && end($pieces) !== $death_year) {
				$pieces[] = $death_year;
			}
			
		#	print_r($dates);
			
		#	print("BT:!");
		#	print($this->entry_unset['association']['entry']);
		#	print($author_code);
		#	print_r($this->entry_unset);
#			print("BT:!");
#			print("<PRE>");
#			print_r(get_object_vars($this));
		#	print("<PRE>");
		#	print_r(array_keys($this));
			
			$good_code = implode('-', $pieces);
			$good_code = $this->GenerateURLCodeFromValues_UserSubmission(['code'=>$good_code]);
			return $good_code;
		}
		
		public function GenerateURLCodeFromValue($args) {
			$new_value = $args['value'];
			$pieces = $args['pieces'];
			$current_length = $args['current_length'];
			$mode = $args['mode'] ?? NULL;		// 'strip-leading-and-trailing-articles'
			
			if(strlen($new_value) === 0) {
				return [
					'pieces'=>$pieces,
					'current_length'=>$current_length,
				];
			}
				# MORE: https://www.fileformat.info/info/unicode/block/latin_supplement/index.htm
			if($args['max_length'] ?? NULL) {
				$max_length = $args['max_length'];
			} else {
				$max_length = $this->GenerateURLCodeFromValues_MaxLength();
			}
				# A value in Han or kana beside a Latin form of the same thing adds nothing but a wrong reading: ICU reads every Han
				# character as Mandarin, so Ōsugi Sakae's 大杉 栄 would come out da-shan-rong (J-554).  Beside an earlier value's Latin
				# pieces, or of its own Latin form in brackets (アナーキー・イン・ニッポン (Anarchy in Nippon)), every Han or kana word
				# goes; otherwise, only a word of Han alone beside a word of Latin alone, as in "Ōsugi Sakae 大杉 栄".  A Latin letter
				# inside Japanese text (Tシャツを買いたい, CDを聞く, OK です) is part of the text, which is read, not dropped
			$drop_cjk = ($args['latin_already'] ?? FALSE) || $this->GenerateURLCodeFromValue_HasLatinForm(['value'=>$new_value]);
			$new_value = $this->GenerateURLCodeFromValue_FormatValue(['value'=>$new_value, 'drop_cjk'=>$drop_cjk, 'drop_han_beside_latin'=>!$drop_cjk]);
			
			$new_value_pieces = preg_split('/[\s]+/', $new_value);
			
			$additions_made = FALSE;
			
			for($i = 0; $i < count($new_value_pieces); $i++) {
				$new_value_piece = $new_value_pieces[$i];
				
				if($current_length === $max_length) {
					if($mode === 'standard') {
						$i = count($new_value_pieces);
						break;
					} elseif($mode === 'strip-leading-and-trailing-articles') {
						for($j = 0; $j < 5; $j++) {
							if(count($pieces) === 0) {
								$j = 5;
							} else {
								$last_piece = end($pieces);
								if($this->isWordCommon(['word'=>$last_piece])) {
									$current_length -= (strlen($last_piece) + 1);
									array_pop($pieces);
								}
							}
						}
					}
				}
				
				if($current_length < $max_length) {
					if($new_value_piece !== '-' && $new_value_piece !== '') {
						$formatted_piece = preg_replace('/[\x{0300}-\x{036f}]/u','',normalizer_normalize($new_value_piece, Normalizer::FORM_D));
						if($mode !== 'strip-leading-and-trailing-articles' || ($additions_made || !$this->isWordCommon(['word'=>$formatted_piece]))) {
							if((strlen($formatted_piece) + $current_length + 1) <= $max_length) {
								$pieces[] = $formatted_piece;
								$current_length += strlen($formatted_piece) + 1;
								$additions_made = TRUE;
							}
						}
					}
				}
			}
			
			if($mode === 'strip-leading-and-trailing-articles') {
				$valid_pieces = [];
				
				$pieces_count = count($pieces);
				$started = FALSE;
				
				for($i = $pieces_count - 1; $i >= 0; $i--) {
					$piece = $pieces[$i];
					if($started) {
						$valid_pieces[] = $piece;
					} else {
						if(!$this->isWordCommon(['word'=>$piece])) {
							$started = TRUE;
							$valid_pieces[] = $piece;
						}
					}
				}
			
				$pieces = array_reverse($valid_pieces);
			}
			
			return [
				'pieces'=>$pieces,
				'current_length'=>$current_length,
			];
		}
		
			// TRUE when one side of a bracket is Latin and nothing else, and the other side is Han or kana: "大杉 栄 (Ōsugi Sakae)",
			// "Ōsugi Sakae (大杉 栄)".  The Latin side is the title's Latin form, and a Latin title beats a transliterated one (J-554)
		public function GenerateURLCodeFromValue_HasLatinForm($args) {
			$value = $args['value'];
			$cjk = '/[\p{Han}\p{Hiragana}\p{Katakana}]/u';
			
			if(!preg_match_all('/\(([^()]*)\)/u', $value, $groups, PREG_SET_ORDER)) {
				return FALSE;
			}
			
			foreach($groups as $group) {
				$inside = $group[1];
				$outside = str_replace($group[0], ' ', $value);
				
				if(preg_match('/\p{Latin}/u', $inside) && !preg_match($cjk, $inside) && preg_match($cjk, $outside)) {
					return TRUE;
				}
				
				if(preg_match($cjk, $inside) && !preg_match('/\p{Latin}/u', $inside) && preg_match('/\p{Latin}/u', $outside)) {
					return TRUE;
				}
			}
			
			return FALSE;
		}
		
		public function GenerateURLCodeFromValue_FormatValue($args) {
			$new_value = $args['value'];
			
			$new_value = mb_strtolower($new_value, 'UTF-8');
			
			$string_replacements = $this->GenerateURLCodeFromValue_FormatValue_stringReplacements();
			$new_value = str_replace(array_keys($string_replacements), array_values($string_replacements), $new_value);
			
			if($args['drop_cjk'] ?? FALSE) {
					# a bracket ends a word, so 東京(Tokyo) drops 東京 and keeps the Latin form it stands beside
				$new_value = preg_replace('/\S*[\p{Han}\p{Hiragana}\p{Katakana}]\S*/u', ' ', preg_replace('/[()]/u', ' $0 ', $new_value));
			} elseif(($args['drop_han_beside_latin'] ?? FALSE) && preg_match('/(?<!\S)[^\s\p{Han}\p{Hiragana}\p{Katakana}]*\p{Latin}[^\s\p{Han}\p{Hiragana}\p{Katakana}]*(?!\S)/u', $new_value)) {
				$new_value = preg_replace('/(?<!\S)[^\s\p{L}]*\p{Han}[^\s\p{Latin}\p{Hiragana}\p{Katakana}]*(?!\S)/u', ' ', $new_value);
			}
			
			if(preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', $new_value) && $this->GenerateURLCodeFromValue_IsJapanese(['value'=>$new_value])) {
				$read = $this->GenerateURLCodeFromValue_ReadJapanese(['value'=>$new_value]);
					# without the reader, kanji are left out rather than read as Mandarin; kana ICU reads well, and the kana and
					# Latin letters in a word with kanji stay, so the word isn't lost whole
				$new_value = $read !== FALSE ? $read : preg_replace('/\p{Han}+/u', ' ', $new_value);
			}
			
			$new_value = $this->GenerateURLCodeFromValue_Latinize(['value'=>$new_value]);
			
			$regex_replacements = $this->GenerateURLCodeFromValue_FormatValue_regexReplacements();
			$new_value = preg_replace(array_keys($regex_replacements), array_values($regex_replacements), $new_value);
			
			return $new_value;
		}
		
			// Every code is plain ASCII (J-554): a ? in a code starts the query string, so Ōsugi Sakae's page, coded with ??, was
			// never reachable, and nginx finds a cached page only by a path spelled the way the request spells it.
			// NFKC makes T³ T3; Russian-Latin/BGN reads Cyrillic the familiar way (ya, ch, not ISO's â, č); Any-Latin reads Greek, Hebrew, Hangul,
			// Arabic and Devanagari; Latin-ASCII then folds ø, ß, ł and the accents
		public function GenerateURLCodeFromValue_Latinize($args) {
			$value = $args['value'];
			
			if(class_exists('Transliterator')) {
				$latinized = transliterator_transliterate('NFKC; Russian-Latin/BGN; Any-Latin; Latin-ASCII; Lower()', $value);
				
				if($latinized !== FALSE) {
					return $latinized;
				}
			}
			
			return preg_replace('/[\x{0300}-\x{036f}]/u', '', normalizer_normalize($value, Normalizer::FORM_D));
		}
		
			// Han is read as Japanese when the text has kana, or the entry is filed under a section coded japanese (EarthFluent's
			// course); otherwise ICU's pinyin stands, which is right for Chinese
		public function GenerateURLCodeFromValue_IsJapanese($args) {
			if(preg_match('/[\p{Hiragana}\p{Katakana}]/u', $args['value'])) {
				return TRUE;
			}
			
			foreach(($this->record_list ?? []) as $record) {
				if(($record['Code'] ?? '') === 'japanese') {
					return TRUE;
				}
			}
			
			return FALSE;
		}
		
			// cli/scripts/internal/latinize/latinize_ja.py: cutlet, with a table of names ahead of it.  FALSE when it isn't
			// installed or fails, so a save never waits on it or breaks for it
		public function GenerateURLCodeFromValue_ReadJapanese($args) {
			$script = GGCMS_DIR . '../cli/scripts/internal/latinize/latinize_ja.py';
			
			if(!is_file($script) || !function_exists('proc_open')) {
				return FALSE;
			}
			
			$process = proc_open(['python3', $script], [0=>['pipe', 'r'], 1=>['pipe', 'w'], 2=>['pipe', 'w']], $pipes);
			
			if(!is_resource($process)) {
				return FALSE;
			}
			
			fwrite($pipes[0], preg_replace('/\s+/u', ' ', $args['value']) . "\n");
			fclose($pipes[0]);
			$read = stream_get_contents($pipes[1]);
			fclose($pipes[1]);
			fclose($pipes[2]);
			
			if(proc_close($process) !== 0) {
				return FALSE;
			}
			
			return trim($read);
		}
		
		public function GenerateURLCodeFromValue_FormatValue_stringReplacements() {
			return [
				'@'=>'at',
				'&'=>'and',
				'Æ'=>'ae',
				'æ'=>'ae',
			];
		}
		
		public function GenerateURLCodeFromValue_FormatValue_regexReplacements() {
			return [
				'/[^-a-z0-9\s]/'=>'',
				'/^[-]+/'=>'',
				'/[-]+$/'=>'',
				'/[-]+/'=>'-',
			];
		}
		
		public function GenerateURLCodeFromValues_UserSubmission($args) {
			$code = $args['code'];
			
			if(!$this->isUserAdmin()) {
				if($this->handler->desired_action === 'Edit' && $this->entry['Publish'] !== 1) {
					# no code changes
				} else {
					$user_id = $this->handler->authentication->user_account['id'];
					$code .= '-';
					if($this->authentication_object->user_session['User.id']) {
						$code .= $this->authentication_object->user_session['User.id'];
					} else {
						$code .= '0';
					}
					
					$code .= '-' . time();
				}
			}
			
			return $code;
		}
		
		public function FormatSavedRecordFromQuery_Base_SingleLine($args) {
			$text_for_newline_formatting_args = [
				'texttoformat'=>$args['texttoformat'],
			];
			
			$text_for_tab_formatting_args = [
				'texttoformat'=>$this->FormatNewLines($text_for_newline_formatting_args),
			];
			
			return $this->FormatTabs($text_for_tab_formatting_args);
		}
		
		public function CleanseForDisplay($input) {
			$cleanse_input_args = [
				'input'=>$input,
				'convertentities'=>1,
			];
			
			$cleansed_data = $this->cleanser_object->utf8_characters->CleanseInput_UTF8($cleanse_input_args)['cleansedinput'];
			
			return $cleansed_data;
		}
		
		public function EscapeHTML($text) {
			$text = str_replace('>', '&gt;', $text);
			$text = str_replace('<', '&lt;', $text);
			$text = str_replace('"', '&quot;', $text);
			
			return $text;
		}
		
		public function FormatOptionsForForm($args) {
			$options = $args['options'];
			$label_key = $args['labelkey'];
			$record_Type = $args['recordtype'];
			
			$optionslist = [];
			
			foreach ($options as $option) {
				$label = $option[$label_key];
				$optionslist[] = [
					'optionvalue'=>$label,
					'optiontitle'=>$label,
					'optionmouseover'=>'Assign Object as a ' . $label . ' ' . $record_type . '.',
				];
			}
			
			return $optionslist;
		}
		
		public function IFrameDisplayWithoutNavigation() {
			$this->navigation = 0;
			return TRUE;
		}
		
			/*
				The registry in Script/PHP.php names 99 functions and master-c renders
				them as buttons, so a function PHP has since removed is a 500 rather
				than an answer.  That is how get_magic_quotes_runtime() reached the
				ISE table on 31 August 2026.

				A panel whose whole job is reporting on the PHP it runs under should
				say when a function is not there.  Absent is the answer, not a fault.
			*/

		public function CallableFunctionExists() {
			return function_exists($this->php_command->CallableFunctionName);
		}

		public function DisplayUnavailableFunction() {
			$message = $this->php_command->CallableFunctionName . '() does not exist in PHP ' . PHP_VERSION . '.';

			return $this->SetOnePieceOfDataForDisplay(['pieceofdata'=>$message]);
		}

		public function DisplayOnePieceOfData() {
			if(!$this->CallableFunctionExists()) {
				return $this->DisplayUnavailableFunction();
			}
			
			$function = $this->php_command->CallableFunctionName;
			$data = $function();
			return $this->SetOnePieceOfDataForDisplay(['pieceofdata'=>$data]);
		}
		
		public function DisplayNumberedArrayOfData() {
			if(!$this->CallableFunctionExists()) {
				return $this->DisplayUnavailableFunction();
			}
			
			$function = $this->php_command->CallableFunctionName;
			$data = $function();
			
			$number_list_args = [
				'arrayofstrings'=>$data,
			];
			
			return $this->StatusDataArray = $this->NumberArrayOfStrings($number_list_args);
		}
		
		public function DisplaySingleResultFunctionForOnePieceOfInput() {
			if(!$this->CallableFunctionExists()) {
				return $this->DisplayUnavailableFunction();
			}
			
			$set_input_and_function_results = [
				'displaytext'=>$this->GetGoodFunctionName(),
				'parameter'=>$this->php_command->Parameters,
				'function'=>$this->php_command->CallableFunctionName,
			];
			
			return $this->SetInputAndFunctionResults($set_input_and_function_results);
		}
		
		public function DisplayListFunctionForOnePieceOfInput() {
			if(!$this->CallableFunctionExists()) {
				return $this->DisplayUnavailableFunction();
			}
			
			$set_input_and_function_results = [
				'displaytext'=>$this->GetGoodFunctionName(),
				'parameter'=>$this->php_command->Parameters,
				'function'=>$this->php_command->CallableFunctionName,
			];
			
			return $this->SetInputAndFunctionListResults($set_input_and_function_results);
		}
		
		public function DisplayKeyedArrayOfData() {
			if(!$this->CallableFunctionExists()) {
				return $this->DisplayUnavailableFunction();
			}
			
			$function = $this->php_command->CallableFunctionName;
			$data = $function();
			
			$keyed_list_args = [
				'list'=>$data,
			];
			
			return $this->StatusDataArray = $this->DisplayListFromKeys($keyed_list_args);
		}
		
		public function SetOnePieceOfDataForDisplay($args) {
			$piece_of_data = $args['pieceofdata'];
			
			if(strlen($piece_of_data) < 1) {
				$piece_of_data = '0';
			}
			
			return $this->StatusDataArray = [
				[
					$this->GetNonLineBreakGoodFunctionName(),
					$piece_of_data,
				],
			];
		}
		
		public function DisplayListFromKeys($args) {
			$list = $args['list'];
			$list_returnable = [];
			
			foreach ($list as $listkey => $listvalue) {
				$list_returnable[] = [
					$listkey,
					$listvalue,
				];
			}
			
			return $list_returnable;
		}
		
		public function NumberArrayOfStrings($args) {
			$array_of_strings = $args['arrayofstrings'];
			$array_of_strings_returnable = [];
			
			$i = 1;
			
			foreach ($array_of_strings as $file) {
				$array_of_strings_returnable[] = [
					$i,
					$file,
				];
				$i++;
			}
			
			return $array_of_strings_returnable;
		}
		
		public function SetInputAndMethodResults($args) {
			$parameter = $args['parameter'];
			$object = $args['object'];
			$function = $args['function'];
			$display_text = $args['displaytext'];
			$arguments = $args['arguments'];
			
			if(is_array($parameter)) {
				$this->SubmittedValue = [];
				
				foreach($parameter as $param) {
					$param_results = $this->query_object->Parameter(['parameter'=>$param]);
					
					if(isset($param_results)) {
						$this->SubmittedValue[] = $param_results;
					}
				}
				
				if(!count($this->SubmittedValue)) {
					unset($this->SubmittedValue);
				}
			} else {
				$this->SubmittedValue = $this->query_object->Parameter(['parameter'=>$parameter]);
			}
			
			if(isset($this->SubmittedValue)) {
				if(is_array($this->SubmittedValue)) {
					$this->SubmittedValuePrintable = [];
					
					$parameter_i = 0;
					foreach($this->SubmittedValue as $value) {
						$this->SubmittedValuePrintable[$display_text[$parameter_i]] = $value;
						$parameter_i++;
					}
					
					$this->StatusDataArray = [];
					$param_display_text = implode(' / ', $display_text);
					
					$object_function_args = [];
					
					$i = 0;
					foreach($arguments as $argument_key => $argument_value) {
						$object_function_args[$argument_key] = $this->SubmittedValue[$i];
						$i++;
					}
					
					$get_function_results = $object->$function($object_function_args);
					
					if(!$get_function_results) {
						$get_function_results = 0;
					}
					
					$this->StatusDataArray[] = [
						'<nobr>' . $param_display_text . ':</nobr>',
						$get_function_results,
					];
				} else {
					$this->SubmittedValuePrintable = $this->cleanser_object->EscapeHTML(['input'=>$this->SubmittedValue])['cleansedinput'];
				
					$get_function_results = $object->$function([$arguments=>$this->SubmittedValue]);
					
					if(!$get_function_results) {
						$get_function_results = 0;
					}
					
					$this->StatusDataArray = [
						[
							'<nobr>' . $display_text . ':</nobr>',
							$get_function_results,
						],
					];
				}
			}
			
			return $this->StatusDataArray;
		}
		
		public function SetInputAndFunctionResults($args) {
			$parameter = $args['parameter'];
			$function = $args['function'];
			$display_text = $args['displaytext'];
			$arguments = $args['arguments'];
			
			if(is_array($parameter)) {
				$this->SubmittedValue = [];
				
				foreach($parameter as $param) {
					$param_results = $this->query_object->Parameter(['parameter'=>$param]);
					
					if(isset($param_results)) {
						$this->SubmittedValue[] = $param_results;
					}
				}
				
				if(!count($this->SubmittedValue)) {
					unset($this->SubmittedValue);
				}
			} else {
				$this->SubmittedValue = $this->query_object->Parameter(['parameter'=>$parameter]);
			}
			
			if(isset($this->SubmittedValue)) {
				if(is_array($this->SubmittedValue)) {
					$this->SubmittedValuePrintable = [];
					
					$parameter_i = 0;
					foreach($this->SubmittedValue as $value) {
						$this->SubmittedValuePrintable[$display_text[$parameter_i]] = $value;
						$parameter_i++;
					}
					
					$this->StatusDataArray = [];
					$param_display_text = implode(' / ', $display_text);
					switch(count($parameter)) {
						case 1:
							$get_function_results = $function($this->SubmittedValue[0]);
							break;
							
						case 2:
							$get_function_results = $function($this->SubmittedValue[0], $this->SubmittedValue[1]);
							break;
							
						case 3:
							$get_function_results = $function($this->SubmittedValue[0], $this->SubmittedValue[1], $this->SubmittedValue[2]);
							break;
							
						case 4:
							$get_function_results = $function($this->SubmittedValue[0], $this->SubmittedValue[1], $this->SubmittedValue[2], $this->SubmittedValue[3]);
							break;
					}
					
					if(!$get_function_results) {
						$get_function_results = 0;
					}
					
					$this->StatusDataArray[] = [
						'<nobr>' . $param_display_text . ':</nobr>',
						$get_function_results,
					];
				} else {
					$this->SubmittedValuePrintable = $this->cleanser_object->EscapeHTML(['input'=>$this->SubmittedValue])['cleansedinput'];
					
					if($arguments) {
						$get_function_results = [];
						
						foreach ($arguments as $argument) {
							$get_function_results[] = [
								'<nobr>' . $display_text . ' (' . $argument . '):</nobr>',
								$function($this->SubmittedValue, $argument),
							];
						}
						
						$this->StatusDataArray = $get_function_results;
					} else {
						$get_function_results = $function($this->SubmittedValue);
						
						if(!$get_function_results) {
							$get_function_results = 0;
						}
						
						$this->StatusDataArray = [
							[
								'<nobr>' . $display_text . ':</nobr>',
								$get_function_results,
							],
						];
					}
				}
			}
			
			return TRUE;
		}
		
		public function SetInputAndFunctionArrayResults($args) {
			$parameter = $args['parameter'];
			$function = $args['function'];
			$arrays = $args['arrays'];
			
			$this->SubmittedValue = $this->query_object->Parameter(['parameter'=>$parameter]);
			
			if(isset($this->SubmittedValue)) {
				$this->SubmittedValuePrintable = $this->cleanser_object->EscapeHTML(['input'=>$this->SubmittedValue])['cleansedinput'];
				
				$array_of_results = [];
				$get_function_results = [];
				
				switch($arrays) {
					case 5:
						$function($this->SubmittedValue, $array_of_results[], $array_of_results[], $array_of_results[], $array_of_results[], $array_of_results[]);
						
						for($i = 0; $i < count($array_of_results[0]); $i++) {
							$get_function_results[] = [
								$array_of_results[0][$i],
								$array_of_results[1][$i],
								$array_of_results[2][$i],
								$array_of_results[3][$i],
								$array_of_results[4][$i],
							];
						}
						
						break;
					case 4:
						$function($this->SubmittedValue, $array_of_results[], $array_of_results[], $array_of_results[], $array_of_results[]);
						
						for($i = 0; $i < count($array_of_results[0]); $i++) {
							$get_function_results[] = [
								$array_of_results[0][$i],
								$array_of_results[1][$i],
								$array_of_results[2][$i],
								$array_of_results[3][$i],
							];
						}
						
						break;
						
					case 3:
						$function($this->SubmittedValue, $array_of_results[], $array_of_results[], $array_of_results[]);
						
						for($i = 0; $i < count($array_of_results[0]); $i++) {
							$get_function_results[] = [
								$array_of_results[0][$i],
								$array_of_results[1][$i],
								$array_of_results[2][$i],
							];
						}
						
						break;
						
					case 2:
						$function($this->SubmittedValue, $array_of_results[], $array_of_results[]);
						
						for($i = 0; $i < count($array_of_results[0]); $i++) {
							$get_function_results[] = [
								$array_of_results[0][$i],
								$array_of_results[1][$i],
							];
						}
						
						break;
						
					case 1:
					default:
						$function($this->SubmittedValue, $array_of_results[]);
						
						for($i = 0; $i < count($array_of_results[0]); $i++) {
							$get_function_results[] = [
								$array_of_results[0][$i],
							];
						}
				}
				
				$this->StatusDataArray = $get_function_results;
			}
			
			return $this->StatusDataArray;
		}
		
		public function SetInputAndFunctionListResults($args) {
			$parameter = $args['parameter'];
			$function = $args['function'];
			$desired_output = $args['desiredoutput'];
			
			$this->SubmittedValue = $this->query_object->Parameter(['parameter'=>$parameter]);
			if(isset($this->SubmittedValue)) {
				$this->SubmittedValuePrintable = $this->cleanser_object->EscapeHTML(['input'=>$this->SubmittedValue])['cleansedinput'];
				
				$get_function_results = $function($this->SubmittedValue);
				$get_function_results_returned = [];
				
				if(!$get_function_results) {
					$get_function_results_returned[] = ['0'];
				} else {
					foreach($get_function_results as $item_key => $item) {
						$item_key_useful = $item_key;
						
						if(!$item_key) {
							$item_key_useful = 0;
						}
						
						$item_useful = $item;
						
						if(!$item) {
							$item_useful = 0;
						}
						
						if($desired_output === 'key') {
							$get_function_results_returned[] = [
								$item_key_useful,
							];
						} elseif($desired_output === 'list') {
							$get_function_results_returned[] = [
								$item_key_useful,
								$item_useful,
							];
						} else {
							$get_function_results_returned[] = [
								$item_useful,
							];
						}
					}
				}
				
				$this->StatusDataArray = $get_function_results_returned;
			}
			
			return $this->StatusDataArray;
		}
	}

?>