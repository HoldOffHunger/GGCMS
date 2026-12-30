<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class Cookie {
		public $handler;
		public $cookie;
		
		public function __construct($args) {
			$this->handler = $args['handler'];
			$this->cookie = $_COOKIE;
		}
		
		public function SetCookie($args) {
			$cookie_key = $args['key'];
			$cookie_value = $args['value'];
			$secure = $args['secure'] ?? FALSE;
			$permanent = $args['permanent'] ?? FALSE;
			$http_only = $args['httponly'] ?? $this->CookieHTTPOnlyOption();
			$same_site = $args['samesite'] ?? '';
			
			if(isset($cookie_value)) {
				if(isset($args['expires'])) {
					$cookie_time = $args['expires'];
				} elseif(!$secure && !$permanent) {
					$cookie_time = $this->TemporaryCookieExpirationTime();
				} else {
					$cookie_time = $this->PermanentCookieExpirationTime();
				}
			} else {
				$cookie_time = $this->DeleteCookieExpirationTime();
			}
			
			$cookie_options = [
				'expires'=>$cookie_time,
				'path'=>$this->CookiePath(),
				'domain'=>$this->handler->domain->primary_domain_lowercased,
				'secure'=>$secure,
				'httponly'=>$http_only,
			];
			
			if($same_site) {
				$cookie_options['samesite'] = $same_site;
			}
			
			return $this->SendCookie([
				'key'=>$cookie_key,
				'value'=>$cookie_value ?? '',
				'options'=>$cookie_options,
			]);
		}
		
			// Apart from SetCookie() so that a test can see what would be sent
		public function SendCookie($args) {
			return setcookie($args['key'], $args['value'], $args['options']);
		}
		
			// GetCookie()
			// Tests: CookieTest::testGetCookie()
			// Test file: tests/src/classes/Networking/CookieTest.php
		public function GetCookie($args) {
			$cookie_key = $args['cookie'];
			return $this->cookie[$cookie_key] ?? NULL;
		}
		
			// PermanentCookieExpirationTime()
			// Tests: CookieTest::testPermanentCookieExpirationTime()
			// Test file: tests/src/classes/Networking/CookieTest.php
		public function PermanentCookieExpirationTime() {
			return $this->handler->time->time + (10 * 365 * 24 * 60 * 60);
		}
		
			// TemporaryCookieExpirationTime()
			// Tests: CookieTest::testTemporaryCookieExpirationTime()
			// Test file: tests/src/classes/Networking/CookieTest.php
		public function TemporaryCookieExpirationTime() {
			return $this->handler->time->time + (4* 60 * 60);
		}
		
			// DeleteCookieExpirationTime()
			// Tests: CookieTest::testDeleteCookieExpirationTime()
			// Test file: tests/src/classes/Networking/CookieTest.php
		public function DeleteCookieExpirationTime() {
			return (-1) * ($this->handler->time->time + (10 * 365 * 24 * 60 * 60));
		}
		
			// CookiePath()
			// Tests: CookieTest::testCookiePath()
			// Test file: tests/src/classes/Networking/CookieTest.php
		public function CookiePath() {
			return '/';
		}
		
			// CookieHTTPOnlyOption()
			// Tests: CookieTest::testCookieHTTPOnlyOption()
			// Test file: tests/src/classes/Networking/CookieTest.php
		public function CookieHTTPOnlyOption() {
			return FALSE;
		}
	}

?>