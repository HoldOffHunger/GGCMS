<?php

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
			'"'=>'5', '#'=>'3456', '$'=>'1246', '&'=>'12346', '*'=>'16', '-'=>'36', '.'=>'46', '/'=>'34', '0'=>'356',
			'4'=>'256', '5'=>'26', '7'=>'2356', '9'=>'35', '<'=>'126', '>'=>'345', '?'=>'1456', '@'=>'4', '\\'=>'1256',
			'^'=>'45', '_'=>'456', 'a'=>'1', 's'=>'234',
		];

		public function testTheDottedAndBinaryCellsAreTheAsciiCellsRead() {
			$handler = new BrailleHandler(['mode'=>'ascii']);
			foreach(str_split('#$%&+<=>@^_`{|}~') as $symbol) {
				$dotted = '';
				$binary = '';
				foreach(str_split($handler->brailleAsciiSpecialCharacters[$symbol]) as $cell) {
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
