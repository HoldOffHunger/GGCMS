<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// Guarded as search.php does, so a test can load this script beside others (J-294)
	if(!trait_exists('DBFunctions', FALSE)) {
		ggreq('traits/scripts/DBFunctions.php');
	}

	if(!trait_exists('SimpleORM', FALSE)) {
		ggreq('traits/scripts/SimpleORM.php');
	}

	class userpreferences extends basicscript {
		use DBFunctions;
		use SimpleORM;

		public $hidden_house_ads = [];
		public $form_token = '';
		public $restored_house_ad = '';
		public $preference_message = '';
		public $username_token = '';
		public $current_username = '';
		public $username_attempt = '';
		public $devices_token = '';
		public $trusted_devices = [];
		public $current_device_id = 0;

		public function IsSecure() {
			return TRUE;
		}

		public function display() {
			header('Cache-Control: private, no-store, max-age=0');
			header('X-Robots-Tag: noindex');

			if($this->script_format_lower !== 'html') {
				return FALSE;
			}

			$this->SetORM();
			$this->SetRecordTree();
			if(!$this->ValidateOrm()) {
				return FALSE;
			}
			$this->SetMasterRecord();

			require_once(GGCMS_DIR . 'classes/Networking/HouseAds.php');
			$house_ads = new HouseAds(['handler'=>$this->handler]);
			$trusted_devices = $this->handler->authentication->TrustedDevices();
				// What this browser was given last time, which is what a form it posts was made with
			$this->SetFormTokens(['userid'=>$house_ads->UserId(), 'sessiontoken'=>$this->handler->cookie->GetCookie(['cookie'=>'AuthenticationToken'])]);
			$this->current_username = trim((string)($this->handler->authentication->user_session['User.Username'] ?? ''));

			if(($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
				if(isset($_POST['set_username'])) {
					$this->SetUsername([
						'userid'=>$house_ads->UserId(),
						'username'=>$_POST['username'] ?? '',
						'token'=>$_POST['username_token'] ?? NULL,
					]);
				} elseif(isset($_POST['sign_out_device']) || isset($_POST['sign_out_everywhere'])) {
					$this->SignOutDevices([
						'userid'=>$house_ads->UserId(),
						'deviceid'=>$_POST['sign_out_device'] ?? NULL,
						'token'=>$_POST['devices_token'] ?? NULL,
					]);
				} else {
					$this->RestoreHouseAd([
						'houseads'=>$house_ads,
						'code'=>$_POST['restore_house_ad'] ?? NULL,
						'token'=>$_POST['preferences_token'] ?? NULL,
					]);
				}
			}

			$this->hidden_house_ads = $house_ads->HiddenCodes();
			sort($this->hidden_house_ads, SORT_STRING);
			$this->trusted_devices = $trusted_devices->DevicesFor(['userid'=>$house_ads->UserId()]);
			$this->current_device_id = $trusted_devices->CurrentDeviceId();
				// The forms this page prints are posted with the cookie it sends, and that may be a new one
			$this->SetFormTokens(['userid'=>$house_ads->UserId(), 'sessiontoken'=>$this->handler->authentication->SessionToken()]);

			return TRUE;
		}

		private function SetFormTokens($args) {
			$this->form_token = $this->FormToken($args);
			$this->username_token = $this->FormToken($args + ['purpose'=>'set-username']);
			$this->devices_token = $this->handler->authentication->TrustedDevices()->Enabled() ? $this->FormToken($args + ['purpose'=>'trusted-devices']) : '';
		}

		private function FormToken($args) {
			$session_token = $args['sessiontoken'];
			if(!$args['userid'] || !is_string($session_token) || $session_token === '') {
				return '';
			}

			return hash_hmac('sha256', ($args['purpose'] ?? 'restore-house-ad') . ':' . $args['userid'], $session_token);
		}

			/*
				A user with no username picks one here (J-294).  Google sign-in
				gives none, and the only other place to pick one was the box on a
				first comment.  Once set it isn't changed here: links to the
				user's page and their comments carry it.
			*/

			// SetUsername()
			// Tests: UserPreferencesUsernameTest
		public function SetUsername($args) {
			$userid = (int)$args['userid'];
			$token = $args['token'];
			if(!$userid || $this->username_token === '' || !is_string($token) || !hash_equals($this->username_token, $token)) {
				http_response_code(403);
				$this->preference_message = $this->PreferenceText(['key'=>'retry']);
				return FALSE;
			}

			if($this->current_username !== '') {
				http_response_code(400);
				$this->preference_message = $this->PreferenceText(['key'=>'username_already_set']);
				return FALSE;
			}

			$username = Usernames::Clean($args['username']);
			$this->username_attempt = $username;
			$problem = Usernames::Problem($username);

			if($problem === '') {
				$taken = $this->handler->db_access->GetRecords([
					'type'=>'User',
					'definition'=>[
						'Username'=>$username,
					],
				]);
				if(is_array($taken) && !isset($taken['line']) && count($taken)) {
					$problem = 'taken';
				}
			}

			if($problem !== '') {
				http_response_code(400);
				$this->preference_message = $this->PreferenceText(['key'=>'username_' . $problem]);
				return FALSE;
			}

			$results = $this->handler->db_access->UpdateRecord([
				'type'=>'User',
				'update'=>[
					'Username'=>$username,
				],
				'where'=>[
					'id'=>$userid,
				],
			]);
			if(!$results || !empty($results['line'])) {
				http_response_code(500);
				$this->preference_message = $this->PreferenceText(['key'=>'username_failed']);
				return FALSE;
			}

			$this->handler->authentication->user_session['User.Username'] = $username;
			$this->current_username = $username;
			$this->username_attempt = '';
			$this->preference_message = $this->PreferenceText(['key'=>'username_saved']);
			return TRUE;
		}

			/*
				One of the reader's own trusted devices, or, with no device
				named, every session they have (J-244).  Signing out the browser
				they are using leaves them on this page signed out.
			*/

			// SignOutDevices()
			// Tests: UserPreferencesDevicesTest
		public function SignOutDevices($args) {
			$userid = (int)$args['userid'];
			$deviceid = $args['deviceid'];
			$token = $args['token'];
			$authentication = $this->handler->authentication;

			if(!$userid || $this->devices_token === '' || !is_string($token) || !hash_equals($this->devices_token, $token)) {
				http_response_code(403);
				$this->preference_message = $this->PreferenceText(['key'=>'retry']);
				return FALSE;
			}

			if($deviceid === NULL) {
				$authentication->SignOutEverywhere(['userid'=>$userid]);
				$this->current_username = '';
				$this->preference_message = $this->PreferenceText(['key'=>'devices_all_signed_out']);
				return TRUE;
			}

			$this_device = (string)$authentication->TrustedDevices()->CurrentDeviceId();
			if(!$authentication->TrustedDevices()->SignOutDevice(['userid'=>$userid, 'deviceid'=>$deviceid])) {
				http_response_code(400);
				$this->preference_message = $this->PreferenceText(['key'=>'device_not_found']);
				return FALSE;
			}

			if($deviceid === $this_device) {
				$authentication->Logout();
				$this->current_username = '';
			}

			$this->preference_message = $this->PreferenceText(['key'=>'device_signed_out']);
			return TRUE;
		}

		private function RestoreHouseAd($args) {
			$house_ads = $args['houseads'];
			$code = $args['code'];
			$token = $args['token'];
			if($this->form_token === '' || !is_string($token) || !hash_equals($this->form_token, $token)) {
				http_response_code(403);
				$this->preference_message = $this->PreferenceText(['key'=>'retry']);
				return;
			}
			if(!$house_ads->ValidCode(['code'=>$code])) {
				http_response_code(400);
				$this->preference_message = $this->PreferenceText(['key'=>'invalid_ad']);
				return;
			}
			if(!$house_ads->Restore(['code'=>$code])) {
				http_response_code(500);
				$this->preference_message = $this->PreferenceText(['key'=>'account_restore_failed']);
				return;
			}

			$this->restored_house_ad = $code;
			$this->preference_message = $this->PreferenceText(['key'=>'restored']);
		}

		public function PreferenceText($args) {
			return $this->handler->abstractglobals->language_script::TEXT[$args['key']];
		}

		public function GetHTMLFormatData_Title() {
			return $this->PreferenceText(['key'=>'title']);
		}

		public function OffersAlternateFormats() {
			return FALSE;
		}
	}

?>
