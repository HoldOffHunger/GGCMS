<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	if(!function_exists('arr2textTable')) {
		depreq('arr2textTable/arr2textTable.php');		# plain require, so once
	}

	/*
		Breaks a page on purpose, one way at a time, and says what the engine
		did about it: the status, the page the reader got, and the ticket in
		the error queue.  Ben's note, "simulate error script, w/ types to db
		type"; J-312 built the pages this tests.

		The error is real and so is everything that answers it.  Each type runs
		in a process of its own, because a fatal ends the one it happens in:
		the child builds the ordinary Handler for the site, raises the error
		inside the same catch index.php has, and lets ErrorLogging, ErrorPage
		and Error404 do the rest.

		Nothing is written to the site's error tables without --record.  The
		one thing swapped is DBAccess's CreateCountedRecord(), the single door
		to those tables, which notes what would have been written.  With
		--record the row goes in, and its number is printed: nothing is cleaned
		up afterwards, because clearing tickets is resolve_server_errors'
		business.

		It is a shell script outside the document root, so no reader can reach
		it.  It refuses to run anywhere but int unless production is asked for
		by the site's own name: --on-production=example.com.
	*/

	class ErrorSimulator {
		public const REPORT_MARK = 'GGCMS-SIMULATED-ERROR ';
		public const SCRIPT = 'simulate_error';		# what the queue shows as the script, so these tickets are easy to find
		public const CHILD_SECONDS = 60;
		public const TIMEOUT_SECONDS = 10;

		public $argv;
		public $script;
		public $arguments;

		public $handler;
		public $noted = [];
		public $carried_on = FALSE;
		public $impossible = '';

		public function __construct($args) {
			$this->argv = $args['argv'];
			$this->script = $args['script'] ?? '';
		}

			// Entry Point
			// -----------------------------------------------

		public function simulate() {
			$problem = $this->setArguments();

			if($this->arguments['help']) {
				return $this->printUsage();
			}

			$problem = $problem ?: $this->argumentProblem(['production'=>Environment::IsProduction()]);

			if($problem) {
				print($problem . PHP_EOL);

				return FALSE;
			}

			if($this->arguments['child']) {
				return $this->raiseInThisProcess();
			}

			return $this->runTypes();
		}

			// Types
			// -----------------------------------------------

			/*
				status and queue are what the engine should do.  A type that
				comes back otherwise is a fault in the error pages, not here.

				queue is the table a ticket belongs in, '' when the engine
				records nothing, and 'unreachable' when it tried and could not.
			*/

			// types()
			// Tests: ErrorSimulatorTest::testTypes()
			// Test file: tests/cli/classes/Errors/ErrorSimulatorTest.php
		public function types() {
			return [
				'exception'=>['status'=>500, 'queue'=>'InternalServerError', 'does'=>'throws an Exception nobody catches'],
				'error'=>['status'=>500, 'queue'=>'InternalServerError', 'does'=>'calls a function that does not exist'],
				'parse'=>['status'=>500, 'queue'=>'InternalServerError', 'does'=>'runs PHP with a syntax error'],
				'compile'=>['status'=>500, 'queue'=>'InternalServerError', 'does'=>'declares a class twice, a fatal no catch sees'],
				'memory'=>['status'=>500, 'queue'=>'InternalServerError', 'does'=>'asks for more memory than PHP allows, also a fatal'],
				'timeout'=>['status'=>500, 'queue'=>'InternalServerError', 'does'=>'runs past the time limit, also a fatal'],
				'database'=>['status'=>500, 'queue'=>'InternalServerError', 'does'=>'queries a table that does not exist'],
				'connection'=>['status'=>500, 'queue'=>'unreachable', 'does'=>'queries after the database link is lost'],
				'404'=>['status'=>404, 'queue'=>'InternalServerIssue', 'does'=>'asks for an address that names nothing'],
				'user-error'=>['status'=>0, 'queue'=>'', 'does'=>'trigger_error() at E_USER_ERROR, which the engine passes over'],
				'warning'=>['status'=>0, 'queue'=>'', 'does'=>'trigger_error() at E_USER_WARNING, which the engine passes over'],
			];
		}

		public function raise($args) {
			switch($args['type']) {
				case 'exception':
					throw new Exception('Simulated error: exception');

				case 'error':
					return simulated_error_function_that_does_not_exist();

				case 'parse':
					return eval('$simulated_error = = 1;');

				case 'compile':
					return eval('class SimulatedErrorTwice {} class SimulatedErrorTwice {}');

				case 'memory':
						// One request over the limit, refused before any of it is taken, so there is room left to draw the page
					ini_set('memory_limit', '512M');

					return strlen(str_repeat('x', 1024 * 1024 * 1024));

				case 'timeout':
					set_time_limit(1);

						// WSL 1 never delivers the signal PHP keeps its time limit by, so on int this gives up and says so
					$started = microtime(TRUE);

					while(microtime(TRUE) - $started < self::TIMEOUT_SECONDS) {
						hash('sha256', 'Simulated error: timeout');
					}

					$this->impossible = 'this machine\'s PHP never enforces its time limit';

					return FALSE;

				case 'database':
					return $this->handler->db_access->FetchAllRows(['query'=>'SELECT id FROM SimulatedErrorTable LIMIT 1']);

				case 'connection':
					$this->handler->db_access->DBEnd();

					return $this->handler->db_access->FetchAllRows(['query'=>'SELECT 1']);

				case '404':
					ggreq('classes/Networking/Error404.php');

					return $this->handler->content_handler->HandleRequest_Error_404();

				case 'user-error':
					return trigger_error('Simulated error: user error', E_USER_ERROR);

				case 'warning':
					return trigger_error('Simulated error: warning', E_USER_WARNING);
			}

			throw new LogicException('No way to raise ' . $args['type'] . '.');
		}

			// Arguments
			// -----------------------------------------------

			// setArguments()
			// Tests: ErrorSimulatorTest::testSetArguments()
			// Test file: tests/cli/classes/Errors/ErrorSimulatorTest.php
			// Returns what is wrong, or ''.  An unknown option is wrong: a misspelt --record would look like a recorder that failed.
		public function setArguments() {
			$this->arguments = [
				'domain'=>'',
				'type'=>'',
				'on-production'=>'',
				'record'=>FALSE,
				'show'=>FALSE,
				'child'=>FALSE,
				'help'=>FALSE,
			];

			$problem = '';

			foreach(array_slice($this->argv, 1) as $argument) {
				if($argument === '-h') {
					$argument = '--help';
				}

				if(preg_match('/\A--(record|show|child|help)\z/', $argument, $match)) {
					$this->arguments[$match[1]] = TRUE;
				} else if(preg_match('/\A--(domain|type|on-production)=(.*)\z/s', $argument, $match)) {
					$this->arguments[$match[1]] = strtolower($match[2]);
				} else {
					$problem = $problem ?: 'Unknown argument: ' . $argument . '.  See --help.';
				}
			}

			return $problem;
		}

			// argumentProblem()
			// Tests: ErrorSimulatorTest::testArgumentProblem(), ErrorSimulatorTest::testArgumentProblemRefusesProductionUnlessNamed()
			// Test file: tests/cli/classes/Errors/ErrorSimulatorTest.php
		public function argumentProblem($args) {
			$domain = $this->arguments['domain'];
			$type = $this->arguments['type'];

			if($domain === '') {
				return 'Which site?  --domain=example.com, and --help for the rest.';
			}

				/*
					The site's own file, not just a well-formed name.  The
					engine answers a domain it has no configuration for with
					clonefrom's defaults, which would test a site nobody has.
				*/

			if(!preg_match('/\A[a-z0-9-]+(\.[a-z0-9-]+)+\z/', $domain) || !conf_isfile(implode('.', array_reverse(explode('.', $domain))) . '.php')) {
				return 'No site called ' . $domain . ' is configured in ' . GGCMS_CONFIG_DIR . '.';
			}

			if($type === '') {
				return 'Which error?  --type=' . implode('|', array_keys($this->types())) . '|all';
			}

			if($type !== 'all' && !isset($this->types()[$type])) {
				return 'No error type is called ' . $type . '.  There are: ' . implode(', ', array_keys($this->types())) . ', and all.';
			}

			if($type === 'all' && $this->arguments['child']) {
				return '--child raises one type.';
			}

			if($args['production'] && $this->arguments['on-production'] !== $domain) {
				return 'This is production, so nothing was simulated.  To do it here, name the site twice: --domain=' . $domain . ' --on-production=' . $domain;
			}

			return '';
		}

		public function printUsage() {
			print(PHP_EOL);
			print('GGCMS - Error Simulator' . PHP_EOL . PHP_EOL);
			print('  simulate_error.php --domain=example.com --type=TYPE [--record] [--show]' . PHP_EOL . PHP_EOL);

			foreach($this->types() as $type => $details) {
				print('  ' . str_pad($type, 12) . $details['does'] . PHP_EOL);
			}

			print('  ' . str_pad('all', 12) . 'every one of them, each in its own process' . PHP_EOL . PHP_EOL);
			print('  --record   write the ticket to the site\'s error tables; without this nothing is written' . PHP_EOL);
			print('  --show     print the page the reader would get' . PHP_EOL);
			print('  --on-production=example.com   needed on production, naming the same site' . PHP_EOL . PHP_EOL);

			return TRUE;
		}

			// The parent: one process per type
			// -----------------------------------------------

		public function runTypes() {
			$types = $this->arguments['type'] === 'all' ? array_keys($this->types()) : [$this->arguments['type']];

			$rows = [];
			$written = [];
			$failed = 0;

			foreach($types as $type) {
				$result = $this->runChild(['type'=>$type]);
				$impossible = $result['report']['impossible'] ?? '';
				$problems = $impossible ? [] : $this->resultProblems(['type'=>$type, 'result'=>$result, 'record'=>$this->arguments['record']]);

				$failed = $failed + ($problems ? 1 : 0);

				if($this->arguments['show']) {
					print('----- ' . $type . ' -----' . PHP_EOL . ($result['page'] === '' ? '(no page)' : $result['page']) . PHP_EOL . PHP_EOL);
				}

				$rows[] = [
					'Type'=>$type,
					'Status'=>($result['report']['status'] ?? 0) ?: 'carried on',
					'Queue'=>$this->queueText(['report'=>$result['report'], 'record'=>$this->arguments['record']]),
					'Result'=>$impossible ? 'not tested: ' . $impossible : ($problems ? 'WRONG: ' . implode('; ', $problems) : 'as it should be'),
				];

				foreach($result['report']['noted'] ?? [] as $note) {
					if($note['id']) {
						$written[] = $note['table'] . ' ' . $note['id'] . ' (' . $type . ')';
					}
				}
			}

			print(arr2textTable($rows) . PHP_EOL);

			if($written) {
				print('Written to ' . $this->arguments['domain'] . ', and left there: ' . implode(', ', $written) . '.' . PHP_EOL);
			} else if($this->arguments['record']) {
				print('Nothing was written.' . PHP_EOL);
			} else {
				print('Nothing was written.  Add --record to write the tickets.' . PHP_EOL);
			}

			return $failed === 0;
		}

			/*
				Files rather than pipes for the child's output: a child waiting
				for a full pipe to be read, while this waits for the child,
				would never end.

				GGCMS_PHP names the PHP to run the child with, for a machine
				like int whose PHP 8.5 only starts through a wrapper script:
				PHP_BINARY names the program inside it, which won't.
			*/

		public function runChild($args) {
			$page = tmpfile();
			$errors = tmpfile();

			$command = [getenv('GGCMS_PHP') ?: PHP_BINARY, $this->script, '--child', '--domain=' . $this->arguments['domain'], '--type=' . $args['type']];

			if($this->arguments['record']) {
				$command[] = '--record';
			}

			if($this->arguments['on-production'] !== '') {
				$command[] = '--on-production=' . $this->arguments['on-production'];
			}

			$process = proc_open($command, [0=>['file', '/dev/null', 'r'], 1=>$page, 2=>$errors], $pipes);

			if(!is_resource($process)) {
				return ['page'=>'', 'report'=>[]];
			}

			$deadline = microtime(TRUE) + self::CHILD_SECONDS;

			while(proc_get_status($process)['running']) {
				if(microtime(TRUE) > $deadline) {
					proc_terminate($process, 9);
					break;
				}

				usleep(50000);
			}

			proc_close($process);

			rewind($page);
			rewind($errors);

			return [
				'page'=>(string)stream_get_contents($page),
				'report'=>$this->readReport(['errors'=>(string)stream_get_contents($errors)]),
			];
		}

			// readReport()
			// Tests: ErrorSimulatorTest::testReadReport()
			// Test file: tests/cli/classes/Errors/ErrorSimulatorTest.php
			// The last one: the engine's own error_log() lines share the stream
		public function readReport($args) {
			$position = strrpos($args['errors'], self::REPORT_MARK);

			if($position === FALSE) {
					// int's PHP 8.1 exits on the spot when memory runs out, before any shutdown function; 8.4 and 8.5 don't
				if(preg_match('/Fatal error: +Allowed memory size/', $args['errors'])) {
					return ['status'=>0, 'carried_on'=>FALSE, 'noted'=>[], 'impossible'=>'PHP ' . PHP_VERSION . ' here ends outright when memory runs out'];
				}

				return [];
			}

			$line = strtok(substr($args['errors'], $position + strlen(self::REPORT_MARK)), "\n");

			return json_decode((string)$line, TRUE) ?: [];
		}

			// resultProblems()
			// Tests: ErrorSimulatorTest::testResultProblems()
			// Test file: tests/cli/classes/Errors/ErrorSimulatorTest.php
			// How the engine's answer differs from the one types() says it owes.
		public function resultProblems($args) {
			$expected = $this->types()[$args['type']];
			$report = $args['result']['report'];
			$page = $args['result']['page'];

			if(!$report) {
				return ['the process ended without a word'];
			}

			$problems = [];

			if((int)$report['status'] !== $expected['status']) {
				$problems[] = 'status ' . $report['status'] . ', not ' . $expected['status'];
			}

			if($expected['status']) {
				$heading = $expected['status'] === 404 ? 'Page not found' : 'Something went wrong';

				if(strpos($page, '<h1>' . $heading . '</h1>') === FALSE) {
					$problems[] = 'the page does not say "' . $heading . '"';
				}

				if(strpos($page, '</html>') === FALSE) {
					$problems[] = 'the page stops short';
				}
			} else if(!$report['carried_on']) {
				$problems[] = 'the request stopped';
			}

			$tables = array_column($report['noted'], 'table');

			if($expected['queue'] === 'unreachable' || $expected['queue'] === '') {
				if(array_filter(array_column($report['noted'], 'id'))) {
					$problems[] = 'a ticket was written';
				}

				if($expected['queue'] === '' && $tables) {
					$problems[] = 'the engine went to record it';
				}
			} else if($tables !== [$expected['queue']]) {
				$problems[] = 'recorded in ' . ($tables ? implode(', ', $tables) : 'nothing') . ', not ' . $expected['queue'];
			} else if($report['noted'][0]['failure']) {
				$problems[] = 'the ticket could not be written (' . $report['noted'][0]['failure'] . ')';
			} else if($args['record'] && !$report['noted'][0]['id']) {
				$problems[] = 'the ticket was not written';
			}

			return $problems;
		}

		public function queueText($args) {
			$texts = [];

			foreach($args['report']['noted'] ?? [] as $note) {
				if($note['failure']) {
					$texts[] = $note['table'] . ' could not be reached';
				} else if($note['id']) {
					$texts[] = $note['table'] . ' ' . $note['id'];
				} else {
					$texts[] = ($args['record'] ? 'not written: ' : 'would write ') . $note['table'];
				}
			}

			return $texts ? implode(', ', $texts) : 'none';
		}

			// The child: one error in one process
			// -----------------------------------------------

			/*
				What index.php does with a request, with the error raised where
				it would have rendered the page.  Its catch is repeated here
				rather than shared, because index.php can't be loaded without
				answering a request.
			*/

		public function raiseInThisProcess() {
			$type = $this->arguments['type'];

			$this->setRequest(['address'=>($type === '404' ? '/simulated-error/nothing-here' : '/?simulated=' . $type)]);

			ini_set('display_errors', 0);
			ob_start();
			error_reporting(0);

			ggreq('classes/StandardLibraries.php');
			clireq('classes/Errors/SimulatedErrorHandler.php');

			$this->handler = new SimulatedErrorHandler(['simulator'=>$this]);
			$this->handler->script_file = self::SCRIPT;

				/*
					int shows PHP's own message as well as the page, for whoever
					is working there, and a page out of memory then can't answer
					500.  What a reader gets is what's being tested, so that is
					off here.  On production it's left as the site has it.
				*/

			if(Environment::IsInt()) {
				ini_set('display_errors', 0);
			}

				// After Handler's own, so ErrorLogging has finished with a fatal by the time this one reads the outcome
			register_shutdown_function([$this, 'reportOutcome']);

			try {
				$this->raise(['type'=>$type]);
				$this->carried_on = TRUE;
			} catch(Throwable $exception) {
				ob_clean();
				$this->handler->error_logging->mylog(
					get_class($exception) . ': ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine(),
					'fatal',
					$exception->getTraceAsString()
				);
			}

			return TRUE;
		}

		public function setRequest($args) {
			$address = $args['address'];
			$path = explode('?', $address)[0];
			$query = explode('?', $address)[1] ?? '';

			$_SERVER['HTTPS'] = 'on';
			$_SERVER['HTTP_HOST'] = $this->arguments['domain'];
			$_SERVER['SERVER_NAME'] = $this->arguments['domain'];
			$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$_SERVER['REQUEST_URI'] = $address;
			$_SERVER['SCRIPT_URL'] = $path;
			$_SERVER['REDIRECT_URL'] = $path;
			$_SERVER['QUERY_STRING'] = $query;
			$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
			$_SERVER['REQUEST_TIME_FLOAT'] = microtime(TRUE);

			$_GET = [];
			parse_str($query, $_GET);
			$_POST = [];
			$_COOKIE = [];

			return TRUE;
		}

			// On stderr, so the page on stdout is only the page
		public function reportOutcome() {
			$this->giveKeyToTheWebServer();

			fwrite(STDERR, PHP_EOL . self::REPORT_MARK . json_encode([
				'status'=>(int)http_response_code(),
				'carried_on'=>$this->carried_on,
				'noted'=>$this->noted,
				'impossible'=>$this->impossible,
			], JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR) . PHP_EOL);

			return TRUE;
		}

			/*
				A recorded 500 signs its report form, and the first one a site
				ever has makes the key it signs with.  Made by root from here,
				in a file only its owner may read, that key would switch the
				form off for every reader afterwards.  So it goes to whoever
				owns the site's log folder.
			*/

		public function giveKeyToTheWebServer() {
			$directory = GGCMS_LOG_DIR . $this->arguments['domain'];
			$key = $directory . '/error-report.key';

			if(!$this->arguments['record'] || !is_file($key) || fileowner($key) === fileowner($directory)) {
				return FALSE;
			}

			return @chown($key, fileowner($directory));
		}
	}

?>
