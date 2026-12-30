<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-283's try-to-break pass, 19 Dec 2026.  The tests for the six ways
		and for long text fail on j-283 at 27390305 and show the two findings
		in R-283.1's Retest; the others were added with the fix.
	*/

	class BlockedDomainsRetestTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();
			$this->requireEngine(['file'=>'classes/Security/BlockedDomains.php']);
		}

			// Each of these is opened by a browser as a host on .xyz
			// (new URL(...).host in Node gives cheap-pills.xyz or a_b.cheap-pills.xyz)

		public function testAddressesABrowserOpensOnXyzAreFound() {
			$blocked = new BlockedDomains();

			foreach([
				'see //cheap-pills.xyz/offer',
				'https:///cheap-pills.xyz/offer',
				'https://a_b.cheap-pills.xyz/',
				"https://cheap-pills\u{FF0E}xyz/",
				"https://cheap-pills\u{3002}xyz/",
				'https://cheap-pills%2Exyz/',
			] as $text) {
				$this->assertNotSame([], $blocked->FindBlockedDomains($text), $text . ' was let through');
			}
		}

			// More that browsers open on .xyz, found while fixing the six above

		public function testOtherWaysOfWritingAnXyzHostAreFound() {
			$blocked = new BlockedDomains();

			foreach([
				'https:\\\\cheap-pills.xyz',			# backslashes, as browsers read them for http(s)
				'https:/cheap-pills.xyz',				# one slash after the scheme
				"https://cheap-pills.\u{FF58}\u{FF59}\u{FF5A}/",	# full-width letters
				"https://cheap-pills.x\u{00AD}yz/",		# a soft hyphen, which browsers drop
				'https://cheap-pills.%78yz/',			# an escaped letter
				'mailto:me@spam.xyz',
			] as $text) {
				$this->assertNotSame([], $blocked->FindBlockedDomains($text), $text . ' was let through');
			}

			$this->assertSame(['//cheap-pills.xyz/offer'], $blocked->FindBlockedDomains('see //cheap-pills.xyz/offer'));
			$this->assertTrue($blocked->IsBlockedDomain('https://cheap-pills%2Exyz/'));
			$this->assertTrue($blocked->IsBlockedDomain("someone@mail\u{3002}xyz"));
		}

			// Still allowed: a path on another site, the name before an address, and .xyz in a word

		public function testWhatIsNotAnXyzHostStillPasses() {
			$blocked = new BlockedDomains();

			foreach([
				'https://example.com/download.xyz',
				'https://example.com/files/download.xyz?v=2',
				'john.xyz@gmail.com',
				'https://john.xyz@gmail.com/',
				'spam.xyz-site.com',
				'xyz alone, and .xyz with no name before it',
			] as $text) {
				$this->assertSame([], $blocked->FindBlockedDomains($text), $text);
			}
		}

			// Text that isn't UTF-8 is still read, not skipped

		public function testTextThatIsNotUtf8IsStillChecked() {
			$blocked = new BlockedDomains();

			$this->assertNotSame([], $blocked->FindBlockedDomains("\xC3\x28 see https://cheap-pills.xyz/"));
		}

			// suggest.php runs this on anyone's POST, signed in or not, with no length cap

		public function testLongTextIsCheckedQuickly() {
			$blocked = new BlockedDomains();
			$text = str_repeat(',a', 60000) . ' Read https://cheap-pills.xyz/offer now';

			$started = microtime(TRUE);
			$found = $blocked->FindBlockedDomains($text);
			$took = microtime(TRUE) - $started;

			$this->assertNotSame([], $found);
			$this->assertLessThan(2.0, $took, sprintf('120 KB of text took %.1f seconds to check', $took));
		}
	}

?>
