<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_CLI_DIR . 'traits/Directories.php');
	require_once(GGCMS_CLI_DIR . 'traits/SiteDirectories.php');

	class SiteDirectoriesTestSubject {
		use Directories;
		use ReverseDNSNotation;
		use SiteDirectories;

		public $domain;
		public $host;
		public $base;

		public function documentCacheBase() {
			return $this->base;
		}
	}

	class SiteDirectoriesTest extends GGCMSTestCase {
		public function testConfiguredSites() {
			$base = $this->emptyScratchDirectory() . '/config/';
			mkdir($base . 'com.retired', 0755, TRUE);
			mkdir($base . 'com.folder.php');

			foreach(['clonefrom.php', 'com.example.php', 'uk.co.example.php', 'com.example.php.bak', 'README'] as $file) {
				file_put_contents($base . $file, '');
			}

			$subject = new SiteDirectoriesTestSubject();
			$this->assertSame(['example.co.uk', 'example.com'], $subject->configuredSites(['directory'=>$base]));

			mkdir($base . 'none');
			$this->assertSame([], $subject->configuredSites(['directory'=>$base . 'none/']));
		}

		public function testSiteDirectories() {
			$base = $this->emptyScratchDirectory() . '/data/';
			mkdir($base . 'epub/example', 0755, TRUE);
			mkdir($base . 'pdf/another', 0755, TRUE);

			$subject = new SiteDirectoriesTestSubject();
			$subject->base = $base;

				// The engine makes a site's pdf folder when a PDF is first asked for, so its absence isn't reported
			$this->assertSame([
				'/srv/ggcms/example.co.uk/',
				'/srv/ggcms/example.co.uk/www/',
				'/srv/ggcms/example.co.uk/www/image/',
				'/var/log/ggcms/example.co.uk/',
				'/var/log/ggcms/example.co.uk/stats/',
				$base . 'epub/example/',
			], $subject->siteDirectories(['domain'=>'example.co.uk']));
		}

		public function testDirectoryProblems() {
			$base = $this->emptyScratchDirectory() . '/srv/';
			mkdir($base . 'good/www', 0755, TRUE);
			file_put_contents($base . 'file', '');
			symlink($base . 'nowhere', $base . 'dangling');
			symlink($base . 'good', $base . 'linked');

			$subject = new SiteDirectoriesTestSubject();
			$owner = posix_getpwuid(fileowner($base . 'good'))['name'];

			$this->assertSame([], $subject->directoryProblems([
				'directories'=>[$base . 'good/', $base . 'good/www/', $base . 'linked/'],
				'owner'=>$owner,
			]));

				// A folder inside a missing one isn't listed twice, and one whose name only begins the same is
			$this->assertSame([
				$base . 'gone/'=>'missing',
				$base . 'gone.org/'=>'missing',
				$base . 'file/'=>'a file, not a directory',
				$base . 'dangling/'=>'a link to nothing',
			], $subject->directoryProblems([
				'directories'=>[$base . 'gone/', $base . 'gone/www/', $base . 'gone.org/', $base . 'file/', $base . 'dangling/'],
				'owner'=>$owner,
			]));

				// A wrong owner on the outer folder doesn't hide what is missing inside it
			$this->assertSame([
				$base . 'good/'=>'owned by ' . $owner . ', not nobody-here',
				$base . 'good/image/'=>'missing',
			], $subject->directoryProblems([
				'directories'=>[$base . 'good/', $base . 'good/image/'],
				'owner'=>'nobody-here',
			]));
		}

		public function testDirectoryProblemsReadsTheMode() {
			$base = $this->emptyScratchDirectory() . '/mode/';
			mkdir($base . 'shut', 0755, TRUE);
			chmod($base . 'shut', 0555);
			clearstatcache();

			if((fileperms($base . 'shut') & 0777) !== 0555) {
				$this->markTestSkipped('This filesystem keeps no Unix modes.');
			}

			$this->assertSame([$base . 'shut/'=>'mode 555, which its owner cannot use'], (new SiteDirectoriesTestSubject())->directoryProblems([
				'directories'=>[$base . 'shut/'],
				'owner'=>posix_getpwuid(fileowner($base . 'shut'))['name'],
			]));

			chmod($base . 'shut', 0755);
		}
	}

?>
