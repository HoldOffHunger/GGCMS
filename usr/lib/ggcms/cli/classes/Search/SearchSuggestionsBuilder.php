<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		build_search_suggestions.php (J-267): each site's popular searches,
		filtered, as one static file the search boxes fetch.

			build_search_suggestions.php --host=revoltlib.com
			build_search_suggestions.php --all
			build_search_suggestions.php --host=revoltlib.com --dry-run

		Takes the top Search_SuggestionCount() terms by how often they were
		searched, of those that found something last time and were searched
		at least three times. Drops bad words, addresses, emails and numbers.
		Writes them to <page cache root>/<site>/search-suggestions.json,
		which nginx and Apache serve as a plain file at
		/_cache/<site>/search-suggestions.json. Also writes which languages
		the site's texts are in, so the search page knows whether to offer
		"Only texts in ..." without counting them on every search.

		--all runs each site in its own process, as the page-cache warmer
		does, because a Handler is booted for one host. Read-only on the
		database. A site with search switched off is skipped.

		From a checkout, as warm_page_cache.php: GGCMS_CONFIG_REPO,
		GGCMS_WORK_DIR, and GGCMS_PAGE_CACHE_ROOT for where to write.
	*/

	class SearchSuggestionsBuilder {
		public $argv;
		public $options;

		public function __construct($args) {
			$this->argv = $args['argv'];
		}

		public function ParseOptions() {
			$options = ['host'=>'', 'all'=>FALSE, 'dry_run'=>FALSE, 'help'=>FALSE];

			foreach(array_slice($this->argv, 1) as $argument) {
				if($argument === '--all') {
					$options['all'] = TRUE;
				} elseif($argument === '--dry-run') {
					$options['dry_run'] = TRUE;
				} elseif($argument === '--help' || $argument === '-h') {
					$options['help'] = TRUE;
				} elseif(substr($argument, 0, 7) === '--host=') {
					$options['host'] = strtolower(substr($argument, 7));
				} else {
					$options['error'] = 'Unknown option: ' . $argument;
				}
			}

			return $this->options = $options;
		}

		public function Usage() {
			return 'Usage: build_search_suggestions.php --host=<site> | --all [--dry-run]' . PHP_EOL;
		}

			// Sites()
			/*
				Every site with a config file: com.revoltlib.php is
				revoltlib.com.
			*/

		public function Sites() {
			$sites = [];

			foreach(glob(GGCMS_CONFIG_DIR . '*.*.php') as $file) {
				if(preg_match('/^([a-z]+)\.([a-z0-9_-]+)\.php$/D', basename($file), $match)) {
					$sites[] = $match[2] . '.' . $match[1];
				}
			}

			sort($sites);

			return $sites;
		}

		public function Run() {
			$options = $this->ParseOptions();

			if($options['help'] || isset($options['error']) || ($options['host'] === '' && !$options['all'])) {
				print((isset($options['error']) ? $options['error'] . PHP_EOL : '') . $this->Usage());

				return $options['help'] ? 0 : 2;
			}

			if($options['all']) {
				return $this->RunAll();
			}

			if(!in_array($options['host'], $this->Sites(), TRUE)) {
				print($options['host'] . ': no such site configured.' . PHP_EOL);

				return 2;
			}

			return $this->BuildOne(['host'=>$options['host']]);
		}

		public function RunAll() {
			$failed = 0;

			foreach($this->Sites() as $host) {
				$command = [PHP_BINARY, $this->argv[0], '--host=' . $host];

				if($this->options['dry_run']) {
					$command[] = '--dry-run';
				}

				$process = proc_open($command, [1=>['pipe', 'w'], 2=>['pipe', 'w']], $pipes);

				if(!is_resource($process)) {
					print($host . ': could not start.' . PHP_EOL);
					$failed++;
					continue;
				}

				$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
				fclose($pipes[1]);
				fclose($pipes[2]);

				if(proc_close($process) !== 0) {
					$failed++;
				}

				print(rtrim($output) . PHP_EOL);
			}

			return $failed ? 1 : 0;
		}

		public function BootHandler($host) {
			$_SERVER['HTTPS'] = 'on';
			$_SERVER['HTTP_HOST'] = $host;
			$_SERVER['SERVER_NAME'] = $host;
			$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$_SERVER['REQUEST_URI'] = '/';
			$_SERVER['SCRIPT_URL'] = '/';
			$_SERVER['REDIRECT_URL'] = '/';
			$_SERVER['QUERY_STRING'] = '';
			$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
			$_SERVER['REQUEST_TIME_FLOAT'] = microtime(TRUE);
			$_GET = [];
			$_POST = [];
			$_COOKIE = [];

			require_once(GGCMS_DIR . 'classes/StandardLibraries.php');

			return new Handler();
		}

		public function BuildOne($args) {
			$host = $args['host'];
			$handler = $this->BootHandler($host);
			$globals = $handler->globals;

			if(!is_object($globals) || empty($globals->mainmenu['search']['enabled'])) {
				print($host . ': search is off; skipped.' . PHP_EOL);

				return 0;
			}

			if(empty($handler->db_access) || empty($handler->db_access->db_link)) {
				print($host . ': no database connection.' . PHP_EOL);

				return 1;
			}

			ggreq('classes/Database/SearchTerms.php');
			ggreq('classes/Language/Words/BadWords_en.php');
			ggreq('classes/Cache/PageCache.php');

			$terms = new SearchTerms(['dbaccessobject'=>$handler->db_access]);
			$count = method_exists($globals, 'Search_SuggestionCount') ? (int)$globals->Search_SuggestionCount() : 500;
			$defaults = method_exists($globals, 'Search_DefaultTerms') ? $globals->Search_DefaultTerms() : [];
			$bad_words = (new BadWords_en())->Words();

			if(!$this->HasTable(['handler'=>$handler, 'table'=>'SearchTerm'])) {
				print($host . ': no SearchTerm table yet (clonefrom_push.php); writing the languages only.' . PHP_EOL);
				$rows = [];
			} else {
				$rows = $terms->TopRows(['count'=>$count]);
			}

			$data = [
				'built'=>gmdate('Y-m-d'),
				'terms'=>$terms->Suggestions(['rows'=>$rows, 'count'=>$count, 'badwords'=>$bad_words]),
				'defaults'=>is_array($defaults) ? array_values(array_map('strval', $defaults)) : [],
				'languages'=>$terms->Languages(['counts'=>$terms->LanguageCounts()]),
			];

			$root = (new PageCache(['handler'=>$handler]))->CacheRootLocation();
			$file = $terms->FileLocation(['root'=>$root, 'host'=>$host]);
			$summary = $host . ': ' . count($data['terms']) . ' terms from ' . count($rows) . ' rows; languages: ' . ($data['languages'] ? implode(', ', $data['languages']) : 'one');

			if($this->options['dry_run']) {
				print($summary . '; not written (dry run).' . PHP_EOL);

				foreach(array_slice($data['terms'], 0, 20) as $term) {
					print('  ' . $term . PHP_EOL);
				}

				return 0;
			}

			if(!$terms->WriteFile(['root'=>$root, 'host'=>$host, 'data'=>$data])) {
				print($host . ': could not write ' . $file . PHP_EOL);

				return 1;
			}

			print($summary . ' -> ' . $file . PHP_EOL);

			return 0;
		}

		public function HasTable($args) {
			$rows = $args['handler']->db_access->FillArraysFromDB([
				'query'=>'SELECT COUNT(*) AS count FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?;',
				'sqlbindstring'=>'s',
				'recordvalues'=>[$args['table']],
				'record_type'=>'',
			]);

			return is_array($rows) && !empty($rows[0]['count']);
		}
	}

?>
