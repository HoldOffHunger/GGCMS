<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

/*	braille.php

	Author(s):
	
		*** holdoffhunger
			(2022 release)
			(new documentation in English)
		
		*** wimulkeman
			(2013 release)
			(all documentation was in Dutch)
	
*/

class BrailleHandler {
	/*
		J-711: print dashes, carried through BRF.php's ASCII transliteration,
		which would make two hyphens of an em dash and one of an en dash.
		BRF::BrailleText() puts these in their place first, and convertWord
		gives each its cell.  They are printable ASCII, so nothing after
		the transliteration strips them, and nothing reads BrailleText()'s
		output but this converter.
	*/
	const DASH = '{=dash=}';			// — and –: UEB 7.2's dash
	const LONG_DASH = '{=long-dash=}';	// ⸺ and ⸻: the long dash, 7.2.4

	public $mode;				// ascii, dotted or binary
	public $errors = [];		// the characters with no cell, for BRF.php to log
	public $skip_next_error = 0;

	/**
	* Het braille alfabet
	* De verdeling van de punten ten opzichte van de 0/1 notatie is bij bijvoorbeeld
	* de n is:
	* Braille: Nummering:      Bitnotatie:
	* o o      32 16    = 56   110110
	* - o      8  4
	* o -      2  1
	*
	* @var array
	* @access public
	*/
	public $brailleAlphabet = [
		'a' => '⠁',
		'b' => '⠃',
		'c' => '⠉',
		'd' => '⠙',
		'e' => '⠑',
		'f' => '⠋',
		'g' => '⠛',
		'h' => '⠓',
		'i' => '⠊',
		'j' => '⠚',
		'k' => '⠅',
		'l' => '⠇',
		'm' => '⠍',
		'n' => '⠝',
		'o' => '⠕',
		'p' => '⠏',
		'q' => '⠟',
		'r' => '⠗',
		's' => '⠎',
		't' => '⠞',
		'u' => '⠥',
		'v' => '⠧',
		'w' => '⠺',
		'x' => '⠭',
		'y' => '⠽',
		'z' => '⠵',
	];
	public $brailleAsciiAlphabet = [
		'a' => 'A',
		'b' => 'B',
		'c' => 'C',
		'd' => 'D',
		'e' => 'E',
		'f' => 'F',
		'g' => 'G',
		'h' => 'H',
		'i' => 'I',
		'j' => 'J',
		'k' => 'K',
		'l' => 'L',
		'm' => 'M',
		'n' => 'N',
		'o' => 'O',
		'p' => 'P',
		'q' => 'Q',
		'r' => 'R',
		's' => 'S',
		't' => 'T',
		'u' => 'U',
		'v' => 'V',
		'w' => 'W',
		'x' => 'X',
		'y' => 'Y',
		'z' => 'Z',
	];
	
	public $brailleBinaryAlphabet = [
		'a' => '100000',
		'b' => '101000',
		'c' => '110000',
		'd' => '110100',
		'e' => '100100',
		'f' => '111000',
		'g' => '111100',
		'h' => '101100',
		'i' => '011000',
		'j' => '011100',
		'k' => '100010',
		'l' => '101010',
		'm' => '110010',
		'n' => '110110',
		'o' => '100110',
		'p' => '111010',
		'q' => '111110',
		'r' => '101110',
		's' => '011010',
		't' => '011110',
		'u' => '100011',
		'v' => '101011',
		'w' => '011101',
		'x' => '110011',
		'y' => '110111',
		'z' => '100111',
	];
	
	/**
	* De braille nummering
	* Voor de verdeling, zie het braille alfabet
	*
	* @var array
	* @access public
	*/
	public $brailleIntegers = [
		0 => '⠚',
		1 => '⠁',
		2 => '⠃',
		3 => '⠉',
		4 => '⠙',
		5 => '⠑',
		6 => '⠋',
		7 => '⠛',
		8 => '⠓',
		9 => '⠊',
	];
	
