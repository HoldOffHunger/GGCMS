<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-283: links and email addresses on blocked top-level domains, .xyz to
		begin with, are refused in what users submit.
	*/

	class BlockedDomainsTestGlobals {
		public $list;

		public function __construct($list) {
			$this->list = $list;
		}

		public function BlockedTopLevelDomains() {
			return $this->list;
		}
	}

	class BlockedDomainsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();
			$this->requireEngine(['file'=>'classes/Security/BlockedDomains.php']);
		}

		public function testIsBlockedDomain() {
			$blocked = new BlockedDomains();

			foreach(['https://spam.xyz/offer', 'http://WWW.Spam.XYZ', 'spam.xyz', 'someone@mail.xyz', 'Someone@Spam.Xyz', 'https://a.b.xyz:8080/x?y=1', 'http://spam.xyz./'] as $refused) {
				$this->assertTrue($blocked->IsBlockedDomain($refused), $refused);
			}

			foreach(['https://xyz.com/', 'someone@xyz.com', 'https://www.xyz.org.uk', 'https://revoltlib.com/', 'someone@gmail.com', 'https://example.com/page.xyz', 'mailto-ish text', ''] as $allowed) {
				$this->assertFalse($blocked->IsBlockedDomain($allowed), $allowed);
			}
		}

		public function testFindBlockedDomains() {
			$blocked = new BlockedDomains();

			$this->assertSame(['https://spam.xyz/offer'], $blocked->FindBlockedDomains('Great text! See https://spam.xyz/offer for more.'));
			$this->assertSame(['www.Cheap-Pills.XYZ'], $blocked->FindBlockedDomains("Buy at www.Cheap-Pills.XYZ today"));
			$this->assertSame(['me@mail.xyz'], $blocked->FindBlockedDomains('Write to me@mail.xyz'));
			$this->assertSame(['spam.xyz'], $blocked->FindBlockedDomains('It ends with spam.xyz.'));
			$this->assertSame(['https://spam.xyz/a?b=1'], $blocked->FindBlockedDomains('(Read https://spam.xyz/a?b=1.)'));
			$this->assertSame(['a.xyz', 'b.xyz'], $blocked->FindBlockedDomains('a.xyz, b.xyz; a.xyz'));

			$this->assertSame([], $blocked->FindBlockedDomains('xyz.com and https://xyz.com/a are a .com, and so is me@xyz.com'));
			$this->assertSame([], $blocked->FindBlockedDomains('The variables x, y and z: x.y.z is not a link, nor is file.xyzzy or spam.xyz-site.com'));
			$this->assertSame([], $blocked->FindBlockedDomains('A plain comment about Kropotkin.'));
			$this->assertSame([], $blocked->FindBlockedDomains('https://example.com/download.xyz'));
		}

		public function testTheListComesFromTheSiteGlobals() {
			$blocked = new BlockedDomains(['globals'=>new BlockedDomainsTestGlobals(['.TOP', 'xyz'])]);
			$this->assertTrue($blocked->IsBlockedDomain('https://spam.top'));
			$this->assertTrue($blocked->IsBlockedDomain('https://spam.xyz'));

			$none = new BlockedDomains(['globals'=>new BlockedDomainsTestGlobals([])]);
			$this->assertFalse($none->IsBlockedDomain('https://spam.xyz'));
			$this->assertSame([], $none->FindBlockedDomains('https://spam.xyz'));

			$default = new BlockedDomains(['globals'=>new stdClass()]);
			$this->assertTrue($default->IsBlockedDomain('https://spam.xyz'));
		}

		public function testRefusalMessage() {
			$blocked = new BlockedDomains();
			$this->assertSame('Links and email addresses on .xyz domains aren\'t accepted here: https://spam.xyz.', $blocked->RefusalMessage(['https://spam.xyz']));
		}
	}

?>
