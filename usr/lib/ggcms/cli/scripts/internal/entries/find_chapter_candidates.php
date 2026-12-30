#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class ChapterCandidateFinder {
		public function inspectText($args) {
			// Retain block boundaries even when the source has no newlines.
			$text = preg_replace('~<h[1-4]\b[^>]*>~i', "\n\x1e", $args['text']);
			$text = preg_replace('~<(?:br|/?(?:p|div|li|h[1-6]))\b[^>]*>~i', "\n", $text);
			$text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
			$length = mb_strlen(preg_replace('/\s+/u', ' ', $text), 'UTF-8');
			if($length < 40000) {
				return NULL;
			}

			$headings = [];
			$markers = 0;
			$offset = 0;
			$contents = FALSE;
			$pages = [];
			foreach(explode("\n", str_replace("\r", "\n", $text)) as $line) {
				$offset += strlen($line) + 1;
				if(strlen($line) > 640) {
					continue;
				}
				$marked = str_starts_with($line, "\x1e");
				$title = trim(preg_replace('/\s+/u', ' ', str_replace("\x1e", '', $line)));
				if($title === '' || mb_strlen($title, 'UTF-8') > 120) {
					continue;
				}
				if($offset <= 8000) {
					if(preg_match('/^(?:table of )?contents[:.]?$/i', $title)) {
						$contents = TRUE;
						continue;
					}
					if(preg_match('/^(.{3,80})\s+(?:\d{1,4}|[IVX]+)$/u', $title, $page)) {
						$pages[] = $page[1];
					}
				}
				$numbered = preg_match('/^(?:(?:chapter|part|book)\s+(?:[0-9]+|[ivxlcdm]+|one|two|three|four|five|six|seven|eight|nine|ten)\b|(?-i:[IVXLCDM]+)[.:]?\z)/i', $title);
				if(!$marked && !$numbered) {
					continue;
				}
				$key = mb_strtolower($title, 'UTF-8');
				if(!isset($headings[$key])) {
					$headings[$key] = $title;
					$markers += (int) $numbered;
				}
			}
			$contents = $contents || count($pages) >= 5;
			$score = min(60, intdiv($length, 10000)) + min(20, count($headings) * 2)
				+ min(15, $markers * 3) + ($contents ? 5 : 0);
			return ['score'=>$score, 'characters'=>$length, 'contents'=>$contents, 'outline'=>count($pages) >= 5 ? $pages : [], 'headings'=>array_values($headings)];
		}

		public function scanSite($args) {
			$db = ggcms_mysqli($args['database']);
			$db->set_charset('utf8mb4');
			// Any assigned child excludes the parent, including chapters with custom titles.
			$rows = $db->query('SELECT e.id, e.Title, t.id AS BodyID, t.Text
				FROM TextBody t JOIN Entry e ON e.id = t.Entryid
				WHERE OCTET_LENGTH(t.Text) >= 40000
				AND NOT EXISTS (SELECT 1 FROM Assignment a WHERE a.Parentid = e.id)', MYSQLI_USE_RESULT);
			$results = [];
			while($row = $rows->fetch_assoc()) {
				$analysis = $this->inspectText(['text'=>$row['Text']]);
				if($analysis) {
					$results[] = ['entry'=>(int) $row['id'], 'body'=>(int) $row['BodyID'],
						'title'=>$row['Title']] + $analysis;
				}
			}
			$db->close();
			usort($results, function($a, $b) {
				return $b['score'] <=> $a['score'] ?: $b['characters'] <=> $a['characters'] ?: $a['body'] <=> $b['body'];
			});
			return $results;
		}

		public function run($args) {
			$argv = $args['argv'];
			$domain = $argv[1] ?? '';
			if(!$domain || $domain === '--help') {
				print("Usage: find_chapter_candidates.php DOMAIN|--all [--limit=N] [--json]\n");
				return $domain === '--help';
			}
			$limit = 10;
			$json = FALSE;
			foreach(array_slice($argv, 2) as $option) {
				if($option === '--json') {
					$json = TRUE;
				} elseif(preg_match('/^--limit=([1-9][0-9]{0,4})$/D', $option, $match)) {
					$limit = (int) $match[1];
				} else {
					throw new InvalidArgumentException('Unknown option. See --help.');
				}
			}
			$sites = [];
			foreach(glob(GGCMS_CONFIG_DIR . '*.*.php') as $file) {
				if(preg_match('/^([a-z]+)\.([a-z0-9_-]+)\.php$/D', basename($file), $match)) {
					$sites[$match[2] . '.' . $match[1]] = $match[2];
				}
			}
			if($domain !== '--all') {
				if(!isset($sites[$domain])) {
					throw new InvalidArgumentException('Supply a configured domain or --all.');
				}
				$sites = [$domain=>$sites[$domain]];
			}
			$ok = count($sites) > 0;
			foreach($sites as $name=>$database) {
				try {
					$results = $this->scanSite(['database'=>$database]);
					$top = array_slice($results, 0, $limit);
					if($json) {
						print(json_encode(['site'=>$name, 'count'=>count($results), 'results'=>$top], JSON_THROW_ON_ERROR) . PHP_EOL);
						continue;
					}
					print($name . ': ' . count($results) . ' candidates' . PHP_EOL);
					foreach($top as $row) {
						printf("%d  #%d  %s (%d chars, %d headings%s)  %s\n", $row['score'], $row['entry'],
							$row['title'], $row['characters'], count($row['headings']), $row['contents'] ? ', contents' : '',
							implode(' | ', array_slice($row['headings'], 0, 4)) . ($row['outline'] ? '  Contents: ' . implode(' | ', array_slice($row['outline'], 0, 3)) : ''));
					}
				} catch(Throwable $error) {
					fwrite(STDERR, $name . ': ' . $error->getMessage() . PHP_EOL);
					$ok = FALSE;
				}
			}
			return $ok;
		}
	}

	if(realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
		if(getenv('GGCMS_CONFIG_REPO')) {
			require(__DIR__ . '/../../../system/RepoDirectories.php');
		} else {
			require('/var/www/ggcms_cli_directories.php');
			require('/var/www/ggcms_install_directories.php');
		}
		require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
		require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
		try {
			$finder = new ChapterCandidateFinder();
			exit($finder->run(['argv'=>$argv]) ? 0 : 1);
		} catch(InvalidArgumentException $error) {
			fwrite(STDERR, $error->getMessage() . PHP_EOL);
			exit(1);
		}
	}
