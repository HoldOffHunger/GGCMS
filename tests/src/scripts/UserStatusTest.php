<?php

	/*
		J-1011: userstatus.php's own page and its statistics.  The pages are
		drawn from their real templates, because a drop-down that was never
		given its list is a mistake only a drawn page shows.
	*/

		# Its own process: a second script in one PHP process dies redeclaring the scripts' DBFunctions trait
	#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	class UserStatusTest extends GGCMSTestCase {
		const HOST = 'user-status-test.example';

		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/userstatus.php']);

			$this->removeLogs();
			mkdir($this->logDirectory(), 0755, TRUE);
		}

		protected function tearDown(): void {
			$this->removeLogs();

			parent::tearDown();
		}

		public function logDirectory() {
			return GGCMS_LOG_DIR . self::HOST . '/stats/';
		}

		public function removeLogs() {
			if(!is_dir($this->logDirectory())) {
				return FALSE;
			}

			foreach(array_diff(scandir($this->logDirectory()), ['.', '..']) as $file) {
				unlink($this->logDirectory() . $file);
			}

			rmdir($this->logDirectory());

			return rmdir(GGCMS_LOG_DIR . self::HOST);
		}

		public function page($args) {
			$page = $this->getMockBuilder('userstatus')
				->disableOriginalConstructor()
				->onlyMethods(['SetDBAdmin', 'SetPrimaryHostList', 'Param'])
				->getMock();

			$page->method('Param')->willReturnCallback(fn($name) => $args['params'][$name] ?? '');
			$page->primary_hosts = ['other.example', self::HOST];
			$page->time = (object)['time'=>mktime(12, 0, 0, 1, 2, 2027)];
			$page->authentication_object = new class {
				public function CheckAuthenticationForCurrentObject_IsAdmin() { return TRUE; }
			};
			$page->domain_object = new class {
				public $primary_domain = 'example.com';
				public function GetPrimaryDomain($args) { return 'https://example.com'; }
			};

			return $page;
		}

			// The modules a template uses read keys it may leave out, and warn; that is J-421's

		public function draw($args) {
			$reporting = error_reporting(E_ERROR);
			$template = GGCMS_DIR . 'templates/default/userstatus/' . $args['template'] . '.php';

			ob_start();
			(function() use ($template) { require($template); })->call($args['page']);
			error_reporting($reporting);

			return ob_get_clean();
		}

		public function writeLog($args) {
			$lines = '';

			foreach($args['visits'] as [$day, $address]) {
				$lines .= $day . ' 10:00:00 [1] ' . $address . ' /view.php (en:English)' . PHP_EOL;
			}

			return file_put_contents($this->logDirectory() . $args['month'] . '.txt', $lines);
		}

		public function testDisplayListsThePagesThatExist() {
			$page = $this->page([]);

			$this->assertTrue($page->display());

			$drawn = $this->draw(['page'=>$page, 'template'=>'display']);
			preg_match_all('/userstatus\.php\?action=(\w+)/', $drawn, $links);

			$this->assertContains('PageStatistics', $links[1]);
			$this->assertContains('ReviewComments', $links[1]);

			foreach($links[1] as $action) {
				$this->assertTrue(method_exists('userstatus', $action), $action);
				$this->assertFileExists(GGCMS_DIR . 'templates/default/userstatus/' . $action . '.php');
			}
		}

		public function testTheHostnameBoxOffersEverySite() {
			$page = $this->page([]);
			$page->PageStatistics();
			$drawn = $this->draw(['page'=>$page, 'template'=>'PageStatistics']);

			foreach(['other.example', self::HOST, 'allhosts'] as $host) {
				$this->assertStringContainsString('<option value="' . $host . '"', $drawn);
			}
		}

		public function testStatisticsFiles() {
			foreach(['2025-Dec', '2026-Feb', '2026-Jan', '2027-Jan'] as $month) {
				$this->writeLog(['month'=>$month, 'visits'=>[]]);
			}

			touch($this->logDirectory() . '2027-Jan_humans.txt');

			$files = fn($range) => array_map('basename', $this->page([])->StatisticsFiles(['host'=>self::HOST, 'daterange'=>$range]));

			$this->assertSame(['2027-Jan.txt'], $files('lastmonth'));
			$this->assertSame(['2027-Jan.txt'], $files('lastyear'));
			$this->assertSame(['2025-Dec.txt', '2026-Jan.txt', '2026-Feb.txt', '2027-Jan.txt'], $files('alltime'));
			$this->assertSame([], $files('nonsense'));
			$this->assertSame([], $this->page([])->StatisticsFiles(['host'=>'other.example', 'daterange'=>'alltime']));
		}

		public function testStatisticsRows() {
			$this->writeLog(['month'=>'2027-Jan', 'visits'=>[
				['2027-Jan-01', '192.0.2.1'], ['2027-Jan-01', '192.0.2.1'], ['2027-Jan-01', '192.0.2.2'], ['2027-Jan-02', '192.0.2.1'],
			]]);
			file_put_contents($this->logDirectory() . '2027-Jan.txt', PHP_EOL . 'broken line' . PHP_EOL, FILE_APPEND);

			$this->assertSame([['2027-Jan-01', 3, 2], ['2027-Jan-02', 1, 1]], $this->page([])->StatisticsRows(['files'=>[$this->logDirectory() . '2027-Jan.txt']]));
		}

		#[\PHPUnit\Framework\Attributes\TestWith([self::HOST])]
		#[\PHPUnit\Framework\Attributes\TestWith(['allhosts'])]
		public function testAskingForStatisticsShowsThem($host) {
			$this->writeLog(['month'=>'2027-Jan', 'visits'=>[['2027-Jan-01', '192.0.2.1'], ['2027-Jan-01', '192.0.2.2']]]);

			$page = $this->page(['params'=>['view-statistics'=>'View Statistics', 'hostname'=>$host, 'daterange'=>'lastmonth']]);
			$page->PageStatistics();

			$this->assertTrue($page->stats_retrieved);
			$this->assertStringContainsString('2027-Jan-01', $this->draw(['page'=>$page, 'template'=>'PageStatistics']));
		}

		public function testASiteThatIsNotOnTheListReadsNothingAndSaysSo() {
			$this->writeLog(['month'=>'2027-Jan', 'visits'=>[['2027-Jan-01', '192.0.2.1']]]);

			$page = $this->page(['params'=>['view-statistics'=>'View Statistics', 'hostname'=>'other.example/../' . self::HOST, 'daterange'=>'alltime']]);
			$page->PageStatistics();

			$this->assertNull($page->stats_retrieved);
			$this->assertStringContainsString('There are no statistics', $this->draw(['page'=>$page, 'template'=>'PageStatistics']));
		}
	}
