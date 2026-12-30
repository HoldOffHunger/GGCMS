<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Domain's constructor reads the request, so these build one without
		it and set the one property -- host -- the referral checks read.
	*/

	use PHPUnit\Framework\Attributes\DataProvider;
	use PHPUnit\Framework\Attributes\RunInSeparateProcess;

	class DomainTest extends GGCMSTestCase {
		public function newDomain() {
			$domain = $this->newWithoutConstructor(['class'=>'Domain']);
			$domain->host = 'example';
			$domain->primary_domain = 'example.com';
			$domain->primary_domain_lowercased = 'example.com';

			return $domain;
		}

			/*
				X-Forwarded-Server named the site until September 2026, and it
				is a request header.  One request could render revoltlib.com
				from earthfluent's database, or require any .php on the host.
			*/

		public function testSetPrimaryDomain() {
			$cases = [
				[['HTTP_HOST'=>'revoltlib.com', 'SERVER_NAME'=>'revoltlib.com', 'HTTP_X_FORWARDED_SERVER'=>'earthfluent.com'], [], 'revoltlib.com', 'revoltlib'],
				[['HTTP_HOST'=>'www.revoltlib.com', 'SERVER_NAME'=>'www.revoltlib.com'], [], 'revoltlib.com', 'revoltlib'],
				[['HTTP_HOST'=>'localhost', 'SERVER_NAME'=>'localhost'], ['domain'=>'earthfluent.com'], 'earthfluent.com', 'earthfluent'],
				[['HTTP_HOST'=>'localhost', 'SERVER_NAME'=>'localhost'], ['domain'=>'php.x/../../etc/passwd'], 'localhost', 'localhost'],
				[['HTTP_HOST'=>'revoltlib.com', 'SERVER_NAME'=>'revoltlib.com'], ['domain'=>'earthfluent.com'], 'revoltlib.com', 'revoltlib'],
					# J-705: int's per-site address is the site, settings and database alike
				[['HTTP_HOST'=>'earthfluent.com.localhost', 'SERVER_NAME'=>'earthfluent.com.localhost'], [], 'earthfluent.com', 'earthfluent'],
				[['HTTP_HOST'=>'www.revoltlib.com.localhost', 'SERVER_NAME'=>'www.revoltlib.com.localhost'], [], 'revoltlib.com', 'revoltlib'],
				[['HTTP_HOST'=>'EarthFluent.com.LocalHost.', 'SERVER_NAME'=>'EarthFluent.com.LocalHost.'], [], 'EarthFluent.com', 'EarthFluent'],
					# Not a site under .localhost: left as they are
				[['HTTP_HOST'=>'earthfluent.localhost', 'SERVER_NAME'=>'earthfluent.localhost'], [], 'earthfluent.localhost', 'earthfluent'],
				[['HTTP_HOST'=>'localhost.example.com', 'SERVER_NAME'=>'localhost.example.com'], [], 'localhost.example.com', 'localhost'],
				[['HTTP_HOST'=>'earthfluent.com.localhost.example.com', 'SERVER_NAME'=>'earthfluent.com.localhost.example.com'], [], 'earthfluent.com.localhost.example.com', 'earthfluent'],
				[['HTTP_HOST'=>'earthfluent.com.localhost', 'SERVER_NAME'=>'earthfluent.com.localhost'], ['domain'=>'revoltlib.com'], 'earthfluent.com', 'earthfluent'],
			];

			foreach($cases as [$server, $get, $expected_domain, $expected_host]) {
				$_SERVER = $server;
				$_GET = $get;

				$domain = $this->newDomain();
				$domain->SetPrimaryDomain();

				$this->assertSame($expected_domain, $domain->primary_domain, json_encode([$server, $get]));
				$this->assertSame($expected_host, $domain->host, 'the database label follows the domain');
			}
		}

			/*
				J-705: on int's per-site address the site is the real one, but
				an address built for the visitor keeps .localhost and its port,
				so a redirect on int never lands on production.
			*/

		public function testAddressesKeepTheLocalhostSuffix() {
			$cases = [
				[['HTTP_HOST'=>'revoltlib.com.localhost:8000', 'SERVER_NAME'=>'revoltlib.com.localhost', 'HTTPS'=>''], '.localhost:8000', 'http://revoltlib.com.localhost:8000'],
				[['HTTP_HOST'=>'revoltlib.com.localhost', 'SERVER_NAME'=>'revoltlib.com.localhost', 'HTTPS'=>''], '.localhost', 'http://revoltlib.com.localhost'],
				[['HTTP_HOST'=>'revoltlib.com.localhost:x', 'SERVER_NAME'=>'revoltlib.com.localhost', 'HTTPS'=>''], '.localhost', 'http://revoltlib.com.localhost'],
				[['HTTP_HOST'=>'revoltlib.com', 'SERVER_NAME'=>'revoltlib.com', 'HTTPS'=>'on'], '', 'https://revoltlib.com'],
			];

			foreach($cases as [$server, $suffix, $address]) {
				$_SERVER = $server;
				$_GET = [];

				$domain = $this->newDomain();
				$domain->address_suffix = '';
				$domain->SetPrimaryDomain();

				$this->assertSame('revoltlib.com', $domain->primary_domain_lowercased, 'the site is the real one');
				$this->assertSame($suffix, $domain->address_suffix, json_encode($server));
				$this->assertSame($address, $domain->GetPrimaryDomain(['lowercased'=>1, 'secure'=>0, 'www'=>0, 'domain'=>'']), json_encode($server));
			}
		}

			/*
				R-705.1's retest: int's port 8000 server passes the host
				without its port to an https Apache, so PHP sees HTTPS on and
				no port, and every address came out https://<site>.localhost/,
				where nothing listens.  On a .localhost name the visitor's
				scheme and port come from nginx's X-Forwarded-Proto and
				X-Forwarded-Port; nowhere else are those read.
			*/

		public function testAddressesOnIntsPort8000() {
			$cases = [
					// int's nginx on :8000, as local_sync.sh writes it
				[['HTTP_HOST'=>'revoltlib.com.localhost', 'SERVER_NAME'=>'revoltlib.com.localhost', 'HTTPS'=>'on', 'HTTP_X_FORWARDED_PROTO'=>'http', 'HTTP_X_FORWARDED_PORT'=>'8000'], '.localhost:8000', 'http', 'http://revoltlib.com.localhost:8000'],
					// straight to Apache on :8443
				[['HTTP_HOST'=>'revoltlib.com.localhost:8443', 'SERVER_NAME'=>'revoltlib.com.localhost', 'HTTPS'=>'on'], '.localhost:8443', 'https', 'https://revoltlib.com.localhost:8443'],
					// a default port isn't written
				[['HTTP_HOST'=>'revoltlib.com.localhost', 'SERVER_NAME'=>'revoltlib.com.localhost', 'HTTPS'=>'on', 'HTTP_X_FORWARDED_PROTO'=>'http', 'HTTP_X_FORWARDED_PORT'=>'80'], '.localhost', 'http', 'http://revoltlib.com.localhost'],
					// junk in the headers falls back to the connection
				[['HTTP_HOST'=>'revoltlib.com.localhost', 'SERVER_NAME'=>'revoltlib.com.localhost', 'HTTPS'=>'on', 'HTTP_X_FORWARDED_PROTO'=>'gopher', 'HTTP_X_FORWARDED_PORT'=>'80a'], '.localhost', 'https', 'https://revoltlib.com.localhost'],
					// a real name never reads them
				[['HTTP_HOST'=>'revoltlib.com', 'SERVER_NAME'=>'revoltlib.com', 'HTTPS'=>'on', 'HTTP_X_FORWARDED_PROTO'=>'http', 'HTTP_X_FORWARDED_PORT'=>'8000'], '', '', 'https://revoltlib.com'],
			];

			foreach($cases as [$server, $suffix, $scheme, $address]) {
				$_SERVER = $server;
				$_GET = [];

				$domain = $this->newDomain();
				$domain->address_suffix = '';
				$domain->address_scheme = '';
				$domain->SetPrimaryDomain();

				$this->assertSame('revoltlib.com', $domain->primary_domain_lowercased, 'the site is the real one');
				$this->assertSame($suffix, $domain->address_suffix, json_encode($server));
				$this->assertSame($scheme, $domain->address_scheme, json_encode($server));
				$this->assertSame($address, $domain->GetPrimaryDomain(['lowercased'=>1, 'secure'=>0, 'www'=>0, 'domain'=>'']), json_encode($server));
				$this->assertSame($address, $domain->GetPrimaryDomain(['lowercased'=>1, 'secure'=>1, 'www'=>0, 'domain'=>'']), 'secure: ' . json_encode($server));
			}
		}

			// Int's nginx tells Apache the visitor's own scheme and port on :8000

		public function testLocalSyncPassesTheVisitorsSchemeAndPort() {
			$sync = file_get_contents(realpath(GGCMS_DIR . '../../../..') . '/bin/local_sync.sh');

			$this->assertStringContainsString('proxy_set_header X-Forwarded-Proto $scheme;', $sync);
			$this->assertStringContainsString('proxy_set_header X-Forwarded-Port  $server_port;', $sync);
			$this->assertStringContainsString('$scheme:\/\/$http_host', $sync, "nginx's own redirects keep the port");
		}

		public function testIsHostName() {
			$domain = $this->newDomain();

			foreach(['revoltlib.com', 'news.example.co.uk', 'localhost', 'a-b.c9.io', 'EarthFluent.com'] as $name) {
				$this->assertTrue($domain->IsHostName(['name'=>$name]), $name);
			}

			foreach(['', '.', '..', 'a..b', '-a.com', 'a-.com', 'a.com.', '/etc/passwd', 'php.x/../../x', 'a b.com', "a\0.com", 'a_b.com', str_repeat('a.', 127) . 'aa', NULL] as $name) {
				$this->assertFalse($domain->IsHostName(['name'=>$name]), json_encode($name));
			}
		}

		public function testGetDomainFromURL() {
			$domain = $this->newDomain();

			$cases = [
				'https://www.example.com/a/b'=>['domain'=>'example.com', 'topleveldomain'=>'com'],
				'http://news.example.co.uk/'=>['domain'=>'co.uk', 'topleveldomain'=>'uk'],
				'example.com'=>['domain'=>'example.com', 'topleveldomain'=>''],
				'http://localhost/'=>['domain'=>'localhost', 'topleveldomain'=>''],
				'http://intranet'=>['domain'=>'intranet', 'topleveldomain'=>''],
				'http://'=>['domain'=>'', 'topleveldomain'=>''],
			];

			foreach($cases as $url => $expected) {
				$this->assertSame($expected, $domain->GetDomainFromURL(['url'=>$url]), $url);
			}
		}

			/*
				Every uncached request passes through this, from
				Handler::ValidateReferrals().  A Referer naming a host with no
				dot in it -- http://localhost/, http://intranet/ -- used to
				come back from GetDomainFromURL() as an empty string, and the
				next line indexed it: a TypeError, and a 500, for any visitor
				who sent that header.
			*/

		public static function referers() {
			return [
				'single label'=>['http://localhost/'],
				'single label, no path'=>['http://intranet'],
				'no host at all'=>['http://'],
				'this site'=>['https://www.example.com/x'],
				'another site'=>['https://search.example.org/?q=a'],
				'none'=>[NULL],
				'Ben\'s own sortwords'=>['https://sortwords.com/'],
				'Ben\'s own listkeywords'=>['https://www.listkeywords.com/tools'],
			];
		}

			/*
				"Error 403 - You done been smote."  Referral spam forges the
				Referer precisely so that it is seen, so refusing it by that
				Referer works on exactly the senders who forge one.  Each of
				these was let in by nothing and refused by the list.
			*/

		public static function smitten() {
			return [
				'a listed spam domain'=>['https://1-best-seo.com/'],
				'another, with a path'=>['http://worldwide-seo-services.com/offer?id=4'],
				'a listed spam domain, www'=>['https://www.makeinternetnoise.com/'],
				'the whole .xyz top-level domain'=>['https://anything-at-all.xyz/'],
				'the whole .pw top-level domain'=>['http://spam.example.pw/'],
				'a lookalike of this site, on a listed TLD'=>['https://example.xyz/'],
			];
		}

		#[DataProvider('smitten')]
		#[RunInSeparateProcess]
		public function testValidateReferringWebsite_Smitten($referer) {
			$_SERVER['HTTP_REFERER'] = $referer;

			$this->assertFalse($this->newDomain()->ValidateReferringWebsite());
		}

			/*
				ValidateExternalReferralSite() loads its list with ggreq(), which
				may happen once per process -- once per request, as on the web --
				so each referer runs in a process of its own.
			*/

		#[DataProvider('referers')]
		#[RunInSeparateProcess]
		public function testValidateReferringWebsite($referer) {
			if($referer === NULL) {
				unset($_SERVER['HTTP_REFERER']);
			} else {
				$_SERVER['HTTP_REFERER'] = $referer;
			}

			$this->assertTrue($this->newDomain()->ValidateReferringWebsite());
		}

		#[RunInSeparateProcess]
		public function testValidateExternalReferralSite() {
			$this->assertTrue($this->newDomain()->ValidateExternalReferralSite(['referraldomain'=>['domain'=>'wikipedia.org', 'topleveldomain'=>'org']]));
		}

		public function testShouldValidateReferringWebsite() {
			$_SERVER['HTTP_REFERER'] = 'https://example.org/';

			$this->assertSame('https://example.org/', $this->newDomain()->ShouldValidateReferringWebsite());
		}

		public function testIsReferringWebsiteSelf() {
			$domain = $this->newDomain();

			$this->assertTrue($domain->IsReferringWebsiteSelf(['referraldomain'=>['domain'=>'example.com']]));
			$this->assertFalse($domain->IsReferringWebsiteSelf(['referraldomain'=>['domain'=>'notexample.com']]));
			$this->assertFalse($domain->IsReferringWebsiteSelf(['referraldomain'=>['domain'=>'localhost']]));
			$this->assertFalse($domain->IsReferringWebsiteSelf(['referraldomain'=>['domain'=>'example.xyz']]), 'the same name on another TLD is not this site');
			$this->assertFalse($domain->IsReferringWebsiteSelf(['referraldomain'=>['domain'=>'example.pw']]));
			$this->assertTrue($domain->IsReferringWebsiteSelf(['referraldomain'=>['domain'=>'EXAMPLE.com']]), 'in any case');
		}
	}

?>
