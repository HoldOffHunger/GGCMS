<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The commonest 404s that real people hit, from nginx's access logs
		(J-249).  A raw "top 404s" is nearly all vulnerability scanners,
		even ones with a browser's user agent (25 Nov 2026: 76,000 page-like
		404s a week, almost none of them people), so the filter is the
		point of this class.  A 404 is dropped when:

		  - it isn't a GET or HEAD;
		  - its path matches a probe pattern (probePatterns(): .env, .git,
		    wp-login, phpinfo.php, cgi-bin and the like);
		  - its user agent is a bot or a script (botPattern());
		  - the same path 404ed on SCANNED_SITES or more of our sites in the
		    period: a scanner walking site to site.  A real old link points at
		    one site;
		  - its referrer is faked: no scheme ("www.google.com"), an IP
		    address for a host, or a Google search for "testing", all three
		    seen only on scanners in December 2026's logs;
		  - its visitor (address and user agent together) asked for
		    SCANNER_PATHS or more different missing addresses that day;
		  - it's a static file (an image, a sound, a stylesheet) and the
		    referrer isn't one of our own pages.  Those are hotlinks and
		    prefetches; a missing file our own page asks for is kept.

		There's no "did it load our stylesheet" test for a real browser:
		Cloudflare serves stylesheets, scripts and fonts from its own cache,
		so nginx sees about one asset load per twenty page loads (19 Dec
		2026), and the test dropped nearly every real visitor.

		What's left is sorted by where the reader came from:

		  own       the referrer is one of our sites: a broken link on our
		            own page, to be fixed (J-306), not papered over
		  inbound   the referrer is someone else's site: an old link out
		            there, which suggestions are for
		  none      no referrer: typed, bookmarked, or from an app

		Each address is listed with its hits, its distinct visitors and its
		top referrers.  Visitors are counted by a hash and never printed: no
		address leaves this class.
	*/

	class CommonNotFound {
		public const SCANNED_SITES = 3;
		public const SCANNER_PATHS = 15;
		public const GROUPS = ['own', 'inbound', 'none'];
		public const STATIC_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp', 'tif', 'tiff', 'ogg', 'mp3', 'wav', 'm4a', 'mp4', 'webm', 'css', 'js', 'map', 'woff', 'woff2', 'ttf', 'eot', 'otf'];

		public const LINE = '/^(\S+) - \S+ \[([^\]]+)\] "(\S+) (\S+)[^"]*" (\d{3}) \S+ "([^"]*)" "([^"]*)" host=(\S+)/';

		public function probePatterns() {
			return [
				'#/\.(env|git|svn|hg|htaccess|htpasswd|aws|ssh|DS_Store|vscode|idea|config)(/|$|\.)#i',
				'#(^|/)(wp-(login|admin|content|includes|config|json)|xmlrpc\.php|wordpress|wp)(/|$|\.)#i',
				'#(^|/)(phpmyadmin|pma|myadmin|mysql|adminer|cgi-bin|vendor/phpunit|boaform|HNAP1|actuator|solr|owa|autodiscover|ecp|remote|telescope|_ignition)(/|$)#i',
				'#(^|/)\.well-known/(?!acme-challenge/)#i',
				'#sitemap[^/]*\.xml$#i',		# our sitemaps are sitemap.php; these are guesses
				'#(^|/)(php)?info\.php$|(^|/)(db|shell|config|admin|setup|install|upload|cmd|eval|alfa|wso|xleet|x|1|test|backup|sftp-config|web\.config|server-status)\.(php|json|bak|sql|zip|tar|gz|rar|asp|aspx|jsp)$#i',
				'#\.(asp|aspx|jsp|cgi|pl|sh|bak|old|sql|sqlite|zip|tar|gz|rar|7z|log|ini|yml|yaml|env)$#i',
				'#(^|/)(etc/passwd|proc/self|\.\./)#i',
			];
		}

		public function botPattern() {
			return '/bot\b|bot\/|crawl|spider|slurp|scrapy|curl|wget|python|go-http|httpclient|java\/|libwww|okhttp|axios|node-fetch|headless|lightpanda|zgrab|masscan|nmap|nuclei|sqlmap|nikto|semrush|ahrefs|mj12|dotbot|petal|bytespider|gptbot|claudebot|ccbot|facebookexternalhit|preview|monitor|uptime|feedfetcher|^-$|^$/i';
		}

			// Entry Point
			// -----------------------------------------------

		public function report($args) {
			$sites = $args['sites'] ?? NULL;		# NULL: every site
			$since = $args['since'] ?? 0;
			$hits = [];
			$ourSites = array_fill_keys($args['our_sites'], TRUE);
			$early = ['total'=>0, 'method'=>0, 'probe'=>0, 'bot'=>0, 'fake referrer'=>0];

				// The cheap drops happen while reading, so a week of a busy host's
				// 404s isn't all held in memory at once: on 25 Nov 2026 that was
				// 153,019 rows, and production has 1 GB
			foreach($args['files'] as $file) {
				foreach($this->lines(['file'=>$file]) as $line) {
					$hit = $this->parse(['line'=>$line]);
					if($hit === NULL || $hit['time'] < $since || !isset($ourSites[$hit['site']])) {
						continue;
					}
					$early['total']++;
					$reason = $this->cheapDropReason(['hit'=>$hit]);
					if($reason !== '') {
						$early[$reason]++;
						continue;
					}
					unset($hit['time'], $hit['method'], $hit['agent']);
					$hits[] = $hit;
				}
			}

			$report = $this->summarise(['hits'=>$hits, 'sites'=>$sites, 'our_sites'=>$args['our_sites'], 'limit'=>$args['limit'] ?? 25]);
			$report['total'] = $early['total'];
			foreach(['method', 'probe', 'bot', 'fake referrer'] as $reason) {
				$report['dropped'][$reason] = ($report['dropped'][$reason] ?? 0) + $early[$reason];
			}

			return $report;
		}

		public function lines($args) {
			$gzip = str_ends_with($args['file'], '.gz');
			$handle = $gzip ? @gzopen($args['file'], 'rb') : @fopen($args['file'], 'rb');
			if(!$handle) {
				return;
			}

			while(($line = $gzip ? gzgets($handle) : fgets($handle)) !== FALSE) {
				if(str_contains($line, '" 404 ')) {		# cheap first cut: only 404s are parsed
					yield $line;
				}
			}

			$gzip ? gzclose($handle) : fclose($handle);
		}

		public function parse($args) {
			if(!preg_match(self::LINE, $args['line'], $match) || $match[5] !== '404') {
				return NULL;
			}

			$time = DateTime::createFromFormat('d/M/Y:H:i:s O', $match[2]);

			return [
				'visitor'=>substr(sha1($match[1] . '|' . $match[7]), 0, 16),
				'time'=>$time ? $time->getTimestamp() : 0,
				'day'=>$time ? $time->format('Y-m-d') : '',
				'method'=>$match[3],
				'path'=>strtok($match[4], '?'),
				'referrer'=>$match[6],
				'agent'=>$match[7],
				'site'=>$this->siteOf(['host'=>$match[8]]),
			];
		}

		public function siteOf($args) {
			return preg_replace('/^www\./', '', strtolower($args['host']));
		}

			// The filter
			// -----------------------------------------------

		public function summarise($args) {
			$hits = $args['hits'];
				// Named by the caller, from the sites' configuration: scanners send any Host header they like
			$ourSites = array_fill_keys($args['our_sites'], TRUE);
			$hits = array_values(array_filter($hits, fn($hit) => isset($ourSites[$hit['site']])));

				// Pass one: what scanners look like across the whole log
			$pathSites = [];
			$visitorPaths = [];
			foreach($hits as $hit) {
				$pathSites[$hit['path']][$hit['site']] = TRUE;
				$visitorPaths[$hit['day']][$hit['visitor']][$hit['site'] . $hit['path']] = TRUE;
			}

			$dropped = ['method'=>0, 'probe'=>0, 'bot'=>0, 'many sites'=>0, 'many paths'=>0, 'static'=>0];
			$kept = [];

			foreach($hits as $hit) {
				$reason = $this->dropReason([
					'hit'=>$hit,
					'sites_for_path'=>count($pathSites[$hit['path']]),
					'paths_for_visitor'=>count($visitorPaths[$hit['day']][$hit['visitor']]),
					'our_sites'=>$ourSites,
				]);
				if($reason !== '') {
					$dropped[$reason]++;
					continue;
				}
				if($args['sites'] !== NULL && !in_array($hit['site'], $args['sites'], TRUE)) {
					continue;
				}
				$kept[] = $hit;
			}

				// Pass two: group what's left
			$groups = [];
			foreach($kept as $hit) {
				$group = $this->groupOf(['referrer'=>$hit['referrer'], 'our_sites'=>$ourSites]);
				$key = $hit['site'] . $hit['path'];
				$row = &$groups[$group][$key];
				$row['site'] = $hit['site'];
				$row['path'] = $hit['path'];
				$row['hits'] = ($row['hits'] ?? 0) + 1;
				$row['referrers'] = $row['referrers'] ?? [];
				$row['visitors'][$hit['visitor']] = TRUE;
				if($hit['referrer'] !== '' && $hit['referrer'] !== '-') {
					$row['referrers'][$hit['referrer']] = ($row['referrers'][$hit['referrer']] ?? 0) + 1;
				}
				unset($row);
			}

			$report = ['total'=>count($hits), 'kept'=>count($kept), 'dropped'=>$dropped, 'groups'=>[]];
			foreach(self::GROUPS as $group) {
				$rows = array_values($groups[$group] ?? []);
				foreach($rows as &$row) {
					$row['visitors'] = count($row['visitors']);
					arsort($row['referrers']);
					$row['referrers'] = (object)array_slice($row['referrers'], 0, 3, TRUE);
				}
				unset($row);
				usort($rows, fn($a, $b) => [$b['visitors'], $b['hits'], $a['site'] . $a['path']] <=> [$a['visitors'], $a['hits'], $b['site'] . $b['path']]);
				$report['groups'][$group] = ['addresses'=>count($rows), 'rows'=>$args['limit'] ? array_slice($rows, 0, $args['limit']) : $rows];
			}

			return $report;
		}

			// The drops one line can decide alone
		public function cheapDropReason($args) {
			$hit = $args['hit'];

			if($hit['method'] !== 'GET' && $hit['method'] !== 'HEAD') {
				return 'method';
			}
			foreach($this->probePatterns() as $pattern) {
				if(preg_match($pattern, $hit['path'])) {
					return 'probe';
				}
			}
			if(preg_match($this->botPattern(), $hit['agent'])) {
				return 'bot';
			}
			if($this->fakeReferrer(['referrer'=>$hit['referrer']])) {
				return 'fake referrer';
			}

			return '';
		}

		public function fakeReferrer($args) {
			$referrer = $args['referrer'];
			if($referrer === '' || $referrer === '-') {
				return FALSE;
			}
			$host = parse_url($referrer, PHP_URL_HOST);
			if(!preg_match('#^https?://#i', $referrer) || !is_string($host) || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== FALSE) {
				return TRUE;
			}

			return (bool)preg_match('#^https?://(www\.)?google\.[a-z.]+/search\?.*\bq=testing\b#i', $referrer);
		}

			// The drops that need the whole log: scanners, and static files
		public function dropReason($args) {
			$hit = $args['hit'];

			if($args['sites_for_path'] >= self::SCANNED_SITES) {
				return 'many sites';
			}
			if($args['paths_for_visitor'] >= self::SCANNER_PATHS) {
				return 'many paths';
			}
			$extension = strtolower(pathinfo($hit['path'], PATHINFO_EXTENSION));
			if(in_array($extension, self::STATIC_EXTENSIONS, TRUE) && $this->groupOf(['referrer'=>$hit['referrer'], 'our_sites'=>$args['our_sites']]) !== 'own') {
				return 'static';
			}

			return '';
		}

		public function groupOf($args) {
			$referrer = $args['referrer'];
			if($referrer === '' || $referrer === '-') {
				return 'none';
			}
			$host = $this->siteOf(['host'=>(string)parse_url($referrer, PHP_URL_HOST)]);

			return isset($args['our_sites'][$host]) ? 'own' : 'inbound';
		}

			// Our sites, from their configuration files: com.revoltlib.php is revoltlib.com
		public function ourSites($args) {
			$sites = [];
			foreach(glob(rtrim($args['config'], '/') . '/*.*.php') ?: [] as $file) {
				$parts = explode('.', basename($file, '.php'));
				if(count($parts) >= 2 && preg_match('/^[a-z]{2,}$/', $parts[0])) {
					$sites[] = implode('.', array_reverse($parts));
				}
			}
			sort($sites);

			return $sites;
		}

			// The log files
			// -----------------------------------------------

		public function logFiles($args) {
			$cutoff = $args['since'] - 86400;		# a rotated file holds the day before its date
			$files = [];
			foreach(glob(rtrim($args['directory'], '/') . '/access.log*') ?: [] as $file) {
				if(preg_match('/access\.log(\.\d+)?(\.gz)?$/', $file) && filemtime($file) >= $cutoff) {
					$files[] = $file;
				}
			}
			sort($files);

			return $files;
		}
	}

?>
