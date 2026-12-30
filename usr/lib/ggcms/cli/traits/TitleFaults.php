<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		What can be wrong with an entry's title, its list title or its code,
		judged from the text alone.  Nothing here reads a database.

		Every check takes one entry and returns the reasons it is suspect, an
		empty array when it isn't.  They are suspicions: a person decides.
	*/

	trait TitleFaults {

			// Shared
			// -----------------------------------------------

			/*
				A letter and its accent can be stored as one character or as two,
				and only the first reads as a letter to the patterns below.
			*/

		public function composedText($args) {
			$text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', mb_scrub((string)$args['text'], 'UTF-8')));

			return Normalizer::normalize($text, Normalizer::FORM_C) ?: $text;
		}

			/*
				A title, list title or subtitle is HTML, and so is a text: "&rsquo;",
				"&#8217;" and the character itself all read the same on the page.  It
				is decoded once, as a browser does it, so "&amp;rsquo;" stays the
				"&rsquo;" it shows.  A code is an address, and isn't decoded.

				PHP's own decoder leaves three things a browser reads: a number with
				no semicolon, Windows' numbers for its quotes, "&#146;", and HTML's
				oldest names with no semicolon, "&nbsp", even run into a word.  Those
				names are Latin-1's and a few for the markup itself.
			*/

		public function decodedText($args) {
			$pattern = '/&(?:#(?:[xX]0*([0-9a-fA-F]{1,6})(?![0-9a-fA-F])|0*([0-9]{1,7})(?![0-9]));?|([a-zA-Z][a-zA-Z0-9]*);?)/';

			return preg_replace_callback($pattern, function($match) {
				if(isset($match[3])) {
					$decoded = html_entity_decode($match[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');

					return $decoded === $match[0] ? $this->withOldEntityDecoded(['name'=>$match[3]]) . substr($match[0], 1 + strlen($match[3])) : $decoded;
				}

				$number = $match[1] !== '' ? hexdec($match[1]) : (int)$match[2];
				$character = $number >= 128 && $number <= 159 ? mb_convert_encoding(chr($number), 'UTF-8', 'Windows-1252') : mb_chr($number, 'UTF-8');

					// Windows gave five of its numbers no character, and PHP makes those "?", which would pass for a lost letter.
				return $number === 0 || $character === FALSE || ($character === '?' && $number !== 63) ? $match[0] : $character;
			}, (string)$args['text']);
		}

			// "nbspLabor" is a space and "Labor"; a name that starts with none of the old ones keeps its "&".
		public function withOldEntityDecoded($args) {
			static $old = NULL;

			if($old === NULL) {
				$old = ['AMP'=>'&', 'LT'=>'<', 'GT'=>'>', 'QUOT'=>'"', 'COPY'=>'©', 'REG'=>'®'];

				foreach(get_html_translation_table(HTML_ENTITIES, ENT_COMPAT | ENT_HTML401, 'UTF-8') as $character=>$entity) {
					if(mb_ord($character, 'UTF-8') < 256) {
						$old[substr($entity, 1, -1)] = $character;
					}
				}
			}

			for($length = strlen($args['name']); $length > 1; $length--) {
				$start = substr($args['name'], 0, $length);

				if(isset($old[$start])) {
					return $old[$start] . substr($args['name'], $length);
				}
			}

			return '&' . $args['name'];
		}

		public function storedText($args) {
			return $this->composedText(['text'=>$this->decodedText($args)]);
		}

		public function unaccentedText($args) {
			$text = $this->composedText($args);
			$text = preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($text, Normalizer::FORM_D) ?: $text);

			return mb_strtolower($text, 'UTF-8');
		}

			// A title's words as a code writes them, keeping "?", which stands for the letter that was lost.
		public function codeWords($args) {
			$text = preg_replace('/[^\pL\pN?\s\-–—\/|]+/u', '', $this->unaccentedText($args));

			return preg_split('/[\s\-–—\/|]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
		}

			// "garc?a" as a pattern for the word a code has.  A lost letter can be two in a code: huebner.
		public function codeWordPattern($args) {
			$parts = array_map(fn($part) => preg_quote($part, '/'), explode('?', $args['word']));

			return implode('[a-z]{1,2}', $parts);
		}

			// A code stops at a length, sometimes inside a word, so the start of a word the title holds counts as that word.
		public function startsAnyWord($args) {
			foreach($args['words'] as $word) {
				if(str_starts_with($word, $args['start'])) {
					return TRUE;
				}
			}

			return FALSE;
		}

			// trailing-article
			// -----------------------------------------------

			/*
				", The" at the end is how a list title files "The ...", so in the
				title it is a list title in the wrong field.  A bracket or a colon
				may follow it: "Hunger Action Network, The (HANNYS)".

				Without a comma only "The" and "An" are certain; "A" also ends
				"Vitamin A".  "Die" is left out for English's sake.
			*/

		public function trailingArticle($args) {
			$title = $this->storedText(['text'=>$args['entry']['Title']]);
			$articles = '(?:an?|the|el|la|los|las|les?|der|das|il)';

			if(preg_match('/\S\s*,\s*(' . $articles . '|l[\'’])[.)\]]*\s*(?:$|:\s|\([^()]*\)$)/iu', $title, $match)) {
				return ['the title has its article after it: ", ' . $match[1] . '"'];
			}

			if(preg_match('/\S\s+(the|an)[.)\]]*$/iu', $title, $match)) {
				return ['the title ends in "' . $match[1] . '"'];
			}

			return [];
		}

			// subtitle-in-title
			// -----------------------------------------------

		public function abbreviations() {
			return ['mr', 'mrs', 'ms', 'dr', 'st', 'mt', 'ft', 'jr', 'sr', 'prof', 'rev', 'fr', 'hon', 'gen', 'col', 'capt', 'lt',
				'sgt', 'maj', 'cmdr', 'vol', 'vols', 'no', 'nos', 'pt', 'pp', 'ch', 'ed', 'eds', 'trans', 'vs', 'etc', 'al', 'cf',
				'inc', 'co', 'corp', 'ltd', 'pty', 'feat', 'dept', 'univ', 'ave'];
		}

			/*
				A colon, or a full stop between two sentences.  "Chapter 4: Power
				and Equality" counts: its subtitle is the chapter's name.

				A colon inside brackets belongs to the brackets: "(AKA: Gaziel)".
				A full stop after an abbreviation or a single letter ends no
				sentence, so "I. Introduction" is missed, for the sake of
				"V. Lenin".
			*/

		public function subtitleInTitle($args) {
			$title = $this->storedText(['text'=>$args['entry']['Title']]);
			$title = trim(preg_replace('/\([^()]*(?:\)|$)|\[[^\[\]]*(?:\]|$)/u', ' ', $title));

			if(preg_match('/^(.*?[\pL\pN].*?)\s*:(?:\s+|(?=\p{Lu}))(?=.*[\pL\pN])/u', $title, $match)
				&& !preg_match('/(?:^|\s)https?$/iu', $match[1])) {
				return ['a colon splits it after "' . $match[1] . '"'];
			}

			if(!preg_match_all('/([\pL\pN]{2,})[”’"\')]*\.[”’"\')]*\s+(?=["“‘\'(¿¡]*\p{Lu})/u', $title, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
				return [];
			}

			foreach($matches as $match) {
				$word = $match[1][0];

				if(in_array(mb_strtolower($word, 'UTF-8'), $this->abbreviations(), TRUE) || preg_match('/\p{Ll}Inc$/u', $word)) {
					continue;
				}

				return ['a full stop splits it after "' . trim(substr($title, 0, $match[1][1] + strlen($word))) . '"'];
			}

			return [];
		}

			// title-in-body
			// -----------------------------------------------

		public function openingLines($args) {
			$text = preg_replace('~<!--.*?(?:-->|$)|<(script|style)\b.*?(?:</\1\s*>|$)~is', '', mb_scrub($args['text'], 'UTF-8'));
			$text = preg_replace('~<(?:br|hr|/?(?:p|div|li|ul|ol|center|blockquote|section|header|table|tr|td|h[1-6]))\b[^>]*>~i', "\n", $text);
			$text = $this->decodedText(['text'=>strip_tags($text)]);
			$lines = [];

			foreach(preg_split('/[\r\n]+/', $text) as $line) {
				$line = $this->composedText(['text'=>$line]);

				if($line !== '') {
					$lines[] = $line;
				}
			}

			return $lines;
		}

		public function comparableWords($args) {
			$text = preg_replace('/[\'’‘`]+/u', '', $this->unaccentedText($args));

			return preg_split('/[^\pL\pN]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
		}

			/*
				The title set as a heading of its own, over one line or several,
				with its subtitle or its "by" line or neither.  A first sentence
				that begins with the title's words is prose, not a heading:
				"Anarchism is ..." under Anarchism.
			*/

		public function titleInBody($args) {
			$entry = $args['entry'];
			$title = $this->comparableWords(['text'=>$this->storedText(['text'=>$entry['Title']])]);

			if(!$title) {
				return [];
			}

				// "[-editor, 2026]" is RevoltLib's mark on a subtitle it wrote itself.
			$subtitle = $this->comparableWords(['text'=>preg_replace('/\[[^\]]*\]\s*$/u', '', $this->storedText(['text'=>$entry['Subtitle']]))]);
			$with_subtitle = array_merge($title, $subtitle);
			$longest = count($with_subtitle);

			$words = [];
			$shown = [];

			foreach($this->openingLines(['text'=>$args['opening']]) as $line) {
				$words = array_merge($words, $this->comparableWords(['text'=>$line]));
				$shown[] = $line;

				if($words === $title || $words === $with_subtitle) {
					return ['the text begins "' . mb_strimwidth(implode(' / ', $shown), 0, 100, '...', 'UTF-8') . '"'];
				}

				foreach([$title, $with_subtitle] as $wanted) {
					$rest = array_slice($words, count($wanted));

					if(array_slice($words, 0, count($wanted)) === $wanted && $rest[0] === 'by' && count($rest) <= 6) {
						return ['the text begins "' . mb_strimwidth(implode(' / ', $shown), 0, 100, '...', 'UTF-8') . '"'];
					}
				}

				if(count($words) >= $longest) {
					return [];
				}
			}

			return [];
		}

			// numbered-chapter
			// -----------------------------------------------

			/*
				The words are audit_number_padding.php's, which plans the fix.
				List titles aren't read: EarthFluent pads 14,903 of them on
				purpose, "Part 00009", so that they sort.
			*/

		public function numberedChapter($args) {
			$ordinal = '/\b(?:chapter|section|part|volume|book|letter|article|number|appendix|memoir|study|subsection)\s+0[0-9]+(?![\pL\pN]|,[0-9])/iu';

			if(preg_match($ordinal, $this->storedText(['text'=>$args['entry']['Title']]), $match)) {
				return ['the title has "' . $match[0] . '"'];
			}

			return [];
		}

			// curly-quotes and empty-list-title
			// -----------------------------------------------

		public function curlyQuotes($args) {
			if(!preg_match_all('/[‘’‚‛“”„‟]/u', $this->storedText(['text'=>$args['entry']['ListTitle']]), $matches)) {
				return [];
			}

			return ['the list title has ' . implode(' ', array_unique($matches[0]))];
		}

		public function emptyListTitle($args) {
			return $this->storedText(['text'=>$args['entry']['ListTitle']]) === '' ? ['no list title'] : [];
		}

			// code-length
			// -----------------------------------------------

			// The site's first entry has the domain for its code, on every site; that is how it is found.
		public function codeLength($args) {
			$code = (string)$args['entry']['Code'];

			if(trim($code) === '') {
				return ['no code'];
			}

			if(strcasecmp($code, $args['domain']) === 0) {
				return [];
			}

			$reasons = [];
			$length = mb_strlen($code, 'UTF-8');

			if($length > $args['maximum']) {
				$reasons[] = $length . ' characters, over ' . $args['maximum'];
			}

			if(preg_match_all('/[^a-z0-9-]/u', $code, $matches)) {
				$reasons[] = 'holds ' . implode(' ', array_map(fn($character) => $character === ' ' ? 'a space' : $character, array_unique($matches[0])));
			}

			if(str_starts_with($code, '-')) {
				$reasons[] = 'starts with a hyphen';
			}

			if(str_ends_with($code, '-')) {
				$reasons[] = 'ends with a hyphen';
			}

			if(str_contains(trim($code, '-'), '--')) {
				$reasons[] = 'a doubled hyphen';
			}

			return $reasons;
		}

			// author-in-title
			// -----------------------------------------------

			/*
				Each author's own title in full, or the part of the list title
				before its comma: "Kropotkin" of "Kropotkin, Peter".  The part
				alone must match its capitals, so "read" isn't Herbert Read.
			*/

		public function authorInTitle($args) {
			$title = $this->storedText(['text'=>$args['entry']['Title']]);
			$reasons = [];

			foreach($args['authors'] as $author) {
				$name = $this->storedText(['text'=>$author['Title']]);
				$filed = $this->storedText(['text'=>$author['ListTitle']]);
				$part = str_contains($filed, ',') ? trim(explode(',', $filed)[0]) : '';

				if($name !== '' && preg_match('/(?<![\pL\pN])' . preg_quote($name, '/') . '(?![\pL\pN])/iu', $title)) {
					$reasons[] = 'names its author: ' . $name;
				} else if(preg_match('/\pL{2}/u', $part) && preg_match('/(?<![\pL\pN])' . preg_quote($part, '/') . '(?![\pL\pN])/u', $title)) {
					$reasons[] = 'names its author by "' . $part . '": ' . $name;
				}
			}

			return array_values(array_unique($reasons));
		}

			// lost-letters
			// -----------------------------------------------

			/*
				Letters an old character set conversion couldn't hold.  Some became
				"?", and some took everything after them: "Le?n", and "Ricardo
				Flores Mag".
			*/

		public function lostLetters($args) {
			$entry = $args['entry'];
			$reasons = [];

			foreach(['Title'=>'title', 'Subtitle'=>'subtitle', 'ListTitle'=>'list title'] as $field=>$name) {
				$text = $this->storedText(['text'=>$entry[$field]]);

				if($found = $this->lettersReplaced(['text'=>$text, 'code'=>$entry['Code']])) {
					$reasons[] = 'a character lost in the ' . $name . ': "' . $found . '"';
				}
			}

			foreach(['Title'=>['ListTitle', 'list title'], 'ListTitle'=>['Title', 'title']] as $field=>$other) {
				$whole = $this->cutShort([
					'text'=>$entry[$field],
					'other'=>$entry[$other[0]],
					'other_name'=>$other[1],
					'entry'=>$entry,
				]);

				if($whole) {
					$reasons[] = 'the ' . ($field === 'Title' ? 'title' : 'list title') . ' is cut short: ' . $whole;
				}
			}

			return $reasons;
		}

			/*
				The word with the lost letter, or ''.  A real question's "?" stands
				after a word and before a space or the end, so a "?" anywhere else
				is a letter.  After a word it is one only when the code says so:
				"Jos?" against "jose".  An "s" is a plural too often to count.
			*/

		public function lettersReplaced($args) {
			$text = $args['text'];

			if(preg_match('/\S*\x{FFFD}\S*/u', $text, $match)) {
				return $match[0];
			}

			foreach(explode(' ', $text) as $word) {
					// An address keeps its query: page.php?id=3
				if(preg_match('~://|[\pL\pN]\.[a-z]{2,5}(?:/\S*)?\?|\?\w+=~iu', $word)) {
					continue;
				}

					// "Who?What" is a space left out, not a letter.
				if(preg_match('/\pL\?\pL|\pN\?\pN/u', preg_replace('/(?<=\p{Ll})\?(?=\p{Lu}\p{Ll})/u', '? ', $word))) {
					return $word;
				}

				if(preg_match('/(?:^|[(\[{"“‘\'\/|\-–—])\?(?:\pL|-\pL)/u', $word)) {
					return $word;
				}
			}

				// A whole word of them: "SB19 | Pablo | ??? MV", but not "Quoi ???" or "(???)".
			if(preg_match('/(?:^|[|:;,\-–—\/]\s)(\?{2,})(?=\s+\pL)|\s(\?{5,})/u', $text, $match)) {
				return end($match);
			}

			$code_words = explode('-', strtolower((string)$args['code']));
			$titled = $this->codeWords(['text'=>$text]);

			foreach(explode(' ', $text) as $shown) {
				$words = $this->codeWords(['text'=>$shown]);
				$word = end($words);

				if($word === FALSE || !preg_match('/^[^?]*[a-z][^?]*\?$/', $word) || in_array(rtrim($word, '?'), $code_words, TRUE)) {
					continue;
				}

				foreach($code_words as $code_word) {
					if(preg_match('/^' . $this->codeWordPattern(['word'=>$word]) . '$/', $code_word)
						&& $code_word !== rtrim($word, '?') . 's'
						&& !$this->startsAnyWord(['start'=>$code_word, 'words'=>$titled])) {
						return $shown;
					}
				}
			}

			return '';
		}

			/*
				What the text is a stump of, or ''.  Three things can say so: the
				other title goes on where this one stops, with a letter such as was
				lost; the code goes on; or a bracket never closes.
			*/

		public function cutShort($args) {
			$text = $this->storedText(['text'=>$args['text']]);

			if(!preg_match('/(?:^|[^\pL\pN?])([\pL\pN?]*\pL)$/u', $text, $match)) {
				return '';
			}

			$last = $match[1];
			$other = $this->storedText(['text'=>$args['other']]);

			if(!preg_match('/(?<![\pL\pN?])' . preg_quote($last, '/') . '(?![\pL\pN?])/u', $other)
				&& preg_match('/(?<![\pL\pN?])' . preg_quote($last, '/') . '(?:(?![\x00-\x7F])\pL|\?\pL)[\pL\pN?]*/u', $other, $match)) {
				return 'the ' . $args['other_name'] . ' has "' . $match[0] . '"';
			}

			$words = $this->codeWords(['text'=>$text]);
			$stump = end($words);
			$before = prev($words);
			$code = strtolower((string)$args['entry']['Code']);

			if($stump !== FALSE && $before !== FALSE && !in_array($stump, explode('-', $code), TRUE)) {
				$pattern = '/(?:^|-)' . $this->codeWordPattern(['word'=>$before]) . '-(' . $this->codeWordPattern(['word'=>$stump]) . '([a-z]{1,3}))(?=-|$)/';
				$titled = $this->codeWords(['text'=>$this->storedText(['text'=>$args['entry']['Title'] . ' ' . $args['entry']['Subtitle'] . ' ' . $args['entry']['ListTitle']])]);

					// "rojavaem" is "Rojava</em>", from codes made before tags were stripped.
				if(preg_match($pattern, $code, $match) && $match[2] !== 'em' && !$this->startsAnyWord(['start'=>$match[1], 'words'=>$titled])) {
					return 'the code has "' . $match[1] . '"';
				}
			}

				// A list title moves its article to the end, bracket or not, so only a title is judged by this.
			if($args['other_name'] === 'list title' && preg_match('/\([^()]*$/u', $text, $match)) {
				return 'its bracket never closes: "' . $match[0] . '"';
			}

			return '';
		}
	}

?>
