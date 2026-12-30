<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class ErrorLogging {
		use LogRedaction;
		
		public $internal_server_error;
		
		public $handler;
		
		public function __construct($args) {
			$this->handler = $args['handler'];
			
			$this->InitiateLogging();
		}
		
		public function InitiateLogging() {
			set_error_handler([$this, 'errorHandler']);
			
			register_shutdown_function([$this, 'shutdownHandler']);
			
			return TRUE;
		}
		
		public function errorHandler($error_level, $error_message, $error_file, $error_line, $error_context=[]) {
			$error = "lvl: " . $error_level . " | msg:" . $error_message . " | file:" . $error_file . " | ln:" . $error_line . "|";
			$stack_trace = (new Exception)->getTraceAsString();
			
			switch ($error_level) {
				case E_ERROR:
				case E_CORE_ERROR:
				case E_COMPILE_ERROR:
				case E_PARSE:
					$this->mylog($error, "fatal", $stack_trace);
					break;
					
				case E_USER_ERROR:
				case E_RECOVERABLE_ERROR:
					$this->mylog($error, "error", $stack_trace);
					break;
					
				case E_WARNING:
				case E_CORE_WARNING:
				case E_COMPILE_WARNING:
				case E_USER_WARNING:
					$this->mylog($error, "warn", $stack_trace);
					break;
					
				case E_NOTICE:
				case E_USER_NOTICE:
					$this->mylog($error, "info", $stack_trace);
					break;
					
					// No E_STRICT case: PHP 8.0 stopped raising it and 8.4
					// deprecated the constant.
					
				default:
					$this->mylog($error, "warn", $stack_trace);
					break;
			}
			
			return TRUE;
		}
		
		public function shutdownHandler() { //will be called when php script ends.
			$lasterror = error_get_last();
			if($lasterror === NULL) {
				return TRUE;
			}
			$stack_trace = (new Exception)->getTraceAsString();
			
			switch ($lasterror['type']) {
				case E_ERROR:
				case E_CORE_ERROR:
				case E_COMPILE_ERROR:
				case E_USER_ERROR:
				case E_RECOVERABLE_ERROR:
				case E_CORE_WARNING:
				case E_COMPILE_WARNING:
				case E_PARSE:
					$error = "[SHUTDOWN] lvl:" . $lasterror['type'] . " | msg:" . $lasterror['message'] . " | file:" . $lasterror['file'] . " | ln:" . $lasterror['line'] . "|";
					$this->mylog($error, "fatal", $stack_trace);
					break;
			}
			
			return TRUE;
		}
		
		public function mylog($error, $errlvl, $stack_trace) {
			if($errlvl === 'fatal') {
				$is_admin = $this->IsSignedInAdmin();
				$instance_id = FALSE;
				if($this->ShouldRecordError(['admin'=>$is_admin, 'override'=>$_GET['ignoredevstatus'] ?? NULL])) {
					$instance_id = $this->backupError(['error'=>$error, 'stacktrace'=>$stack_trace]);
				} else {
					error_log('GGCMS skipped an administrator error on ' . $this->ErrorScript() .
						' [' . $this->ErrorSignature(['script'=>$this->ErrorScript(), 'error'=>$error]) . ']');
				}
				$this->indicateError([
					'error'=>$error,
					'stack_trace'=>$stack_trace,
					'admin'=>$is_admin,
					'instance'=>$instance_id,
				]);
			}

			return TRUE;
		}
		
		/*
			One defect is one ticket.  Two fatals are the same defect when the same
			script produced the same message, and the message already carries the
			file and the line, so nothing is normalised away here -- an exact match
			or a new ticket.
		*/

		public function ErrorSignature($args) {
			return hash('sha256', $args['script'] . "\n" . $args['error']);
		}

			/*
				This runs from the shutdown handler, so the handler may have died
				before it named a script.  An unattributed ticket is still a ticket.
			*/

		public function ErrorScript() {
			if(!$this->handler) {
				return '';
			}

			if(!isset($this->handler->script_file)) {
				return '';
			}

			return (string)$this->handler->script_file;
		}
		
			/*
				A deliberate few facts and the real trace, in place of the
				handler printed whole.  That dump carried the password seed on
				every error on every site, and was long enough to cut off the
				trace appended after it.
			*/

		public function ErrorContext($args) {
			$stack_trace = $args['stacktrace'];
			
			$context = [
				'Script'=>$this->ErrorScript(),
				'Format'=>isset($this->handler->script_format) ? (string)$this->handler->script_format : '',
				'PHP'=>PHP_VERSION,
				'Peak Memory'=>memory_get_peak_usage(TRUE),
			];
			
			return print_r($context, TRUE) . PHP_EOL . $stack_trace;
		}
		
		public function backupError($args) {
			$error = $args['error'];
			$stack_trace = $args['stacktrace'] ?? (new Exception)->getTraceAsString();
			
			if(empty($this->handler->globals) || !$this->handler->globals->EnableErrorLogging()) {
				return FALSE;
			}
			
			if(!$this->handler->db_access) {
				$this->indicateBackupFailure(['error'=>$error]);
				return FALSE;
			}
			
			$error_script = $this->ErrorScript();
			$loggable_request = $this->LoggableRequest();

			$internal_server_error_insert_args = [
				'type'=>'InternalServerError',
				'instancetype'=>'InternalServerErrorInstance',
				'instancefield'=>'Errorid',
				'returninstanceid'=>TRUE,
				'url'=>$loggable_request['url'],
				'definition'=>[
					'Signature'=>$this->ErrorSignature([
						'script'=>$error_script,
						'error'=>$error,
					]),
					'Script'=>$error_script,
					'IncidentCount'=>1,
					'Resolved'=>0,
					'ErrorMessage'=>$error,
					'URL'=>$loggable_request['url'],
					'ServerVariable'=>$loggable_request['server'],
					'PostVariable'=>$loggable_request['post'],
					'GetVariable'=>$loggable_request['get'],
					'EnvironmentVariables'=>$this->ErrorContext(['stacktrace'=>$stack_trace]),
				],
			];
			
				/*
					This runs from the shutdown handler, after a request has
					already failed, and it is the last chance to record why.
					A throw here replaces the original error with its own and
					takes the request down with it, so the record we wanted is
					lost and the record we get is about the recorder.

					Whatever goes wrong writing the row, the error being
					reported still reaches the admin display above, and the
					reason the row could not be written is logged rather than
					swallowed.
				*/
			
			$internal_server_error_insert_args = $this->StorableValues(['values'=>$internal_server_error_insert_args]);
			
			try {
				return $this->internal_server_error = $this->handler->db_access->CreateCountedRecord($internal_server_error_insert_args);
			} catch (Throwable $throwable) {
				$this->indicateBackupFailure([
					'error'=>$error . ' | unlogged: ' . $throwable->getMessage(),
					'trace'=>$stack_trace,
				]);

				return FALSE;
			}
		}
		
		public function indicateBackupFailure($args) {
			$error = $args['error'];
			
			error_log(json_encode([
				'event'=>'GGCMS error backup failure',
				'host'=>$_SERVER['HTTP_HOST'] ?? '',
				'error'=>$error,
				'trace'=>$args['trace'] ?? '',
			], JSON_INVALID_UTF8_SUBSTITUTE));
			return TRUE;
		}
		
		public function indicateError($args) {
			http_response_code(500);
			header('Cache-Control: no-store');
			header('Content-Type: text/html; charset=utf-8');

			if(!class_exists('ErrorPage', FALSE)) {
				ggreq('classes/Error/ErrorPage.php');
			}
			$page = new ErrorPage(['handler'=>$this->handler]);
			$page->Start(['title'=>'Something went wrong']);

			$domain = $this->handler->domain->primary_domain_lowercased ?? '';
			if(!class_exists('AbstractGlobals_type_error_errormessage', FALSE)) {
				load_config('error/errormessage_globals.php', $domain);
			}
			$error_message_globals = new AbstractGlobals_type_error_errormessage();
			print($error_message_globals->GetServer500ErrorMessage());

			$instance = $args['instance'] ?? FALSE;
			if($instance && $domain !== '') {
				try {
					if(!class_exists('ErrorReportStore', FALSE)) {
						ggreq('classes/Error/ErrorReportStore.php');
					}
					$secret = ErrorReportStore::Secret(['directory'=>ErrorReportStore::Directory(['domain'=>$domain])]);
					if($secret) {
						$token = ErrorReportStore::Token(['secret'=>$secret, 'domain'=>$domain, 'id'=>$instance]);
						print('<form method="post" action="/errorreport.php">');
						print('<input type="hidden" name="instance" value="' . (int)$instance . '">');
						print('<input type="hidden" name="token" value="' . ggattr($token) . '">');
						print('<label for="error-message">What were you doing when this happened?</label>');
						print('<textarea id="error-message" name="message" maxlength="2000" rows="5" required></textarea>');
						print('<button type="submit">Send report</button></form>');
					}
				} catch(Throwable $throwable) {
					error_log('GGCMS could not prepare the reader report form.');
				}
			}

			$this->displayErrorToAdmin($args);
			$page->Navigation(['sections'=>FALSE]);
			$page->Finish();
			return TRUE;
		}

		public function ShouldRecordError($args) {
			return !$args['admin'] || in_array($args['override'], ['1', 1], TRUE);
		}

		public function IsSignedInAdmin() {
			if(($_SERVER['HTTPS'] ?? '') !== 'on') {
				return FALSE;
			}
			$session = $this->handler->authentication->user_session ?? NULL;
			if($session) {
				return !empty($session['UserAdmin.id']);
			}
			$token = $_COOKIE['AuthenticationToken'] ?? '';
			if(!is_string($token) || $token === '' || empty($this->handler->db_access)) {
				return FALSE;
			}
			try {
				$session = $this->handler->db_access->GetRecords([
					'type'=>'UserSession',
					'definition'=>[
						'CookieToken'=>$token,
						'RAW'=>['LastAccess'=>['>', 'DATE_SUB(NOW(), INTERVAL 160 HOUR)']],
					],
					'limit'=>1,
					'joins'=>[
						'LEFT JOIN'=>[
							'User'=>'User.id = UserSession.Userid',
							'UserAdmin'=>'UserAdmin.Userid = UserSession.Userid',
						],
					],
				])[0] ?? NULL;
				return !empty($session['User.id']) && !empty($session['UserAdmin.id']);
			} catch(Throwable $throwable) {
				return FALSE;
			}
		}

		public function displayErrorToAdmin($args) {
			$error = $args['error'];
			$stack_trace = $args['stack_trace'];
			$localhost = ($_SERVER['HTTP_HOST'] ?? '') === 'localhost' && ($_SERVER['SERVER_NAME'] ?? '') === 'localhost';
			$show_errors = $localhost || ($args['admin'] ?? $this->IsSignedInAdmin());

			if($show_errors) {
				$utf8_characters = $this->handler->cleanser->utf8_characters ?? new UTF8Characters();
				$charset = $utf8_characters->SystemCharSet();
				print("ERROR : <BR><BR>");
				print('<PRE>');
				print(htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, $charset));
				
				print(PHP_EOL);
				print(htmlspecialchars(print_r($stack_trace, TRUE), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, $charset));
			#	print_r(debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));
				
				print('</PRE>');
				
				return TRUE;
			}
			
			return FALSE;
		}
	}

?>