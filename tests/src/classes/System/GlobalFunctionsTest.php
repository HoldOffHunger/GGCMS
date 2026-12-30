<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class GlobalFunctionsTest extends GGCMSTestCase {
		public function testGgattr() {
			$this->assertSame('Canary &quot;q&quot; &lt;b&gt;x&lt;/b&gt; &apos;a&apos; &amp; z', ggattr('Canary "q" <b>x</b> \'a\' & z'));
			$this->assertSame('', ggattr(NULL));
		}

		public function testGguserurl() {
			$this->assertSame('/users.php?action=viewuser&user=Ma%C3%AFa+B', gguserurl(['id'=>7, 'Username'=>'Maïa B']));
			$this->assertSame('/users.php?action=viewuser&userid=7', gguserurl(['id'=>7, 'Username'=>'', 'EmailAddress'=>'reader@example.invalid']), 'no username: by id, never the address');
			$this->assertSame('/users.php?action=viewuser&userid=7', gguserurl(['id'=>'7', 'Username'=>'   ']));
			$this->assertSame('/users.php?action=viewuser&userid=0', gguserurl([]));
			$this->assertSame('Maïa B', ggusername(['id'=>7, 'Username'=>' Maïa B ']));
			$this->assertSame('User #7', ggusername(['id'=>7, 'Username'=>NULL]));
		}

		public function testGgurl() {
			$this->assertSame('search.php?search=a&amp;page=2', ggurl('search.php?search=a&page=2'));
		}
	}

?>
