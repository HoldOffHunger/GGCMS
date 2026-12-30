<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			Screens a password a user has chosen against Have I Been Pwned's
			breach corpus (J-689).  Ben, 18 Dec 2026: "when users in GGCMS
			change or set their password, it gets checked against the
			compromised list ... the abstract global config has options for
			both and we just set it to prevention instead of warn on all our
			sites".

			The site's CompromisedPasswordPolicy() decides what happens:
				off      no check, and no network call at all;
				warn     the password is accepted, with a notice;
				prevent  the password is refused, and the user picks another.
			A site whose globals don't say gets 'prevent'.

			Only the first five hex characters of the password's SHA-1 leave
			the server (k-anonymity): HIBP answers with every suffix it knows
			under that prefix, and the match is made here.  The password and
			its full hash never leave.  Add-Padding asks HIBP to pad the answer
			with fake suffixes counted 0, so the answer's size says nothing
			about the prefix either; those rows are ignored.

			If HIBP can't be reached, or answers in a shape we don't expect,
			the password is allowed and the failure logged (Ben, 18 Dec 2026):
			a breach-service outage must not lock anyone out.

			Call Screen() wherever a user's chosen password is accepted, before
			it is hashed.  On 19 Dec 2026 there is no such place in GGCMS:
			accounts are made by Google sign-in, which has no password, and no
			page sets or changes one.  J-294's password pages are to call it.
		*/

	class BreachedPasswords {
		public const POLICIES = ['off', 'warn', 'prevent'];
		public const DEFAULT_POLICY = 'prevent';
		public const RANGE_URL = 'https://api.pwnedpasswords.com/range/';
		public const PREFIX_LENGTH = 5;

		public $policy;
		public $fetcher;
		public $handler;

			// __construct()
			// 'globals' (a site's globals object) or 'policy' (a string) give the
			// policy; 'fetcher' replaces the HTTP call, for tests; 'handler'
			// gives issue logging.
		public function __construct($args = []) {
			$this->handler = $args['handler'] ?? NULL;
			$globals = $args['globals'] ?? ($this->handler->globals ?? NULL);
			$policy = $args['policy'] ?? NULL;

			if($policy === NULL && $globals && method_exists($globals, 'CompromisedPasswordPolicy')) {
				$policy = $globals->CompromisedPasswordPolicy();
			}

			$this->policy = $this->NormalisePolicy($policy);
			$this->fetcher = $args['fetcher'] ?? [$this, 'FetchRange'];
		}

			// NormalisePolicy()
			// Anything that isn't off, warn or prevent is the default, prevent.
			// Tests: BreachedPasswordsTest::testPolicyComesFromTheSiteOrTheDefault()
		public function NormalisePolicy($policy) {
			$policy = strtolower(trim((string)$policy));

			return in_array($policy, self::POLICIES, TRUE) ? $policy : self::DEFAULT_POLICY;
		}

			// Screen()
			// 'password' => the plaintext a user has chosen.
			// Returns 'result' (allow, warn or block), 'count' (times seen in
			// breaches, NULL when not checked), 'checked' (TRUE when HIBP
			// answered) and 'message' (for the user; empty when allowed).
			// Tests: BreachedPasswordsTest
		public function Screen($args) {
			$password = (string)$args['password'];

			if($this->policy === 'off') {
				return $this->Result(['result'=>'allow', 'count'=>NULL, 'checked'=>FALSE]);
			}

			$count = $this->BreachCount(['password'=>$password]);

			if($count === NULL) {
				return $this->Result(['result'=>'allow', 'count'=>NULL, 'checked'=>FALSE]);		# fail open: already logged
			}

			if($count < 1) {
				return $this->Result(['result'=>'allow', 'count'=>0, 'checked'=>TRUE]);
			}

			return $this->Result([
				'result'=>$this->policy === 'warn' ? 'warn' : 'block',
				'count'=>$count,
				'checked'=>TRUE,
			]);
		}

		public function Result($args) {
			$args['message'] = $this->Message($args);

			return $args;
		}

			// Message()
			// J-688's wording.  HIBP's number counts sightings in breach data,
			// not separate breaches, so it says "times".
		public function Message($args) {
			$count = $args['count'];

			if($args['result'] === 'block') {
				return 'This password has been seen ' . number_format($count) . ' ' . ($count === 1 ? 'time' : 'times') . ' in data breaches; please choose another.';
			}

			if($args['result'] === 'warn') {
				return 'This password has been seen ' . number_format($count) . ' ' . ($count === 1 ? 'time' : 'times') . ' in data breaches. It was accepted, but we recommend choosing another.';
			}

			return '';
		}

			// BreachCount()
			// Times HIBP has seen this password, 0 if never, NULL if HIBP
			// couldn't say.  Only the five-character prefix is handed on.
			// Tests: BreachedPasswordsTest::testOnlyThePrefixIsSent()
		public function BreachCount($args) {
			$hash = strtoupper(sha1((string)$args['password']));
			$prefix = substr($hash, 0, self::PREFIX_LENGTH);
			$suffix = substr($hash, self::PREFIX_LENGTH);

			$body = call_user_func($this->fetcher, $prefix);

			if(!is_string($body) || !strlen($body)) {
				$this->LogIssue([
					'issuetype'=>'Breached Password Check Unavailable',
					'description'=>'Have I Been Pwned could not be reached; a chosen password was allowed unchecked.',
				]);
				return NULL;
			}

			$counts = $this->ParseRange(['body'=>$body]);

			if($counts === NULL) {
				$this->LogIssue([
					'issuetype'=>'Breached Password Check Unreadable',
					'description'=>'Have I Been Pwned answered in a shape the range API does not document; a chosen password was allowed unchecked.',
				]);
				return NULL;
			}

			return $counts[$suffix] ?? 0;
		}

			// ParseRange()
			// "SUFFIX:COUNT" lines, the suffix 35 hex characters.  NULL if any
			// line is anything else, so a changed API can't be misread as "not
			// breached" without a log saying so.  Padding rows count 0.
			// Tests: BreachedPasswordsTest::testAnUnexpectedAnswerFailsOpen()
		public function ParseRange($args) {
			$counts = [];

			foreach(preg_split('/\r\n|\n|\r/', trim($args['body'])) as $line) {
				if(!preg_match('/^([0-9A-F]{35}):(\d+)$/', $line, $match)) {
					return NULL;
				}

				$count = (int)$match[2];
				if($count > 0) {
					$counts[$match[1]] = $count;
				}
			}

			return $counts;
		}

			// FetchRange()
			// The one outbound call: the prefix, nothing else.  FALSE on any
			// failure.
		public function FetchRange($prefix) {
			if(!preg_match('/^[0-9A-F]{5}$/', $prefix) || !function_exists('curl_init')) {
				return FALSE;
			}

			$curl = curl_init(self::RANGE_URL . $prefix);
			curl_setopt_array($curl, [
				CURLOPT_RETURNTRANSFER=>TRUE,
				CURLOPT_TIMEOUT=>10,		# as Google.php; about 2s a call from int, and a password is set rarely
				CURLOPT_CONNECTTIMEOUT=>5,
				CURLOPT_HTTPHEADER=>['Add-Padding: true'],
				CURLOPT_USERAGENT=>'GGCMS-password-screen',
			]);
			$response = curl_exec($curl);
			$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

			if($response === FALSE || $status !== 200) {
				return FALSE;
			}

			return $response;
		}

		public function LogIssue($args) {
			if(isset($this->handler->issue_logging)) {
				return $this->handler->issue_logging->createLog($args);
			}

			error_log('GGCMS ' . $args['issuetype'] . ': ' . $args['description']);
			return FALSE;
		}
	}

?>
