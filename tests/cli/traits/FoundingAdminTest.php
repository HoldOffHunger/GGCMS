<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The founding admin's questions (J-369): the default from
		install_defaults.php, the username rules, an empty answer, input that
		ends, and where the password may come from.  None of it needs a
		database; making the account is tests/cli/integration/founding_admin.php.
	*/

	class FoundingAdminTest extends GGCMSTestCase {
		protected function tearDown(): void {
			putenv('GGCMS_FOUNDING_ADMIN_PASSWORD');

			parent::tearDown();
		}

			// 'config' the text of install_defaults.php, 'input' the lines typed,
			// 'argv7' the name as an argument, 'typed' the hidden answers
		public function newInstaller($args = []) {
			$this->requireCLI(['file'=>'traits/CLIAccess.php']);
			$this->requireCLI(['file'=>'traits/FoundingAdmin.php']);

			$argv = ['install_domain.php', 'example.test', 'y', 'y', 'Title', '', 'Code'];

			if(isset($args['argv7'])) {
				$argv[7] = $args['argv7'];
			}

			$installer = new class(['argv'=>$argv]) {
				use CLIAccess;
				use FoundingAdmin;

				public $globals;
				public $location;
				public $taken = [];
				public $typed;
				public $breached = [];

				public function installDefaultsLocation() { return $this->location; }
				public function usernameIsTaken($args) { return in_array($args['username'], $this->taken, TRUE); }
				public function hasTerminal() { return $this->typed !== NULL; }
				public function readHidden($args) { return (string) array_shift($this->typed); }

				public function breachedPasswords() {
					return new BreachedPasswords(['policy'=>'prevent', 'fetcher'=>function($prefix) {
						$lines = [str_repeat('0', 35) . ':0'];

						foreach($this->breached as $password) {
							$lines[] = substr(strtoupper(sha1($password)), 5) . ':12';
						}

						return implode("\n", $lines);
					}]);
				}
			};

			$installer->location = $this->emptyScratchDirectory() . '/install_defaults.php';
			$installer->typed = $args['typed'] ?? NULL;

			if(isset($args['config'])) {
				file_put_contents($installer->location, $args['config']);
			}

			$installer->handle = fopen('php://memory', 'r+');
			fwrite($installer->handle, $args['input'] ?? '');
			rewind($installer->handle);

			return $installer;
		}

		public function configText($username) {
			return '<?php return [\'founding_admin_username\'=>' . var_export($username, TRUE) . ']; ?>';
		}

			// The answer and what was printed on the way to it
		public function ask($args) {
			$installer = $this->newInstaller($args);
			$installer->taken = $args['taken'] ?? [];

			ob_start();
			$answer = $installer->askFoundingAdmin(['argv_index'=>7]);

			return [$answer, ob_get_clean()];
		}

		public function testInstallDefaults() {
			ob_start();
			$this->assertSame([], $this->newInstaller()->installDefaults(), 'no file');
			$this->assertSame('', ob_get_contents(), 'no file is not a fault');
			$this->assertSame(['founding_admin_username'=>'emma'], $this->newInstaller(['config'=>$this->configText('emma')])->installDefaults());
			ob_clean();

			foreach(['<?php ?>', '<?php return \'emma\'; ?>', '<?php return [; ?>', ''] as $broken) {
				$this->assertSame([], $this->newInstaller(['config'=>$broken])->installDefaults(), $broken);
				$this->assertStringContainsString('does not return an array', ob_get_contents(), $broken);
				ob_clean();
			}

			ob_end_clean();
		}

		public function testFoundingAdminDefault() {
			ob_start();
			$this->assertSame('emma', $this->newInstaller(['config'=>$this->configText('  emma ')])->foundingAdminDefault());

			foreach(['', NULL, 7, ['emma']] as $unusable) {
				$this->assertSame('', $this->newInstaller(['config'=>$this->configText($unusable)])->foundingAdminDefault());
			}

			ob_clean();
			$this->assertSame('', $this->newInstaller(['config'=>$this->configText('em<b>ma')])->foundingAdminDefault());
			$this->assertStringContainsString('is not used', ob_get_clean());
		}

		public function testAskFoundingAdmin() {
			$config = $this->configText('emma');

			[$answer, $printed] = $this->ask(['config'=>$config, 'input'=>"\n"]);
			$this->assertSame('emma', $answer, 'an empty answer takes the default');
			$this->assertStringContainsString('Founding admin\'s username [emma]: ', $printed);

			$this->assertSame('lucy', $this->ask(['config'=>$config, 'input'=>"lucy\n"])[0]);
			$this->assertSame('lucy', $this->ask(['config'=>$config, 'argv7'=>'lucy'])[0]);
			$this->assertSame('emma', $this->ask(['config'=>$config, 'argv7'=>''])[0]);
			$this->assertSame('emma', $this->ask(['config'=>$config])[0], 'no input at all');

			[$answer, $printed] = $this->ask(['input'=>"lucy\n"]);
			$this->assertSame('lucy', $answer);
			$this->assertStringContainsString('Founding admin\'s username: ', $printed, 'no config file, no default offered');
			$this->assertSame('', $this->ask([])[0], 'no config file and no input ends rather than asking for ever');
		}

		public function testAskFoundingAdminAsksAgainAfterABadName() {
			[$answer, $printed] = $this->ask(['input'=>"\"quoted\"\nUser #1\n" . str_repeat('a', 61) . "\n\ntaken\nlucy\n", 'taken'=>['taken']]);

			$this->assertSame('lucy', $answer);

			foreach(['characters', 'reserved', 'too_long', 'empty', 'taken'] as $problem) {
				$this->assertStringContainsString(Usernames::EnglishMessage($problem), $printed);
			}

			$this->assertSame('', $this->ask(['input'=>"<bad>\n"])[0], 'a bad name and then nothing');
			$this->assertSame('', $this->ask(['argv7'=>'taken', 'taken'=>['taken']])[0], 'an argument is not asked for again');
		}

			// Enter, a blank line, an empty argument and no input at all each
			// take the default, so each must find it taken
		public function testAskFoundingAdminNeverTakesATakenDefault() {
			$args = ['config'=>$this->configText('emma'), 'taken'=>['emma']];

			$this->assertSame('lucy', $this->ask($args + ['input'=>"emma\nlucy\n"])[0], 'typed');

			[$answer, $printed] = $this->ask($args + ['input'=>"\nlucy\n"]);
			$this->assertSame('lucy', $answer, 'Enter, then a free name');
			$this->assertStringContainsString(Usernames::EnglishMessage('taken'), $printed);
			$this->assertStringNotContainsString('[emma]', $printed, 'a taken default is not offered');

			$this->assertSame('lucy', $this->ask($args + ['input'=>"  \nlucy\n"])[0], 'a blank line');
			$this->assertSame('lucy', $this->ask($args + ['input'=>"\nlucy\n", 'argv7'=>''])[0], 'an empty argument');
			$this->assertSame('lucy', $this->ask($args + ['argv7'=>'lucy'])[0], 'an argument needs no default');

			foreach(['', "\n", "\n\n"] as $input) {
				[$answer, $printed] = $this->ask($args + ['input'=>$input]);
				$this->assertSame('', $answer, 'the input ends without a name');
				$this->assertStringContainsString(Usernames::EnglishMessage('taken'), $printed);
				$this->assertStringContainsString('The input ended', $printed);
			}
		}

		public function testFoundingAdminArgumentProblem() {
			$this->assertSame('', $this->newInstaller()->foundingAdminArgumentProblem(['argv_index'=>7]));
			$this->assertSame('', $this->newInstaller(['argv7'=>''])->foundingAdminArgumentProblem(['argv_index'=>7]));
			$this->assertSame('', $this->newInstaller(['argv7'=>'lucy'])->foundingAdminArgumentProblem(['argv_index'=>7]));
			$this->assertSame(Usernames::EnglishMessage('characters'), $this->newInstaller(['argv7'=>'(lucy)'])->foundingAdminArgumentProblem(['argv_index'=>7]));
		}

		public function askPassword($args) {
			ob_start();
			$password = $this->newInstaller($args)->askFoundingAdminPassword(['username'=>'lucy']);

			return [$password, ob_get_clean()];
		}

		public function testAskFoundingAdminPassword() {
			$this->assertSame('', $this->askPassword(['input'=>"y\n"])[0], 'piped input is never read as a password');
			$this->assertSame('a made-up one', $this->askPassword(['typed'=>['a made-up one', 'a made-up one']])[0]);
			$this->assertSame('', $this->askPassword(['typed'=>['']])[0]);

			[$password, $printed] = $this->askPassword(['typed'=>['a made-up one', 'a mistyped one', '']]);
			$this->assertSame('', $password);
			$this->assertStringContainsString('did not match', $printed);

			putenv('GGCMS_FOUNDING_ADMIN_PASSWORD=from the environment');
			[$password, $printed] = $this->askPassword([]);
			$this->assertSame('from the environment', $password);
			$this->assertStringNotContainsString('from the environment', $printed);

			putenv('GGCMS_FOUNDING_ADMIN_PASSWORD=' . str_repeat('a', 73));
			$this->assertSame('', $this->askPassword([])[0]);
		}

		public function testPasswordProblem() {
			$installer = $this->newInstaller();
			$installer->breached = ['a breached one'];

			$this->assertSame('', $installer->passwordProblem(['password'=>str_repeat('a', 72)]));
			$this->assertStringContainsString('72 bytes', $installer->passwordProblem(['password'=>str_repeat('a', 73)]));
			$this->assertStringContainsString('NUL', $installer->passwordProblem(['password'=>"a\0b"]));
			$this->assertStringContainsString('data breaches', $installer->passwordProblem(['password'=>'a breached one']));
		}

			/*
				A new site's accounts are its own, so the template has none.
			*/

		public function testTheTemplateCarriesNoAccount() {
			$template = file_get_contents(GGCMS_CLI_DIR . 'sql/clonefrom.sql');

			$this->assertStringContainsString('CREATE TABLE `User` (', $template);
			$this->assertStringContainsString('CREATE TABLE `UserAdmin` (', $template);
			$this->assertDoesNotMatchRegularExpression('/^INSERT INTO `User/m', $template);
			$this->assertDoesNotMatchRegularExpression('/@[a-z0-9-]+\.[a-z]/i', $template, 'an email address');
		}
	}

?>
