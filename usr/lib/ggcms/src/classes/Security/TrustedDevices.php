<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		"Trust this device" (J-244): a box at sign-in that keeps one browser
		signed in for ninety days, on as many browsers as a reader likes.

		A session (UserSession) lapses 160 hours after its last use.  A trusted
		browser also holds a second cookie in two parts, <selector>.<validator>.
		The selector finds the row in UserTrustedDevice; the validator proves
		the cookie is the one that row was made for, and only its SHA-256 is
		stored, so a copied database signs nobody in.  Both are random_bytes(),
		so a plain hash is enough: there is no short password to guess at.

		Each time the cookie signs a browser in, the validator is replaced.  A
		validator that has been replaced and turns up again is a copy: either
		the thief or the owner has already used it, and nothing says which, so
		the device is signed out and both have to sign in again.

		The cookie's name ends in AuthenticationToken on purpose.  .htaccess,
		nginx and Cloudflare's cache rule all look for that text anywhere in the
		Cookie header, so a trusted browser is never answered from a cache, and
		none of the three had to change.  See Docs/PageCache.md.

		Off unless a site's globals say TrustedDevicesEnabled().  While it is
		off, nothing here reads a cookie or a table.
	*/

	class TrustedDevices {
		public const COOKIE = 'TrustedDeviceAuthenticationToken';
		public const LIFETIME_DAYS = 90;
		
			/*
				A browser reopening five tabs sends the same cookie five times
				at once.  The first replaces the validator; for this long the one
				it replaced still opens the page it came for, and nothing more:
				no cookie is handed out for it.
			*/
		public const GRACE_SECONDS = 60;
		
		public $handler;
		public $current_device_id = 0;
		
		public function __construct($args) {
			$this->handler = $args['handler'];
		}
		
			// Enabled()
			// Tests: TrustedDevicesTest::testOffUnlessTheSiteSaysSo()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function Enabled() {
			$globals = $this->handler->globals ?? NULL;
			
			return is_object($globals) && method_exists($globals, 'TrustedDevicesEnabled') && $globals->TrustedDevicesEnabled() === TRUE;
		}
		
			// Signing In
			// -----------------------------------------------------------------
			
			/*
				A request with no session.  TRUE when the trusted cookie made
				one, and then the authentication object holds the reader exactly
				as an ordinary session lookup leaves them.
				
				This runs on pages anyone may read, so a database fault here
				leaves the reader signed out and an issue in the log, not a 500.
			*/
			
			// SignIn()
			// Tests: TrustedDevicesTest::testATrustedBrowserIsSignedInAndItsValidatorReplaced(), and the refusals after it
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function SignIn() {
			if(!$this->Enabled() || !$this->CookieIsPresent()) {
				return FALSE;
			}
			
			try {
				return $this->SignIn_WithCookie();
			} catch(Throwable $exception) {
				$this->LogIssue([
					'issuetype'=>'Trusted Devices Unavailable',
					'description'=>'A trusted device could not be checked, so the request continued signed out.  Has UserTrustedDevice been made on this site?',
				]);
				
				return FALSE;
			}
		}
		
		public function SignIn_WithCookie() {
			$presented = $this->PresentedToken();
			$device = $presented ? $this->Store_Find(['selector'=>$presented['selector']]) : NULL;
			
			if(!$device) {
				$this->ClearCookie();
				return FALSE;
			}
			
			$match = $this->ValidatorMatch(['device'=>$device, 'validator'=>$presented['validator']]);
			
			if($match === 'reused') {
				$this->SignIn_RefuseReuse(['device'=>$device]);
				return FALSE;
			}
			
			if(!$this->DeviceStands(['device'=>$device])) {
				$this->Revoke(['device'=>$device]);
				$this->ClearCookie();
				return FALSE;
			}
			
			if($match === 'current') {
				if($this->SignIn_Rotate(['device'=>$device, 'validator'=>$presented['validator']])) {
					return TRUE;
				}
				
					// Another tab replaced the validator between the two queries, or the device was signed out
				$device = $this->Store_Find(['selector'=>$presented['selector']]);
				
				if(!$device || $this->ValidatorMatch(['device'=>$device, 'validator'=>$presented['validator']]) !== 'justreplaced') {
					return FALSE;
				}
			}
			
			return $this->SignIn_JoinSession(['device'=>$device]);
		}
		
			/*
				The session is made first and the validator swapped second, in
				one statement that also names the session, and only if the
				validator is still the one presented.  So of two tabs exactly one
				wins, and by the time the other finds itself replaced, the session
				to join is already on the row.
			*/
		
		public function SignIn_Rotate($args) {
			$device = $args['device'];
			$authentication = $this->handler->authentication;
			
			$cookie_token = $authentication->GenerateCookieToken([]);
			$user_session = $authentication->Login_CreateSession([
				'userid'=>$device['Userid'],
				'cookietoken'=>$cookie_token,
			]);
			
			$validator = $this->NewValidator();
			
			$rotated = $this->Store_Rotate([
				'deviceid'=>$device['id'],
				'sessionid'=>$user_session['id'],
				'oldhash'=>$this->HashValidator(['validator'=>$args['validator']]),
				'newhash'=>$this->HashValidator(['validator'=>$validator]),
			]);
			
			if(!$rotated) {
				$this->Store_EndSession(['sessionid'=>$user_session['id']]);
				return FALSE;
			}
			
			$this->Store_EndSession(['sessionid'=>$device['UserSessionid']]);
			
			$authentication->Login_SetCookie(['cookietoken'=>$cookie_token]);
			$this->SendCookie([
				'selector'=>$device['Selector'],
				'validator'=>$validator,
				'seconds'=>(int)$device['SecondsLeft'],
			]);
			
			return (bool)$authentication->CheckCurrentAuthentication();
		}
		
		public function SignIn_JoinSession($args) {
			$cookie_token = $this->Store_SessionToken(['sessionid'=>$args['device']['UserSessionid']]);
			
			if($cookie_token === '') {
				return FALSE;
			}
			
			$this->handler->cookie_token = $cookie_token;
			
			return (bool)$this->handler->authentication->CheckCurrentAuthentication();
		}
		
		public function SignIn_RefuseReuse($args) {
			$device = $args['device'];
			
			$this->Revoke(['device'=>$device]);
			$this->ClearCookie();
			
			$this->LogIssue([
				'issuetype'=>'Trusted Device Token Reused',
				'description'=>'A trusted-device cookie for user ' . (int)$device['Userid'] . ' was presented after it had been replaced, so a copy of it exists.  That device (' . $device['Label'] . ') has been signed out.',
			]);
			
			return TRUE;
		}
			
			/*
				Whether the session just found may go on.  A session that belongs
				to no trusted device always may.  One that does ends when the
				ninety days do, and at once when the account's password is no
				longer the one it was trusted under, whichever tool changed it.
			*/
			
			// SessionStands()
			// Tests: TrustedDevicesTest::testAPasswordChangedAnywhereEndsATrustedSession()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function SessionStands($args) {
			$this->current_device_id = 0;
			
			if(!$this->Enabled()) {
				return TRUE;
			}
			
			try {
				$device = $this->Store_FindBySession(['sessionid'=>$args['sessionid']]);
				
				if(!$device) {
					return TRUE;
				}
				
				if(!$this->DeviceStands(['device'=>$device])) {
					$this->Revoke(['device'=>$device]);
					return FALSE;
				}
			} catch(Throwable $exception) {
				$this->LogIssue([
					'issuetype'=>'Trusted Devices Unavailable',
					'description'=>'Could not read UserTrustedDevice, so a session went on as an ordinary one.  Has the table been made on this site?',
				]);
				
				return TRUE;
			}
			
			$this->current_device_id = (int)$device['id'];
			
			return TRUE;
		}
			
			/*
				The trusted device this request comes from, or 0.  Signing out
				after inactivity (J-307) leaves a trusted device alone, and this
				is how it can tell.
			*/
		
		public function CurrentDeviceId() {
			return $this->current_device_id;
		}
			
			// After a Password or Google Sign-in
			// -----------------------------------------------------------------
			
			/*
				Ticked, this browser gets a new trusted device in place of any it
				had.  Not ticked, a browser already trusted for this same account
				stays trusted -- signing in through Google from a comment box
				shows no box to tick -- and one trusted for somebody else stops
				being, or it would turn back into them when this session ended.
				
				The sign-in itself has already worked, so a fault here costs the
				trust and not the sign-in.
			*/
			
			// AfterLogin()
			// Tests: TrustedDevicesTest::testSigningInAgainOnATrustedBrowser()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function AfterLogin($args) {
			$user_id = (int)$args['userid'];
			$session_id = (int)$args['sessionid'];
			
			if(!$this->Enabled() || !$user_id || !$session_id) {
				return FALSE;
			}
			
			try {
				$presented = $this->PresentedDevice();
				
				if($presented && !$args['trust'] && (int)$presented['Userid'] === $user_id && $this->DeviceStands(['device'=>$presented])) {
					$this->Store_Relink(['deviceid'=>$presented['id'], 'sessionid'=>$session_id]);
					$this->Store_EndSession(['sessionid'=>$presented['UserSessionid']]);
					return TRUE;
				}
				
				if($presented) {
					$this->Revoke(['device'=>$presented]);
				}
				
				if(!$args['trust']) {
					if($this->CookieIsPresent()) {
						$this->ClearCookie();
					}
					
					return TRUE;
				}
				
				$selector = bin2hex(random_bytes(16));
				$validator = $this->NewValidator();
				
				$this->Store_DeleteExpired(['userid'=>$user_id]);
				$this->Store_Create([
					'userid'=>$user_id,
					'sessionid'=>$session_id,
					'selector'=>$selector,
					'hash'=>$this->HashValidator(['validator'=>$validator]),
					'label'=>$this->DeviceLabel(['useragent'=>$_SERVER['HTTP_USER_AGENT'] ?? '']),
				]);
				
				$this->SendCookie([
					'selector'=>$selector,
					'validator'=>$validator,
					'seconds'=>self::LIFETIME_DAYS * 24 * 60 * 60,
				]);
			} catch(Throwable $exception) {
				$this->LogIssue([
					'issuetype'=>'Trusted Devices Unavailable',
					'description'=>'User ' . $user_id . ' signed in, but this device could not be trusted.  Has UserTrustedDevice been made on this site?',
				]);
				
				return FALSE;
			}
			
			return TRUE;
		}
			
			/*
				An old account's first sign-in rehashes its password (see
				Login_UpgradePassword()), which changes what is stored and not the
				password.  Devices trusted under the old form take the new mark.
				A fault costs those devices their trust, never this sign-in.
			*/
		
		public function FollowPasswordUpgrade($args) {
			if(!$this->Enabled()) {
				return FALSE;
			}
			
			try {
				$this->Store_FollowPasswordUpgrade($args);
			} catch(Throwable $exception) {
				$this->LogIssue([
					'issuetype'=>'Trusted Devices Unavailable',
					'description'=>'The trusted devices of user ' . (int)$args['userid'] . ' could not follow a password upgrade, so they will have to sign in again.',
				]);
				
				return FALSE;
			}
			
			return TRUE;
		}
			
			// Signing Out
			// -----------------------------------------------------------------
			
			/*
				This browser only.  Found by its cookie, or by its session when
				the cookie has gone missing.  Unlike signing in, a fault here is
				thrown: a reader told they are signed out must be.
			*/
			
			// ForgetThisDevice()
			// Tests: TrustedDevicesTest::testSigningOutForgetsOnlyThisDevice()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function ForgetThisDevice($args) {
			if(!$this->Enabled()) {
				return FALSE;
			}
			
			if($this->CookieIsPresent()) {
				$this->ClearCookie();
			}
			
			$this->current_device_id = 0;
			
			$devices = [
				$this->PresentedDevice(),
				$this->Store_FindBySessionToken(['cookietoken'=>$args['cookietoken']]),
			];
			
			foreach($devices as $device) {
				if($device) {
					$this->Revoke(['device'=>$device]);
				}
			}
			
			return TRUE;
		}
			
			/*
				One device from the reader's own list.  The account is part of the
				lookup, so an id copied from somebody else's list finds nothing.
			*/
			
			// SignOutDevice()
			// Tests: TrustedDevicesTest::testADeviceIsOnlySignedOutByItsOwnAccount()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function SignOutDevice($args) {
			$user_id = (int)$args['userid'];
			$device_id = $args['deviceid'];
			
			if(!$this->Enabled() || !$user_id || !is_string($device_id) || preg_match('/^[1-9][0-9]{0,9}$/D', $device_id) !== 1) {
				return FALSE;
			}
			
			foreach($this->DevicesFor(['userid'=>$user_id]) as $device) {
				if((int)$device['id'] === (int)$device_id) {
					return $this->Revoke(['device'=>$device]);
				}
			}
			
			return FALSE;
		}
		
		public function ForgetAll($args) {
			if(!$this->Enabled()) {
				return FALSE;
			}
			
			$this->Store_DeleteAll(['userid'=>(int)$args['userid']]);
			
			if($this->CookieIsPresent()) {
				$this->ClearCookie();
			}
			
			$this->current_device_id = 0;
			
			return TRUE;
		}
		
		public function DevicesFor($args) {
			if(!$this->Enabled() || !(int)$args['userid']) {
				return [];
			}
			
			return $this->Store_List(['userid'=>(int)$args['userid']]);
		}
			
			/*
				The row is disarmed before its session is read, or a tab signing
				in at that moment could move the device to a new session after we
				had looked, and leave that one behind.
			*/
		
		public function Revoke($args) {
			$device_id = $args['device']['id'];
			
			$this->Store_Disarm(['deviceid'=>$device_id]);
			$session_id = $this->Store_SessionOf(['deviceid'=>$device_id]);
			$this->Store_Delete(['deviceid'=>$device_id]);
			$this->Store_EndSession(['sessionid'=>$session_id]);
			
			return TRUE;
		}
			
			// Checking
			// -----------------------------------------------------------------
			
			/*
				GGCMS has no switch for disabling an account.  What it has is a
				deleted account, and a password changed to lock somebody out, and
				both are refused here.  If accounts ever get such a switch, this
				is the one place to read it for a trusted device.
			*/
			
			// DeviceStands()
			// Tests: TrustedDevicesTest::testDeviceStands()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function DeviceStands($args) {
			$device = $args['device'];
			
			return !(int)$device['Expired'] && (int)$device['AccountExists'] === 1 && (int)$device['PasswordUnchanged'] === 1;
		}
			
			/*
				'current', 'justreplaced' or 'reused'.  Anything that matches
				neither hash is 'reused' too: the selector alone is 128 random
				bits, so whoever sent it has held this device's cookie.
			*/
			
			// ValidatorMatch()
			// Tests: TrustedDevicesTest::testValidatorMatch()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function ValidatorMatch($args) {
			$device = $args['device'];
			$hash = $this->HashValidator(['validator'=>$args['validator']]);
			
			$is_current = hash_equals(strtolower((string)$device['ValidatorHash']), $hash);
			$is_previous = hash_equals(strtolower((string)$device['PreviousValidatorHash']), $hash);
			
			if($is_current) {
				return 'current';
			}
			
			return ($is_previous && (int)$device['JustRotated'] === 1) ? 'justreplaced' : 'reused';
		}
		
		public function PresentedDevice() {
			$presented = $this->PresentedToken();
			$device = $presented ? $this->Store_Find(['selector'=>$presented['selector']]) : NULL;
			
			if(!$device || $this->ValidatorMatch(['device'=>$device, 'validator'=>$presented['validator']]) === 'reused') {
				return NULL;
			}
			
			return $device;
		}
			
			// Tokens and Cookies
			// -----------------------------------------------------------------
			
			// PresentedToken()
			// Tests: TrustedDevicesTest::testPresentedToken()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function PresentedToken() {
			$cookie = $this->handler->cookie->GetCookie(['cookie'=>self::COOKIE]);
			
			if(!is_string($cookie) || preg_match('/^([0-9a-f]{32})\.([0-9a-f]{64})$/D', $cookie, $pieces) !== 1) {
				return NULL;
			}
			
			return [
				'selector'=>$pieces[1],
				'validator'=>$pieces[2],
			];
		}
		
		public function CookieIsPresent() {
			return $this->handler->cookie->GetCookie(['cookie'=>self::COOKIE]) !== NULL;
		}
		
		public function NewValidator() {
			return bin2hex(random_bytes(32));
		}
		
		public function HashValidator($args) {
			return hash('sha256', $args['validator']);
		}
		
		public function SendCookie($args) {
			return $this->handler->cookie->SetCookie([
				'key'=>self::COOKIE,
				'value'=>$args['selector'] . '.' . $args['validator'],
				'secure'=>TRUE,
				'httponly'=>TRUE,
				'samesite'=>'Lax',
				'expires'=>$this->handler->time->time + $args['seconds'],
			]);
		}
		
		public function ClearCookie() {
			return $this->handler->cookie->SetCookie([
				'key'=>self::COOKIE,
				'value'=>NULL,
				'secure'=>TRUE,
				'httponly'=>TRUE,
				'samesite'=>'Lax',
			]);
		}
			
			/*
				"Firefox, Windows": enough to tell a phone from a desktop in the
				list.  Built from the names below and never from the header's own
				text, which is whatever the browser cares to send.  Names that
				other browsers also carry come last: Edge says Chrome, and Chrome
				says Safari.
			*/
			
			// DeviceLabel()
			// Tests: TrustedDevicesTest::testDeviceLabel()
			// Test file: tests/src/classes/Security/TrustedDevicesTest.php
		public function DeviceLabel($args) {
			$user_agent = (string)$args['useragent'];
			
			$browsers = [
				'Edge'=>'/\bEdg(?:e|A|iOS)?\//',
				'Opera'=>'/\b(?:OPR|Opera)\//',
				'Samsung Internet'=>'/\bSamsungBrowser\//',
				'Firefox'=>'/\b(?:Firefox|FxiOS)\//',
				'Chrome'=>'/\b(?:Chrome|CriOS)\//',
				'Safari'=>'/\bSafari\//',
			];
			
			$systems = [
				'iPhone'=>'/\biPhone\b/',
				'iPad'=>'/\biPad\b/',
				'Android'=>'/\bAndroid\b/',
				'ChromeOS'=>'/\bCrOS\b/',
				'Windows'=>'/\bWindows\b/',
				'macOS'=>'/\bMacintosh\b/',
				'Linux'=>'/\bLinux\b/',
			];
			
			$label = [];
			
			foreach([$browsers, $systems] as $names) {
				foreach($names as $name => $pattern) {
					if(preg_match($pattern, $user_agent) === 1) {
						$label[] = $name;
						break;
					}
				}
			}
			
			return implode(', ', $label);
		}
		
		public function LogIssue($args) {
			if(isset($this->handler->issue_logging)) {
				return $this->handler->issue_logging->createLog($args);
			}
			
			return FALSE;
		}
			
			// Storage
			// -----------------------------------------------------------------
			
			/*
				Everything below is SQL, and every time is the database's own
				NOW(), so the web server's clock never decides what has expired.
				
				None of it goes through CreateRecord() or UpdateRecord(): those
				mark the site's page cache for a flush, and a reader coming back
				must never cost everyone else the cache.
			*/
		
		public function Query($args) {
			$rows = $this->handler->db_access->RunQuery([
				'sql'=>$args['sql'],
				'args'=>$args['args'],
			]);
			
			if(!is_array($rows) || isset($rows['line'])) {
				throw new RuntimeException('A trusted-device query failed.');
			}
			
			return $rows;
		}
			
			/*
				What the account's password was, as one hash of what is stored for
				it.  Kept with the device, so a password changed by any tool at all
				-- including one outside this repository -- signs it out.
			*/
		
		public function PasswordMarkSQL() {
			return 'UNHEX(SHA2(CONCAT(User.PasswordHash, \':\', HEX(User.Password)), 256))';
		}
		
		public function DeviceSQL() {
			return 'SELECT UserTrustedDevice.id, UserTrustedDevice.Userid, UserTrustedDevice.UserSessionid, UserTrustedDevice.Selector, UserTrustedDevice.Label, '
				. 'HEX(UserTrustedDevice.ValidatorHash) AS ValidatorHash, HEX(UserTrustedDevice.PreviousValidatorHash) AS PreviousValidatorHash, '
				. '(UserTrustedDevice.ExpirationDate <= NOW()) AS Expired, '
				. 'TIMESTAMPDIFF(SECOND, NOW(), UserTrustedDevice.ExpirationDate) AS SecondsLeft, '
				. '(UserTrustedDevice.RotationDate > DATE_SUB(NOW(), INTERVAL ' . (int)self::GRACE_SECONDS . ' SECOND)) AS JustRotated, '
				. '(User.id IS NOT NULL) AS AccountExists, '
				. '(UserTrustedDevice.PasswordMark = ' . $this->PasswordMarkSQL() . ') AS PasswordUnchanged '
				. 'FROM UserTrustedDevice LEFT JOIN User ON User.id = UserTrustedDevice.Userid ';
		}
		
		public function Store_Find($args) {
			return $this->Query([
				'sql'=>$this->DeviceSQL() . 'WHERE UserTrustedDevice.Selector = ?',
				'args'=>[$args['selector']],
			])[0] ?? NULL;
		}
		
		public function Store_FindBySession($args) {
			return $this->Query([
				'sql'=>$this->DeviceSQL() . 'WHERE UserTrustedDevice.UserSessionid = ? LIMIT 1',
				'args'=>[(int)$args['sessionid']],
			])[0] ?? NULL;
		}
		
		public function Store_FindBySessionToken($args) {
			if(!is_string($args['cookietoken']) || $args['cookietoken'] === '') {
				return NULL;
			}
			
			return $this->Query([
				'sql'=>$this->DeviceSQL() . 'JOIN UserSession ON UserSession.id = UserTrustedDevice.UserSessionid WHERE UserSession.CookieToken = ? LIMIT 1',
				'args'=>[$args['cookietoken']],
			])[0] ?? NULL;
		}
		
		public function Store_Create($args) {
			return $this->Query([
				'sql'=>'INSERT INTO UserTrustedDevice (Userid, UserSessionid, Selector, ValidatorHash, PasswordMark, Label, RotationDate, LastUsed, ExpirationDate, OriginalCreationDate, LastModificationDate) '
					. 'SELECT User.id, ?, ?, UNHEX(?), ' . $this->PasswordMarkSQL() . ', ?, NOW(), NOW(), DATE_ADD(NOW(), INTERVAL ' . (int)self::LIFETIME_DAYS . ' DAY), NOW(), NOW() '
					. 'FROM User WHERE User.id = ?',
				'args'=>[$args['sessionid'], $args['selector'], $args['hash'], $args['label'], $args['userid']],
			]);
		}
			
			/*
				MySQL takes the assignments left to right, so the previous hash is
				the old one before the new one lands.  Asking for the new hash
				back is how a tab learns whether it was the one that won.
			*/
		
		public function Store_Rotate($args) {
			$this->Query([
				'sql'=>'UPDATE UserTrustedDevice SET PreviousValidatorHash = ValidatorHash, ValidatorHash = UNHEX(?), UserSessionid = ?, RotationDate = NOW(), LastUsed = NOW(), LastModificationDate = NOW() WHERE id = ? AND ValidatorHash = UNHEX(?)',
				'args'=>[$args['newhash'], $args['sessionid'], $args['deviceid'], $args['oldhash']],
			]);
			
			return count($this->Query([
				'sql'=>'SELECT id FROM UserTrustedDevice WHERE id = ? AND ValidatorHash = UNHEX(?)',
				'args'=>[$args['deviceid'], $args['newhash']],
			])) === 1;
		}
		
		public function Store_Relink($args) {
			return $this->Query([
				'sql'=>'UPDATE UserTrustedDevice SET UserSessionid = ?, LastUsed = NOW(), LastModificationDate = NOW() WHERE id = ?',
				'args'=>[$args['sessionid'], $args['deviceid']],
			]);
		}
		
		public function Store_FollowPasswordUpgrade($args) {
			return $this->Query([
				'sql'=>'UPDATE UserTrustedDevice JOIN User ON User.id = UserTrustedDevice.Userid SET UserTrustedDevice.PasswordMark = ' . $this->PasswordMarkSQL() . ' WHERE UserTrustedDevice.Userid = ? AND UserTrustedDevice.PasswordMark = UNHEX(?)',
				'args'=>[$args['userid'], hash('sha256', $args['oldpasswordhash'] . ':' . strtoupper($args['oldpassword']))],
			]);
		}
		
		public function Store_Disarm($args) {
			return $this->Query([
				'sql'=>'UPDATE UserTrustedDevice SET ValidatorHash = DEFAULT(ValidatorHash), PreviousValidatorHash = DEFAULT(PreviousValidatorHash) WHERE id = ?',
				'args'=>[$args['deviceid']],
			]);
		}
		
		public function Store_SessionOf($args) {
			return (int)($this->Query([
				'sql'=>'SELECT UserSessionid FROM UserTrustedDevice WHERE id = ?',
				'args'=>[$args['deviceid']],
			])[0]['UserSessionid'] ?? 0);
		}
		
		public function Store_Delete($args) {
			return $this->Query([
				'sql'=>'DELETE FROM UserTrustedDevice WHERE id = ?',
				'args'=>[$args['deviceid']],
			]);
		}
		
		public function Store_DeleteAll($args) {
			return $this->Query([
				'sql'=>'DELETE FROM UserTrustedDevice WHERE Userid = ?',
				'args'=>[$args['userid']],
			]);
		}
		
		public function Store_DeleteExpired($args) {
			return $this->Query([
				'sql'=>'DELETE FROM UserTrustedDevice WHERE Userid = ? AND ExpirationDate <= NOW()',
				'args'=>[$args['userid']],
			]);
		}
			
			/*
				A session's own last access is newer than the device's between
				two replacements of the validator, so the list shows whichever is
				later.
			*/
		
		public function Store_List($args) {
			return $this->Query([
				'sql'=>'SELECT UserTrustedDevice.id, UserTrustedDevice.Label, UserTrustedDevice.OriginalCreationDate, UserTrustedDevice.ExpirationDate, '
					. 'GREATEST(UserTrustedDevice.LastUsed, COALESCE(UserSession.LastAccess, UserTrustedDevice.LastUsed)) AS LastSeen '
					. 'FROM UserTrustedDevice JOIN User ON User.id = UserTrustedDevice.Userid LEFT JOIN UserSession ON UserSession.id = UserTrustedDevice.UserSessionid '
					. 'WHERE UserTrustedDevice.Userid = ? AND UserTrustedDevice.ExpirationDate > NOW() AND UserTrustedDevice.PasswordMark = ' . $this->PasswordMarkSQL() . ' '
					. 'ORDER BY LastSeen DESC, UserTrustedDevice.id DESC',
				'args'=>[$args['userid']],
			]);
		}
		
		public function Store_SessionToken($args) {
			return (string)($this->Query([
				'sql'=>'SELECT CookieToken FROM UserSession WHERE id = ?',
				'args'=>[$args['sessionid']],
			])[0]['CookieToken'] ?? '');
		}
			
			/*
				Emptied, as Logout_ResetDatabase() does, and never deleted:
				RecordChange names the session that made each change.
			*/
		
		public function Store_EndSession($args) {
			if(!(int)$args['sessionid']) {
				return [];
			}
			
			return $this->Query([
				'sql'=>'UPDATE UserSession SET CookieToken = \'\', LastModificationDate = NOW() WHERE id = ?',
				'args'=>[(int)$args['sessionid']],
			]);
		}
	}

?>