	public $brailleAsciiIntegers = [
		1 => 'a',
		2 => 'b',
		3 => 'c',
		4 => 'd',
		5 => 'e',
		6 => 'f',
		7 => 'g',
		8 => 'h',
		9 => 'i',
		0 => 'j',
	];
	
	public $brailleBinaryIntegers = [
		0 => '011100',
		1 => '100000',
		2 => '101000',
		3 => '110000',
		4 => '110100',
		5 => '100100',
		6 => '111000',
		7 => '111100',
		8 => '101100',
		9 => '011000',
	];
	
	/**
	* Speciale tekens in braille
	* Voor de verdeling, zie het braille alfabet
	*
	* @var array
	* @access public
	*/
	public $brailleSpecialCharacters = [
		'capital' =>    '⠠',
		'integer' =>    '⠼',
		'grade 1' =>	'⠰',		// 6.5.2: a to j after a digit
		',' =>          '⠂',
		';' =>          '⠆',
		':' =>          '⠒',
		'.' =>          '⠲',
		'?' =>          '⠦',
		'!' =>          '⠖',
			// UEB (Rules of Unified English Braille, third edition 2024), checked for J-704.  Double quotes are
			// chosen in convertWord: '"' is the closing one, and the three named cells beside it are the others (7.6.1, 7.6.7, 7.6.8)
		'"' =>          '⠴',		// closing double quotation mark, 7.6.1
		'opening double quote' =>		'⠦',		// 7.6.1
		'opening double quote inside a word' =>	'⠘⠦',		// 7.6.7: a lone ⠦ there reads as a question mark
		'double quote standing alone' =>	'⠘⠴',		// 7.6.8: a lone ⠴ reads as "was"
		'(' =>          '⠐⠣',		// 7.1
		'[' =>          '⠨⠣',		// 7.1
		'*' =>          '⠐⠔',		// 3.3
		')' =>          '⠐⠜',		// 7.1
		']' =>          '⠨⠜',		// 7.1
		'\'' =>         '⠄', // Single quote: the apostrophe, 7.6.6
		'’' =>		'⠄',
		'-' =>          '⠤',		// hyphen, 7.2
		'—' =>		'⠠⠤',		// dash, 7.2
		'long dash' =>	'⠐⠠⠤',		// 7.2.4: print's two- and three-em dashes
		'/' =>          '⠸⠌',
		'\\' =>         '⠸⠡',
			// UEB (Rules of Unified English Braille, 2013, section 3): the ascii table's cells for the same symbols, as dots
		'#' =>		'⠸⠹',
		'$' =>		'⠈⠎',
		'%' =>		'⠨⠴',
		'&' =>		'⠈⠯',
		'+' =>		'⠐⠖',		// 3.17
		'<' =>		'⠈⠣',
		'=' =>		'⠐⠶',
		'>' =>		'⠈⠜',
		'@' =>		'⠈⠁',
		'^' =>		'⠈⠢',
		'_' =>		'⠨⠤',
		'`' =>		'⠘⠡',
		'{' =>		'⠸⠣',
		'|' =>		'⠸⠳',
		'}' =>		'⠸⠜',
		'~' =>		'⠈⠔',
	];
	
	public $brailleAsciiSpecialCharacters = [
		'capital' =>    ',',
		'integer' =>    '#',
		'grade 1' =>	';',
		',' =>          '1',
		';' =>          '2',
		':' =>          '3',
		'.' =>          '4',
		'?' =>          '8',
		'!' =>          '6',
		'"' =>          '0', // Double quotes: see the dotted table
		'opening double quote' =>		'8',
		'opening double quote inside a word' =>	'^8',
		'double quote standing alone' =>	'^0',
		'(' =>          '"<',
		'*' =>          '"9',
		')' =>          '">',
		'\'' =>         '\'', // Single quote
		'’' =>		'\'',
		'-' =>          '-',
		'—' =>		',-',
		'long dash' =>	'",-',
		'/' =>          '_/',
		'\\' =>         '_*',
		'#' =>		'_?',
		'$' =>		'@s',
		'%' =>		'.0',
		'&' =>		'@&',
		'+' =>		'"6',
		'<' =>		'@<',
		'>' =>		'@>',
		'=' =>		'"7',
		'@' =>		'@a',
		'[' =>		'.<',
		']' =>		'.>',
		'^' =>		'@5',
		'_' =>		'.-',
		'`' =>		'^*',
		'{' =>		'_<',
		'}' =>		'_>',
		'~' =>		'@9',
		'|' =>		'_\\',		// UEB vertical line, dots 456 1256
	];
	
