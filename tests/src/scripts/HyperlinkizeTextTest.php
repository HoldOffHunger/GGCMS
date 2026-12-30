<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	use PHPUnit\Framework\Attributes\DataProvider;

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

		#[DataProvider('linkedAddresses')]
		public function testAddressAlreadyInALinkIsNotLinkedAgain($text, $expected) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$script = $this->newWithoutConstructor(['class'=>basicscript::class]);

			$this->assertSame($expected ?? $text, $script->HyperlinkizeText(['text'=>$text]));
		}

		public static function linkedAddresses() {
			$linked = '<a href="http://b.test/x" target="_blank" rel="noopener">http://b.test/x</a>';
			$archived = '<a href="https://web.archive.org/web/2019/http://a.test/">http://a.test/</a>';

			return [
				'its words are an address'=>['<p>(Source: ' . $archived . '.)</p>', NULL],
				'an address after it is still linked'=>[$archived . ' and http://b.test/x</p>', $archived . ' and ' . $linked . '</p>'],
				'markup inside it'=>['<a class="x" href=\'http://a.test/?a="1">2\'><em>http://a.test/</em></a>', NULL],
				'a tag straight after a plain address'=>['http://b.test/x' . $archived, $linked . $archived],
				'a tag straight after, with an address in it'=>['http://b.test/x<img src="x" alt="see http://a.test/"> ', $linked . '<img src="x" alt="see http://a.test/"> '],
				'two links in a row'=>[$archived . $archived, NULL],
				'an unclosed link before another'=>['<a href="http://a.test/">see ' . $archived, NULL],
				'a bare anchor, still linked'=>['<a>http://b.test/x</a>', '<a>' . $linked . '</a>'],
				'an anchor that only names a place'=>['<a name="n" title="href=1">http://b.test/x</a>', '<a name="n" title="href=1">' . $linked . '</a>'],
				'a link never closed'=>['<a href="http://a.test/">see http://b.test/x</p>', '<a href="http://a.test/">see ' . $linked . '</p>'],
				'another tag starting with a'=>['<abbr title="http://a.test/">http://b.test/x</abbr>', '<abbr title="http://a.test/">' . $linked . '</abbr>'],
				'a scheme with nothing after it'=>['http:// <a href="http://a.test/">a</a>', NULL],
				'at the very end'=>['see http://', NULL],
			];
		}
	}
