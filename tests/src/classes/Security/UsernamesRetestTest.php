<?php

	/*
		J-294's try-to-break pass (19 Dec 2026): names that look blank, or
		look like "User #7", but get past Usernames::Problem() because the
		checks are ASCII-only.  These fail until the rule is fixed.
	*/

	class UsernamesRetestTest extends GGCMSTestCase {
		protected function setUp(): void {
			$this->requireEngine(['file'=>'classes/Security/Usernames.php']);
		}

		public function testInvisibleNamesAreRefused() {
			$this->assertNotSame('', Usernames::Problem("\u{00A0}"), 'a lone no-break space');
			$this->assertNotSame('', Usernames::Problem("\u{200B}"), 'a lone zero-width space');
		}

		public function testLookalikesOfANamelessAccountAreRefused() {
			$this->assertSame('reserved', Usernames::Problem("User\u{00A0}#7"), 'no-break space before #');
			$this->assertSame('reserved', Usernames::Problem("User\u{200B} #7"), 'zero-width space before #');
		}

		public function testUnicodeControlCharactersAreRefused() {
			$this->assertSame('characters', Usernames::Problem("Ben\u{0085}x"), 'C1 control U+0085');
			$this->assertSame('characters', Usernames::Problem("abc\u{202E}gnp.exe"), 'right-to-left override U+202E');
		}
	}

?>