	public $brailleBinarySpecialCharacters = [
		'capital' =>    '000001',
		'integer' =>    '010111',
		'grade 1' =>	'000101',
		',' =>          '001000',
		';' =>          '001010',
		':' =>          '001100',
		'.' =>          '001101',
		'?' =>          '001011',
		'!' =>          '001110',
		'"' =>          '000111', // Double quotes: see the dotted table
		'opening double quote' =>		'001011',
		'opening double quote inside a word' =>	'010100001011',
		'double quote standing alone' =>	'010100000111',
		'(' =>          '000100101001',
		'[' =>          '010001101001',
		'*' =>          '000100000110',
		')' =>          '000100010110',
		']' =>          '010001010110',
		'\'' =>         '000010', // Single quote
		'’' =>         '000010', // Single quote
		'-' =>          '000011',
		'—' =>		'000001000011',
		'long dash' =>	'000100000001000011',
		'/' =>          '010101010010',
		'\\' =>         '010101100001',
			// UEB (Rules of Unified English Braille, 2013, section 3): the ascii table's cells for the same symbols, as dots
		'#' =>		'010101110101',
		'$' =>		'010000011010',
		'%' =>		'010001000111',
		'&' =>		'010000111011',
		'+' =>		'000100001110',
		'<' =>		'010000101001',
		'=' =>		'000100001111',
		'>' =>		'010000010110',
		'@' =>		'010000100000',
		'^' =>		'010000001001',
		'_' =>		'010001000011',
		'`' =>		'010100100001',
		'{' =>		'010101101001',
		'|' =>		'010101101101',
		'}' =>		'010101010110',
		'~' =>		'010000000110',
	];
	
	/**
	* In deze variabele zal de instantie van deze class worden opgeslagen
	*
	* @var object
	*/
	private static $_instanceOfMe;
	
	/**
	* De construct van deze class is private om te voorkomen dat hij van buitenaf
	* aangeroepen kan worden
	*
	* @return void
	* @access private
	* @author WIM
	*/
	public function __construct($args) {
		$this->mode = $args['mode'];	# can be "binary", "dots", or "ascii"
		
		$this->errors = [];
		
		return $this;
	}
	
	/**
	* Deze functie moet aangeroepen worden om een instantie van deze class te kunnen
	* verkrijgen
	*
	* @return object  Een instantie van deze class
	* @access public
	* @author WIM
	*/
	public static function init() {
		// Controleer of de class al geiniteerd is door een andere aanroep
		if (empty(self::$_instanceOfMe)) {
			self::$_instanceOfMe = new self();
		}
		
		// Geef een initiatie van de class terug
		return self::$_instanceOfMe;
	}
	
	/**
	* Zet een stuk tekst om naar braille
	*
	* @param string $text Het stuk tekst dat omgezet moet worden
	*
	* @return string De braille weergave voor de tekst
	* @access array
	* @author WIM
	*/
	public function convertText($text) {
		// Het eindresultaat
		$output = [];
		
		// Haal eerst alle paragrafen uit de tekst
		$paragraphs = explode("\n", $text);
		
		// Loop door de paragrafen heen en zet deze om
		foreach ($paragraphs as $paragraph) {
			// Kijk of er sprake is van een break punt
			if ($paragraph === '') {
				$output[] = [
					'braille'=>"\n",
				];
				continue;
			}
			
			$braille = $this->convertParagraph($paragraph);
			// Plaats na elk stuk weer een enter om de explode werking op te heffen
			$braille[] = [
				'braille'=>"\n",
			];
			// Append in place; array_merge here would copy the whole
			// accumulated array once per paragraph (O(n^2) memory).
			foreach ($braille as $braille_part) {
				$output[] = $braille_part;
			}
		}
		
		return $output;
	}
	
