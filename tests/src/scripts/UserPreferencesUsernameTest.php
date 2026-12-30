<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-294: a signed-in user with no username picks one on the
		preferences page.  The script runs without its constructor; the
		database is a stub that knows which usernames are taken.
	*/

	class UserPreferencesUsernameTestDatabase {
		public $taken = ['HoldOffHunger'];
		public $updates = [];

		public function GetRecords($args) {
			$username = $args['definition']['Username'] ?? NULL;

			foreach($this->taken as $taken) {
				if(strcasecmp($taken, (string)$username) === 0) {
					return [['id'=>1, 'Username'=>$taken]];
				}
			}

			return [];
		}

		public function UpdateRecord($args) {
			$this->updates[] = $args;

			return [['id'=>$args['where']['id'], 'Username'=>$args['update']['Username']]];
		}
	}

	class UserPreferencesUsernameTest extends GGCMSTestCase {
		public function preferences($args = []) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'classes/Security/Usernames.php']);
			$this->requireEngine(['file'=>'scripts/user-preferences.php']);
			require_once(GGCMS_DIR . '../../../../etc/ggcms/clonefrom/language_scripts/user-preferences/en.php');

			$preferences = $this->newWithoutConstructor(['class'=>'userpreferences']);
			$preferences->username_token = 'right-token';
			$preferences->current_username = $args['current'] ?? '';
			$preferences->handler = (object)[
				'db_access'=>new UserPreferencesUsernameTestDatabase(),
				'authentication'=>(object)['user_session'=>['User.id'=>7, 'User.Username'=>$args['current'] ?? '']],
				'abstractglobals'=>(object)['language_script'=>'AbstractGlobals_languagescript_userpreferences_en'],
			];

			return $preferences;
		}

		public function set($preferences, $username, $token = 'right-token') {
			return $preferences->SetUsername(['userid'=>7, 'username'=>$username, 'token'=>$token]);
		}

		public function testAGoodUsernameIsSaved() {
			$preferences = $this->preferences();

			$this->assertTrue($this->set($preferences, '  Maïa B  '));
			$this->assertCount(1, $preferences->handler->db_access->updates);
			$this->assertSame(['Username'=>'Maïa B'], $preferences->handler->db_access->updates[0]['update']);
			$this->assertSame(['id'=>7], $preferences->handler->db_access->updates[0]['where']);
			$this->assertSame('Maïa B', $preferences->handler->authentication->user_session['User.Username'], 'the session knows at once');
			$this->assertSame('Username saved.', $preferences->preference_message);
		}

		public function testAWrongTokenChangesNothing() {
			$preferences = $this->preferences();

			$this->assertFalse($this->set($preferences, 'Maïa B', 'forged'));
			$this->assertFalse($this->set($preferences, 'Maïa B', NULL));
			$this->assertSame([], $preferences->handler->db_access->updates);
			$this->assertSame('Reload your preferences and try again.', $preferences->preference_message);
		}

		public function testAnExistingUsernameIsNotChanged() {
			$preferences = $this->preferences(['current'=>'Bakunin1814']);

			$this->assertFalse($this->set($preferences, 'Someone Else'));
			$this->assertSame([], $preferences->handler->db_access->updates);
			$this->assertSame('Your username is already set.', $preferences->preference_message);
		}

		public function testRefusedUsernamesSayWhyAndKeepTheAttempt() {
			$cases = [
				'<b>me</b>'=>'Usernames can\'t contain quotes or brackets',
				'User #3'=>'Usernames can\'t start with',
				'holdoffhunger'=>'That username is already taken.',
				'   '=>'Choose a username.',
			];

			foreach($cases as $username => $message) {
				$preferences = $this->preferences();

				$this->assertFalse($this->set($preferences, $username), $username);
				$this->assertStringContainsString($message, $preferences->preference_message, $username);
				$this->assertSame([], $preferences->handler->db_access->updates, $username);
				$this->assertSame(trim($username), $preferences->username_attempt, 'kept in the box');
			}
		}
	}

?>
