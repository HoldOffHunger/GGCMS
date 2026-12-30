<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		SetCookie() itself is not tested: under the CLI, headers_list() is
		always empty, so what setcookie() sent cannot be read back.
	*/

	class CookieTestRecorder extends Cookie {
		public $sent;

		public function SendCookie($args) {
			$this->sent = $args;
			return TRUE;
		}
	}

	class CookieTest extends GGCMSTestCase {
		public function newCookie() {
			$_COOKIE = ['AuthenticationToken'=>'abc', 'language'=>'ja'];

			$handler = new stdClass();
			$handler->time = new stdClass();
			$handler->time->time = 1000000000;

			return new Cookie(['handler'=>$handler]);
		}

		public function testGetCookie() {
			$this->assertSame('ja', $this->newCookie()->GetCookie(['cookie'=>'language']));
			$this->assertNull($this->newCookie()->GetCookie(['cookie'=>'absent']));
		}

		public function testPermanentCookieExpirationTime() {
			$this->assertSame(1000000000 + 315360000, $this->newCookie()->PermanentCookieExpirationTime(), 'ten years of 365 days');
		}

		public function testTemporaryCookieExpirationTime() {
			$this->assertSame(1000000000 + 14400, $this->newCookie()->TemporaryCookieExpirationTime(), 'four hours');
		}

		public function testDeleteCookieExpirationTime() {
			$this->assertLessThan(0, $this->newCookie()->DeleteCookieExpirationTime(), 'in the past, so the browser drops it');
		}

		public function testCookiePath() {
			$this->assertSame('/', $this->newCookie()->CookiePath());
		}

		public function testCookieHTTPOnlyOption() {
			$this->assertFalse($this->newCookie()->CookieHTTPOnlyOption(), 'the default; the login token asks for TRUE itself');
		}

			// What SetCookie() would hand to setcookie()
		public function sentBySetCookie($args) {
			$handler = (object)[
				'time'=>(object)['time'=>1000000000],
				'domain'=>(object)['primary_domain_lowercased'=>'site.test'],
			];

			$cookie = new CookieTestRecorder(['handler'=>$handler]);

			$this->assertTrue($cookie->SetCookie($args));

			return $cookie->sent;
		}

		public function testSetCookieAsBefore() {
			$this->assertSame([
				'key'=>'AuthenticationToken',
				'value'=>'abc',
				'options'=>['expires'=>1315360000, 'path'=>'/', 'domain'=>'site.test', 'secure'=>TRUE, 'httponly'=>TRUE],
			], $this->sentBySetCookie(['key'=>'AuthenticationToken', 'value'=>'abc', 'secure'=>TRUE, 'httponly'=>TRUE]), 'no SameSite unless it is asked for');

			$this->assertSame(1000014400, $this->sentBySetCookie(['key'=>'a', 'value'=>'b'])['options']['expires'], 'four hours');
		}

		public function testSetCookieWithAnExpiryAndSameSite() {
			$sent = $this->sentBySetCookie(['key'=>'a', 'value'=>'b', 'secure'=>TRUE, 'httponly'=>TRUE, 'samesite'=>'Lax', 'expires'=>1000000099]);
			$this->assertSame(1000000099, $sent['options']['expires'], 'not the ten years a secure cookie gets by default');
			$this->assertSame('Lax', $sent['options']['samesite']);

			$cleared = $this->sentBySetCookie(['key'=>'a', 'value'=>NULL, 'secure'=>TRUE, 'samesite'=>'Lax']);
			$this->assertSame('', $cleared['value']);
			$this->assertLessThan(1000000000, $cleared['options']['expires']);
		}
	}

?>
