<?php

	class HyperlinkizeTextTest extends GGCMSTestCase {
		public function testHyperlinkizeText() {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$script = $this->newWithoutConstructor(['class'=>basicscript::class]);

			$this->assertSame(
				'<a href="https://example.test/search?q=one&amp;view=full" target="_blank" rel="nofollow ugc noopener">https://example.test/search?q=one&amp;view=full</a>',
				$script->HyperlinkizeText(['text'=>'https://example.test/search?q=one&view=full', 'usercontent'=>TRUE])
			);
			$this->assertSame(
				'<a href="https://example.test/search?q=&quot;book&quot;" target="_blank" rel="noopener">https://example.test/search?q=&quot;book&quot;</a>',
				$script->HyperlinkizeText(['text'=>'https://example.test/search?q="book"'])
			);
			$this->assertSame(
				'<a href="https://example.test/book" target="_blank" rel="noopener">https://example.test/book</a>',
				$script->HyperlinkizeText(['text'=>'https://example.test/book'])
			);
		}
	}
