<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(__DIR__ . '/ShellScriptTestCase.php');

	/*
		bin/refresh_db_host.sh, held against Docs/Deployment.md's "The
		database host is pinned", run in a sandbox: see ShellScriptTestCase.
		dig answers by the DNS server it was asked, from ANSWER_<n> (the
		server's place in the list); php answers the ini reads and the port
		check, from SOCKET; the hosts file is the sandbox's own.
	*/

	class RefreshDbHostTest extends ShellScriptTestCase {
		public $hosts;

		protected function setUp(): void {
			parent::setUp();

			$this->hosts = $this->sandbox . '/hosts';
			file_put_contents($this->hosts, "127.0.0.1 localhost\n10.0.0.3 db.example.invalid\n");

			$this->stub(['name' => 'id', 'body' => 'echo 0']);
			$this->stub(['name' => 'logger']);
			$this->stub(['name' => 'cp']);
			$this->stub(['name' => 'chown']);
			$this->stub(['name' => 'chmod']);
			$this->stub(['name' => 'dig', 'body' => 'for word in "$@"; do case $word in @*) server=${word#@};; esac; done; eval "echo \${ANSWER_$server:-}"']);
			$this->stub(['name' => 'php', 'body' => 'case "$2" in *default_host*) echo db.example.invalid;; *default_port*) echo 25060;; *fsockopen*) exit ${SOCKET:-0};; esac']);
		}

		public function refresh($args) {
			return $this->runScript(['script' => 'refresh_db_host.sh', 'environment' => $args + ['GGCMS_HOSTS_FILE' => $this->hosts, 'GGCMS_DNS_SERVERS' => '1 2 3 4']]);
		}

		public function pin() {
			preg_match('/^(\S+) db\.example\.invalid$/m', file_get_contents($this->hosts), $match);

			return $match[1] ?? '';
		}

			// "If every lookup fails, it changes nothing and says so."

		public function testRefreshKeepsThePinWhenEveryLookupFails() {
			$result = $this->refresh([]);

			$this->assertSame(0, $result['status']);
			$this->assertSame('10.0.0.3', $this->pin());
			$this->assertStringContainsString('no successful lookup', $result['output']);
		}

			// "requires four of eight lookups to agree before it will believe a
			// new address".  Each of four servers is asked twice.

		public function testRefreshNeedsFourOfEightLookupsToAgree() {
			$result = $this->refresh(['ANSWER_1' => '10.0.0.4', 'ANSWER_2' => '10.0.0.9']);

			$this->assertSame(0, $result['status']);
			$this->assertSame('10.0.0.3', $this->pin());
			$this->assertStringContainsString('only 2 of 8', $result['output']);

			$result = $this->refresh(['ANSWER_1' => '10.0.0.4', 'ANSWER_2' => '10.0.0.4']);

			$this->assertSame(0, $result['status'], $result['errors']);
			$this->assertSame('10.0.0.4', $this->pin());
		}

			// "Every rewrite leaves a timestamped backup beside the file and a
			// line in syslog."

		public function testRefreshMovesThePinWithABackupAndALogLine() {
			$result = $this->refresh(['ANSWER_1' => '10.0.0.4', 'ANSWER_2' => '10.0.0.4', 'ANSWER_3' => '10.0.0.4']);

			$this->assertSame('10.0.0.4', $this->pin());
			$this->assertStringContainsString("127.0.0.1 localhost\n", file_get_contents($this->hosts));
			$this->assertMatchesRegularExpression('/^cp -a ' . preg_quote($this->hosts, '/') . ' ' . preg_quote($this->hosts, '/') . '\.ggcms-\d{8}T\d{6}Z$/m', implode("\n", $result['calls']));
			$this->assertMatchesRegularExpression('/^logger -t ggcms-refresh-db-host pin for db\.example\.invalid moved from 10\.0\.0\.3 to 10\.0\.0\.4/m', implode("\n", $result['calls']));
		}

			// "Before writing, it opens a socket to the new address on the
			// database port."

		public function testRefreshRefusesAnAddressNothingAnswersOn() {
			$result = $this->refresh(['ANSWER_1' => '10.0.0.4', 'ANSWER_2' => '10.0.0.4', 'SOCKET' => '1']);

			$this->assertSame(1, $result['status']);
			$this->assertSame('10.0.0.3', $this->pin());
			$this->assertStringContainsString('refusing to move the pin', $result['output']);
		}

			// "If DNS agrees with the pin but nothing answers on the database
			// port, it says the database is down and exits 1."

		public function testRefreshSaysTheDatabaseIsDownWhenThePinIsRightButSilent() {
			$result = $this->refresh(['ANSWER_1' => '10.0.0.3', 'ANSWER_2' => '10.0.0.3', 'SOCKET' => '1']);

			$this->assertSame(1, $result['status']);
			$this->assertStringContainsString('the database itself is down', $result['output']);
		}

			// "Never let it ask the local resolver": every lookup names its
			// server, taking turns across the list.

		public function testRefreshNamesADnsServerForEveryLookup() {
			$calls = array_values(array_filter($this->refresh([])['calls'], fn($call) => str_starts_with($call, 'dig ')));

			$this->assertCount(8, $calls);

			foreach($calls as $index => $call) {
				$this->assertStringEndsWith(' @' . ($index % 4 + 1), $call);
			}
		}
	}

?>
