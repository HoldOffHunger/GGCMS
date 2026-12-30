<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-294: Ben's note, "No quotes are brackets allowed in username."
	*/

	class UsernamesTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();		# saves the request globals that GGCMSTestCase::tearDown() puts back
			$this->requireEngine(['file'=>'classes/Security/Usernames.php']);
		}

		public function testOrdinaryNamesPass() {
			foreach(['HoldOffHunger', 'Maïa B', 'anarcho_reader-42', 'Пётр', '大杉', 'a.b@c', 'semi;colon & amp'] as $username) {
				$this->assertSame('', Usernames::Problem($username), $username);
			}
		}

		public function testQuotesAndBracketsAreRefused() {
			foreach(['"quoted"', "O'Brien", 'back`tick', '(paren)', '[square]', '{curly}', '<b>bold</b>', 'half<'] as $username) {
				$this->assertSame('characters', Usernames::Problem($username), $username);
			}
		}

		public function testControlCharactersAreRefused() {
			$this->assertSame('characters', Usernames::Problem("tab\there"));
			$this->assertSame('characters', Usernames::Problem("bell\x07"));
		}

		public function testBlankTooLongAndReserved() {
			$this->assertSame('empty', Usernames::Problem('   '));
			$this->assertSame('empty', Usernames::Problem(NULL));
			$this->assertSame('', Usernames::Problem(str_repeat('é', Usernames::MAX_LENGTH)), 'counted in characters, not bytes');
			$this->assertSame('too_long', Usernames::Problem(str_repeat('a', Usernames::MAX_LENGTH + 1)));
			$this->assertSame('reserved', Usernames::Problem('User #12'));
			$this->assertSame('reserved', Usernames::Problem('user  #1'));
			$this->assertSame('', Usernames::Problem('Username #1'), 'only the exact shape ggusername() shows');
		}

		public function testEveryProblemHasAnEnglishMessage() {
			foreach(['empty', 'too_long', 'characters', 'reserved', 'taken'] as $problem) {
				$this->assertNotSame('', Usernames::EnglishMessage($problem), $problem);
			}
		}

		public function testEveryLanguageHasTheUsernameText() {
			$folder = GGCMS_DIR . '../../../../etc/ggcms/clonefrom/language_scripts/user-preferences/';
			$english = NULL;

			foreach(glob($folder . '*.php') as $file) {
				require_once($file);
				$class = 'AbstractGlobals_languagescript_userpreferences_' . basename($file, '.php');
				$keys = array_keys($class::TEXT);
				sort($keys);
				$english = $english ?? $keys;
				$this->assertSame($english, $keys, basename($file) . ' has the same keys as the others');

				foreach(['empty', 'too_long', 'characters', 'reserved', 'taken', 'already_set', 'failed', 'saved', 'current', 'choose'] as $key) {
					$this->assertNotSame('', $class::TEXT['username_' . $key] ?? '', basename($file) . ' username_' . $key);
				}
				$this->assertStringContainsString('%s', $class::TEXT['username_current'], basename($file));
			}

			$this->assertNotNull($english, 'the language files were found');
		}
	}

?>
