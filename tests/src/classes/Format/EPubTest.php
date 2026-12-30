<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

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
			/*
				The check that rode S-3's deploy found no cached book (J-558).
				Nothing made the format's folder under src/data/: on int
				data/epub/ didn't exist, ZipArchive couldn't create the file,
				and every view.epub answered 404 after rendering the whole
				book.  The folder is made now, and a book that can't be
				written is a FALSE, not a TRUE with nothing on disk.
			*/

		public function newBook($location) {
			return new class($location) extends EPub {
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
		}

		public function testTheBooksFolderIsMade() {
			$location = $this->emptyScratchDirectory() . '/epub/revoltlib/966.epub';

			$this->assertTrue($this->newBook($location)->ConvertHTMLToFormat());
			$this->assertFileExists($location);

			$zip = new ZipArchive;
			$this->assertTrue($zip->open($location));
			$this->assertSame('application/epub+zip', $zip->getFromName('mimetype'));
			$zip->close();
		}

		public function testABookThatCantBeWrittenIsAFailure() {
			$blocker = $this->emptyScratchDirectory() . '/epub';
			file_put_contents($blocker, 'a file where the folder should be');

			$this->assertFalse(@$this->newBook($blocker . '/revoltlib/966.epub')->ConvertHTMLToFormat());
		}

		public function testMakeDirectoryFor() {
			$base = $this->emptyScratchDirectory();

			$this->assertTrue($this->newBook('')->MakeDirectoryFor(['location'=>$base . '/pdf/earthfluent/12.pdf']));
			$this->assertDirectoryExists($base . '/pdf/earthfluent');
			$this->assertTrue($this->newBook('')->MakeDirectoryFor(['location'=>$base . '/pdf/earthfluent/13.pdf']), 'already there');

			file_put_contents($base . '/blocked', 'x');
			$this->assertFalse(@$this->newBook('')->MakeDirectoryFor(['location'=>$base . '/blocked/a/1.pdf']));
		}
	}

?>
