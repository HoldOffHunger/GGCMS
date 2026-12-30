<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			Top-level domains whose links and email addresses users may not submit
			(J-283).  Ben, 24 Nov 2026: "don't allow links to xyz sites and don't
			allow users who are @xyz.com ... controllable by AbstractGlobals".

			The list comes from the site's globals, BlockedTopLevelDomains() in
			clonefrom.php, and is ['xyz'] when a site's globals don't say.  Only
			what users submit is checked: comments, suggestions and Google
			sign-ups.  Admins' own edits in modify.php aren't, and nothing already
			saved is changed.  Links in from .xyz sites are fine.
		*/

	class BlockedDomains {
		public const DEFAULT_BLOCKED = ['xyz'];
		public $blocked;

		public function __construct($args = []) {
			$globals = $args['globals'] ?? NULL;
			$blocked = $args['blocked'] ?? NULL;

			if($blocked === NULL && $globals && method_exists($globals, 'BlockedTopLevelDomains')) {
				$blocked = $globals->BlockedTopLevelDomains();
			}

			if(!is_array($blocked)) {
				$blocked = self::DEFAULT_BLOCKED;
			}

			$this->blocked = [];
			foreach($blocked as $label) {
				$label = strtolower(trim((string)$label, " \t\n\r\0\x0B."));
				if(strlen($label)) {
					$this->blocked[$label] = TRUE;
				}
			}
		}

			// IsBlockedDomain()
			// A URL, a host or an email address whose host's last label is blocked.
			// Tests: BlockedDomainsTest::testIsBlockedDomain()
		public function IsBlockedDomain($url_or_email) {
			$host = $this->HostOf($url_or_email);
			if(!strlen($host)) {
				return FALSE;
			}

			$labels = explode('.', $host);
			return isset($this->blocked[end($labels)]);
		}

		public function HostOf($url_or_email) {
			$value = strtolower(trim((string)$url_or_email));
			if(!strlen($value)) {
				return '';
			}

			if(!str_contains($value, '://') && str_contains($value, '@')) {
				$value = substr($value, strrpos($value, '@') + 1);
			} else {
				if(!str_contains($value, '://')) {
					$value = 'http://' . ltrim($value, '/');
				}
				$value = (string)parse_url($value, PHP_URL_HOST);
			}

			return $this->NormaliseHost(trim($value, '[]'));
		}

			/*
				A host as a browser reads it: %-escapes decoded (cheap%2Exyz),
				full-width letters folded (NFKC), the full stops browsers take
				for dots (． 。 ｡) made dots, and the characters they drop (a
				soft hyphen, zero-width spaces) dropped.  R-283.1, finding 1.
			*/

		public const DOTS = ["\u{FF0E}", "\u{3002}", "\u{FF61}"];
		public const IGNORED = ["\u{00AD}", "\u{034F}", "\u{200B}", "\u{2060}", "\u{FEFF}"];

		public function NormaliseHost($host) {
			$host = rawurldecode((string)$host);

			if(class_exists('Normalizer', FALSE)) {
				$normalised = Normalizer::normalize($host, Normalizer::FORM_KC);
				if(is_string($normalised)) {
					$host = $normalised;
				}
			}

			$host = str_replace(self::IGNORED, '', str_replace(self::DOTS, '.', $host));

			return trim(mb_strtolower($host, 'UTF-8'), '.');
		}

			// FindBlockedDomains()
			// Every blocked link, host or email address written in a piece of text,
			// as it was written.  Bare hosts are caught too ("see spam.xyz"), since
			// pages and readers turn them into links.
			// Tests: BlockedDomainsTest::testFindBlockedDomains(),
			// BlockedDomainsRetestTest
			/*
				One pass over the text's host-shaped runs, each read once, so
				the time grows with the length and no more: the single
				pattern this replaced backtracked over its optional user@ part
				from every place a match could start, and 120 KB took 11
				seconds (R-283.1, finding 2).  Then, for a blocked run, what
				stands before it says whether a browser opens it as a host:
				after @, after two or more slashes (//host, https:///host,
				\\host), after scheme:/, or on its own.  A run after one slash
				is a path (example.com/page.xyz), and one followed by @ is the
				name before an address.
			*/
		public function FindBlockedDomains($text) {
			$text = (string)$text;
			if(!strlen($text) || !count($this->blocked)) {
				return [];
			}

			if(!mb_check_encoding($text, 'UTF-8')) {
				$text = mb_scrub($text, 'UTF-8');
			}

			$host_characters = '\p{L}\p{N}\p{M}_.\-\x{FF0E}\x{3002}\x{FF61}\x{00AD}\x{034F}\x{200B}\x{2060}\x{FEFF}';
			$pattern = '/(?<![' . $host_characters . '%])(?:[' . $host_characters . ']|%[0-9A-Fa-f]{2})++/u';

			if(!preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
				return [];
			}

			$length = strlen($text);
			$covered = 0;		# where the last link found ends: nothing inside it is read again
			$found = [];

			foreach($matches[0] as [$run, $start]) {
				$end = $start + strlen($run);

				if($start < $covered || ($end < $length && $text[$end] === '@') || !preg_match('/[.%]|[^\x00-\x7F]/', $run)) {
					continue;
				}

				$labels = explode('.', $this->NormaliseHost($run));
				if(count($labels) < 2 || !isset($this->blocked[end($labels)])) {
					continue;
				}

					// Back over user@, then the slashes, then the scheme.  Every
					// character stopped at is ASCII, so bytes are safe here.
				$left = $start;
				$is_host = FALSE;

				if($left > 0 && $text[$left - 1] === '@') {
					$is_host = TRUE;
					$left--;
					while($left > $covered && strpos(" \t\r\n\f\v@/\\<>\"'", $text[$left - 1]) === FALSE) {
						$left--;
					}
				}

				$slashes = 0;
				while($left > $covered && ($text[$left - 1] === '/' || $text[$left - 1] === '\\')) {
					$left--;
					$slashes++;
				}

				if(!$is_host) {
					$is_host = $slashes === 0 || $slashes >= 2 || ($left > 0 && $text[$left - 1] === ':');
				}

				if(!$is_host) {
					continue;
				}

				if($left > $covered && $text[$left - 1] === ':') {
					$scheme = $left - 1;
					while($scheme > $covered && (ctype_alnum($text[$scheme - 1]) || strpos('+.-', $text[$scheme - 1]) !== FALSE)) {
						$scheme--;
					}
					if($scheme < $left - 1 && ctype_alpha($text[$scheme])) {
						$left = $scheme;
					}
				}

					// Forward over the port, path, query and fragment
				$right = $end;
				if($right < $length && strpos('/:?#\\', $text[$right]) !== FALSE) {
					$right += strcspn($text, " \t\r\n\f\v<>\"'", $right);
				}

				$covered = $right;

					// A sentence's closing punctuation isn't part of the link
				$found[] = rtrim(substr($text, $left, $right - $left), '.,;:!?)\'"');
			}

			return array_values(array_unique($found));
		}

		public function RefusalMessage($found) {
			$found = array_values((array)$found);
			$labels = '.' . implode(', .', array_keys($this->blocked));

			return 'Links and email addresses on ' . $labels . ' domains aren\'t accepted here'
				. (count($found) ? ': ' . implode(', ', $found) : '') . '.';
		}
	}

?>