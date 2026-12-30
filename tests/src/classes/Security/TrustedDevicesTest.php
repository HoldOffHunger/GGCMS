<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-244's rules, with UserTrustedDevice, UserSession and User kept in
		arrays and a clock the tests move by hand.  Everything above the
		Store_* functions is the real thing; the SQL in them is tested against
		MySQL by tests/cli/integration/trusted_devices.php.
	*/

	class TrustedDevicesTestCookie {
		public $jar = [];
		public $set = [];

		public function GetCookie($args) {
			return $this->jar[$args['cookie']] ?? NULL;
		}

		public function SetCookie($args) {
			$this->set[] = $args;
			return TRUE;
		}
	}

	class TrustedDevicesTestIssueLogging {
		public $logs = [];

		public function createLog($args) {
			$this->logs[] = $args;
			return TRUE;
		}
	}

	class TrustedDevicesTestGlobals {
		public $enabled = TRUE;

		public function TrustedDevicesEnabled() {
			return $this->enabled;
		}
	}

		// The real Authentication, its two tables in arrays
	class TrustedDevicesTestAuthentication extends Authentication {
		public $store;

		public function Login_CreateSession($args) {
			$id = count($this->store->sessions) + 1;
			$this->store->sessions[$id] = ['Userid'=>$args['userid'], 'CookieToken'=>$args['cookietoken']];

			return ['id'=>$id, 'Userid'=>$args['userid'], 'CookieToken'=>$args['cookietoken']];
		}

		public function CheckCurrentAuthentication() {
			$this->user_session = NULL;
			$token = $this->SessionToken();

			foreach($this->store->sessions as $id => $session) {
				if($token && $session['CookieToken'] === $token && $this->TrustedDevices()->SessionStands(['sessionid'=>$id])) {
					$this->user_session = ['id'=>$id, 'User.id'=>$session['Userid']];
					return TRUE;
				}
			}

			return 0;
		}
	}

	class TrustedDevicesTestDatabase {
		public $store;
		public $fails = FALSE;

		public function RunQuery($args) {
			if($this->fails) {
				return ['line'=>1, 'error'=>'gone'];
			}

			if(!str_starts_with($args['sql'], 'UPDATE UserSession SET CookieToken = \'\'') || !str_ends_with($args['sql'], 'WHERE Userid = ?')) {
				throw new LogicException('Not a query this test knows: ' . $args['sql']);
			}

			foreach($this->store->sessions as $id => $session) {
				if($session['Userid'] === $args['args'][0]) {
					$this->store->sessions[$id]['CookieToken'] = '';
				}
			}

			return [];
		}

		public function UpdateRecord($args) {
			if($args['type'] === 'UserSession') {
				foreach($this->store->sessions as $id => $session) {
					if($session['CookieToken'] === $args['where']['CookieToken']) {
						$this->store->sessions[$id]['CookieToken'] = '';
					}
				}

				return [];
			}

			if(!isset($this->store->users[$args['where']['id']])) {
				return [];
			}

			$this->store->users[$args['where']['id']] = $args['update']['PasswordHash'];

			return [['id'=>$args['where']['id']]];
		}
	}

	class TrustedDevicesTestSubject extends TrustedDevices {
		public $clock = 1000000;
		public $devices = [];
		public $sessions = [];
		public $users = [7=>'hash of seven', 8=>'hash of eight'];
		public $before_rotate = NULL;		# what another tab does between this one's two queries
		public $broken = FALSE;

		public function Row($id) {
			if($this->broken) {
				throw new RuntimeException('no table');
			}

			if(!isset($this->devices[$id])) {
				return NULL;
			}

			$device = $this->devices[$id];

			return $device + [
				'id'=>$id,
				'Expired'=>(int)($device['Expires'] <= $this->clock),
				'SecondsLeft'=>$device['Expires'] - $this->clock,
				'JustRotated'=>(int)($device['Rotated'] > $this->clock - self::GRACE_SECONDS),
				'AccountExists'=>(int)isset($this->users[$device['Userid']]),
				'PasswordUnchanged'=>isset($this->users[$device['Userid']]) ? (int)($this->users[$device['Userid']] === $device['Mark']) : NULL,
			];
		}

		public function FindBy($field, $value) {
			foreach($this->devices as $id => $device) {
				if($device[$field] === $value) {
					return $this->Row($id);
				}
			}

			return $this->broken ? $this->Row(0) : NULL;
		}

		public function Store_Find($args) {
			return $this->FindBy('Selector', $args['selector']);
		}

		public function Store_FindBySession($args) {
			return $this->FindBy('UserSessionid', (int)$args['sessionid']);
		}

		public function Store_FindBySessionToken($args) {
			foreach($this->sessions as $id => $session) {
				if($args['cookietoken'] && $session['CookieToken'] === $args['cookietoken']) {
					return $this->FindBy('UserSessionid', $id);
				}
			}

			return NULL;
		}

		public function Store_Create($args) {
			if($this->broken) {
				throw new RuntimeException('no table');
			}

			$this->devices[count($this->devices) + 100] = [
				'Userid'=>$args['userid'], 'UserSessionid'=>$args['sessionid'], 'Selector'=>$args['selector'],
				'ValidatorHash'=>strtoupper($args['hash']), 'PreviousValidatorHash'=>str_repeat('0', 64),
				'Label'=>$args['label'], 'Mark'=>$this->users[$args['userid']],
				'Rotated'=>$this->clock, 'Expires'=>$this->clock + self::LIFETIME_DAYS * 86400,
			];
		}

		public function Store_Rotate($args) {
			if($this->before_rotate) {
				($this->before_rotate)();
			}

			$device = $this->devices[$args['deviceid']] ?? NULL;

			if(!$device || $device['ValidatorHash'] !== strtoupper($args['oldhash'])) {
				return FALSE;
			}

			$this->devices[$args['deviceid']] = [
				'PreviousValidatorHash'=>$device['ValidatorHash'], 'ValidatorHash'=>strtoupper($args['newhash']),
				'UserSessionid'=>$args['sessionid'], 'Rotated'=>$this->clock,
			] + $device;

			return TRUE;
		}

		public function Store_Relink($args) {
			$this->devices[$args['deviceid']]['UserSessionid'] = $args['sessionid'];
		}

		public function Store_Disarm($args) {
			$this->devices[$args['deviceid']]['ValidatorHash'] = $this->devices[$args['deviceid']]['PreviousValidatorHash'] = str_repeat('0', 64);
		}

		public function Store_SessionOf($args) {
			return $this->devices[$args['deviceid']]['UserSessionid'] ?? 0;
		}

		public function Store_Delete($args) {
			unset($this->devices[$args['deviceid']]);
		}

		public function Store_DeleteAll($args) {
			$this->devices = array_filter($this->devices, fn($device) => $device['Userid'] !== $args['userid']);
		}

		public function Store_DeleteExpired($args) {
			$this->devices = array_filter($this->devices, fn($device) => $device['Userid'] !== $args['userid'] || $device['Expires'] > $this->clock);
		}

		public function Store_List($args) {
			$list = [];

			foreach($this->devices as $id => $device) {
				if($device['Userid'] === $args['userid']) {
					$list[] = ['id'=>$id] + $device;
				}
			}

			return $list;
		}

		public function Store_SessionToken($args) {
			return $this->sessions[$args['sessionid']]['CookieToken'] ?? '';
		}

		public function Store_EndSession($args) {
			if(isset($this->sessions[$args['sessionid']])) {
				$this->sessions[$args['sessionid']]['CookieToken'] = '';
			}
		}
	}

	class TrustedDevicesTest extends GGCMSTestCase {
		public function newDevices() {
			$handler = (object)[
				'cookie_token'=>NULL,
				'cookie'=>new TrustedDevicesTestCookie(),
				'issue_logging'=>new TrustedDevicesTestIssueLogging(),
				'globals'=>new TrustedDevicesTestGlobals(),
				'time'=>(object)['time'=>5000000],
				'db_access'=>new TrustedDevicesTestDatabase(),
			];

			$handler->authentication = new TrustedDevicesTestAuthentication(['handler'=>$handler]);
			$devices = new TrustedDevicesTestSubject(['handler'=>$handler]);
			$handler->authentication->trusted_devices = $devices;
			$handler->authentication->store = $devices;
			$handler->db_access->store = $devices;

			return $devices;
		}

			// The next request, from a browser holding these cookies
		public function request($devices, $jar) {
			$devices->handler->cookie_token = NULL;
			$devices->handler->cookie->jar = $jar;
			$devices->handler->cookie->set = [];
			$devices->handler->authentication->user_session = NULL;

			return $devices;
		}

			// What the browser holds once the response's cookies have landed
		public function jarAfter($devices) {
			$jar = $devices->handler->cookie->jar;

			foreach($devices->handler->cookie->set as $cookie) {
				if($cookie['value'] === NULL) {
					unset($jar[$cookie['key']]);
				} else {
					$jar[$cookie['key']] = $cookie['value'];
				}
			}

			return $jar;
		}

		public function signIn($devices, $user_id = 7, $trust = TRUE, $jar = []) {
			$this->request($devices, $jar);
			$authentication = $devices->handler->authentication;
			$authentication->Login_Successful(['useraccount'=>[['id'=>$user_id]], 'trustdevice'=>$trust]);

			return $this->jarAfter($devices);
		}

		public function deviceOnly($jar) {
			return [TrustedDevices::COOKIE=>$jar[TrustedDevices::COOKIE]];
		}

		public function testOffUnlessTheSiteSaysSo() {
			$this->assertTrue($this->newDevices()->Enabled());
			$this->assertFalse((new TrustedDevices(['handler'=>NULL]))->Enabled(), 'no handler');
			$this->assertFalse((new TrustedDevices(['handler'=>(object)['globals'=>new stdClass()]]))->Enabled(), 'globals from before the switch');

			$devices = $this->newDevices();
			$devices->handler->globals->enabled = FALSE;
			$devices->broken = TRUE;		# a site without the table: anything that asks for it throws

			$jar = $this->signIn($devices);
			$this->assertSame(['AuthenticationToken'], array_keys($jar), 'signed in as before, and no second cookie');
			$this->assertFalse($this->request($devices, [TrustedDevices::COOKIE=>str_repeat('a', 32) . '.' . str_repeat('b', 64)])->SignIn());
			$this->assertSame([], $devices->handler->cookie->set, 'the cookie is not even cleared');
			$this->assertTrue($devices->SessionStands(['sessionid'=>1]));
			$this->assertSame([], $devices->DevicesFor(['userid'=>7]));
			$this->assertSame([], $devices->handler->issue_logging->logs);
		}

		public function testClonefromHasItOff() {
			$source = file_get_contents(dirname(__DIR__, 4) . '/etc/ggcms/clonefrom.php');

			$this->assertMatchesRegularExpression('/function TrustedDevicesEnabled\(\) \{\s+return FALSE;/', $source);
		}

		public function testTheCookieAndWhatIsStored() {
			$devices = $this->newDevices();
			$this->signIn($devices);

			$cookie = $devices->handler->cookie->set[0];
			$this->assertSame(TrustedDevices::COOKIE, $cookie['key']);
			$this->assertTrue($cookie['secure']);
			$this->assertTrue($cookie['httponly']);
			$this->assertSame('Lax', $cookie['samesite']);
			$this->assertSame(5000000 + 90 * 86400, $cookie['expires']);

			[$selector, $validator] = explode('.', $cookie['value']);
			$device = $devices->devices[100];
			$this->assertSame($selector, $device['Selector']);
			$this->assertSame(strtoupper(hash('sha256', $validator)), $device['ValidatorHash']);
			$this->assertStringNotContainsStringIgnoringCase($validator, json_encode($device), 'the validator itself is kept nowhere');
		}

		public function testTheCookieNameIsOneEveryCacheAlreadyLooksFor() {
			$htaccess = file_get_contents(dirname(__DIR__, 4) . '/var/www/html/.htaccess');
			preg_match_all('/HTTP_COOKIE\} !(\S+) \[NC\]/', $htaccess, $rules);

			$this->assertCount(3, $rules[1]);

			foreach($rules[1] as $rule) {
				$this->assertSame(1, preg_match('/' . $rule . '/i', 'a=b; ' . TrustedDevices::COOKIE . '=x'), $rule);
			}

			$this->assertStringContainsString('authenticationtoken', strtolower(TrustedDevices::COOKIE), 'Cloudflare\'s rule');
		}

		public function testATrustedBrowserIsSignedInAndItsValidatorReplaced() {
			$devices = $this->newDevices();
			$first = $this->signIn($devices);

			$this->assertTrue($this->request($devices, $this->deviceOnly($first))->SignIn());
			$second = $this->jarAfter($devices);

			$this->assertSame(7, $devices->handler->authentication->user_session['User.id']);
			$this->assertSame(100, $devices->CurrentDeviceId());
			$this->assertNotSame($first[TrustedDevices::COOKIE], $second[TrustedDevices::COOKIE]);
			$this->assertNotSame($first['AuthenticationToken'], $second['AuthenticationToken'], 'a new session id');
			$this->assertSame('', $devices->sessions[1]['CookieToken'], 'the session it replaces is over');
			$this->assertSame($second['AuthenticationToken'], $devices->sessions[2]['CookieToken']);
		}

		public function testReplacingTheValidatorDoesNotExtendTheNinetyDays() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);
			$devices->clock += 80 * 86400;
			$this->request($devices, $this->deviceOnly($jar))->SignIn();

			$this->assertSame(5000000 + 10 * 86400, array_column($devices->handler->cookie->set, 'expires', 'key')[TrustedDevices::COOKIE]);
		}

		public function testAReusedTokenSignsTheDeviceOut() {
			$devices = $this->newDevices();
			$stolen = $this->signIn($devices);
			$other = $this->signIn($devices);

			$this->request($devices, $this->deviceOnly($stolen))->SignIn();
			$owner = $this->jarAfter($devices);
			$devices->clock += TrustedDevices::GRACE_SECONDS;

			$this->assertFalse($this->request($devices, $this->deviceOnly($stolen))->SignIn());
			$this->assertArrayNotHasKey(TrustedDevices::COOKIE, $this->jarAfter($devices));
			$this->assertSame('Trusted Device Token Reused', $devices->handler->issue_logging->logs[0]['issuetype']);
			$this->assertStringNotContainsString(explode('.', $stolen[TrustedDevices::COOKIE])[1], $devices->handler->issue_logging->logs[0]['description']);

			$this->assertSame([101], array_keys($devices->devices), 'the copied device is gone and the other is not');
			$this->request($devices, $owner);
			$this->assertSame(0, $devices->handler->authentication->CheckCurrentAuthentication(), 'whoever used the token first is out as well');
			$this->assertFalse($devices->SignIn());
			$this->assertTrue($this->request($devices, $this->deviceOnly($other))->SignIn());
		}

		public function testAWrongValidatorOnARealSelectorIsReuse() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);
			$forged = [TrustedDevices::COOKIE=>explode('.', $jar[TrustedDevices::COOKIE])[0] . '.' . str_repeat('0', 64)];

			$this->assertFalse($this->request($devices, $forged)->SignIn());
			$this->assertSame([], $devices->devices);
		}

			/*
				Two tabs reopen at once: this one reads the row, the other
				replaces the validator, and this one's replacement finds the old
				hash gone.
			*/

		public function testTwoTabsRacing() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);
			$winner = NULL;

			$devices->before_rotate = function() use ($devices, $jar, &$winner) {
				$devices->before_rotate = NULL;
				$this->request($devices, $this->deviceOnly($jar))->SignIn();
				$winner = $this->jarAfter($devices);
				$this->request($devices, $this->deviceOnly($jar));
			};

			$this->assertTrue($this->request($devices, $this->deviceOnly($jar))->SignIn(), 'the losing tab still opens signed in');
			$this->assertSame([], $devices->handler->cookie->set, 'and is handed no cookie, so an old token is worth one page');
			$this->assertSame(7, $devices->handler->authentication->user_session['User.id']);

			$live = array_filter(array_column($devices->sessions, 'CookieToken'));
			$this->assertSame([$winner['AuthenticationToken']], array_values($live), 'one session, the winner\'s');
			$this->assertSame([], $devices->handler->issue_logging->logs, 'not theft');
			$this->assertTrue($this->request($devices, $this->deviceOnly($winner))->SignIn());
		}

		public function testADeviceSignedOutWhileItSignsIn() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);

			$devices->before_rotate = function() use ($devices) {
				$devices->SignOutDevice(['userid'=>7, 'deviceid'=>'100']);
			};

			$this->assertFalse($this->request($devices, $this->deviceOnly($jar))->SignIn());
			$this->assertSame([], array_filter(array_column($devices->sessions, 'CookieToken')), 'the session made for it is closed again');
		}

		public function testAnExpiredDeviceIsRefusedAndItsSessionEnds() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);

			$devices->clock += 90 * 86400 - 1;
			$this->request($devices, $jar);
			$this->assertTrue($devices->handler->authentication->CheckCurrentAuthentication(), 'the last second');

			$devices->clock += 1;
			$this->request($devices, $jar);
			$this->assertSame(0, $devices->handler->authentication->CheckCurrentAuthentication());

			$jar = $this->signIn($devices);
			$devices->clock += 90 * 86400;
			$this->assertFalse($this->request($devices, $this->deviceOnly($jar))->SignIn());
			$this->assertSame([], $devices->devices);
		}

		public function testAPasswordChangedAnywhereEndsATrustedSession() {
			$devices = $this->newDevices();
			$live = $this->signIn($devices);
			$lapsed = $this->signIn($devices);
			$other = $this->signIn($devices, 8);
			$devices->users[7] = 'a new hash';

			$this->request($devices, $live);
			$this->assertSame(0, $devices->handler->authentication->CheckCurrentAuthentication());
			$this->assertFalse($this->request($devices, $this->deviceOnly($lapsed))->SignIn());
			$this->assertTrue($this->request($devices, $this->deviceOnly($other))->SignIn(), 'another account');
		}

		public function testADeletedAccountIsRefused() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);
			unset($devices->users[7]);

			$this->assertFalse($this->request($devices, $this->deviceOnly($jar))->SignIn());
			$this->assertSame([], $devices->devices);
		}

			// Each reason alone: a deleted account's password reads as NULL from MySQL, which would otherwise hide the first
		public function testDeviceStands() {
			$devices = $this->newDevices();
			$good = ['Expired'=>'0', 'AccountExists'=>'1', 'PasswordUnchanged'=>'1'];

			$this->assertTrue($devices->DeviceStands(['device'=>$good]));

			foreach([['Expired'=>'1'], ['AccountExists'=>'0'], ['PasswordUnchanged'=>'0'], ['PasswordUnchanged'=>NULL]] as $wrong) {
				$this->assertFalse($devices->DeviceStands(['device'=>$wrong + $good]), json_encode($wrong));
			}
		}

		public function testChangePasswordSignsOutEveryDevice() {
			$devices = $this->newDevices();
			$this->signIn($devices);
			$this->signIn($devices, 7, FALSE);
			$other = $this->signIn($devices, 8);
			$authentication = $devices->handler->authentication;

			foreach(['', NULL, str_repeat('a', 73), "a\0b"] as $refused) {
				$this->assertFalse($authentication->ChangePassword(['userid'=>7, 'password'=>$refused]));
			}

			$this->assertFalse($authentication->ChangePassword(['userid'=>999, 'password'=>'made up']), 'no such account');
			$this->assertSame('hash of seven', $devices->users[7], 'nothing stored');

			$this->assertTrue($authentication->ChangePassword(['userid'=>7, 'password'=>'made up']));
			$this->assertTrue(password_verify('made up', $devices->users[7]));
			$this->assertSame([101], array_keys($devices->devices), 'only the other account\'s device is left');
			$this->assertSame([$other['AuthenticationToken']], array_values(array_filter(array_column($devices->sessions, 'CookieToken'))));
		}

		public function testSigningOutEverywhereEndsEverySession() {
			$devices = $this->newDevices();
			$this->signIn($devices);
			$this->signIn($devices, 7, FALSE);
			$jar = $this->signIn($devices);

			$this->request($devices, $jar);
			$authentication = $devices->handler->authentication;
			$authentication->CheckCurrentAuthentication();
			$this->assertTrue($authentication->SignOutEverywhere(['userid'=>7]));

			$this->assertSame([], $devices->devices);
			$this->assertSame([], array_filter(array_column($devices->sessions, 'CookieToken')));
			$this->assertNull($authentication->user_session);
			$this->assertSame([], $this->jarAfter($devices), 'both cookies are cleared here');
		}

		public function testSigningOutEverywhereSaysSoWhenItFails() {
			$devices = $this->newDevices();
			$devices->handler->db_access->fails = TRUE;

			$this->expectException(RuntimeException::class);
			$devices->handler->authentication->SignOutEverywhere(['userid'=>7]);
		}

		public function testSigningOutForgetsOnlyThisDevice() {
			$devices = $this->newDevices();
			$this->signIn($devices);
			$jar = $this->signIn($devices);

			$this->request($devices, $jar);
			$devices->handler->authentication->Logout();

			$this->assertSame([100], array_keys($devices->devices));
			$this->assertSame([], $this->jarAfter($devices));
			$this->assertFalse($this->request($devices, $jar)->SignIn(), 'a kept copy of the cookies is worth nothing');
			$this->assertSame(0, $devices->handler->authentication->CheckCurrentAuthentication());
		}

		public function testSigningOutWithoutTheDeviceCookieStillForgetsIt() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);

			$this->request($devices, ['AuthenticationToken'=>$jar['AuthenticationToken']]);
			$devices->handler->authentication->Logout();
			$this->assertSame([], $devices->devices);
		}

			/*
				ReAuthenticate() gives a session a new token after fifteen idle
				minutes.  When that happened on logout.php itself, the old token
				was cleared, which no row held any more, and the new one lived on.
			*/

		public function testLogoutEndsTheSessionThisRequestReplaced() {
			$devices = $this->newDevices();
			$devices->handler->globals->enabled = FALSE;
			$jar = $this->signIn($devices, 7, FALSE);

			$this->request($devices, $jar);
			$devices->sessions[1]['CookieToken'] = 'replaced';
			$devices->handler->cookie_token = 'replaced';
			$devices->handler->authentication->Logout();

			$this->assertSame('', $devices->sessions[1]['CookieToken']);
		}

		public function testAFaultForgettingTheDeviceStillEndsTheSession() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);
			$this->request($devices, $jar);
			$devices->broken = TRUE;

			try {
				$devices->handler->authentication->Logout();
				$this->fail('a device left behind must be said');
			} catch(RuntimeException $exception) {
				$this->assertSame('Unable to forget this trusted device.', $exception->getMessage());
			}

			$this->assertSame('', $devices->sessions[1]['CookieToken']);
			$this->assertSame([], $this->jarAfter($devices));
		}

		public function testADeviceIsOnlySignedOutByItsOwnAccount() {
			$devices = $this->newDevices();
			$this->signIn($devices);

			$this->assertFalse($devices->SignOutDevice(['userid'=>8, 'deviceid'=>'100']));
			$this->assertFalse($devices->SignOutDevice(['userid'=>0, 'deviceid'=>'100']));

			foreach(['', '0', '-100', '100 OR 1=1', '1e2', "100\n", '100.0', '0100', ['100'], 100, NULL] as $deviceid) {
				$this->assertFalse($devices->SignOutDevice(['userid'=>7, 'deviceid'=>$deviceid]), json_encode($deviceid));
			}

			$this->assertCount(1, $devices->devices);
			$this->assertTrue($devices->SignOutDevice(['userid'=>7, 'deviceid'=>'100']));
			$this->assertSame([], $devices->devices);
			$this->assertSame('', $devices->sessions[1]['CookieToken'], 'its live session ends with it');
		}

		public function testSigningInAgainOnATrustedBrowser() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);
			$jar = $this->signIn($devices, 7, FALSE, $jar);
			$this->assertSame([100], array_keys($devices->devices), 'the same account, not ticked: still trusted');
			$this->assertSame(2, $devices->devices[100]['UserSessionid']);
			$this->assertSame('', $devices->sessions[1]['CookieToken']);

			$jar = $this->signIn($devices, 7, TRUE, $jar);
			$this->assertCount(1, $devices->devices, 'ticked: replaced, not doubled');

			$jar = $this->signIn($devices, 8, FALSE, $jar);
			$this->assertSame([], $devices->devices, 'another account: the first is forgotten here');
			$this->assertArrayNotHasKey(TrustedDevices::COOKIE, $jar);
		}

		public function testAForgedCookieCannotEndSomebodysTrust() {
			$devices = $this->newDevices();
			$jar = $this->signIn($devices);
			$forged = [TrustedDevices::COOKIE=>explode('.', $jar[TrustedDevices::COOKIE])[0] . '.' . str_repeat('0', 64)];

			$this->signIn($devices, 8, FALSE, $forged);
			$this->assertSame([100], array_keys($devices->devices));
		}

		public function testAMissingTableCostsTheTrustAndNotTheSignIn() {
			$devices = $this->newDevices();
			$devices->broken = TRUE;

			$jar = $this->signIn($devices);
			$this->assertSame(['AuthenticationToken'], array_keys($jar));
			$this->request($devices, $jar);
			$this->assertTrue($devices->handler->authentication->CheckCurrentAuthentication());
			$this->assertFalse($this->request($devices, [TrustedDevices::COOKIE=>str_repeat('a', 32) . '.' . str_repeat('b', 64)])->SignIn());
			$this->assertSame(['Trusted Devices Unavailable'], array_values(array_unique(array_column($devices->handler->issue_logging->logs, 'issuetype'))));
		}

		public function testPresentedToken() {
			$devices = $this->newDevices();
			$selector = str_repeat('0a', 16);
			$validator = str_repeat('b1', 32);

			$this->request($devices, [TrustedDevices::COOKIE=>$selector . '.' . $validator]);
			$this->assertSame(['selector'=>$selector, 'validator'=>$validator], $devices->PresentedToken());

			$refused = ['', '0', '.', $selector, $selector . '.', $selector . $validator, $selector . ':' . $validator, $selector . '.' . $validator . "\n", ' ' . $selector . '.' . $validator,
				strtoupper($selector) . '.' . $validator, $selector . '.' . $validator . '0', $selector . '.' . substr($validator, 1) . "\u{FF11}", [$selector . '.' . $validator], NULL];

			foreach($refused as $cookie) {
				$this->request($devices, [TrustedDevices::COOKIE=>$cookie]);
				$this->assertNull($devices->PresentedToken(), json_encode($cookie));
			}
		}

		public function testValidatorMatch() {
			$devices = $this->newDevices();
			$device = ['ValidatorHash'=>strtoupper(hash('sha256', 'now')), 'PreviousValidatorHash'=>strtoupper(hash('sha256', 'before')), 'JustRotated'=>1];

			$this->assertSame('current', $devices->ValidatorMatch(['device'=>$device, 'validator'=>'now']));
			$this->assertSame('justreplaced', $devices->ValidatorMatch(['device'=>$device, 'validator'=>'before']));
			$this->assertSame('reused', $devices->ValidatorMatch(['device'=>$device, 'validator'=>'earlier']));
			$this->assertSame('reused', $devices->ValidatorMatch(['device'=>['JustRotated'=>0] + $device, 'validator'=>'before']));
		}

		public function testHashesAreComparedInConstantTime() {
			$method = new ReflectionMethod('TrustedDevices', 'ValidatorMatch');
			$source = implode('', array_slice(file($method->getFileName()), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));

			$this->assertSame(2, substr_count($source, 'hash_equals('));
			$this->assertDoesNotMatchRegularExpression('/\$hash\s*[!=]==?|[!=]==?\s*\$hash/', $source);
		}

		public function testDeviceLabel() {
			$devices = $this->newDevices();
			$agents = [
				'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:140.0) Gecko/20100101 Firefox/140.0'=>'Firefox, Windows',
				'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0'=>'Edge, Windows',
				'Mozilla/5.0 (Linux; Android 14; SM-A025F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36'=>'Chrome, Android',
				'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1'=>'Safari, iPhone',
				'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0 Mobile/15E148 Safari/604.1'=>'Chrome, iPhone',
				'Mozilla/5.0 (X11; CrOS x86_64 14541.0.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'=>'Chrome, ChromeOS',
				'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15'=>'Safari, macOS',
				'<script>alert(1)</script> Linux'=>'Linux',
				'<b>me</b>'=>'',
				''=>'',
			];

			foreach($agents as $agent => $label) {
				$this->assertSame($label, $devices->DeviceLabel(['useragent'=>$agent]), $agent);
			}
		}
	}

?>
