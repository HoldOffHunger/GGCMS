<?php

	/*
		The EPUB container format (OCF) wants `mimetype` as the zip's first
		entry, stored rather than compressed, so a reader can tell what the
		file is from its first bytes.  It was added last (J-558).
	*/

	class EPubTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Format/Base/AbstractBaseFormat.php']);
			$this->requireEngine(['file'=>'classes/Format/EPub.php']);
		}

		public function testMimetypeComesFirstAndStored() {
			$location = $this->emptyScratchDirectory() . '/book.epub';

			$epub = new class($location) extends EPub {
				public $location;
				public $epub_filename;

				public function __construct($location) {
					$this->location = $location;
					$this->epub_filename = 'book';
				}

				public function RunTemplates() { return '<p>A chapter.</p>'; }
				public function SetOutputFileLocation() { return $this->location; }
				public function SetContainerXML() { return '<container/>'; }
				public function SetCSSFile() { return 'p { margin: 0; }'; }
				public function SetPackageOPF() { return '<package/>'; }
			};

			$this->assertTrue($epub->ConvertHTMLToFormat());

			$zip = new ZipArchive;
			$this->assertTrue($zip->open($location));

			$first = $zip->statIndex(0);

			$this->assertSame('mimetype', $first['name'], 'the first entry');
			$this->assertSame(ZipArchive::CM_STORE, $first['comp_method'], 'stored, not deflated');
			$this->assertSame('application/epub+zip', $zip->getFromIndex(0));
			$this->assertSame(1, substr_count(implode("\n", array_map(fn($i) => $zip->getNameIndex($i), range(0, $zip->numFiles - 1))), 'mimetype'), 'only once');

			$zip->close();

			$this->assertSame('mimetypeapplication/epub+zip', substr(file_get_contents($location), 30, 28), 'readable from the first bytes, as OCF intends');
		}
	}

?>
