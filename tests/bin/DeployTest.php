<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(__DIR__ . '/ShellScriptTestCase.php');

	/*
		bin/deploy.sh, held against Docs/Deployment.md, run in a sandbox:
		see ShellScriptTestCase.  Every rsync, chown, restart and purge is a
		stub that only logs, so these tests read the order and the flags of
		what a deploy would do.
	*/

	class DeployTest extends ShellScriptTestCase {
		public $repo;
		public $config;

		protected function setUp(): void {
			parent::setUp();

			$this->repo = $this->sandbox . '/ggcms';
			$this->config = $this->sandbox . '/ggcms-config';

			foreach([$this->repo, $this->config] as $checkout) {
				$this->git(['directory' => $this->sandbox, 'command' => 'init -q --bare ' . escapeshellarg($checkout . '.git')]);
				$this->git(['directory' => $this->sandbox, 'command' => 'clone -q ' . escapeshellarg($checkout . '.git') . ' ' . escapeshellarg($checkout)]);
				$this->git(['directory' => $checkout, 'command' => 'commit -q --allow-empty -m first']);
				$this->git(['directory' => $checkout, 'command' => 'push -q origin HEAD']);
			}

			mkdir($this->config . '/etc/ggcms', 0755, TRUE);
			mkdir($this->config . '/etc/nginx/sites-available', 0755, TRUE);

			foreach(['rsync', 'cp', 'mkdir', 'chown', 'chmod', 'apache2ctl', 'systemctl', 'php'] as $command) {
				$this->stub(['name' => $command]);
			}

			$this->stub(['name' => 'id', 'body' => 'echo 0']);
			$this->stub(['name' => 'df', 'body' => 'echo "Filesystem 1024-blocks Used Available Capacity Mounted"; echo "/dev/vda1 25000000 20000000 5000000 80% /"']);
			$this->stub(['name' => 'nginx']);
		}

		public function git($args) {
			shell_exec('cd ' . escapeshellarg($args['directory']) . ' && git -c user.name=Test -c user.email=test@example.invalid ' . $args['command'] . ' 2>&1');
		}

		public function deploy() {
			return $this->runScript(['script' => 'deploy.sh', 'environment' => ['GGCMS_REPO' => $this->repo, 'GGCMS_CONFIG_REPO' => $this->config]]);
		}

			// Deployment.md, "It will", 3 and 4: the engine with --delete,
			// /etc/ggcms and the docroot without.

		public function testDeployDeletesOnlyFromTheEngine() {
			$result = $this->deploy();

			$this->assertSame(0, $result['status'], $result['errors']);

			$engine = $result['calls'][$this->callIndex(['calls' => $result['calls'], 'prefix' => "rsync -a --delete --exclude src/data --exclude src/templates/ --exclude src/modules/private/ {$this->repo}/usr/lib/ggcms/"])] ?? '';
			$this->assertStringEndsWith(' /usr/lib/ggcms/', $engine);

			$this->assertContains("rsync -a {$this->repo}/etc/ggcms/ /etc/ggcms/", $result['calls']);
			$this->assertContains("rsync -a {$this->repo}/var/www/html/ /var/www/html/", $result['calls']);
		}

			// deploy.sh's header on 18 October 2026: the configuration goes in
			// ahead of the engine, and both are pulled before anything is
			// copied.

		public function testDeployCopiesConfigurationBeforeTheEngine() {
			$calls = $this->deploy()['calls'];

			$site_config = $this->callIndex(['calls' => $calls, 'prefix' => "rsync -a {$this->config}/etc/ggcms/ /etc/ggcms/"]);
			$engine = $this->callIndex(['calls' => $calls, 'prefix' => 'rsync -a --delete --exclude src/data']);

			$this->assertGreaterThan(-1, $site_config);
			$this->assertLessThan($engine, $site_config);
		}

			// Deployment.md, "It will", 5 to 8, and the Cloudflare purge last.

		public function testDeployRestartsApacheThenReloadsNginxThenPurges() {
			$calls = $this->deploy()['calls'];

			$order = array_map(fn($prefix) => $this->callIndex(['calls' => $calls, 'prefix' => $prefix]), [
				'chmod +x /usr/lib/ggcms/cli/scripts/',
				'chown -R www-data /usr/lib/ggcms /etc/ggcms /var/www',
				'apache2ctl configtest',
				'systemctl restart apache2',
				'nginx -t',
				'systemctl reload nginx',
				'php /usr/lib/ggcms/cli/scripts/public/cache/purge_edge_cache.php --all --quiet',
			]);

			$this->assertNotContains(-1, $order);
			$sorted = $order;
			sort($sorted);
			$this->assertSame($sorted, $order);
			$this->assertNotContains('systemctl reload apache2', $calls);
		}

			// Deployment.md, "It will", 8: nginx is reloaded only if nginx -t
			// passes.

		public function testDeployLeavesNginxAloneWhenItsConfigFails() {
			$this->stub(['name' => 'nginx', 'body' => 'exit 1']);

			$result = $this->deploy();

			$this->assertSame(1, $result['status']);
			$this->assertNotContains('systemctl reload nginx', $result['calls']);
			$this->assertStringContainsString('did not validate', $result['errors']);
		}

			// Deployment.md, "It will", 1.

		public function testDeployRefusesUnder512MB() {
			$this->stub(['name' => 'df', 'body' => 'echo "Filesystem 1024-blocks Used Available Capacity Mounted"; echo "/dev/vda1 25000000 24600000 400000 99% /"']);

			$result = $this->deploy();

			$this->assertSame(1, $result['status']);
			$this->assertSame(-1, $this->callIndex(['calls' => $result['calls'], 'prefix' => 'rsync']));
		}

			// A df whose answer can't be read must refuse too.  Before J-727
			// the comparison failed as a test, the if took it for "enough
			// space", and the deploy carried on blind.

		public function testDeployRefusesWhenTheFreeSpaceCannotBeRead() {
			$this->stub(['name' => 'df', 'body' => 'echo "df: cannot read table of mounted file systems" >&2; exit 1']);

			$result = $this->deploy();

			$this->assertSame(1, $result['status']);
			$this->assertSame(-1, $this->callIndex(['calls' => $result['calls'], 'prefix' => 'rsync']));
		}

			// Deployment.md, "Rolling back": git checkout <sha>, then
			// deploy.sh.  Before J-727 the deploy's git pull refused a
			// detached HEAD ("You are not currently on a branch") and the
			// documented rollback stopped before it copied anything.

		public function testDeployRollsBackFromADetachedHead() {
			$first = trim((string)shell_exec('git -C ' . escapeshellarg($this->repo) . ' rev-parse HEAD'));
			$this->git(['directory' => $this->repo, 'command' => 'commit -q --allow-empty -m second']);
			$this->git(['directory' => $this->repo, 'command' => 'push -q origin HEAD']);
			$this->git(['directory' => $this->repo, 'command' => 'checkout -q HEAD~1']);

			$result = $this->deploy();

			$this->assertSame(0, $result['status'], $result['errors']);
			$this->assertStringContainsString('not pulling', $result['output']);
			$this->assertGreaterThan(-1, $this->callIndex(['calls' => $result['calls'], 'prefix' => 'rsync -a --delete --exclude src/data']));
			$this->assertSame($first, trim((string)shell_exec('git -C ' . escapeshellarg($this->repo) . ' rev-parse HEAD')), 'the rollback stays where it was put');
		}

			// Before the fix, any failure of git symbolic-ref read as a
			// detached HEAD, so a fatal git error in the engine's checkout
			// (exit 128) deployed what was on disk as a rollback (Lola's
			// retest of J-727, 20 Dec 2026).  git fails only in the engine's
			// checkout here; the configuration's pull still works.

		public function brokenGit($args) {
			$real = trim((string)shell_exec('command -v git'));
			$this->stub(['name' => 'git', 'body' => 'if [ "$PWD" = ' . escapeshellarg($this->repo) . ' ]; then case "$1" in symbolic-ref) exit ' . (int)$args['symbolic_ref'] . ';; esac; echo "fatal: not a git repository" >&2; exit 128; fi; exec ' . escapeshellarg($real) . ' "$@"']);
		}

		public function testDeployRefusesWhenGitCannotReadTheCheckout() {
			$this->brokenGit(['symbolic_ref' => 128]);

			$result = $this->deploy();

			$this->assertSame(1, $result['status'], $result['output']);
			$this->assertStringNotContainsString('a rollback', $result['output']);
			$this->assertSame(-1, $this->callIndex(['calls' => $result['calls'], 'prefix' => 'rsync']));
		}

		public function testDeployRefusesADetachedHeadThatNamesNoCommit() {
			$this->brokenGit(['symbolic_ref' => 1]);

			$result = $this->deploy();

			$this->assertSame(1, $result['status'], $result['output']);
			$this->assertStringNotContainsString('a rollback', $result['output']);
			$this->assertSame(-1, $this->callIndex(['calls' => $result['calls'], 'prefix' => 'rsync']));
		}

			// A detached HEAD naming an object the checkout doesn't hold was
			// taken for a rollback: rev-parse --verify --short shortens forty
			// 1s without reading the object (Lola's combined pass on J-727,
			// 20 Dec 2026).

		public function testDeployRefusesARollbackToACommitThatDoesNotExist() {
			file_put_contents($this->repo . '/.git/HEAD', str_repeat('1', 40) . "\n");

			$result = $this->deploy();

			$this->assertSame(1, $result['status'], $result['output']);
			$this->assertStringNotContainsString('a rollback', $result['output']);
			$this->assertSame(-1, $this->callIndex(['calls' => $result['calls'], 'prefix' => 'rsync']));
		}

		public function testDeployRefusesToRunAsAnyoneButRoot() {
			$this->stub(['name' => 'id', 'body' => 'echo 1000']);

			$result = $this->deploy();

			$this->assertSame(1, $result['status']);
			$this->assertSame([], array_values(array_filter($result['calls'], fn($call) => !str_starts_with($call, 'id '))));
		}
	}

?>
