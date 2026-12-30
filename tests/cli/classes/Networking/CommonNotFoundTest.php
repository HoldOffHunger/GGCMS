<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-249: the 404 report keeps what people hit and drops what scanners
		do.  The log lines are in nginx's ggcms format, with documentation
		addresses (192.0.2.x) standing in for visitors.
	*/

	class CommonNotFoundTest extends GGCMSTestCase {
		public const OURS = ['earthfluent.com', 'revoltlib.com', 'revoltsource.com', 'revoltlink.com', 'masereelgroup.com', 'holdoffhunger.com'];
		public const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/133.0';

		public function finder() {
			$this->requireCLI(['file'=>'classes/Networking/CommonNotFound.php']);

			return new CommonNotFound();
		}

		public function line($args) {
			return sprintf('%s - - [19/Dec/2026:%s +0000] "%s %s HTTP/1.1" %s 123 "%s" "%s" host=%s rt=0.010 urt=0.010 up=127.0.0.1:8080' . "\n",
				$args['ip'] ?? '192.0.2.1', $args['time'] ?? '10:00:00', $args['method'] ?? 'GET', $args['path'], $args['status'] ?? '404',
				$args['referrer'] ?? '-', $args['agent'] ?? self::BROWSER, $args['host'] ?? 'revoltlib.com');
		}

		public function reportOf($lines, $sites = NULL) {
			$file = $this->emptyScratchDirectory() . '/access.log';
			file_put_contents($file, implode('', $lines));

			return $this->finder()->report(['files'=>[$file], 'since'=>0, 'our_sites'=>self::OURS, 'sites'=>$sites, 'limit'=>25]);
		}

		public function paths($report, $group) {
			return array_map(fn($row) => $row['site'] . $row['path'], $report['groups'][$group]['rows']);
		}

		public function testEachGroupFindsItsOwn() {
			$report = $this->reportOf([
				$this->line(['path'=>'/image/3/t/e/c/1059-Atelier/', 'host'=>'revoltsource.com', 'referrer'=>'https://revoltsource.com/artists/view.php']),
				$this->line(['path'=>'/old-essay.html', 'referrer'=>'https://en.wikipedia.org/wiki/Anarchism', 'ip'=>'192.0.2.2']),
				$this->line(['path'=>'/old-essay.html', 'referrer'=>'https://en.wikipedia.org/wiki/Anarchism', 'ip'=>'192.0.2.3']),
				$this->line(['path'=>'/view.pdf', 'ip'=>'192.0.2.4']),
				$this->line(['path'=>'/fine.php', 'status'=>'200']),
			]);

			$this->assertSame(['revoltsource.com/image/3/t/e/c/1059-Atelier/'], $this->paths($report, 'own'));
			$this->assertSame(['revoltlib.com/old-essay.html'], $this->paths($report, 'inbound'));
			$this->assertSame(2, $report['groups']['inbound']['rows'][0]['visitors']);
			$this->assertSame(['https://en.wikipedia.org/wiki/Anarchism'=>2], (array)$report['groups']['inbound']['rows'][0]['referrers']);
			$this->assertSame(['revoltlib.com/view.pdf'], $this->paths($report, 'none'));
			$this->assertSame(4, $report['total'], 'only 404s are read');
		}

		public function testProbesAndBotsAreDropped() {
			$report = $this->reportOf([
				$this->line(['path'=>'/.env']),
				$this->line(['path'=>'/.git/config']),
				$this->line(['path'=>'/wp-login.php']),
				$this->line(['path'=>'/info.php']),
				$this->line(['path'=>'/cgi-bin/luci']),
				$this->line(['path'=>'/backup.zip']),
				$this->line(['path'=>'/wp-sitemap-posts-post-1.xml']),
				$this->line(['path'=>'/.well-known/security.php']),
				$this->line(['path'=>'/a-real-looking-page/', 'agent'=>'Mozilla/5.0 (compatible; AhrefsBot/7.0)']),
				$this->line(['path'=>'/another/', 'agent'=>'python-requests/2.31']),
				$this->line(['path'=>'/form.php', 'method'=>'POST']),
			]);

			$this->assertSame(0, $report['kept']);
			$this->assertSame(8, $report['dropped']['probe']);
			$this->assertSame(2, $report['dropped']['bot']);
			$this->assertSame(1, $report['dropped']['method']);
		}

		public function testAPathOnFiveSitesInADayIsAScanner() {
			$lines = [];
			foreach(['earthfluent.com', 'revoltlib.com', 'revoltsource.com', 'revoltlink.com', 'masereelgroup.com'] as $index => $host) {
				$lines[] = $this->line(['path'=>'/fzh/', 'host'=>$host, 'ip'=>'192.0.2.' . (10 + $index)]);
			}
			$lines[] = $this->line(['path'=>'/fzh/', 'host'=>'holdoffhunger.com', 'time'=>'11:00:00', 'ip'=>'192.0.2.30']);
			$lines[] = $this->line(['path'=>'/a-moved-essay/', 'host'=>'revoltlib.com', 'ip'=>'192.0.2.40']);

			$report = $this->reportOf($lines);

			$this->assertSame(6, $report['dropped']['many sites']);
			$this->assertSame(['revoltlib.com/a-moved-essay/'], $this->paths($report, 'none'));
		}

		public function testAPathOnThreeSitesOverTheWeekIsAScanner() {
			$report = $this->reportOf([
				$this->line(['path'=>'/manyvoices/', 'host'=>'revoltlib.com', 'ip'=>'192.0.2.80']),
				$this->line(['path'=>'/manyvoices/', 'host'=>'earthfluent.com', 'ip'=>'192.0.2.81', 'time'=>'12:00:00']),
				str_replace('19/Dec', '16/Dec', $this->line(['path'=>'/manyvoices/', 'host'=>'revoltlink.com', 'ip'=>'192.0.2.82'])),
				$this->line(['path'=>'/two-sites/', 'host'=>'revoltlib.com', 'ip'=>'192.0.2.83']),
				$this->line(['path'=>'/two-sites/', 'host'=>'earthfluent.com', 'ip'=>'192.0.2.84']),
			]);

			$this->assertSame(3, $report['dropped']['many sites']);
			$this->assertSame(['earthfluent.com/two-sites/', 'revoltlib.com/two-sites/'], $this->paths($report, 'none'));
		}

		public function testFakedReferrersAreDropped() {
			$report = $this->reportOf([
				$this->line(['path'=>'/a/', 'referrer'=>'https://www.google.com/search?hl=en&q=testing']),
				$this->line(['path'=>'/b/', 'referrer'=>'https://104.21.94.242:443/b', 'ip'=>'192.0.2.90']),
				$this->line(['path'=>'/c/', 'referrer'=>'www.google.com', 'ip'=>'192.0.2.91']),
				$this->line(['path'=>'/d/', 'referrer'=>'https://www.google.com/', 'ip'=>'192.0.2.92']),
			]);

			$this->assertSame(3, $report['dropped']['fake referrer']);
			$this->assertSame(['revoltlib.com/d/'], $this->paths($report, 'inbound'), 'a plain search referrer is real');
		}

		public function testAVisitorAskingForManyMissingPathsIsAScanner() {
			$lines = [];
			for($i = 0; $i < CommonNotFound::SCANNER_PATHS; $i++) {
				$lines[] = $this->line(['path'=>'/guess-' . $i . '/', 'ip'=>'192.0.2.50']);
			}
			$lines[] = $this->line(['path'=>'/guess-1/', 'ip'=>'192.0.2.51']);

			$report = $this->reportOf($lines);

			$this->assertSame(CommonNotFound::SCANNER_PATHS, $report['dropped']['many paths']);
			$this->assertSame(['revoltlib.com/guess-1/'], $this->paths($report, 'none'), 'the other visitor is kept');
		}

		public function testAMissingImageCountsOnlyFromOurOwnPages() {
			$report = $this->reportOf([
				$this->line(['path'=>'/image/pdf-file-icon.jpg', 'referrer'=>'https://revoltlib.com/people/view.php']),
				$this->line(['path'=>'/image/hotlinked.jpg', 'referrer'=>'https://forum.example/thread', 'ip'=>'192.0.2.60']),
				$this->line(['path'=>'/sound/laser.ogg', 'ip'=>'192.0.2.61']),
			]);

			$this->assertSame(['revoltlib.com/image/pdf-file-icon.jpg'], $this->paths($report, 'own'));
			$this->assertSame(2, $report['dropped']['static']);
		}

		public function testHostsThatArentOursAreIgnoredAndOneSiteCanBeChosen() {
			$report = $this->reportOf([
				$this->line(['path'=>'/a/', 'host'=>'203.0.113.9']),
				$this->line(['path'=>'/b/', 'host'=>'www.earthfluent.com', 'ip'=>'192.0.2.70']),
				$this->line(['path'=>'/c/', 'host'=>'revoltlib.com', 'ip'=>'192.0.2.71']),
			], ['earthfluent.com']);

			$this->assertSame(2, $report['total'], 'a scanner\'s made-up Host is not one of ours');
			$this->assertSame(['earthfluent.com/b/'], $this->paths($report, 'none'), 'www. is the same site');
		}

		public function testNoAddressIsPrinted() {
			$report = $this->reportOf([$this->line(['path'=>'/old/', 'ip'=>'192.0.2.99'])]);

			$this->assertStringNotContainsString('192.0.2.99', json_encode($report));
		}

		public function testOurSitesComeFromTheirConfiguration() {
			$directory = $this->emptyScratchDirectory();
			foreach(['com.revoltlib.php', 'com.earthfluent.php', 'clonefrom.php', 'holdoffhunger.com'] as $name) {
				touch($directory . '/' . $name);
			}

			$this->assertSame(['earthfluent.com', 'revoltlib.com'], $this->finder()->ourSites(['config'=>$directory]));
		}
	}

?>