	/**
	* Zet een paragraaf om naar braille
	*
	* @param string $paragraph De paragraaf die omgezet moet worden
	*
	* @return string De braille weergave voor de paragraaf
	* @access array
	* @author WIM
	*/
	public function convertParagraph($paragraph) {
		return $this->convertSentence($paragraph);
	}
	
	/**
	* Zet een zin om naar braille
	*
	* @param string $sentence De zin die omgezet moet worden
	*
	* @return array De braille weergave voor de zin
	* @access array
	* @author WIM
	*/
	public function convertSentence($sentence) {
		// Het eindresultaat
		$output = [];
		
		// Haal eerst alle woorden uit de tekst
		$words = explode(" ", $sentence);
		
		if($this->mode === 'binary') {
			$space = '(space)';
		} else {
			$space = ' ';
		}
		
		// Loop door de woorden heen en zet deze om
		foreach ($words as $word) {
			// Kijk of er sprake is van een break punt
			if ($word === '') {
				$output[] = [
					'braille'=>$space,
				];
				continue;
			}
			
			$output[] = $this->convertWord($word);
			// Plaats na elk stuk weer een spatie om de explode werking op te heffen
			$output[] = [
				'braille'=>$space,
			];
		}
		
		return $output;
	}
	
	/**
	* Zet een woord om naar braille
	*
	* @param string $word Het woord dat omgezet moet worden
	*
	* @return array De braille weergave voor het woord
	* @access array
	* @author WIM
	*/
	public function convertWord($word) {
		// De geformateerde braille string
		$braille = '';
		
		/*
			J-714: numeric mode, as UEB 6 has it.  A numeric indicator sets it
			(6.1.1), digits, full stops and commas keep it (6.2.1), and anything
			else ends it (6.3.1), so the next digit takes the indicator again:
			1789, is one number, 9-10 is two.  A lower-case a to j in numeric
			mode would read as a digit, so it takes the grade 1 indicator first
			(6.5.2): 3b.  Until then every digit of a word that was not digits
			alone took an indicator of its own.
		*/
		$numeric = false;
		
		/*
			J-715: a number also sets grade 1 mode, which only a space, hyphen or
			dash ends (UEB 6.5.1), and no contraction may follow a number in it
			(6.5.3): 4th is #dTH, not #d and the th sign.  So ascii mode
			contracts the cells before a number, and those after the hyphen or
			dash that ends grade 1 mode (6.5.4), and leaves the rest as spelt:
			$finished holds what is settled, $braille what is still to contract.
		*/
		$grade_1 = false;
		$finished = '';
		
		// Zet het woord per karakter om
		for ($i = 0; $i < strlen($word); ++ $i) {
			if(($i + 1) < strlen($word)) {
				$next_letter = $word[$i + 1];
			} else {
				$next_letter = '';
			}
			
			if(($i + 2) < strlen($word)) {
				$third_letter = $word[$i + 2];
			} else {
				$third_letter = '';
			}
			
			if(ctype_digit($word[$i])) {
				if(!$grade_1) {
					$finished .= $this->contracted($braille);
					$braille = '';
					$grade_1 = true;
				}
				if(!$numeric) {
					$braille .= $this->specialCell('integer');
					$numeric = true;
				}
				$braille .= $this->convertCharacter($word[$i], true, $word, $next_letter, $third_letter);
				continue;
			}
			
			if($numeric && $word[$i] !== '.' && $word[$i] !== ',') {
				if($word[$i] >= 'a' && $word[$i] <= 'j') {
					$braille .= $this->specialCell('grade 1');
				}
				$numeric = false;
			}
			
			if($word[$i] === '"') {
				$braille .= $this->specialCell($this->doubleQuote($word, $i));
				continue;
			}
			
			foreach([self::DASH=>'—', self::LONG_DASH=>'long dash'] as $placeholder=>$key) {
				if(substr_compare($word, $placeholder, $i, strlen($placeholder)) === 0) {
					$braille .= $this->specialCell($key);
					$i += strlen($placeholder) - 1;
					if($grade_1) {	// a dash ends grade 1 mode
						$finished .= $braille;
						$braille = '';
						$grade_1 = false;
					}
					continue 2;
				}
			}
			
			$braille .= $this->convertCharacter($word[$i], false, $word, $next_letter, $third_letter);
			
			if($grade_1 && $word[$i] === '-') {	// so does a hyphen
				$finished .= $braille;
				$braille = '';
				$grade_1 = false;
			}
		}

		$braille = $finished . ($grade_1 ? $braille : $this->contracted($braille));
		
		// Geef de uitkomst terug
		return [
			'text' => $word,
			'braille' => $braille,
		];
	}
	
