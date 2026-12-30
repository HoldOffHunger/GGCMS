<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-295: the drift check lays the configuration checkout over the
		engine's, as deploy.sh does, and names what the host holds
		differently.  The fixture is two small git repositories and a
		deployed tree in the scratch directory.
	*/

	class SourceDriftTest extends GGCMSTestCase {
		public function drift() {
			$this->requireCLI(['file'=>'classes/Source/SourceDrift.php']);

			return new SourceDrift();
		}

		public function put($path, $content) {
			if(!is_dir(dirname($path))) {
				mkdir(dirname($path), 0777, TRUE);
			}
			file_put_contents($path, $content);
		}

		public function repository($directory, $files) {
			foreach($files as $path => $content) {
				$this->put($directory . '/' . $path, $content);
			}
			$git = 'git -C ' . escapeshellarg($directory) . ' -c safe.directory=* -c user.name=test -c user.email=test@example.invalid ';
			shell_exec('git init -q ' . escapeshellarg($directory));
			shell_exec($git . 'add -A');
			shell_exec($git . 'commit -q -m fixture');
		}

		public function fixture() {
			$scratch = $this->emptyScratchDirectory();

			$this->repository($scratch . '/engine', [
				'usr/lib/ggcms/src/index.php'=>"engine\n",
				'usr/lib/ggcms/src/view.php'=>"view\n",
				'etc/ggcms/clonefrom.php'=>"engine default\n",
				'var/www/html/index.php'=>"front\n",
				'Docs/Readme.md'=>"not deployed\n",
			]);
			$this->repository($scratch . '/config', [
				'etc/ggcms/clonefrom.php'=>"live config\n",
				'usr/lib/ggcms/src/templates/site/page.php'=>"template\n",
			]);

			$host = $scratch . '/host';
			$this->put($host . '/usr/lib/ggcms/src/index.php', "engine\n");
			$this->put($host . '/usr/lib/ggcms/src/view.php', "view, hand-edited on the host\n");
			$this->put($host . '/etc/ggcms/clonefrom.php', "live config\n");
			$this->put($host . '/usr/lib/ggcms/src/templates/site/page.php', "template\n");
			$this->put($host . '/var/www/html/test.php', "<?php phpinfo();\n");
			$this->put($host . '/var/www/html/_cache/revoltlib.com/index.html', "cached\n");
			$this->put($host . '/var/www/html/css/build/site-1.css', "built\n");
			$this->put($host . '/etc/ggcms/com.revoltlib/secrets/db.txt', "secret\n");

			return ['scratch'=>$scratch, 'host'=>$host, 'checkouts'=>[$scratch . '/engine', $scratch . '/config']];
		}

		public function testTheBlobHashIsGits() {
			$file = $this->emptyScratchDirectory() . '/hello.txt';
			file_put_contents($file, "hello\n");

				// What `git hash-object` gives for "hello\n", the example in git's own documentation
			$this->assertSame('ce013625030ba8dba906f756967f9e9ca394464a', $this->drift()->blobHash(['file'=>$file]));
		}

		public function testEachGroupFindsItsOwn() {
			$fixture = $this->fixture();

			$report = $this->drift()->report(['root'=>$fixture['host'], 'checkouts'=>$fixture['checkouts']]);

			$this->assertSame(['usr/lib/ggcms/src/view.php'], $report['changed']);
			$this->assertSame(['var/www/html/index.php'], $report['missing']);
			$this->assertSame(['var/www/html/test.php'], $report['extra'], 'the cache, the builds and the secrets are the host\'s own');
			$this->assertSame([], $report['local']);
		}

		public function testTheConfigurationLandsOverTheEngine() {
			$fixture = $this->fixture();

			$expected = $this->drift()->expectedFiles(['checkouts'=>$fixture['checkouts']]);

			$this->assertArrayHasKey('usr/lib/ggcms/src/templates/site/page.php', $expected);
			$this->assertArrayNotHasKey('Docs/Readme.md', $expected, 'only the deployed trees');

			$report = $this->drift()->report(['root'=>$fixture['host'], 'checkouts'=>$fixture['checkouts']]);
			$this->assertNotContains('etc/ggcms/clonefrom.php', $report['changed'], 'the host holds the configuration repository\'s copy, as deploy.sh leaves it');
		}

		public function testUncommittedChangesInACheckoutAreLocal() {
			$fixture = $this->fixture();
			file_put_contents($fixture['scratch'] . '/engine/usr/lib/ggcms/src/index.php', "edited in the checkout\n");

			$report = $this->drift()->report(['root'=>$fixture['host'], 'checkouts'=>$fixture['checkouts']]);

			$this->assertCount(1, $report['local']);
			$this->assertStringContainsString('usr/lib/ggcms/src/index.php', $report['local'][0]);
		}

		public function testNothingIsChanged() {
			$fixture = $this->fixture();
			$before = shell_exec('cd ' . escapeshellarg($fixture['scratch']) . ' && find . -type f -not -path "*/.git/*" -exec sha1sum {} + | sort');

			$this->drift()->report(['root'=>$fixture['host'], 'checkouts'=>$fixture['checkouts']]);

			$this->assertSame($before, shell_exec('cd ' . escapeshellarg($fixture['scratch']) . ' && find . -type f -not -path "*/.git/*" -exec sha1sum {} + | sort'));
		}

		public function testANonCheckoutIsRefused() {
			$this->expectException(RuntimeException::class);

			$this->drift()->expectedFiles(['checkouts'=>[$this->emptyScratchDirectory()]]);
		}
	}

?>
