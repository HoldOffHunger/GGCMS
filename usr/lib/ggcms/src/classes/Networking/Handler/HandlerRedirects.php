<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Handler's redirect-and-repair stage: every check that looks at a
		request and answers "redirect", "repair and carry on", or "nothing
		to do".  Moved out of Handler on 28 September 2026, when it was two
		fifths of that file -- the part that grows, since there is always a
		new way to mangle a URL.  Logic only: every property it reads or
		sets is still Handler's, reached through $this->handler.
	*/

	class HandlerRedirects {
		public $handler;
		
		public function __construct($args) {
			$this->handler = $args['handler'];
		}
		
		public function handleImageRedirect() {
			$url_pieces = explode('/', $_SERVER['REQUEST_URI']);
			
			if(count($url_pieces) > 2) {
				$last_piece = end($url_pieces);		# [-1] is a key named -1 in PHP, not the last item
				$first_piece = $url_pieces[1];
				
				if($first_piece === 'image' && strlen($last_piece) === 0) {	# are you searching for a directory like example.com/image/blahblahblablhablh/1/2/3/ ?  Then come along!
					return $this->imageRedirect();
				}
			}
			
			return FALSE;
		}
		
		public function imageRedirect() {
			$this->handler->redirect_url = '/image.php';
			return $this->handleRedirect();
		}
		
		public function handleMailTo() {
			$possible_mailto = substr($_SERVER['REQUEST_URI'], 0, 8);
			
			if($possible_mailto === '/mailto:') {
				$good_mailto = substr($_SERVER['REQUEST_URI'], 1);
				
				$this->handler->redirect_url = $good_mailto;
				return $this->handleRedirect();
			}
			
			return FALSE;
		}
		
		public function handleLinuxUserRedirect() {
			$protocol_check_2char = mb_substr($_SERVER['REQUEST_URI'], 0, 2);
			
			if($protocol_check_2char === '/~') {
				$redirect_url = '/';
				
				$this->handler->redirect_url = $redirect_url;
				return $this->handleRedirect();
			}
			
			return FALSE;
		}
		
		public function handleCopyPasteErrorRedirect() {
			$protocol_check_4char = mb_substr($_SERVER['REQUEST_URI'], 0, 4);
			$protocol_check_5char = mb_substr($_SERVER['REQUEST_URI'], 0, 5);
			
			if($protocol_check_4char === '/ftp' || $protocol_check_5char === '/http') {
				$redirect_url = '/';
				
				$this->handler->redirect_url = $redirect_url;
				return $this->handleRedirect();
			}
			
			return FALSE;
		}
		
		public function handleGitRedirect() {
			$new_url_pieces = explode('/', mb_strtolower($_SERVER['REQUEST_URI'], 'utf-8'));
			
			if(strlen($new_url_pieces[1]) === 0) {
				return FALSE;
			}
			
			$possible_git_piece = $new_url_pieces[1];
			
			$git_hash = [
				'git'=>TRUE,
				'.git'=>TRUE,
			];
			
			if(!$git_hash[$possible_git_piece]) {
				return FALSE;
			}
			
			$redirect_url = $this->handler->version->GetOpenSourceURL();
			$this->handler->redirect_url = $redirect_url;
			return $this->handleRedirect();
		}
		
		// RequestPath()
		// Tests: HandlerRedirectsTest::testRequestPath()
		// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
		/*
			REQUEST_URI is a path for an ordinary browser request, but a proxy
			sending an absolute-form request -- "GET http://host/path HTTP/1.1",
			which is legal under RFC 7230 -- puts the WHOLE URL in it.

			Concatenating that onto the domain produced
			http://www.example.comhttp://www.example.com/path, the client
			followed it, and every hop prefixed the domain again.  Each hop was
			a brand-new URL, so nothing could ever be cached and every one cost
			a full render.  95% of all traffic to this host was that loop.

			This returns a path, always, whichever form arrived.
		*/

		public function RequestPath() {
			$request_uri = $_SERVER['REQUEST_URI'];

			if(preg_match('#\A[a-zA-Z][a-zA-Z0-9+.-]*://#', $request_uri)) {
				$path = parse_url($request_uri, PHP_URL_PATH);
				$query = parse_url($request_uri, PHP_URL_QUERY);

				$request_uri = strlen($path) ? $path : '/';

				if(strlen($query)) {
					$request_uri .= '?' . $query;
				}
			}

			/*
				A URL may carry only one '?'.  Every later one is a separator
				that should have been '&' -- something appended a parameter to
				a URL that already had a query string, producing

					view.pdf?mobilefriendly=1?mobilefriendly=1?action=...

				which was a steady source of 500s.  Repairing it here means a
				malformed link is understood rather than refused, which is what
				this class is for.
			*/

			$query_pieces = explode('?', $request_uri);

			if(count($query_pieces) > 2) {
				$request_uri = $query_pieces[0] . '?' . implode('&', array_slice($query_pieces, 1));
			}

			if(strlen($request_uri) === 0 || $request_uri[0] !== '/') {
				$request_uri = '/' . $request_uri;
			}

			return $request_uri;
		}

			// VisitorScheme()
			// Tests: HandlerRedirectsTest::testRedirectsKeepIntsAddress()
			/*
				The scheme a redirect sends the visitor back on: the
				connection's, except on int's .localhost address, where it's
				the visitor's own as Domain read it (J-705).  A property, not a
				Domain method, since tests hand in a plain object.
			*/
		
		public function VisitorScheme() {
			$scheme = $this->handler->domain->address_scheme ?? '';
			
			if($scheme !== '') {
				return $scheme . '://';
			}
			
			return $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
		}
		
		public function handleUndesirableParameters() {
			if($_GET['stopredirect']) {		# already redirected once; never chain
				return FALSE;
			}

			if($_GET['fbclid']) {
				$redirect_url = $this->VisitorScheme();
				
				$redirect_url .= $this->handler->domain->primary_domain_lowercased . ($this->handler->domain->address_suffix ?? '');
				
				$redirect_url .= $this->RequestPath();
				
				$redirect_url = preg_replace('/fbclid=[A-Za-z0-9_%-]+[\&]*/', '', $redirect_url);
				$redirect_url = preg_replace('/\?$/', '', $redirect_url);
				
				#print($redirect_url);
				$this->handler->redirect_url = $redirect_url;
				return $this->handleRedirect();
			}
			
			if(preg_match('/\?$/', $_SERVER['REQUEST_URI'])) {
				$redirect_url = $this->VisitorScheme();
				
				$redirect_url .= $this->handler->domain->primary_domain_lowercased . ($this->handler->domain->address_suffix ?? '');
				
				$redirect_url .= $this->RequestPath();
				
				$redirect_url = preg_replace('/\?$/', '', $redirect_url);
				
				#print($redirect_url);
				$this->handler->redirect_url = $redirect_url;
				return $this->handleRedirect();
			}
			
			return FALSE;
		}
		
		public function handleMatchingCodeRedirect() {
			$request_path = explode('?', $this->RequestPath(), 2)[0];

				# J-37: for view.brf and the other formats, the code is the
				# piece before the script, as it is for the HTML page.
			if($this->FormatScriptForRedirect() !== '' && preg_match('#/view\.[A-Za-z0-9]+$#', $request_path)) {
				$request_path = substr($request_path, 0, strrpos($request_path, '/') + 1);
			}

			$path = pathinfo($request_path, PATHINFO_FILENAME);
			
			$new_url_pieces = explode('/', $path);
			$last_piece = array_pop($new_url_pieces);
			$current_code = array_pop($new_url_pieces);
			
			$full_code_pieces = explode('/', $path);
			$fullest_code = implode('/', $full_code_pieces);
			unset($full_code_pieces[-1]);
			$near_fullest_code = implode('/', $full_code_pieces);
			
			if($this->handleCodeRedirect(['code'=>$fullest_code])) {
				return TRUE;
			}
			
			if($this->handleCodeRedirect(['code'=>$near_fullest_code])) {
				return TRUE;
			}
			
			if($this->handleCodeRedirect(['code'=>$last_piece])) {
				return TRUE;
			}
			
			if($this->handleCodeRedirect(['code'=>$current_code])) {
				return TRUE;
			}
			
			return FALSE;
		}
		
		public function handleCodeRedirect($args) {
			$code = $args['code'];

			if(strlen($code) !== 0) {
				$sql = 'SELECT Assignment.id, Assignment.Childid FROM Entry ';
				$sql .= 'JOIN Assignment ON Entry.id = Assignment.Childid ';
				$sql .= 'WHERE Entry.Code = ? ';
				$sql .= 'ORDER BY Assignment.id LIMIT 25 ';

				$sql_args = [$code];

				$assignments = $this->handler->db_access->RunQuery(['sql'=>$sql, 'args'=>$sql_args]);

				if(!$assignments || !$assignments[0] || !$assignments[0]['id']) {
					return FALSE;
				}

					/*
						One entry of that name is the entry that was meant.
						Several are a question.  EarthFluent has a lesson
						called patterns-who-is-doing-it-part-2 in every
						course, and whichever the database handed back
						first was answered: /french/patterns/...-part-7/,
						which French does not have, showed the Spanish
						lesson.  So each is built and the address chooses.
					*/

				$chosen = 0;

				if(count($assignments) > 1) {
					$urls = [];

					foreach($assignments as $assignment) {
						$urls[] = $this->AssignmentAddress(['assignmentid'=>(int)$assignment['id']]);
					}

					$chosen = $this->MatchingCodeChoice([
						'request_uri'=>(string)$_SERVER['REQUEST_URI'],
						'urls'=>$urls,
						'entries'=>array_map(function($assignment) { return (int)$assignment['Childid']; }, $assignments),
					]);

					if($chosen === NULL) {
						return FALSE;
					}
				}

				$redirect_url = $this->BuildRedirect(['permalink_id'=>(int)$assignments[$chosen]['id'], 'assignment'=>$assignments[$chosen],
					'legacy_code'=>TRUE]);

				if($redirect_url) {
					$this->handler->redirect_url = $redirect_url;
					return $this->handleRedirect();
				}
			}

			return FALSE;
		}

			// MatchingCodeChoice()
			// Tests: HandlerRedirectsTest::testMatchingCodeChoice()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
			/*
				Which of several entries sharing a code an address meant.

				The one whose own address shares the most of what was asked
				for: /spanish/nouns-animals-part-1/ means the Spanish lesson
				of that name and no other course's.

				Where the best of them are level and are different entries,
				it turns on whether the address said anything they do not.
				/french/patterns/that-lesson/ names French, and none of the
				level candidates is under French: the page asked for does
				not exist, NULL says so, and a 404 is the true answer where
				another course's lesson is not.  A bare /that-lesson/ names
				nothing else, so nothing is contradicted, and the first is
				answered as it always was.

				Level addresses of one entry are the same page filed twice,
				and the first is as good as any.
			*/

		public function MatchingCodeChoice($args) {
			$asked = $this->AddressSegments(['address'=>$args['request_uri']]);

			$best = -1;
			$chosen = [];

			foreach($args['urls'] as $index => $url) {
				if(!strlen((string)$url)) {
					continue;
				}

				$score = count(array_intersect($asked, $this->AddressSegments(['address'=>$url])));

				if($score > $best) {
					$best = $score;
					$chosen = [$index];
				} elseif($score === $best) {
					$chosen[] = $index;
				}
			}

			if(!$chosen) {
				return NULL;
			}

			$entries = [];

			foreach($chosen as $index) {
				$entries[(int)$args['entries'][$index]] = TRUE;
			}

			if(count($entries) === 1) {
				return $chosen[0];
			}

			$named = [];

			foreach($chosen as $index) {
				$named = array_merge($named, $this->AddressSegments(['address'=>$args['urls'][$index]]));
			}

			return array_diff($asked, $named) ? NULL : $chosen[0];
		}

			/*
				Where an assignment sits, as an address: the codes from the
				top of the tree down to it.  Walked a parent at a time,
				through each parent's own first assignment, and no deeper
				than a tree here goes.  Used only to compare candidates, so
				it wants nothing but the database.
			*/

		public function AssignmentAddress($args) {
			$codes = [];

			$sql = 'SELECT Entry.Code, Assignment.Parentid FROM Assignment ';
			$sql .= 'JOIN Entry ON Entry.id = Assignment.Childid ';

			$row = $this->handler->db_access->RunQuery(['sql'=>$sql . 'WHERE Assignment.id = ? ', 'args'=>[(int)$args['assignmentid']]]);

			for($depth = 0; $depth < 12 && $row && $row[0]; $depth++) {
				if(strlen((string)$row[0]['Code'])) {
					array_unshift($codes, $row[0]['Code']);
				}

				if((int)$row[0]['Parentid'] <= 0) {
					break;
				}

				$row = $this->handler->db_access->RunQuery([
					'sql'=>$sql . 'WHERE Assignment.Childid = ? ORDER BY Assignment.id LIMIT 1 ',
					'args'=>[(int)$row[0]['Parentid']],
				]);
			}

			return $codes ? '/' . implode('/', $codes) . '/' : '';
		}

			/*
				An address as the names it walks through: no host, no query,
				no script.
			*/

		public function AddressSegments($args) {
			$path = (string)parse_url((string)$args['address'], PHP_URL_PATH);

			return array_values(array_unique(array_filter(explode('/', $path), function($segment) {
				return strlen($segment) && !preg_match('/\.[a-z0-9]+$/i', $segment);
			})));
		}

		public function handleMisplacedScriptRedirect() {
			$new_url_pieces = explode('/', $_SERVER['REQUEST_URI']);
			$possible_script = array_pop($new_url_pieces);
			
			if($possible_script === '') {
				$possible_script = array_pop($new_url_pieces);
			}
			
			$possible_script = parse_url($possible_script, PHP_URL_PATH);
			
			$filename = pathinfo($possible_script, PATHINFO_FILENAME); // returns 'filename' for 'filename.md'

				# J-37: view.brf, view.sgml and the rest are view.php in another
				# format, not a misplaced script.  Turning them into view.php
				# sent a reader asking for Braille to the HTML page.  At the root,
				# /view.pdf has no entry to keep a format for, and still goes home.
			if($filename === 'view' && $this->FormatScriptForRedirect() !== '' && count(array_filter($new_url_pieces, 'strlen')) > 0) {
				return FALSE;
			}

			if(is_file(GGCMS_DIR . '/scripts/' . $filename . '.php') || is_file(GGCMS_DIR . '/scripts/' . $possible_script)) {
				if($possible_script === 'view.php') {
					$possible_script = '';
				}
				
				$possible_script_extension = pathinfo($this->handler->script_name, PATHINFO_EXTENSION);
				if(strlen($possible_script_extension) === 0) {
					$possible_script .= '.php';
				}
				
				$new_url = implode('/', $new_url_pieces) . '/' . $possible_script;
				
				if($new_url === $_SERVER['REQUEST_URI']) {
					$possible_script = basename($new_url, '.' . $possible_script_extension);
					$new_url = implode('/', $new_url_pieces) . '/' . $possible_script . '.php';
			#		die("BT:!" . $new_url);
				}
				
				if($new_url === $_SERVER['REQUEST_URI']) {
					return FALSE;
				}
				$this->handler->redirect_url = $new_url;
	#			die($this->redirect_url);
				return $this->handleRedirect();
			}
			
			return FALSE;
		}
		
		public function handleScriptRedirect() {
			if($this->handler->script->script->redirect_script) {
				$redirect_url .= $this->VisitorScheme();
				
				$redirect_url .= $this->handler->domain->primary_domain_lowercased . ($this->handler->domain->address_suffix ?? '');
				
				if(isset($this->handler->script->script->redirect_base)) {
					$redirect_url .= $this->handler->script->script->redirect_base;
				} else {
					$new_url_pieces = explode('/', $_SERVER['REQUEST_URI']);
					array_pop($new_url_pieces);
					$redirect_url .= implode('/', $new_url_pieces);
					
					$redirect_url .= '/' . $this->handler->script->script->redirect_script . '.php';
				}
				
				if($this->handler->script->script->redirect_action) {
					$redirect_url .= '?action=' . $this->handler->script->script->redirect_action;
				}
				
				if($this->handler->script->script->redirect_query) {
					if($this->handler->script->script->redirect_action) {
						$redirect_url .= '&';
					} else {
						$redirect_url .= '?';
					}
					$redirect_url .= $this->handler->script->script->redirect_query;
				}
				
				$this->handler->redirect_url = $redirect_url;
				
			#	print("BT: REDIR!");
			#	print($this->redirect_url);
			#	die("soy");
				
				return $this->handleRedirect();
			}
			
			return FALSE;
		}
		
		public function handleMultipleSlashesRedirect() {
			/*
				Test the normalised path, not REQUEST_URI.  An absolute-form
				request URI always contains "//" -- inside "http://" -- so this
				guard passed for every proxy request, the handler rebuilt the
				identical URL, and returned a 302 to the address already being
				requested.  The client asked again, forever.
			*/

			if(!preg_match("/\/\//", $this->RequestPath())) {
				return FALSE;
			}
			
			$redirect_url = '';
			
			$redirect_url .= $this->VisitorScheme();
			
			$redirect_url .= $this->handler->domain->primary_domain_lowercased . ($this->handler->domain->address_suffix ?? '');
			
			$new_dir = $this->RequestPath();
			$new_dir = preg_replace("/[\/]+/", '/', $new_dir);
			
			$redirect_url .= $new_dir;
			
			$this->handler->redirect_url = $redirect_url;
			
		#	print("REDIRE!" . $redirect_url . "|");
		#	die("BT:");
			
			return $this->handleRedirect();
		}
		
			/*
				A path is an entry-graph walk rather than a directory, so
				/a/b/c/convertspelling.php and /convertspelling.php run the same
				script.  For a script that reads nothing out of the walk, every
				depth is one page wearing an unlimited number of URLs -- duplicate
				content to a crawler, and a separate file in the page cache for
				every path a crawler invents.

				ForceCanonicalLink() names the directory the script's real URL
				lives in, '/' being the document root.  Absent means disabled,
				which is every script until its own config says otherwise, so
				this costs nothing anywhere it has not been turned on.

				302 rather than 301 on purpose.  A 301 is cached by the browser
				indefinitely and a wrong value cannot be withdrawn afterwards.

				Docs/Triage.md, "Canonical-path normalisation", carries the
				warning that goes with this: the page cache must hold the
				canonical form only.  Caching both forms is what produced the
				unbounded-unique-URL outage.  A path already sitting in the cache
				tree is also served by .htaccess before PHP starts, so turning
				this on for a script does nothing for the URLs already cached
				under it until those are purged.
			*/

		public function handleForceCanonicalLinkRedirect() {
			$canonical_directory = $this->ForceCanonicalLink_Directory();

			if(!strlen($canonical_directory)) {
				return FALSE;
			}

			if($_SERVER['REQUEST_METHOD'] !== 'GET') {
				return FALSE;		# a 302 would discard the body
			}

			$request_pieces = explode('?', $this->RequestPath());
			$request_path = $request_pieces[0];
			$request_query = count($request_pieces) > 1 ? $request_pieces[1] : '';

			$path_pieces = explode('/', $request_path);
			$script_segment = $path_pieces[count($path_pieces) - 1];

			if(!strlen($script_segment)) {
				return FALSE;		# a directory URL names no script to move
			}

			$canonical_path = $canonical_directory . $script_segment;

			if($canonical_path === $request_path) {
				return FALSE;
			}

			$redirect_url = '';

			$redirect_url .= $this->VisitorScheme();

			$redirect_url .= $this->handler->domain->primary_domain_lowercased . ($this->handler->domain->address_suffix ?? '');
			$redirect_url .= $canonical_path;

			if(strlen($request_query)) {
				$redirect_url .= '?' . $request_query;
			}

			$this->handler->redirect_url = $redirect_url;

				/*
					Returned rather than discarded.  handleRedirect() answers
					FALSE when its own guard finds the target is the address
					already being served, and the caller must then carry on
					serving the page rather than returning a blank response.
				*/

			return $this->handleRedirect();
		}

			/*
				An absent config object, an absent method and an empty string all
				mean disabled.  Construct_Dictionaries_Wanted() is the pattern.

				The whole handler is reachable from config rather than only its
				value: a domain that needs a rule instead of a constant overrides
				ForceCanonicalLink() itself and reads what it needs off the
				handler it is passed.
			*/

		public function ForceCanonicalLink_Directory() {
			if(!isset($this->handler->abstractglobals->script)) {
				return '';
			}

			if(!is_object($this->handler->abstractglobals->script)) {
				return '';
			}

			if(!method_exists($this->handler->abstractglobals->script, 'ForceCanonicalLink')) {
				return '';
			}

			$canonical_directory = $this->handler->abstractglobals->script->ForceCanonicalLink([
				'handler'=>$this->handler,
			]);

				//  Tested for truth rather than length: a config is at liberty to
				//  answer NULL or FALSE for disabled, and strlen(NULL) is
				//  deprecated in PHP 8.1 and fatal after it.

			if(!$canonical_directory) {
				return '';
			}

				//  A directory, so that the script name appends cleanly to it.

			if(substr($canonical_directory, -1) !== '/') {
				$canonical_directory .= '/';
			}

			return $canonical_directory;
		}

			// handleBadLinkRedirect()
			// Tests: HandlerRedirectsTest::testHandleBadLinkRedirect(), HandlerRedirectsTest::testHandleBadLinkRedirectLeavesNamedEntries()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
		public function handleBadLinkRedirect() {	// handles, i.e., "website.com/page)" or "website.com/page)."
			if($_GET['stopredirect']) {		// don't allow multiple redirects
				return FALSE;
			}
			
			$trimmed_url = trim(urldecode($_SERVER['REQUEST_URI']));
				
				/*
					nginx gives every dotless path a trailing slash before the
					engine sees it (ggcms_needs_slash), so "/people)" arrives as
					"/people)/", whose last character is the slash, and it 404ed.
					Look past one trailing slash, and keep it.  What counts as
					bad is cleanseURL()'s to say: this kept a copy of its table.
				*/
			
			$trailing_slash = (strlen($trimmed_url) > 1 && substr($trimmed_url, -1) === '/') ? '/' : '';
			$candidate = $trailing_slash ? substr($trimmed_url, 0, -1) : $trimmed_url;
			
			$new_url = $this->cleanseURL(['url'=>$candidate]);
			
				/*
					A path that already names published entries is not a bad
					link, whatever it ends in.  Counted on 4 October 2026: 926
					of revoltlink's entry codes end in a bracket --
					action-against-poisoning-(aap) -- as do 23 of
					copyleftlicense's, and ten codes across the sites end in an
					apostrophe.  Stripping the last character repaired every one
					of those pages into a 404, and the page-cache warmer refused
					them all because it was rendering exactly what production
					served.

					Asked only when there is something to strip, so an ordinary
					request never pays for it, and only of a path with no query
					string -- with one, the end being stripped is the query's.
				*/
			
			if(($new_url !== $candidate) && (strpos($candidate, '?') === FALSE) && $this->handler->entry_path_handler->EntryPathNamesEntries()) {
				return FALSE;
			}
			
			if($new_url !== $candidate) {
				$redirect_url = '';
				
				$redirect_url .= $this->VisitorScheme();
				
				$redirect_url .= $this->handler->domain->primary_domain_lowercased . ($this->handler->domain->address_suffix ?? '');
				
				$redirect_url .= $new_url . $trailing_slash;
				
				$query = parse_url($redirect_url, PHP_URL_QUERY);
				
				// Returns a string if the URL has parameters or NULL if not
				if ($query) {
					$redirect_url .= '&stopredirect=1';
				} else {
					$redirect_url .= '?stopredirect=1';
				}				
				
			#	print($redirect_url);
				
				$this->handler->redirect_url = $redirect_url;
				
				return $this->handleRedirect();
			}
			
			#print($last_chars);
			
			return FALSE;
		}
		
			// badEndingCharacters()
			// Tests: HandlerRedirectsTest::testBadEndingCharacters()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
		public function badEndingCharacters() {
			return [
				1=>[
					'.'=>TRUE,
					')'=>TRUE,
					']'=>TRUE,
					'}'=>TRUE,
					'\''=>TRUE,
					'"'=>TRUE,
					'\''=>TRUE,
				],
				2=>[
					'.)'=>TRUE,
					').'=>TRUE,
					'.]'=>TRUE,
					'].'=>TRUE,
					'.}'=>TRUE,
					'}.'=>TRUE,
					'".'=>TRUE,
					'\'.'=>TRUE,
				],
			];
		}

			// cleanseURL()
			// Tests: HandlerRedirectsTest::testCleanseURL()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
		public function cleanseURL($args) {
			$max_depth = 10;
			
			if(array_key_exists('maxdepth', $args)) {
				$max_depth = $args['maxdepth'];		# recursion protection
				#print("BT: set max depth" . $max_depth . "|\n\n");
			}
			
			$url = $args['url'];
			
			$last_1_char = mb_substr($url, -1, 1);
			$last_2_chars = mb_substr($url, -2, 2);
			
			$bad_chars = $this->badEndingCharacters();
			
			$triggered = FALSE;
			
			$new_url = $url;

				/*
					Two characters or one, never both.  Every two-character
					ending also ends in a one-character one -- ".)" ends in ")"
					-- so testing both cut three characters, and
					"/some/page.)" became "/some/pag".
				*/
			
			if($bad_chars[2][$last_2_chars]) {
				$triggered = TRUE;
				
				$new_url = substr($new_url, 0, -2);
			} elseif($bad_chars[1][$last_1_char]) {
				$triggered = TRUE;
			
			#	while($new_url
					# and then something!!!!!
				$new_url = substr($new_url, 0, -1);
			}

			if($triggered && $max_depth !== 0) {
				$max_depth--;
				return $this->cleanseURL([
					'maxdepth'=>$max_depth,
					'url'=>$new_url,
				]);
			}

			return $new_url;
		}
		
		public function handleReservedCodeRedirect() {
			foreach($this->ReservedCodeCandidates(['request_uri'=>$this->RequestPath()]) as $reserved_code) {
				if($this->handleEntryCodeReservation(['reserved_code'=>$reserved_code])) {
					return TRUE;
				}
			}

			return FALSE;
		}

			// ReservedCodeCandidates()
			// Tests: HandlerRedirectsTest::testReservedCodeCandidates()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
			/*
				The codes a request may have been reserved under, in the order
				to ask for them: the whole path first, and a bare code only
				when no path matched.

				The bare code used to be asked for first -- pathinfo()'s
				filename of "dutch/nouns-part-1/" is "nouns-part-1", folders
				gone -- and a bare code is not one entry's.  EarthFluent's
				thirteen courses each have a lesson of every code, so the old
				address of the Dutch lesson found the reservation of the
				Chinese one, and served it.  The path is the entry's own.
			*/

			// A reservation holds the code as it was saved, so /people/mariel-cristina-støen is stored with its ø, while the request
			// arrives as st%C3%B8en, and an apostrophe may arrive as %27.  The decoded path is asked for first, then the path as sent
			// (J-554: the codes latinized that day were found only when their old letters came unencoded)
		public function ReservedCodeCandidates($args) {
			$path = explode('?', $args['request_uri'], 2)[0];
			$decoded_path = rawurldecode($path);

			$candidates = $this->ReservedCodeCandidates_ForPath(['path'=>$decoded_path]);

			if($decoded_path !== $path) {
				$candidates = array_merge($candidates, $this->ReservedCodeCandidates_ForPath(['path'=>$path]));
			}

			return array_values(array_unique($candidates));
		}

		public function ReservedCodeCandidates_ForPath($args) {
			$url_pieces = explode('/', $args['path']);
			unset($url_pieces[0]);
			$full_code = implode('/', $url_pieces);

			$full_code_without_extension = pathinfo($full_code, PATHINFO_FILENAME);

			$alternate_short_reserved_code = $url_pieces[count($url_pieces) - 1];
			unset($url_pieces[count($url_pieces)]);

			$short_reserved_code = end($url_pieces);
			$full_reserved_code = implode('/', $url_pieces);

			$candidates = [$full_code, $full_reserved_code];

			if($full_code_without_extension !== $full_code) {
				$candidates[] = $full_code_without_extension;
			}

			$candidates[] = $short_reserved_code;
			$candidates[] = $alternate_short_reserved_code;

			return array_values(array_unique(array_filter($candidates, function($candidate) {
				return is_string($candidate) && strlen($candidate);
			})));
		}
		
		public function handleEntryCodeReservation($args) {
			$reserved_code = $args['reserved_code'];
			
			$reservation_record_args = [
				'type'=>'EntryCodeReservation',
				'definition'=>[
					'Code'=>$reserved_code,
				],
			];
			
			$reservation = $this->handler->db_access->GetRecords($reservation_record_args)[0] ?? NULL;
			if((int)($reservation['Assignmentid'] ?? 0) <= 0) {
				return FALSE;
			}
			
			$assignment_record_args = [
				'type'=>'Assignment',
				'definition'=>[
					'id'=>$reservation['Assignmentid'],
				],
			];
			
			$assignment = $this->handler->db_access->GetRecords($assignment_record_args)[0] ?? NULL;
			if(!$assignment) {
				return FALSE;
			}
			
			$redirect_url = $this->BuildRedirect(['assignment'=>$assignment, 'permalink_id'=>$assignment['id'], 'legacy_code'=>TRUE]);
			
			if($redirect_url) {
				$this->handler->redirect_is_move = TRUE;
				return $this->handleRedirect();
			}
		#	print($redirect_url);
			
		#	print($reserved_code);
		#	print($_SERVER['REQUEST_URI']);
		#	print("-->");
			return FALSE;
		}
		
		// RedirectsToSelf()
		// Tests: HandlerRedirectsTest::testRedirectsToSelf()
		// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
		/*
			A redirect whose target is the URL already being served is an
			infinite loop by construction.  One such loop produced 95% of all
			traffic to this host.  Scheme changes are exempt, so the plain HTTP
			to HTTPS upgrade still works.
		*/

		public function RedirectsToSelf($args) {
			$target = $args['url'];

			if(strlen($target) === 0) {
				return FALSE;
			}

			$current_scheme = ($_SERVER['HTTPS'] === 'on') ? 'https' : 'http';

			$target_scheme = parse_url($target, PHP_URL_SCHEME);
			$target_host = parse_url($target, PHP_URL_HOST);
			$target_path = parse_url($target, PHP_URL_PATH);
			$target_query = parse_url($target, PHP_URL_QUERY);

			if(!$target_scheme) {
				$target_scheme = $current_scheme;
			}

			if(!$target_host) {
				$target_host = $_SERVER['HTTP_HOST'];
			}

			if($target_scheme !== $current_scheme) {
				return FALSE;		# an upgrade, not a loop
			}

			if(strtolower($target_host) !== strtolower($_SERVER['HTTP_HOST'])) {
				return FALSE;
			}

			$current = $this->RequestPath();
			$current_pieces = explode('?', $current);
			$current_path = $current_pieces[0];
			$current_query = count($current_pieces) > 1 ? $current_pieces[1] : NULL;

			if(strlen($target_path) === 0) {
				$target_path = '/';
			}

			if($target_path !== $current_path) {
				return FALSE;
			}

			return ($target_query === $current_query);
		}

		/*
			A redirect that only corrects a URL on this host costs the visitor a
			round trip and this host two worker slots for one page view: a PHP
			boot to compute the Location, and another to answer the request that
			comes back.  Under prefork that is two of forty processes.

			Measured on 3 September 2026: 88% of requests were redirects.  Every
			junk path paid it twice over -- one boot to strip a trailing view.php,
			another to 404 -- and every shared permalink paid it too, which is the
			worst case, because a permalink is a link somebody meant to send.

			So repair instead.  Rewrite the request to what the redirect would
			have asked for and answer it now.  Construct_RepairQueryString has
			done exactly this for query strings since 2 September; this is the
			same move for paths, and keeps the same promise -- the arriving
			request is preserved beside the repaired one, never discarded.

			Only for a GET on this host and this scheme.  A 302 on a POST would
			discard the body, an http-to-https redirect is an upgrade rather than
			a correction, and another host is not ours to answer for.
		*/

		public function RepairInsteadOfRedirect($args) {
			$target = $args['url'];

			if(strlen($target) === 0) {
				return FALSE;
			}

				/*
					A moved entry is redirected, not repaired (Ben, 21 Dec 2026, J-554:
					"Redirect moved pages").  Its old code is in EntryCodeReservation and
					its new page is in the page cache, so the redirect costs one short PHP
					boot and nginx serves the rest without PHP, where a repair renders the
					whole page on every visit and caches nothing under the old address.
					The reader's address bar, bookmarks and search engines follow it too.
				*/

			if(!empty($this->handler->redirect_is_move)) {
				return FALSE;
			}

				/*
					A site whose configuration predates this feature has no such
					method, and repairing is what we want by default -- the same
					test RecordRelationEnabled makes, for the same reason.
				*/

			if(method_exists($this->handler->globals, 'RepairInsteadOfRedirecting')) {
				if(!$this->handler->globals->RepairInsteadOfRedirecting()) {
					return FALSE;
				}
			}

			if(($_SERVER['REQUEST_METHOD'] !== 'GET') && ($_SERVER['REQUEST_METHOD'] !== 'HEAD')) {
				return FALSE;		# a 302 would discard the body
			}

			if($this->handler->repair_count >= 3) {
				return FALSE;		# a correction that keeps needing correcting
			}

			$current_scheme = ($_SERVER['HTTPS'] === 'on') ? 'https' : 'http';

			$target_scheme = parse_url($target, PHP_URL_SCHEME);
			$target_host   = parse_url($target, PHP_URL_HOST);
			$target_path   = parse_url($target, PHP_URL_PATH);
			$target_query  = parse_url($target, PHP_URL_QUERY);

			if($target_scheme && ($target_scheme !== $current_scheme)) {
				return FALSE;		# an upgrade, not a correction
			}

			if($target_host && (strtolower($target_host) !== strtolower($_SERVER['HTTP_HOST']))) {
				return FALSE;		# another host answers for itself
			}

			if(strlen($target_path) === 0) {
				$target_path = '/';
			}

			return $this->RepairRequest([
				'path'=>$this->CanonicalTrailingSlash(['path'=>$target_path]),
				'query'=>$target_query,
			]);
		}

			// CanonicalTrailingSlash()
			// Tests: HandlerRedirectsTest::testRepairInsteadOfRedirect()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
			/*
				nginx's ggcms_needs_slash map, in the configuration repository's
				etc/nginx/sites-available/ggcms.conf: a path of one to six
				segments, none with a dot, and no trailing slash, is given one.
				A redirect goes back through nginx and gets it; a repair is
				answered here and never does, so it is given it here.  Change
				one, change both.
			*/
		
		public function CanonicalTrailingSlash($args) {
			$path = (string)$args['path'];
			
			if(preg_match('#^/([^./]+/){0,5}[^./]+$#', $path)) {
				return $path . '/';
			}
			
			return $path;
		}
		
		/*
			The arriving request is kept under _ORIGINAL names, exactly as
			Construct_RepairQueryString keeps $GLOBALS['_ORIGINALGET'], and kept
			only once so that a second repair does not overwrite what actually
			arrived with an intermediate guess.

			Everything derived from the path has to be derived again.  These are
			the constructor's path-dependent steps and no others: the domain, the
			cookie, the globals and the database connection do not change when a
			path does.
		*/

		public function RepairRequest($args) {
			$path  = $args['path'];
			$query = $args['query'];

			$uri = $path . (strlen($query) ? '?' . $query : '');

			if(!$this->handler->repair_count) {
				$this->handler->original_request_uri = $_SERVER['REQUEST_URI'];
				$this->handler->original_redirect_url = $_SERVER['REDIRECT_URL'];

				$GLOBALS['_ORIGINALREQUESTURI'] = $_SERVER['REQUEST_URI'];
				$GLOBALS['_ORIGINALREDIRECTURL'] = $_SERVER['REDIRECT_URL'];
			}

			$this->handler->repair_count++;
			$this->handler->repaired_to = $uri;

			$_SERVER['REDIRECT_URL'] = $path;
			$_SERVER['REQUEST_URI']  = $uri;
			$_SERVER['QUERY_STRING'] = strlen($query) ? $query : '';

			$repaired_get = [];
			parse_str($_SERVER['QUERY_STRING'], $repaired_get);
			$_GET = $repaired_get;

			$this->handler->Construct_Query();
			$this->handler->Construct_Action();
			$this->handler->Construct_ObjectsAndScripts();
			$this->handler->script_handler->Construct_ScriptName();
			$this->handler->script_handler->Construct_ScriptFileAndExtension();
			$this->handler->script_handler->Construct_ScriptClassname();
			$this->handler->script_handler->Construct_ScriptFormat();

			if($this->handler->script_name) {
				$this->handler->script_handler->Construct_ScriptLocation();
			}

				/*
					The script object was built for the old path.  Dropping it
					makes HandleRequest_Content build a fresh one.
				*/

			$this->handler->script = NULL;
			$this->handler->error_404 = NULL;

			return TRUE;
		}

		/*
			Every handler returns what this returns, because this does not
			always redirect.  RedirectsToSelf refuses a redirect to the
			address already being requested -- correctly, or the client would
			loop -- and a handler that reported success anyway stopped the
			chain with nothing written at all.
			
			That was an empty 200: no page, no error, no log line, and a
			crawler told the URL was fine.  An unpublished entry answered
			that way, which is how one stayed invisible for twenty-one
			months.  handleForceCanonicalLinkRedirect already returned this
			value; the other thirteen now do too.
		*/

		public function handleRedirect() {
			if($this->RedirectsToSelf(['url'=>$this->handler->redirect_url])) {
				$this->handler->redirect_url = '';

				return FALSE;
			}

				/*
					Collecting rather than sending.  RepairEntryPath asks the
					correction handlers what they would have redirected to,
					without letting them send it, so it can answer the request
					here instead.
				*/

			if($this->handler->collect_redirect) {
				return TRUE;
			}

				/*
					Before content, a correction on this host is answered rather
					than redirected to, and the chain carries on to serve it.
					FALSE here means 'not handled, keep going', which is exactly
					true -- the request has been corrected, not answered.
				*/

			if($this->handler->before_content && $this->RepairInsteadOfRedirect(['url'=>$this->handler->redirect_url])) {
				$this->handler->redirect_url = '';

				return FALSE;
			}

			if($this->handler->redirect_url) {
				if($this->handler->globals->UseHeaderRedirects()) {
					if(!empty($this->handler->redirect_is_move)) {
						header('Location: ' . $this->handler->redirect_url, TRUE, 301);	# moved for good
					} else {
						header('Location: ' . $this->handler->redirect_url);
					}
				} else {
					http_response_code(200);	// "OK" (success)
					
					print('<!DOCTYPE HTML><HTML><HEAD>');
					print('<META HTTP-EQUIV="REFRESH" CONTENT="0; URL=' . $this->handler->redirect_url . '"/>');
					print('<LINK REL="CANONICAL" HREF="' . ggurl($this->handler->redirect_url) . '"/>');
					
					print('</HEAD>');
					print('<BODY STYLE="font-family:arial;">');
					print('<!-- Note: don\'t tell people to `click` the link, just tell them that it is a link. -->');
					print('<h3><i><strong>Redirecting...</strong></i></h3>');
					print('<p>If you are not redirected automatically, follow this <a href="' . ggurl($this->handler->redirect_url) . '">' . $this->handler->redirect_url . '</a>.</p>');
					print('</BODY>');
					print('</HTML>');
				}
			}
			return TRUE;
		}
		
		public function SecureRequired() {
			if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === "off") {
				if($_COOKIE['loggedin']) {
					return TRUE;
				}
			}
			
			return FALSE;
		}
		
		public function SecureRedirect() {
			/*
				RequestPath() rather than REQUEST_URI: this runs first on every
				plain-HTTP request, so an absolute-form request URI concatenated
				here produced a longer broken URL on every single hop.  It was
				the largest single source of the redirect loop.
			*/

			$location = 'https://' . $_SERVER['HTTP_HOST'] . $this->RequestPath();
			header('Location: ' . $location);
			
			return TRUE;
		}
		
		/*
			A permalink is any page with ?id=N, where N is an Assignment id --
			website.com/?id=123 -- and it stands for that assignment's entry
			wherever the entry lives now.

			Until 8 November 2026 this worked out the entry's address and then
			dropped it.  BuildRedirect left it in redirect_url, nothing sent it,
			and the next handler to redirect wrote over it, so every permalink
			was answered with the page it was sent to: usually the front page,
			with a query string, so never from the page cache.  Crawlers were
			asking for 413 different permalinks an hour on earthfluent, and
			each one paid for a full front-page render.

			The address is kept here and acted on by handlePermalinkRedirect,
			in the redirect chain, where a redirect can be sent or repaired.
		*/

		public function CheckPermalinkRedirect() {
			$this->handler->permalink_url = '';

			$permalink_id = $this->PermalinkId();

			if(!$permalink_id) {
				return TRUE;
			}

			$this->handler->redirect_url = '';

			if($this->PermalinkRedirect(['permalink_id'=>$permalink_id])) {
				$this->handler->permalink_url = (string)$this->handler->redirect_url;
				$this->handler->redirect_url = '';

				return FALSE;
			}

			return TRUE;
		}

			// PermalinkId()
			// Tests: HandlerRedirectsTest::testPermalinkId()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
			/*
				Digits, or nothing.  An id that is not a number is ignored
				entirely rather than read as one: (int) made '12abc' a permalink
				to assignment 12, and logged 'abc' as a bad permalink 0.

				And never on a named script.  Every permalink the engine writes
				is /?id=N, but warroom.php, news.php and the other tools use id
				for their own records, so warroom.php?action=viewError&id=1745
				was answered with entry 1745 -- a War and Peace chapter on
				RevoltLib -- and no error's details could be opened.
			*/

		public function PermalinkId() {
			$path = strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?');

			if(str_ends_with(strtolower((string)$path), '.php')) {
				return 0;
			}

			$id = $this->handler->query->Parameter(['parameter'=>'id']);

			if(!is_string($id) && !is_int($id)) {
				return 0;
			}

			$id = (string)$id;

			if(!strlen($id) || !ctype_digit($id)) {
				return 0;
			}

			return (int)$id;
		}

			// handlePermalinkRedirect()
			// Tests: HandlerRedirectsTest::testHandlePermalinkRedirect()
			// Test file: tests/src/classes/Networking/Handler/HandlerRedirectsTest.php
			/*
				A permalink is a link somebody meant to send, so it is answered
				in place rather than redirected, like any other correction on
				this host: handleRedirect repairs the request to the entry's own
				path and the chain carries on to serve it.

				The repaired request has no query string, so it is the canonical
				page exactly, and if that page is in the cache it is served from
				there.  A permalink then costs one Assignment lookup instead of a
				render, and one that missed writes the canonical page's cache on
				its way out, for the next visitor by either address.

				Any other parameters travel with it, minus id itself and action,
				which BuildRedirect has already carried over.  A permalink with
				them is still answered, just not from the cache.
			*/

		public function handlePermalinkRedirect() {
			$target = (string)$this->handler->permalink_url;

			if(!strlen($target)) {
				return FALSE;
			}

			$this->handler->permalink_url = '';

			$remaining = $_GET;

			unset($remaining['id']);
			unset($remaining['action']);

			if(count($remaining)) {
				$target .= ((strpos($target, '?') === FALSE) ? '?' : '&') . http_build_query($remaining);
			}

			$this->handler->redirect_url = $target;

			if($this->handleRedirect()) {
				return TRUE;		# sent as a redirect: not a GET, or this site does not repair
			}

			if(!$this->handler->repair_count) {
				return FALSE;		# already at the entry's own address
			}

			return $this->ServePermalinkFromCache();
		}

		public function ServePermalinkFromCache() {
			if(!class_exists('PageCache', FALSE)) {
				ggreq('classes/Cache/PageCache.php');
			}

			$page_cache = new PageCache(['handler'=>$this->handler]);

			return $page_cache->ServeCachedPage();
		}
		
		public function PermalinkRedirect($args) {
			$permalink_id = $args['permalink_id'];
			
			if($permalink_id) {
				$assignment_record_args = [
					'type'=>'Assignment',
					'definition'=>[
						'id'=>$permalink_id,
					],
				];
				
				$assignment = $this->handler->db_access->GetRecords($assignment_record_args);
				
				if($assignment && $assignment[0] && $assignment[0]['id']) {
					$this->BuildRedirect(['assignment'=>$assignment[0], 'permalink_id'=>$permalink_id]);
					return TRUE;
				} else {
					$this->handler->issue_logging->createLog([
						'issuetype'=>'BadPermalink',
						'description'=>'Invalid Permalink ID: ' . $permalink_id,
					]);
				}
			}
			
			return FALSE;
		}
		
		public function BuildRedirect($args) {
			$assignment = $args['assignment'];
			$permalink_id = $args['permalink_id'];
			
			if(!$this->handler->orm) {
				$this->handler->orm = new ORM($this->handler->getArgs());
			}
			
			$entry_records = $this->handler->orm->SearchForEntries([
				'fieldname'=>'id',
				'fieldvalue'=>$assignment['Childid'],
				'assignmentid'=>$permalink_id,
				'includeunpublished'=>TRUE,
			])[0];
			
			if(!$entry_records || count($entry_records) === 0) {
			#	print("NONE");
				return FALSE;
			}
			
			$redirect_url = '';
			
			$redirect_url .= $this->VisitorScheme();
			$redirect_url .= $this->handler->domain->primary_domain_lowercased . ($this->handler->domain->address_suffix ?? '');
			
			$entry_record_count = count($entry_records['parents']);
			for($i = 0; $i < $entry_record_count; $i++) {
				$entry_record = $entry_records['parents'][$i];
				$redirect_url .= '/' . $entry_record['Code'];
			}
			
			$action = $this->handler->desired_action;
			
			if($action === 'Edit') {
				$redirect_url .= '/modify.php';
			} else {
				$redirect_url .= '/';
			}
			
			if($this->handler->desired_action && $this->handler->desired_action !== 'display') {
				if($action !== 'Edit') {
					$redirect_url .= 'view.php';
				}
				$redirect_url .= '?action=' . $this->handler->desired_action;
			} else {
				$quiz = !empty($args['legacy_code']) ? $this->LegacyQuizQuery(['depth'=>$entry_record_count]) : '';

				if($quiz) {
					$redirect_url .= 'view.php?' . $quiz;
				} elseif($action !== 'Edit') {
					$redirect_url .= $this->FormatScriptForRedirect();
				}
			}

			return $this->handler->redirect_url = $redirect_url;
		}

			/*
				J-37, 18 December 2026.  An old or shortened address that asked
				for another format -- view.brf, view.sgml, view.txt?wrapped=1 --
				used to be sent to the entry's HTML page, so a reader asking for
				Braille got HTML, and a crawler asked again tomorrow.  At least
				4,200 a day on production.  Keep the format, and the few query
				settings the formats themselves read; nothing else from the query
				travels.
			*/

		public function FormatScriptForRedirect() {
			$extension = strtolower((string)($this->handler->script_extension ?? ''));

			if(($this->handler->script_file ?? '') !== 'view' || $extension === '' || $extension === 'php' || !preg_match('/^[a-z0-9]{1,8}$/', $extension)) {
				return '';
			}

			$kept = [];

			foreach(['wrapped', 'mode', 'mobilefriendly'] as $setting) {
				if(isset($_GET[$setting]) && is_string($_GET[$setting]) && preg_match('/^[A-Za-z0-9_-]{1,20}$/', $_GET[$setting])) {
					$kept[$setting] = $_GET[$setting];
				}
			}

			return 'view.' . $extension . (count($kept) ? '?' . http_build_query($kept) : '');
		}

		public function LegacyQuizQuery($args) {
			$globals = $this->handler->globals;
			if(!method_exists($globals, 'LegacyCodeQuizDepths')
				|| !in_array($args['depth'], $globals->LegacyCodeQuizDepths(), TRUE)) {
				return '';
			}

			$parts = explode('?', $this->RequestPath(), 2);
			parse_str($parts[1] ?? '', $query);
			if(($query['quizmode'] ?? '') !== '1') {
				return '';
			}
			$quiz = ['quizmode'=>'1'];
			foreach(['previousquizzes', 'futurequizzes'] as $range) {
				$value = $query[$range] ?? '';
				if(is_string($value) && preg_match('/\A(?:[1-9]|10)\z/', $value)) {
					$quiz[$range] = $value;
				}
			}
			return http_build_query($quiz, '', '&', PHP_QUERY_RFC3986);
		}
	}

?>