	/*
		Which double quotation mark a straight " is (J-704).  Print's straight
		quotes are opening or closing by what they do (UEB 7.6.1), and the
		character after one says which nearly always: across six of
		RevoltLib's most quoted texts, 4,319 of 4,362 agreed with a reading of
		the whole line, and most of the rest were spacing slips in the source.
		An opening mark anywhere but the start of a word reads as a question
		mark, and a mark with no letter or digit beside it reads as a word,
		so those take the two-cell forms (7.6.7, 7.6.8).  The start of a word
		is what UEB 2.6.2 counts: only hyphens, dashes, opening brackets and
		quotes before it.  A quote there with a letter or digit anywhere
		after it opens, whatever comes next: "--so, "...and and "!Kung each
		start a quotation (7.6.1), and a closing mark never starts a word.
	*/
	
	public function doubleQuote($word, $position) {
			// the dash placeholders read as the dashes they stand for: their names are not letters in the text
		$before = str_replace([self::DASH, self::LONG_DASH], '-', substr($word, 0, $position));
		$after = str_replace([self::DASH, self::LONG_DASH], '-', substr($word, $position + 1));
		
			// UEB 2.6.1: a hyphen or dash ends a word as a space does (when—"Yes," and so-"called" open a quote)
		$at_start = preg_match('/\A[-(\[{"\']*\z/', preg_replace('/\A.*-/s', '', $before));
		
		if(!preg_match('/[A-Za-z0-9]/', $before . $after)) {
				// a quote opening a spaced ellipsis, as in ". . . has: the two-cell opening form, 7.6.8
			if($at_start && ($after[0] ?? '') === '.') {
				return 'opening double quote inside a word';
			}
			
			return 'double quote standing alone';
		}
		
		if($at_start && preg_match('/[A-Za-z0-9]/', $after)) {
			return 'opening double quote';
		}
		
		$next = $after[0] ?? '';
		
		if($next === '' || !preg_match('/[A-Za-z0-9\']/', $next)) {
			return '"';
		}
		
		return 'opening double quote inside a word';
	}
	
	// Ascii mode's contractions, over cells already converted.
	public function contracted($braille) {
		if($this->mode !== 'ascii') {
			return $braille;
		}
		
		// Case-sensitive: letters come out in capitals, and the lower-case cells are digits (1 is a) and the symbols
		// $ and @ (@s, @a), which must never join a contraction -- c@r is not C, @ and the ar sign
		return str_replace(array_keys($this->getAsciiReplacements()), array_values($this->getAsciiReplacements()), $braille);
	}
	
	public function specialCell($key) {
		if($this->mode === 'binary') {
			return $this->brailleBinarySpecialCharacters[$key];
		} elseif($this->mode === 'ascii') {
			return $this->brailleAsciiSpecialCharacters[$key];
		}
		
		return $this->brailleSpecialCharacters[$key];
	}
	
