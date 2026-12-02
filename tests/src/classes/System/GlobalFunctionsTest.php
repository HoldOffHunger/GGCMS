<?php

	class GlobalFunctionsTest extends GGCMSTestCase {
		public function testGgattr() {
			$this->assertSame('Canary &quot;q&quot; &lt;b&gt;x&lt;/b&gt; &apos;a&apos; &amp; z', ggattr('Canary "q" <b>x</b> \'a\' & z'));
			$this->assertSame('', ggattr(NULL));
		}

		public function testGgurl() {
			$this->assertSame('search.php?search=a&amp;page=2', ggurl('search.php?search=a&page=2'));
		}
	}

?>
