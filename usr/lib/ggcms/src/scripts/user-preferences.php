<?php

	ggreq('traits/scripts/DBFunctions.php');
	ggreq('traits/scripts/SimpleORM.php');

	class userpreferences extends basicscript {
		use DBFunctions;
		use SimpleORM;

		public $hidden_house_ads = [];
		public $form_token = '';
		public $restored_house_ad = '';
		public $preference_message = '';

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
			$this->form_token = $this->FormToken(['userid'=>$house_ads->UserId()]);

			if(($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
				$this->RestoreHouseAd([
					'houseads'=>$house_ads,
					'code'=>$_POST['restore_house_ad'] ?? NULL,
					'token'=>$_POST['preferences_token'] ?? NULL,
				]);
			}

			$this->hidden_house_ads = $house_ads->HiddenCodes();
			sort($this->hidden_house_ads, SORT_STRING);

			return TRUE;
		}

		private function FormToken($args) {
			$session_token = $this->handler->cookie->GetCookie(['cookie'=>'AuthenticationToken']);
			if(!$args['userid'] || !is_string($session_token) || $session_token === '') {
				return '';
			}

			return hash_hmac('sha256', 'restore-house-ad:' . $args['userid'], $session_token);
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
