<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-689: a chosen password screened against Have I Been Pwned.  No
		test reaches the network: each hands BreachedPasswords a fetcher
		that records what it was given and answers like the range API.
	*/

	class BreachedPasswordsTestDefaultGlobals {
		public function CompromisedPasswordPolicy() {
			return 'prevent';
		}
	}

	class BreachedPasswordsTestSiteGlobals extends BreachedPasswordsTestDefaultGlobals {
		public function CompromisedPasswordPolicy() {
			return 'warn';
		}
	}

	class BreachedPasswordsTestIssues {
		public $logs = [];

		public function createLog($args) {
			$this->logs[] = $args;
			return TRUE;
		}
	}

	class BreachedPasswordsTest extends GGCMSTestCase {
		public const BREACHED = 'password123';		# seen 2,266,677 times on 19 Dec 2026
		public const CLEAN = 'J-689 is a clean passphrase, horse staple 7731';

		public $sent = [];

		protected function setUp(): void {
			parent::setUp();		# saves the request globals that GGCMSTestCase::tearDown() puts back
			$this->requireEngine(['file'=>'classes/Security/BreachedPasswords.php']);
			$this->sent = [];
		}

			// A range answer for the prefix asked: the breached password's real
			// suffix when it is in that range, a padding row counted 0, and an
			// unrelated suffix.
		public function rangeFetcher() {
			return function($prefix) {
				$this->sent[] = $prefix;
				$breached = strtoupper(sha1(self::BREACHED));

				$lines = [
					'000DD0BFD801860C09116B9AAD880B125F1:53',
					'0088D3EFF796511B3833D74664B042D531A:0',
				];
				if(substr($breached, 0, 5) === $prefix) {
					$lines[] = substr($breached, 5) . ':2266677';
				}

				return implode("\r\n", $lines) . "\r\n";
			};
		}

		public function screen($policy, $password, $fetcher = NULL, $handler = NULL) {
			$screen = new BreachedPasswords([
				'policy'=>$policy,
				'fetcher'=>$fetcher ?? $this->rangeFetcher(),
				'handler'=>$handler,
			]);

			return $screen->Screen(['password'=>$password]);
		}

		public function testOffMakesNoNetworkCall() {
			$result = $this->screen('off', self::BREACHED);

			$this->assertSame('allow', $result['result']);
			$this->assertFalse($result['checked']);
			$this->assertSame([], $this->sent, 'off asks nothing at all');
		}

		public function testWarnLetsABreachedPasswordThroughWithANotice() {
			$result = $this->screen('warn', self::BREACHED);

			$this->assertSame('warn', $result['result']);
			$this->assertSame(2266677, $result['count']);
			$this->assertStringContainsString('seen 2,266,677 times in data breaches', $result['message']);
			$this->assertStringContainsString('accepted', $result['message']);
		}

		public function testPreventRefusesABreachedPassword() {
			$result = $this->screen('prevent', self::BREACHED);

			$this->assertSame('block', $result['result']);
			$this->assertSame('This password has been seen 2,266,677 times in data breaches; please choose another.', $result['message']);
		}

		public function testACleanPasswordPassesUnderEveryPolicy() {
			foreach(BreachedPasswords::POLICIES as $policy) {
				$result = $this->screen($policy, self::CLEAN);
				$this->assertSame('allow', $result['result'], $policy);
				$this->assertSame('', $result['message'], $policy);
			}
		}

		public function testPaddingRowsAreNotBreaches() {
			$screen = new BreachedPasswords(['policy'=>'prevent', 'fetcher'=>fn($prefix) => "0088D3EFF796511B3833D74664B042D531A:0\r\n"]);

			$this->assertSame(0, $screen->BreachCount(['password'=>'anything']));
		}

		public function testOnlyThePrefixIsSent() {
			$this->screen('prevent', self::BREACHED);

			$this->assertSame([strtoupper(substr(sha1(self::BREACHED), 0, 5))], $this->sent);
			foreach($this->sent as $sent) {
				$this->assertSame(5, strlen($sent), 'five characters, no more');
				$this->assertStringNotContainsString(self::BREACHED, $sent);
			}
		}

		public function testTheRealFetcherSendsOnlyAPrefix() {
			$screen = new BreachedPasswords(['policy'=>'prevent']);

			$this->assertFalse($screen->FetchRange(self::BREACHED), 'a password is never a URL');
			$this->assertFalse($screen->FetchRange(strtoupper(sha1(self::BREACHED))), 'nor a full hash');
		}

		public function testPolicyComesFromTheSiteOrTheDefault() {
			$this->assertSame('prevent', (new BreachedPasswords(['globals'=>new BreachedPasswordsTestDefaultGlobals()]))->policy);
			$this->assertSame('warn', (new BreachedPasswords(['globals'=>new BreachedPasswordsTestSiteGlobals()]))->policy, 'a site overrides clonefrom');
			$this->assertSame('prevent', (new BreachedPasswords(['globals'=>new stdClass()]))->policy, 'globals that don\'t say mean prevent');
			$this->assertSame('prevent', (new BreachedPasswords(['policy'=>'sometimes']))->policy, 'nonsense means prevent');
			$this->assertSame('off', (new BreachedPasswords(['policy'=>' OFF ']))->policy);

			$handler = (object)['globals'=>new BreachedPasswordsTestSiteGlobals()];
			$this->assertSame('warn', (new BreachedPasswords(['handler'=>$handler]))->policy, 'the handler\'s globals are read');
		}

		public function testTheTemplateDefaultIsPrevent() {
			$clonefrom = file_get_contents(GGCMS_DIR . '../../../../etc/ggcms/clonefrom.php');

			$this->assertMatchesRegularExpression("/function CompromisedPasswordPolicy\(\) \{\s*return 'prevent';/", $clonefrom);
		}

		public function testAnOutageFailsOpenAndIsLogged() {
			$issues = new BreachedPasswordsTestIssues();
			$handler = (object)['issue_logging'=>$issues];

			$result = $this->screen('prevent', self::BREACHED, fn($prefix) => FALSE, $handler);

			$this->assertSame('allow', $result['result']);
			$this->assertFalse($result['checked']);
			$this->assertCount(1, $issues->logs);
			$this->assertSame('Breached Password Check Unavailable', $issues->logs[0]['issuetype']);
		}

		public function testAnUnexpectedAnswerFailsOpen() {
			$issues = new BreachedPasswordsTestIssues();
			$handler = (object)['issue_logging'=>$issues];

			$result = $this->screen('prevent', self::BREACHED, fn($prefix) => '<html>Service changed</html>', $handler);

			$this->assertSame('allow', $result['result']);
			$this->assertSame('Breached Password Check Unreadable', $issues->logs[0]['issuetype']);
		}
	}

?>
