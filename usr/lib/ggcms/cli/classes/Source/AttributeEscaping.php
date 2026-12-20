<?php

	/*
		Names every HTML attribute built by concatenation whose value is not
		escaped. ggattr() and ggurl() are the escape. A short allow-list covers
		engine-built URLs and closures that already return ggattr().
	*/

	class AttributeEscaping {
		public function findings($args) {
			$findings = [];
			foreach($args['roots'] as $root) {
				if(!is_dir($root)) {
					continue;
				}
				$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
				foreach($iterator as $file) {
					if(!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
						continue;
					}
					$path = str_replace('\\', '/', $file->getPathname());
					if(str_contains($path, '/dep/')) {
						continue;
					}
					$lines = file($path);
					$findings = array_merge($findings, $this->splitFindings(['path'=>$path, 'lines'=>$lines]));
					$findings = array_merge($findings, $this->doubleEscapeFindings(['path'=>$path, 'lines'=>$lines]));
					foreach($lines as $number => $line) {
						if($this->isComment(['line'=>$line]) || !preg_match_all('/([A-Za-z_:][\w:.-]*)\s*=\s*(["\'])([\'"])\s*\.\s*/', $line, $matches, PREG_OFFSET_CAPTURE)) {
							continue;
						}
						foreach($matches[0] as $index => $whole) {
							$parsed = $this->takeExpression(['line'=>$line, 'start'=>$whole[1] + strlen($whole[0])]);
							foreach($this->splitPieces(['expr'=>$parsed]) as $piece) {
								if(!$this->isAcceptable(['piece'=>$piece])) {
									$findings[] = $path . ':' . ($number + 1) . ' ' . $matches[1][$index][0] . ' ' . trim($piece);
								}
							}
						}
					}
				}
			}
			return $findings;
		}

			/*
				An attribute opened by one statement and filled by the next:

					$html .= 'title="';
					$html .= $image['Title'];
					$html .= '" ';

				The one-line scan above never saw these, and the J-333 canary
				found image captions going raw into title and alt this way in
				view.php.  Every appended value up to the statement that
				closes the quote is checked like any other piece.
			*/

		public function splitFindings($args) {
			$findings = [];
			$lines = $args['lines'];
			$count = count($lines);
			foreach($lines as $number => $line) {
				if($this->isComment(['line'=>$line]) || !preg_match('/\.=\s*\'[^\']*?([A-Za-z_:][\w:.-]*)\s*=\s*"\s*\'\s*;\s*$/', $line, $open)) {
					continue;
				}
				for($next = $number + 1; $next < $count && $next <= $number + 12; $next++) {
					if(!preg_match('/^\s*\$\w+\s*\.=\s*(.+);\s*$/', $lines[$next], $append)) {
						break;
					}
					$expr = trim($append[1]);
					if(preg_match('/^\'([^\']*)\'$/', $expr, $literal)) {
						if(str_contains($literal[1], '"')) {
							break;
						}
						continue;
					}
					foreach($this->splitPieces(['expr'=>$expr]) as $piece) {
						if(!$this->isAcceptable(['piece'=>$piece])) {
							$findings[] = $args['path'] . ':' . ($next + 1) . ' ' . $open[1] . ' ' . trim($piece);
						}
					}
				}
			}
			return $findings;
		}

			/*
				A value escaped by hand and then again by ggurl() or ggattr():

					$url .= '/view.php?headless=1&amp;action=browse';
					print('<iframe src="' . ggurl($url) . '">');

				The page gets &amp;amp;, and the server reads the parameter
				as "amp;action".  J-333 made those two the one escaper, and
				from 4 to 17 December two iframe URLs went out like this:
				every long book on RevoltLib lost its chapter list (J-626).
				A string literal holding an entity is flagged when it sits
				inside one of the calls, or is put into a variable that the
				same function later passes to one.  Same function, same
				variable: no data flow beyond that.
			*/

		public function doubleEscapeFindings($args) {
			$findings = [];
			$entity = '/&(?:amp|quot|lt|gt|#0?39);/';
			$literal = '/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"/';
			$calls = '/\b(ggurl|ggattr)\s*\(/';
			$segments = [];
			$current = [];
			foreach($args['lines'] as $number => $line) {
				if(preg_match('/\bfunction\b[^(]*\(/', $line) && !$this->isComment(['line'=>$line])) {
					$segments[] = $current;
					$current = [];
				}
				$current[$number] = $line;
			}
			$segments[] = $current;

			foreach($segments as $segment) {
				$escaped = [];
				$passed = [];
				foreach($segment as $number => $line) {
					if($this->isComment(['line'=>$line])) {
						continue;
					}
					if(preg_match_all($calls, $line, $found, PREG_OFFSET_CAPTURE)) {
						foreach($found[0] as $index => $call) {
							$inside = $this->callArgument(['line'=>$line, 'start'=>$call[1] + strlen($call[0])]);
							$name = $found[1][$index][0];
							if(preg_match_all($literal, $inside, $strings)) {
								foreach($strings[0] as $string) {
									if(preg_match($entity, $string)) {
										$findings[$number] = $args['path'] . ':' . ($number + 1) . ': escaped by hand, then by ' . $name . '()';
									}
								}
							}
							if(preg_match('/^\s*\$(\w+)\s*$/', $inside, $variable)) {
								$passed[$variable[1]] = $name;
							}
						}
					}
					if(preg_match('/^\s*\$(\w+)\s*\.?=(.*)$/', $line, $assign) && preg_match_all($literal, $assign[2], $strings)) {
						foreach($strings[0] as $string) {
							if(preg_match($entity, $string)) {
								$escaped[$assign[1]][] = $number;
							}
						}
					}
				}
				foreach($escaped as $variable => $numbers) {
					if(isset($passed[$variable])) {
						foreach($numbers as $number) {
							$findings[$number] = $args['path'] . ':' . ($number + 1) . ': escaped by hand, then by ' . $passed[$variable] . '()';
						}
					}
				}
			}
			ksort($findings);
			return array_values($findings);
		}

			// The text between a call's opening parenthesis and its matching
			// close, on the one line; quotes are skipped over.

		public function callArgument($args) {
			$line = $args['line'];
			$depth = 1;
			$quote = '';
			$text = '';
			for($i = $args['start'], $length = strlen($line); $i < $length; $i++) {
				$char = $line[$i];
				if($quote !== '') {
					$text .= $char;
					if($char === '\\' && $i + 1 < $length) {
						$text .= $line[++$i];
					} else if($char === $quote) {
						$quote = '';
					}
					continue;
				}
				if($char === '"' || $char === "'") {
					$quote = $char;
				} else if($char === '(') {
					$depth++;
				} else if($char === ')' && --$depth === 0) {
					break;
				}
				$text .= $char;
			}
			return $text;
		}

		public function isComment($args) {
			$trim = ltrim($args['line']);
			return str_starts_with($trim, '//') || str_starts_with($trim, '#') || str_starts_with($trim, '*') || str_starts_with($trim, '/*');
		}

		public function isAcceptable($args) {
			$piece = trim($args['piece']);
			if($piece === '' || preg_match('/^[\'"]/', $piece) || preg_match('/^[0-9]+$/', $piece)) {
				return TRUE;
			}
			if(preg_match('/^(ggattr|ggurl|htmlspecialchars|htmlentities|urlencode|rawurlencode|json_encode|intval|floatval|ceil|floor)\s*\(/', $piece)) {
				return TRUE;
			}
			if(preg_match('/^\(\s*(int|integer|float)\s*\)/', $piece)) {
				return TRUE;
			}
			if(preg_match('/->(XMLEscape|XMLText|Attribute|GetPrimaryDomain|ChildURL|ParentURL|EntrySiblingURL|EntryAssociationURL|ImageURL|IconURL|PermalinkURL|VisitURL|Host)\s*\(/', $piece)) {
				return TRUE;
			}
			if(preg_match('/^\$(attribute|escape|h|image_url)\s*\(/', $piece)) {
				return TRUE;
			}
			if(preg_match('/\b(line_separator|section_separator|HouseAdsReaderAttributes)\b/', $piece)) {
				return TRUE;
			}
			if(preg_match('/^implode\s*\(/', $piece)) {
				return TRUE;
			}
			foreach($this->allowList() as $entry) {
				if(preg_match($entry['pattern'], $piece)) {
					return TRUE;
				}
			}
			return FALSE;
		}

			// allowList()
			// Tests: AttributeEscapingTest::testAllowListStaysShort()
			// Test file: tests/cli/classes/Source/AttributeEscapingTest.php
		public function allowList() {
			return [
				['pattern'=>'/^\$i$/', 'reason'=>'A loop counter.'],
				['pattern'=>'/^\$level$/', 'reason'=>'A list depth, a number.'],
				['pattern'=>'/^\$side$/', 'reason'=>'A layout side, a fixed token.'],
				['pattern'=>'/checked/', 'reason'=>'A whole checked attribute, not a value.'],
				['pattern'=>'/\(\$this->root_links \? \'\/\' : \'\'\)/', 'reason'=>'A slash or nothing. root_links is a layout flag, and the tag after it is passed through urlencode().'],
			];
		}

		public function sourceRoots() {
			$engine = rtrim(str_replace('\\', '/', GGCMS_DIR), '/');
			$roots = [$engine];
			$private = str_replace('\\', '/', dirname(rtrim(GGCMS_CONFIG_DIR, '/\\'), 2));

			foreach(['/usr/lib/ggcms/src/templates', '/usr/lib/ggcms/src/modules/private'] as $suffix) {
				$root = $private . $suffix;
				if(is_dir($root) && !str_starts_with($root . '/', $engine . '/')) {
					$roots[] = $root;
				}
			}

			return $roots;
		}

		public function takeExpression($args) {
			$line = $args['line'];
			$start = $args['start'];
			$length = strlen($line);
			$depth = 0;
			$quote = '';
			$expr = '';
			for($i = $start; $i < $length; $i++) {
				$char = $line[$i];
				if($quote !== '') {
					if($depth === 0 && $char === $quote) {
						$next = $line[$i + 1] ?? '';
						if($next === '>' || $next === ' ' || $next === '/' || $next === "\n" || $next === "\r" || $next === $quote) {
							break;
						}
					}
					$expr .= $char;
					if($char === '\\') {
						$i++;
						if($i < $length) {
							$expr .= $line[$i];
						}
						continue;
					}
					if($char === $quote) {
						$quote = '';
					}
					continue;
				}
				if($char === '"' || $char === "'") {
					$quote = $char;
					$expr .= $char;
					continue;
				}
				if($char === '(' || $char === '[') {
					$depth++;
				} else if(($char === ')' || $char === ']') && $depth > 0) {
					$depth--;
				}
				$expr .= $char;
			}
			return $expr;
		}

		public function splitPieces($args) {
			$expr = $args['expr'];
			$parts = [];
			$buf = '';
			$depth = 0;
			$quote = '';
			$length = strlen($expr);
			for($i = 0; $i < $length; $i++) {
				$char = $expr[$i];
				if($quote !== '') {
					$buf .= $char;
					if($char === '\\' && $i + 1 < $length) {
						$buf .= $expr[++$i];
						continue;
					}
					if($char === $quote) {
						$quote = '';
					}
					continue;
				}
				if($char === '"' || $char === "'") {
					$quote = $char;
					$buf .= $char;
					continue;
				}
				if($char === '(' || $char === '[') {
					$depth++;
				} else if(($char === ')' || $char === ']') && $depth > 0) {
					$depth--;
				}
				if($char === '.' && $depth === 0) {
					if(trim($buf) !== '') {
						$parts[] = trim($buf);
					}
					$buf = '';
					continue;
				}
				$buf .= $char;
			}
			if(trim($buf) !== '') {
				$parts[] = trim($buf);
			}
			return $parts;
		}
	}

?>