	public function getAsciiReplacements() {
		return [
			'THE'=>'!',
			'ED'=>'$',
			'SH'=>'%',
			'AND'=>'&',
			'OF'=>'(',
			'WITH'=>')',
			'CH'=>'*',
			'ING'=>'+',
			'ST'=>'/',
			'EN'=>'5',
			'IN'=>'9',
			'WH'=>':',
			'GH'=>'<',
			'FOR'=>'=',
			'AR'=>'>',
			'TH'=>'?',
			'OW'=>'[',
			'OU'=>'\\',
			'ER'=>']',
			
			',T,H,E'=>',!',
			',E,D'=>',$',
			',S,H'=>',%',
			',A,N,D'=>',&',
			',O,F'=>',(',
			',W,I,T,H'=>',)',
			',C,H'=>',*',
			',I,N,G'=>',+',
			',S,T'=>',/',
			',E,N'=>',5',
			',I,N'=>',9',
			',W,H'=>',:',
			',G,H'=>',<',
			',F,O,R'=>',=',
			',A,R'=>',>',
			',T,H'=>',?',
			',O,W'=>',[',
			',O,U'=>',\\',
			',E,R'=>',]',
		];
	}
	
	/**
	* Zet het karakter om naar een braille teken
	*
	* @param string  $letter         De letter die omgezet moet worden
	* @param boolean $indicatorAdded Geeft aan of al een indicatie teken is toegevoegd
	*                                (nummer | hoofdletter)
	*
	* @return array De braille weergave voor de letter
	* @access array
	* @author WIM
	*/
	public function convertCharacter($character, $indicatorAdded, $word, $next_letter, $third_letter) {
		// De geformateerde braille string
		$braille = '';
		
		if($character === '') {	// not empty(): "0" is empty to PHP, and every zero went missing (J-714)
			return $braille;
		}
		
		// Kijk wat van soort karakter het is
		// Voor letters
		if (preg_match('/[a-z]/i', $character)) {
			// Controleer of het om een hoofdletter gaat en of dit aangegeven moet worden
			if ($indicatorAdded == false && preg_match('/[A-Z]/', $character)) {
				if($this->mode === 'binary') {
					$braille .= $this->brailleBinarySpecialCharacters['capital'];
				} elseif($this->mode === 'ascii') {
					$braille .= $this->brailleAsciiSpecialCharacters['capital'];
				} else {
					$braille .= $this->brailleSpecialCharacters['capital'];
				}
			}
			
			$character = strtolower($character);
			
			// Zet het letter om naar het alfabet
			if($this->mode === 'binary') {
				return $braille . $this->brailleBinaryAlphabet[$character];
			} elseif($this->mode === 'ascii') {
				return $braille . $this->brailleAsciiAlphabet[$character];
			} else {
				return $braille . $this->brailleAlphabet[$character];
			}
		}
		
		// Voor getallen
		if (preg_match('/[0-9]/', $character)) {
			// Controleer of het om een hoofdletter gaat en of dit aangegeven moet worden
			if ($indicatorAdded == false) {
				if($this->mode === 'binary') {
					$braille .= $this->brailleBinarySpecialCharacters['integer'];
				} elseif($this->mode === 'ascii') {
					$braille .= $this->brailleAsciiSpecialCharacters['integer'];
				} else {
					$braille .= $this->brailleSpecialCharacters['integer'];
				}
			}
			
			if($this->mode === 'binary') {
				return $braille . $this->brailleBinaryIntegers[$character];
			} elseif($this->mode === 'ascii') {
				return $braille . $this->brailleAsciiIntegers[$character];
			} else {
				return $braille . $this->brailleIntegers[$character];
			}
		}
		
		// Kijk of het speciale teken omgezet kan worden
		
		if($this->mode === 'binary') {
			$replacement = $this->brailleBinarySpecialCharacters[$character];
		} elseif($this->mode === 'ascii') {
			$replacement = $this->brailleAsciiSpecialCharacters[$character];
		} else {
			$replacement = $this->brailleSpecialCharacters[$character];
		}
		
		if (strlen($replacement) !== 0) {
			return $braille . $replacement;
		}
		
		// Als niks kan worden gevonden, Geef dan een foutmelding en retourneer een lege string
		if($this->validError(['letter'=>$character, 'next_letter'=>$next_letter, 'third_letter'=>$third_letter])) {
			$this->errors[] = [
				'description'=>'Character: ' . $character . '; Ord: ' . ord($character) . '; Hex: ' . bin2hex($character) . '; MB_ord: ' . mb_ord($character) . '; Ctype: ' . ctype_print($character) . '; Word: ' . $word . '; Next Letter: ' . $next_letter . '; Next-Next Letter: ' . $third_letter . '.',
			];
		}
		
		return $braille;
	}
	
