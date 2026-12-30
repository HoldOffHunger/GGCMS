<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-695: every printable ASCII character has its Unified English Braille
		cell in all three of the converter's modes, so view.brf logs no
		"Missing Braille Glyph" for any of them.  On 18 Dec 2026 production
		held 3,370 such tickets, 3,270 of revoltlib's from mode=dotted.
	*/

	class BRFTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Format/Base/AbstractBaseFormat.php']);
			$this->requireEngine(['file'=>'classes/Format/BRF.php']);
			require_once(GGCMS_DEP_DIR . 'braille-handler/braille.php');
		}

		private function printableAscii() {
			$characters = '';
			for($code = 0x21; $code < 0x7F; $code++) {
				$characters .= chr($code);
			}
			return $characters;
		}

		private function converted($args) {
			$handler = new BrailleHandler(['mode'=>$args['mode']]);
			$output = $handler->formattedOutput($args['text']);
			return ['output'=>$output, 'errors'=>$handler->errors];
		}

		public function testEveryPrintableAsciiCharacterHasACellInEveryMode() {
			$characters = $this->printableAscii();
			foreach(['ascii', 'dotted', 'binary'] as $mode) {
				foreach(str_split($characters) as $character) {
					$converted = $this->converted(['mode'=>$mode, 'text'=>'a' . $character . 'b']);
					$this->assertSame([], $converted['errors'], $mode . ' has no cell for ' . $character);
				}
				$this->assertSame([], $this->converted(['mode'=>$mode, 'text'=>$characters])['errors'], $mode . ', all at once');
			}
		}

			// North American Braille ASCII, the notation the ascii table is written in: each cell's dots
		private const BRAILLE_ASCII_DOTS = [
			'!'=>'2346', '"'=>'5', '#'=>'3456', '$'=>'1246', '%'=>'146', '&'=>'12346', '\''=>'3', '('=>'12356',
			')'=>'23456', '*'=>'16', '+'=>'346', ','=>'6', '-'=>'36', '.'=>'46', '/'=>'34', '0'=>'356', '1'=>'2',
			'2'=>'23', '3'=>'25', '4'=>'256', '5'=>'26', '6'=>'235', '7'=>'2356', '8'=>'236', '9'=>'35', ':'=>'156',
			';'=>'56', '<'=>'126', '='=>'123456', '>'=>'345', '?'=>'1456', '@'=>'4', '['=>'246', '\\'=>'1256',
			']'=>'12456', '^'=>'45', '_'=>'456', 'a'=>'1', 's'=>'234',
		];

			// J-704: every key the tables carry, J-695's sixteen symbols and the older punctuation alike
		public function testTheDottedAndBinaryCellsAreTheAsciiCellsRead() {
			$handler = new BrailleHandler(['mode'=>'ascii']);
			$keys = array_keys($handler->brailleAsciiSpecialCharacters);
			sort($keys);
			foreach(['dotted'=>$handler->brailleSpecialCharacters, 'binary'=>$handler->brailleBinarySpecialCharacters] as $name=>$table) {
				$table_keys = array_keys($table);
				sort($table_keys);
				$this->assertSame($keys, $table_keys, 'the ' . $name . ' table has the ascii table\'s keys');
			}
			foreach($handler->brailleAsciiSpecialCharacters as $symbol=>$ascii) {
				$dotted = '';
				$binary = '';
				foreach(str_split($ascii) as $cell) {
					$dots = self::BRAILLE_ASCII_DOTS[$cell];
					$bits = 0;
					foreach(str_split($dots) as $dot) {
						$bits |= 1 << ((int)$dot - 1);
					}
					$dotted .= mb_chr(0x2800 + $bits);
					foreach(str_split('142536') as $dot) {	// this file's bit order: n is 110110
						$binary .= str_contains($dots, $dot) ? '1' : '0';
					}
				}
				$this->assertSame($dotted, $handler->brailleSpecialCharacters[$symbol], 'dotted ' . $symbol);
				$this->assertSame($binary, $handler->brailleBinarySpecialCharacters[$symbol], 'binary ' . $symbol);
			}
			$this->assertSame('⠸⠹', $handler->brailleSpecialCharacters['#']);
			$this->assertSame('⠸⠳', $handler->brailleSpecialCharacters['|']);
			$this->assertSame('_\\', $handler->brailleAsciiSpecialCharacters['|']);
		}

			/*
				J-704: the cells that existed but were wrong, against the Rules of
				Unified English Braille (third edition, 2024).
			*/

		public function testThePunctuationIsUEB() {
			$handler = new BrailleHandler(['mode'=>'dotted']);
			$ueb = [
				'(' =>'⠐⠣', ')'=>'⠐⠜',		// 7.1
				'[' =>'⠨⠣', ']'=>'⠨⠜',		// 7.1
				'*' =>'⠐⠔',				// 3.3
				'+' =>'⠐⠖', '='=>'⠐⠶',		// 3.17
				'\''=>'⠄', '’'=>'⠄',		// 7.6.6
				'-' =>'⠤', '—'=>'⠠⠤',		// 7.2, 7.2.4
				'"' =>'⠴', 'opening double quote'=>'⠦',		// 7.6.1
			];
			foreach($ueb as $symbol=>$cell) {
				$this->assertSame($cell, $handler->brailleSpecialCharacters[$symbol], $symbol);
			}
			foreach($handler->brailleSpecialCharacters as $symbol=>$cell) {
				$this->assertSame(1, preg_match('/\A[\x{2800}-\x{283F}]+\z/u', $cell), $symbol . ' is six-dot braille');
			}
			$this->assertSame('"<SIC">', trim($this->converted(['mode'=>'ascii', 'text'=>'(sic)'])['output']), 'the parentheses differ in ascii');
		}

		public function testEachDoubleQuoteIsOpeningOrClosingByItsPlace() {
			$cases = [
				'"Why?" he asked.' =>		'⠦⠠⠺⠓⠽⠦⠴ ⠓⠑ ⠁⠎⠅⠑⠙⠲',
				'("To be")' =>			'⠐⠣⠦⠠⠞⠕ ⠃⠑⠴⠐⠜',
				'--"Yes," she said' =>		'⠤⠤⠦⠠⠽⠑⠎⠂⠴ ⠎⠓⠑ ⠎⠁⠊⠙',
				'theory."[2]' =>		'⠞⠓⠑⠕⠗⠽⠲⠴⠨⠣⠼⠃⠨⠜',
				'an"irreducible minimum"' =>	'⠁⠝⠘⠦⠊⠗⠗⠑⠙⠥⠉⠊⠃⠇⠑ ⠍⠊⠝⠊⠍⠥⠍⠴',
				'forget the " at the end' =>	'⠋⠕⠗⠛⠑⠞ ⠞⠓⠑ ⠘⠴ ⠁⠞ ⠞⠓⠑ ⠑⠝⠙',
					// a quote starting a word opens, whatever follows it (entry-14048, entry-1616)
				'anything: "--so speaks' =>	'⠁⠝⠽⠞⠓⠊⠝⠛⠒ ⠦⠤⠤⠎⠕ ⠎⠏⠑⠁⠅⠎',
				'"...and' =>			'⠦⠲⠲⠲⠁⠝⠙',
				'"(sic)"' =>			'⠦⠐⠣⠎⠊⠉⠐⠜⠴',
				'"!Kung' =>			'⠦⠖⠠⠅⠥⠝⠛',
				'lamented, ". . . has' =>	'⠇⠁⠍⠑⠝⠞⠑⠙⠂ ⠘⠦⠲ ⠲ ⠲ ⠓⠁⠎',
				'state " --that is' =>		'⠎⠞⠁⠞⠑ ⠘⠴ ⠤⠤⠞⠓⠁⠞ ⠊⠎',
			];
			foreach($cases as $text=>$dotted) {
				$this->assertSame($dotted, trim($this->converted(['mode'=>'dotted', 'text'=>$text])['output']), $text);
			}
			foreach(['ascii', 'binary'] as $mode) {
				$this->assertSame([], $this->converted(['mode'=>$mode, 'text'=>implode(' ', array_keys($cases))])['errors'], $mode);
			}
			$this->assertSame('8,HI0', trim($this->converted(['mode'=>'ascii', 'text'=>'"Hi"'])['output']));
		}

			/*
				J-711: print's dashes reach the converter as dashes.  The ASCII
				transliteration in BrailleText() made two hyphens of an em dash
				and one of an en dash, so a page's dashes came out as hyphens.
			*/

		private function pageInBraille($args) {
			$brf = $this->newWithoutConstructor(['class'=>'BRF']);
			return trim($this->converted(['mode'=>$args['mode'], 'text'=>$brf->BrailleText(['html'=>$args['html']])])['output']);
		}

		public function testDashesAreTheUEBDash() {
			foreach(['—', '–', '&#151;', '&#150;'] as $dash) {	// and the Windows-1252 references to them, as revoltlib has
				$this->assertSame('⠁⠠⠤⠃', $this->pageInBraille(['mode'=>'dotted', 'html'=>'a' . $dash . 'b']), 'dotted ' . $dash);
				$this->assertSame('A,-B', $this->pageInBraille(['mode'=>'ascii', 'html'=>'a' . $dash . 'b']), 'ascii ' . $dash);
				$this->assertSame('100000000001000011101000(space)', $this->pageInBraille(['mode'=>'binary', 'html'=>'a' . $dash . 'b']), 'binary ' . $dash);
			}
			$this->assertSame('⠞⠽⠏⠑⠙ ⠤⠤ ⠎⠞⠁⠽⠎', $this->pageInBraille(['mode'=>'dotted', 'html'=>'typed -- stays']), 'a typed -- stays two hyphens, 7.2.5');
			$this->assertSame('⠁⠤⠃', $this->pageInBraille(['mode'=>'dotted', 'html'=>'a-b']), 'a hyphen stays a hyphen');

			$cases = [	// 7.2.1: the dash is spaced or unspaced as print has it
				'He will go when—' =>	'⠠⠓⠑ ⠺⠊⠇⠇ ⠛⠕ ⠺⠓⠑⠝⠠⠤',
				'wh—' =>		'⠺⠓⠠⠤',
				'We want — more' =>	'⠠⠺⠑ ⠺⠁⠝⠞ ⠠⠤ ⠍⠕⠗⠑',
				'Mr D⸺ visits P⸻' =>	'⠠⠍⠗ ⠠⠙⠐⠠⠤ ⠧⠊⠎⠊⠞⠎ ⠠⠏⠐⠠⠤',	// the long dash, 7.2.4
				'when—"Yes," she said' =>	'⠺⠓⠑⠝⠠⠤⠦⠠⠽⠑⠎⠂⠴ ⠎⠓⠑ ⠎⠁⠊⠙',	// a dash ends a word, 2.6.1
				'changed."&#151;2 Shep.' =>	'⠉⠓⠁⠝⠛⠑⠙⠲⠴⠠⠤⠼⠃ ⠠⠎⠓⠑⠏⠲',	// entry-1613
			];
			foreach($cases as $html=>$dotted) {
				$this->assertSame($dotted, $this->pageInBraille(['mode'=>'dotted', 'html'=>$html]), $html);
			}
			$brf = $this->newWithoutConstructor(['class'=>'BRF']);
			$text = $brf->BrailleText(['html'=>implode(' ', array_keys($cases)) . ' 1914–1918']);
			foreach(['ascii', 'dotted', 'binary'] as $mode) {
				$this->assertSame([], $this->converted(['mode'=>$mode, 'text'=>$text])['errors'], $mode . ' has a cell for every dash');
			}
			$this->assertSame(',D",-', $this->pageInBraille(['mode'=>'ascii', 'html'=>'D⸺']), 'the long dash in ascii');
		}

			/*
				J-714: numeric mode as UEB 6 has it.  Every digit of a word that
				was not digits alone took a number sign of its own, so 1789,
				read as four one-digit numbers; and every zero went missing,
				because empty() takes "0" for nothing.
			*/

		public function testEachNumberTakesOneNumberSign() {
			$cases = [
				'1789,' =>	'⠼⠁⠛⠓⠊⠂',		// 6.2.1: a comma or full stop keeps numeric mode
				'3,500' =>	'⠼⠉⠂⠑⠚⠚',
				'8.93' =>	'⠼⠓⠲⠊⠉',
				'62' =>		'⠼⠋⠃',
				'9-10' =>	'⠼⠊⠤⠼⠁⠚',		// 6.3.1: anything else ends it
				'1914–18' =>	'⠼⠁⠊⠁⠙⠠⠤⠼⠁⠓',
				'7:30' =>	'⠼⠛⠒⠼⠉⠚',
				'7(2)' =>	'⠼⠛⠐⠣⠼⠃⠐⠜',
				'[1]' =>	'⠨⠣⠼⠁⠨⠜',
				'1960s' =>	'⠼⠁⠊⠋⠚⠎',
				'3b' =>		'⠼⠉⠰⠃',		// 6.5.2: a to j after a digit takes the grade 1 indicator
				'4.b' =>	'⠼⠙⠲⠰⠃',
				'3m' =>		'⠼⠉⠍',
				'3B' =>		'⠼⠉⠠⠃',
				'fn43a' =>	'⠋⠝⠼⠙⠉⠰⠁',
				'100' =>	'⠼⠁⠚⠚',		// the zeros
				'0' =>		'⠼⠚',
				'x0y' =>	'⠭⠼⠚⠽',
			];
			foreach($cases as $html=>$dotted) {
				$this->assertSame($dotted, $this->pageInBraille(['mode'=>'dotted', 'html'=>$html]), $html);
			}
			$this->assertSame('#c;B #aghi1 #j', $this->pageInBraille(['mode'=>'ascii', 'html'=>'3b 1789, 0']), 'ascii');
			$this->assertSame('010111110000000101101000(space)', $this->pageInBraille(['mode'=>'binary', 'html'=>'3b']), 'binary');
			$brf = $this->newWithoutConstructor(['class'=>'BRF']);
			$text = $brf->BrailleText(['html'=>implode(' ', array_keys($cases))]);
			foreach(['ascii', 'dotted', 'binary'] as $mode) {
				$this->assertSame([], $this->converted(['mode'=>$mode, 'text'=>$text])['errors'], $mode);
			}
		}

		public function testAQuoteAfterAHyphenOpensAWord() {	// 2.6.1, as after a dash or a space
			$this->assertSame('⠎⠕⠤⠦⠉⠁⠇⠇⠑⠙⠴', $this->pageInBraille(['mode'=>'dotted', 'html'=>'so-"called"']));
			$this->assertSame('⠓⠊⠍⠎⠑⠇⠋⠤⠤⠦⠓⠁⠧⠑', $this->pageInBraille(['mode'=>'dotted', 'html'=>'himself--"have']));
			$this->assertSame('⠠⠙⠐⠠⠤⠦⠭⠴', $this->pageInBraille(['mode'=>'dotted', 'html'=>'D⸺"x"']), 'after the long dash');
		}

			// J-715: no contraction follows a number until a space, hyphen or dash ends grade 1 mode (UEB 6.5.1, 6.5.3, 6.5.4)
		public function testNoContractionFollowsANumber() {
			$cases = [
				'4th' =>		'#dTH',
				'1st,' =>		'#aST1',
				'houses4lease' =>	'H\\SES#dLEASE',	// contracted before the number, not after
				'20th-century' =>	'#bjTH-C5TURY',		// the hyphen ends it
				'the 4th' =>		'! #dTH',
				'4TH' =>		'#d,T,H',
			];
			foreach($cases as $html=>$ascii) {
				$this->assertSame($ascii, $this->pageInBraille(['mode'=>'ascii', 'html'=>$html]), $html);
			}
			$this->assertSame(':5,-#dTH,-:5', $this->pageInBraille(['mode'=>'ascii', 'html'=>'when—4th—when']), 'a dash ends it too');
			$this->assertSame('⠼⠙⠞⠓', $this->pageInBraille(['mode'=>'dotted', 'html'=>'4th']), 'dotted never contracts');
		}

		public function testTheSymbolsNeverJoinAContraction() {
			$this->assertSame('C@aR', trim($this->converted(['mode'=>'ascii', 'text'=>'c@r'])['output']));
			$this->assertSame('#eN', trim($this->converted(['mode'=>'ascii', 'text'=>'5n'])['output']));
			$this->assertSame('!', trim($this->converted(['mode'=>'ascii', 'text'=>'the'])['output']));
			$this->assertSame(',!', trim($this->converted(['mode'=>'ascii', 'text'=>'The'])['output']));
		}

		public function testThePageTextKeepsTheSymbolsAndDropsWhatHasNoCell() {
			$brf = $this->newWithoutConstructor(['class'=>'BRF']);

			$this->assertSame("\n\n50% of #1 = \$2 + x_y", $brf->BrailleText(['html'=>'<p>50% of #1 = $2 + x_y</p>']));
			$this->assertSame('"progressive" and \'this\'', $brf->BrailleText(['html'=>'«progressive» and ‹this›']));
			$this->assertSame('ab', $brf->BrailleText(['html'=>"a\x7F\x01b"]));
			$this->assertSame('"Anarchist"', $brf->BrailleText(['html'=>"``Anarchist''"]));

			$text = $brf->BrailleText(['html'=>'<p>A «quote», 50%, a_b {c} |d| ~e, x^2 `f` @g +h =i' . "\x7F" . '</p>']);
			foreach(['ascii', 'dotted', 'binary'] as $mode) {
				$this->assertSame([], $this->converted(['mode'=>$mode, 'text'=>$text])['errors'], $mode);
			}
		}
	}

?>
