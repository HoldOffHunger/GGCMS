<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Whether each site's own folders are there and usable: its content and
		images under /srv/ggcms, its logs under /var/log/ggcms, and whichever
		of its document-cache folders exist.  Directories.php says which folders
		those are, and install_domain.php makes them.

		The engine says nothing useful when one is wrong.  An upload fails, a
		log line is lost, or an error page comes without its report form.

		The host class must also use Apache, Directories and ReverseDNSNotation.
	*/

	trait SiteDirectories {
		public $domain;
		public $host;

			// configuredSites()
			// Tests: SiteDirectoriesTest::testConfiguredSites()
			// Test file: tests/cli/traits/SiteDirectoriesTest.php
			/*
				A site is a reversed-domain file in the configuration folder,
				com.example.php for example.com, as clonefrom_push.php has it.
				A folder with no such file beside it is a retired site's.
			*/

		public function configuredSites($args) {
			$sites = [];

			foreach(scandir($args['directory']) ?: [] as $file) {
				if(preg_match('/\A([a-z0-9-]+(?:\.[a-z0-9-]+)+)\.php\z/', $file, $match) && is_file($args['directory'] . $file)) {
					$sites[] = $this->ReverseDomainName(['domain'=>$match[1]]);
				}
			}

			sort($sites);

			return $sites;
		}

			// directoryProblems()
			// Tests: SiteDirectoriesTest::testDirectoryProblems()
			// Test file: tests/cli/traits/SiteDirectoriesTest.php
			/*
				[directory => what is wrong with it].  A folder inside one that
				is missing isn't listed again.  The web server must own each
				one and be able to read, write and enter it; the mode's other
				bits are the host's choice, and the hosts differ.
			*/

		public function directoryProblems($args) {
			$problems = [];

			foreach($args['directories'] as $directory) {
				$path = rtrim($directory, '/');

				foreach($problems as $broken => $ignored_problem) {
					if(strpos($directory, rtrim($broken, '/') . '/') === 0 && !is_dir($broken)) {
						continue 2;
					}
				}

				if(!is_dir($path)) {
					$problems[$directory] = is_link($path) ? 'a link to nothing' : (file_exists($path) ? 'a file, not a directory' : 'missing');
					continue;
				}

				$owner = posix_getpwuid(fileowner($path))['name'] ?? (string)fileowner($path);

				if($owner !== $args['owner']) {
					$problems[$directory] = 'owned by ' . $owner . ', not ' . $args['owner'];
				} else if((fileperms($path) & 0700) !== 0700) {
					$problems[$directory] = 'mode ' . substr(sprintf('%o', fileperms($path)), -3) . ', which its owner cannot use';
				}
			}

			return $problems;
		}

			// siteDirectories()
			// Tests: SiteDirectoriesTest::testSiteDirectories()
			// Test file: tests/cli/traits/SiteDirectoriesTest.php
			/*
				A document-cache folder that isn't there is no fault: since
				J-558 the first book, PDF or RTF asked for makes its own.  One
				that is there and belongs to root, as a warm run by root leaves
				it, stops the web server writing to it, so those are checked.
			*/

		public function siteDirectories($args) {
			$this->domain = $args['domain'];
			$this->host = explode('.', $args['domain'])[0];

			$directories = $this->domainDirectories();

			foreach($this->documentCacheDirectories() as $directory) {
				$path = rtrim($directory, '/');

				if(file_exists($path) || is_link($path)) {
					$directories[] = $directory;
				}
			}

			return $directories;
		}
	}

?>