	public function validError($args) {
		return TRUE;
		$letter = $args['letter'];
		$next_letter = $args['next_letter'];
		
		if($this->skip_next_error > 0) {
			$this->skip_next_error--;
			return FALSE;
		}
		
		switch($letter) {
			case (ORD($letter) === 226 && ORD($next_letter) === 128 && ORD($next_letter) === 115): # ’
				$this->skip_next_error = TRUE;
				return FALSE;
				break;
		}
		
		return TRUE;
		
	}
	
	/*
		Build the string, never the array of arrays.

		This used to call convertText and flatten the result:

			$result = $this->convertText($text);
			return implode('', (array_column($result, 'braille')));

		convertText returns one array per word -- and convertWord returns
		['text' => $word, 'braille' => ...], so each of those carries the
		original word beside its braille, which array_column then discards.
		A book-length chapter is hundreds of thousands of words, so that is
		hundreds of thousands of two-element arrays, and PHP's per-array
		overhead dwarfs the few bytes of braille in each. Then array_column
		builds a second array the same length, and implode builds the string,
		so all three exist at once at the peak.

		It exhausted the 128 MB limit on revoltlib. Removing an array_merge
		from the paragraph loop earlier today took away the quadratic copying,
		which was real, but not the size: the failure simply moved to the
		append and went on asking for 16 MB at a time to double an array that
		should never have been built.

		So the conversion is unchanged and the accumulation is a string. Peak
		memory is one word's array plus the output, rather than every word at
		once, and the bytes returned are identical -- the two loops below
		mirror convertText and convertSentence exactly.  Each tests for an
		empty string, not empty(), which until J-714 took a word or paragraph
		of "0" for a blank one.

		convertText is left alone. It is the documented shape of this
		dependency and something outside this file may want the structure;
		nothing in GGCMS does, and BRF.php reaches this function instead.
	*/

	public function formattedOutput($text) {
		$output = '';

		$paragraphs = explode("\n", $text);

		foreach ($paragraphs as $paragraph) {
			if ($paragraph === '') {
				$output .= "\n";

				continue;
			}

			$output .= $this->convertParagraphToString($paragraph);

			// Plaats na elk stuk weer een enter om de explode werking op te heffen
			$output .= "\n";
		}

		return $output;
	}

	public function convertParagraphToString($paragraph) {
		return $this->convertSentenceToString($paragraph);
	}

	/*
		convertSentence, accumulating into a string instead of an array. Kept
		beside it rather than replacing it so the array form stays available,
		and so the two can be read against each other.
	*/

	public function convertSentenceToString($sentence) {
		$output = '';

		$words = explode(" ", $sentence);

		if($this->mode === 'binary') {
			$space = '(space)';
		} else {
			$space = ' ';
		}

		foreach ($words as $word) {
			if ($word === '') {
				$output .= $space;

				continue;
			}

			$converted = $this->convertWord($word);

			$output .= $converted['braille'];
			$output .= $space;
		}

		return $output;
	}
}

#$brailleHandler = new brailleHandler(['mode'=>'ascii']);
#$brailleHandler2 = new brailleHandler(['mode'=>'dots']);

#print($brailleHandler->formattedOutput("hello there friend!\nHOW ARE YOU???"));
#print_r($brailleHandler2->convertText("hello there friend!"));