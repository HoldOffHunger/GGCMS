<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-294's try-to-break pass (19 Dec 2026): names that look blank, or
		look like "User #7", but get past Usernames::Problem() because the
		checks are ASCII-only.  These fail until the rule is fixed.
	*/

	class UsernamesRetestTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();		# saves the request globals that GGCMSTestCase::tearDown() puts back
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

		public function testFullwidthHashAndBrokenTextAreRefused() {
			$this->assertSame('reserved', Usernames::Problem("User \u{FF03}7"), 'fullwidth # after User');
			$this->assertSame('characters', Usernames::Problem("Ben\xC3"), 'text that is not UTF-8');
		}

		public function testSavedNamesAreTrimmedOfUnicodeSpaces() {
			$this->assertSame('Ben', Usernames::Clean("\u{00A0}Ben\u{200B}\u{3000}"), 'no-break, zero-width and ideographic spaces');
			$this->assertSame('', Usernames::Problem("Ben\u{00A0}"), 'a trailing no-break space is trimmed, not refused');
		}

		public function testEmojiJoinedWithAZeroWidthJoinerStillPass() {
			$this->assertSame('', Usernames::Problem("Reader \u{1F469}\u{200D}\u{1F4BB}"), 'woman technologist emoji');
		}
	}

?>
