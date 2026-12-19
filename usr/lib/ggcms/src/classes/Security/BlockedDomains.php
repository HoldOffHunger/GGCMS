<?php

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

			return rtrim(trim($value, '[]'), '.');
		}

			// FindBlockedDomains()
			// Every blocked link, host or email address written in a piece of text,
			// as it was written.  Bare hosts are caught too ("see spam.xyz"), since
			// pages and readers turn them into links.
			// Tests: BlockedDomainsTest::testFindBlockedDomains()
		public function FindBlockedDomains($text) {
			$text = (string)$text;
			if(!strlen($text) || !count($this->blocked)) {
				return [];
			}

			$labels = implode('|', array_map(fn($label) => preg_quote($label, '/'), array_keys($this->blocked)));
			$pattern = '/(?<![\w.\/@-])(?:[a-z][a-z0-9+.-]*:\/\/)?(?:[^\s@\/<>"\']+@)?(?:[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?\.)+(?:' . $labels . ')(?![\p{L}\p{N}-])(?![.][\p{L}\p{N}])(?:[\/:?#][^\s<>"\']*)?/iu';

			if(!preg_match_all($pattern, $text, $matches)) {
				return [];
			}

				// A sentence's closing punctuation isn't part of the link
			$found = array_map(fn($match) => rtrim($match, '.,;:!?)\'"'), $matches[0]);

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