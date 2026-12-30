<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		QueryWatch: slow and unindexed queries, caught while pages warm (J-492)

		The warm renders every page against Fumiko's copy of production's
		data before a deploy, so a query that is slow, or that reads a whole
		table for want of an index, shows itself there before production
		ever runs it.  Ben's note of 7 Dec 2026; the J-558 crawl that held
		production's database at 100% on 11 Dec is the kind of thing it
		would have flagged.

		Off unless the warm switches it on: warm_page_cache.php sets
		GGCMS_QUERY_WATCH=1 for its own renders, and the abstract global
		QueryWatch_Enabled() defaults to FALSE.  Off, it costs DBAccess one
		boolean check per query.

		On, each query is timed.  One over QueryWatch_SlowMilliseconds()
		(200) is an InternalServerIssue of type SlowQuery.  The first time a
		process sees a SELECT's shape, it EXPLAINs it, and a full scan (type
		ALL) of a table of over 1,000 rows is one of type UnindexedQuery.  A
		shape is the query with its literals as ? and its whitespace
		collapsed, so one shape is one ticket, counted in IncidentCount, and
		the pages it came from are its InternalServerIssueInstance rows.

		Nothing here changes what a query returns: the watch looks after the
		query has run, and anything it fails at is dropped.  It writes its
		tickets only once the page is done (Flush(), a shutdown function),
		never between a caller's query and what the caller reads next: a
		ticket written straight after a slow INSERT would take the caller's
		mysqli_insert_id() (J-492's try-to-break pass, 19 Dec 2026).
	*/

	class QueryWatch {
		const SLOW_MILLISECONDS = 200;
		const LARGE_TABLE_ROWS = 1000;
		const SHAPE_CHARACTERS = 2000;

		public static $suspended = FALSE;	# set while the watch runs queries of its own
		public static $explained = [];		# shapes this process has already explained
		public static $table_rows = NULL;	# this database's tables => their rows, read once
		public static $pending = [];		# tickets waiting for the page to finish
		public static $flush_registered = FALSE;

		public static function Enabled($args) {
			if(getenv('GGCMS_QUERY_WATCH') === '1') {
				return TRUE;
			}

			$globals = $args['globals'] ?? NULL;

			return $globals && method_exists($globals, 'QueryWatch_Enabled') && $globals->QueryWatch_Enabled();
		}

		public static function SlowMilliseconds($args) {
			$globals = $args['globals'] ?? NULL;

			if($globals && method_exists($globals, 'QueryWatch_SlowMilliseconds')) {
				return (float)$globals->QueryWatch_SlowMilliseconds();
			}

			return self::SLOW_MILLISECONDS;
		}

			// Shapes
			// -------------------------------------------------

		/*
			Strings and numbers become ? (a decimal with no leading zero, .25,
			too, and hexadecimal, 0x41 or X'41'), so do lists of them in IN (...), and whitespace collapses.  A number inside a name (Entry2, `t1`.id) is
			part of the name and stays.
		*/

		public static function Shape($query) {
			$shape = preg_replace("/(?:(?<![\\w`$])[xX])?'(?:[^'\\\\]|\\\\.|'')*'/s", '?', (string)$query);
			$shape = preg_replace('/"(?:[^"\\\\]|\\\\.|"")*"/s', '?', $shape);
			$shape = preg_replace('/(?<![\w`.$])(?:0[xX][0-9a-fA-F]+|-?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][-+]?\d+)?)(?![\w`])/', '?', $shape);
			$shape = preg_replace('/\bIN\s*\(\s*\?(?:\s*,\s*\?)*\s*\)/i', 'IN (?)', $shape);

			return trim(preg_replace('/\s+/', ' ', $shape));
		}

			// Slow and unindexed are separate tickets for the same shape, so the type is part of it.

		public static function Signature($args) {
			return hash('sha256', $args['issuetype'] . "\n" . $args['shape']);
		}

		public static function IsSlow($args) {
			return $args['nanoseconds'] / 1000000 > $args['milliseconds'];
		}

		/*
			The EXPLAIN rows that read a large table whole.  EXPLAIN names a
			table by its alias when it has one, so a name that isn't one of this
			database's tables falls back on EXPLAIN's own estimate of the rows.
			Derived tables and unions (<derived2>, <union1,2>) are the query's
			own results, not tables.
		*/

		public static function UnindexedScans($args) {
			$scans = [];

			foreach($args['explain'] as $row) {
				if(strtoupper((string)($row['type'] ?? '')) !== 'ALL') {
					continue;
				}

				$table = (string)($row['table'] ?? '');

				if($table === '' || $table[0] === '<') {
					continue;
				}

				$rows = (int)($args['tablerows'][$table] ?? ($row['rows'] ?? 0));

				if($rows > self::LARGE_TABLE_ROWS) {
					$scans[] = ['table'=>$table, 'rows'=>$rows];
				}
			}

			return $scans;
		}

			// Watching
			// -------------------------------------------------

		/*
			Called by DBAccess after a query has run, with how long it took.
			values and sqlbindstring are a prepared query's, so its EXPLAIN can
			be bound the same way.
		*/

		public static function Saw($args) {
			if(self::$suspended) {
				return;
			}

			$db_access = $args['db_access'];
			$query = (string)$args['query'];
			$shape = self::Shape($query);
			$milliseconds = self::SlowMilliseconds(['globals'=>$db_access->handler->globals ?? NULL]);

			if(self::IsSlow(['nanoseconds'=>$args['nanoseconds'], 'milliseconds'=>$milliseconds])) {
				self::Record([
					'db_access'=>$db_access,
					'issuetype'=>'SlowQuery',
					'shape'=>$shape,
					'detail'=>sprintf('%.0f ms', $args['nanoseconds'] / 1000000),
				]);
			}

			if(!preg_match('/^\s*\(?\s*SELECT\b/i', $query) || isset(self::$explained[$shape])) {
				return;
			}

			self::$explained[$shape] = TRUE;

			$scans = self::UnindexedScans([
				'explain'=>self::Explain($args),
				'tablerows'=>self::TableRows($db_access),
			]);

			if($scans) {
				$parts = [];

				foreach($scans as $scan) {
					$parts[] = $scan['table'] . ' (' . $scan['rows'] . ' rows)';
				}

				self::Record([
					'db_access'=>$db_access,
					'issuetype'=>'UnindexedQuery',
					'shape'=>$shape,
					'detail'=>'reads all of ' . implode(', ', $parts),
				]);
			}
		}

		public static function Explain($args) {
			self::$suspended = TRUE;

			try {
				$link = $args['db_access']->db_link;
				$explain = 'EXPLAIN ' . $args['query'];

				if(!empty($args['sqlbindstring'])) {
					$statement = $link->prepare($explain);

					if(!$statement) {
						return [];
					}

					$values = array_values($args['values']);
					$statement->bind_param($args['sqlbindstring'], ...$values);
					$statement->execute();
					$result = $statement->get_result();
				} else {
					$result = $link->query($explain);
				}

				return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
			} catch(Throwable $exception) {
				return [];
			} finally {
				self::$suspended = FALSE;
			}
		}

		public static function TableRows($db_access) {
			if(self::$table_rows !== NULL) {
				return self::$table_rows;
			}

			self::$table_rows = [];
			self::$suspended = TRUE;

			try {
				$result = $db_access->db_link->query('SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');

				while($result && $row = $result->fetch_assoc()) {
					self::$table_rows[$row['TABLE_NAME']] = (int)$row['TABLE_ROWS'];
				}
			} catch(Throwable $exception) {
			} finally {
				self::$suspended = FALSE;
			}

			return self::$table_rows;
		}

			// Recording
			// -------------------------------------------------

		/*
			Record() queues a ticket; Flush() writes the queue when the page is
			done.  Write() goes through CreateCountedRecord, the way every issue
			is written, with the watch suspended so its own INSERT isn't watched.  InternalServerIssue
			is one of DBAccess's non-content tables, so recording flushes no
			page cache.
		*/

		public static function Record($args) {
			self::$pending[] = $args;

			if(!self::$flush_registered) {
				self::$flush_registered = TRUE;
				register_shutdown_function([__CLASS__, 'Flush']);
			}

			return TRUE;
		}

		public static function Flush() {
			$pending = self::$pending;
			self::$pending = [];

			foreach($pending as $args) {
				self::Write($args);
			}
		}

		public static function Write($args) {
			$db_access = $args['db_access'];
			$url = mb_substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 1024);
			$description = mb_substr($args['detail'] . ' on ' . $url . "\n" . mb_substr($args['shape'], 0, self::SHAPE_CHARACTERS), 0, 2048);

			self::$suspended = TRUE;

			try {
				return $db_access->CreateCountedRecord([
					'type'=>'InternalServerIssue',
					'instancetype'=>'InternalServerIssueInstance',
					'instancefield'=>'Issueid',
					'url'=>$url,
					'definition'=>[
						'Signature'=>self::Signature(['issuetype'=>$args['issuetype'], 'shape'=>$args['shape']]),
						'Script'=>(string)($db_access->handler->script_file ?? ''),
						'IncidentCount'=>1,
						'IssueType'=>$args['issuetype'],
						'URL'=>$url,
						'Description'=>$description,
						'Resolved'=>0,
						'ServerVariable'=>'',
						'PostVariable'=>'',
						'GetVariable'=>'',
					],
				]);
			} catch(Throwable $exception) {
				return FALSE;
			} finally {
				self::$suspended = FALSE;
			}
		}
	}

?>
