<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-244: the trusted devices on the preferences page.  The script runs
		without its constructor, and the authentication is a stub that records
		what it is asked to sign out.
	*/

	class UserPreferencesDevicesTestAuthentication {
		public $calls = [];
		public $current = 5;

		public function TrustedDevices() {
			return $this;
		}

		public function CurrentDeviceId() {
			return $this->current;
		}

		public function SignOutDevice($args) {
			$this->calls[] = ['device', $args['userid'], $args['deviceid']];
			return in_array($args['deviceid'], ['5', '6'], TRUE);
		}

		public function SignOutEverywhere($args) {
			$this->calls[] = ['everywhere', $args['userid']];
			return TRUE;
		}

		public function Logout() {
			$this->calls[] = ['logout'];
		}
	}

	class UserPreferencesDevicesTest extends GGCMSTestCase {
		public function preferences() {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/user-preferences.php']);
			require_once(GGCMS_DIR . '../../../../etc/ggcms/clonefrom/language_scripts/user-preferences/en.php');

			$preferences = $this->newWithoutConstructor(['class'=>'userpreferences']);
			$preferences->devices_token = 'right-token';
			$preferences->username_token = 'username-token';
			$preferences->form_token = 'form-token';
			$preferences->handler = (object)[
				'authentication'=>new UserPreferencesDevicesTestAuthentication(),
				'abstractglobals'=>(object)['language_script'=>'AbstractGlobals_languagescript_userpreferences_en'],
			];

			return $preferences;
		}

		public function signOut($preferences, $deviceid, $token = 'right-token', $userid = 7) {
			return $preferences->SignOutDevices(['userid'=>$userid, 'deviceid'=>$deviceid, 'token'=>$token]);
		}

		public function testAWrongTokenSignsNothingOut() {
			foreach(['forged', '', NULL, ['right-token'], 'username-token', 'form-token'] as $token) {
				foreach(['6', NULL] as $deviceid) {
					$preferences = $this->preferences();
					$this->assertFalse($this->signOut($preferences, $deviceid, $token));
					$this->assertSame([], $preferences->handler->authentication->calls);
					$this->assertSame('Reload your preferences and try again.', $preferences->preference_message);
				}
			}
		}

		public function testNoTokenOnThePageMatchesNoToken() {
			$preferences = $this->preferences();
			$preferences->devices_token = '';		# signed out, or the site has it off

			$this->assertFalse($this->signOut($preferences, '6', ''));
			$this->assertSame([], $preferences->handler->authentication->calls);
		}

		public function testAnotherDevice() {
			$preferences = $this->preferences();

			$this->assertTrue($this->signOut($preferences, '6'));
			$this->assertSame([['device', 7, '6']], $preferences->handler->authentication->calls);
			$this->assertSame('That device has been signed out.', $preferences->preference_message);
		}

		public function testThisDeviceIsALogout() {
			$preferences = $this->preferences();

			$this->assertTrue($this->signOut($preferences, '5'));
			$this->assertSame([['device', 7, '5'], ['logout']], $preferences->handler->authentication->calls);
		}

		public function testADeviceThatIsNotTheirs() {
			$preferences = $this->preferences();

			$this->assertFalse($this->signOut($preferences, '9'));
			$this->assertSame('That device is no longer in your list.', $preferences->preference_message);
		}

			/*
				Fifteen idle minutes and ReAuthenticate() gives the session a new
				token on this very request.  The form it posts was made with the
				old one; the forms it prints will come back with the new one.
			*/

		public function testAFormSurvivesTheSessionTokenBeingReplaced() {
			$preferences = $this->preferences();
			$token = fn($session) => (new ReflectionMethod($preferences, 'FormToken'))->invoke($preferences, ['userid'=>7, 'purpose'=>'trusted-devices', 'sessiontoken'=>$session]);

			$display = new ReflectionMethod($preferences, 'display');
			$source = implode('', array_slice(file($display->getFileName()), $display->getStartLine() - 1, $display->getEndLine() - $display->getStartLine() + 1));
			$checked = strpos($source, "GetCookie(['cookie'=>'AuthenticationToken'])");
			$dispatched = strpos($source, 'SignOutDevices(');
			$printed = strpos($source, 'SessionToken()');

			$this->assertNotSame($token('old'), $token('new'));
			$this->assertTrue($checked !== FALSE && $checked < $dispatched && $dispatched < $printed, 'checked against the old, printed with the new');
		}

		public function testEverywhere() {
			$preferences = $this->preferences();

			$this->assertTrue($this->signOut($preferences, NULL));
			$this->assertSame([['everywhere', 7]], $preferences->handler->authentication->calls);
		}

		public function testEveryLanguageSaysAllOfIt() {
			$folder = dirname(__DIR__, 3) . '/etc/ggcms/clonefrom/language_scripts/user-preferences';
			require_once($folder . '/en.php');
			$english = AbstractGlobals_languagescript_userpreferences_en::TEXT;

			foreach(glob($folder . '/*.php') as $file) {
				require_once($file);
				$language = basename($file, '.php');
				$text = constant('AbstractGlobals_languagescript_userpreferences_' . $language . '::TEXT');

				$this->assertSame(array_keys($english), array_keys($text), $language);

				foreach($english as $key => $words) {
					preg_match_all('/%(?:\d\$)?[sd]/', $words, $wanted);
					preg_match_all('/%(?:\d\$)?[sd]/', $text[$key], $given);
					sort($wanted[0]);
					sort($given[0]);
					$this->assertSame($wanted[0], $given[0], $language . ' ' . $key);
				}
			}
		}
	}

?>
