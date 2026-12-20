<?php

	/*
		J-283's try-to-break pass, 19 Dec 2026.  These fail on j-283 at
		27390305 and show the two findings in R-283.1's Retest.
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
