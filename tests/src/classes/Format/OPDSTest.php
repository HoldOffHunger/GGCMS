<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		An OPDS feed's links: its own page, and the downloads beside it.

		On 13 December 2026 SortWords' /privacy.opds was sending readers'
		e-book apps to /privacy.opdsview.pdf, 248 times that month: a script
		page's address is the script itself, and view.pdf was glued onto it
		as if it were an entry's folder (J-698).
	*/

	class OPDSTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Format/Base/AbstractBaseFormat.php']);
			$this->requireEngine(['file'=>'classes/Format/OPDS.php']);
		}

		private function links($request_path) {
			$opds = (new ReflectionClass('OPDS'))->newInstanceWithoutConstructor();
			$opds->handler = (object)['cleanser'=>(object)['utf8_characters'=>new class {
				public function SystemCharSet() {
					return 'UTF-8';
				}
			}]];

			return $opds->LinkElements([
				'requestpath'=>$request_path,
				'domain'=>'https://www.Example.com',
				'formats'=>['HTML'=>'php', 'PDF'=>'pdf', 'Wrapped Text'=>'txt?wrapped=1'],
				'mimetypes'=>['php'=>'text/html', 'pdf'=>'application/pdf', 'txt'=>'text/plain'],
			]);
		}

		private function hrefs($xml) {
			preg_match_all('/href="([^"]*)"/', $xml, $matches);

			return $matches[1];
		}

		public function testAnEntrysFormatsSitInItsFolder() {
			$this->assertSame([
				'https://www.Example.com/books/x/view.php',
				'https://www.Example.com/books/x/view.pdf',
				'https://www.Example.com/books/x/view.txt?wrapped=1',
			], $this->hrefs($this->links('/books/x/view.opds')));
		}

		public function testAScriptPageLinksOnlyItself() {
			$links = $this->links('/privacy.opds');

			$this->assertSame(['https://www.Example.com/privacy.php'], $this->hrefs($links));
			$this->assertStringNotContainsString('opdsview', $links);
			$this->assertStringNotContainsString('opds-spec.org/acquisition', $links);
		}
	}

?>
