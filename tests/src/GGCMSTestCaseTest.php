<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		GGCMSTestCase saves the request globals in setUp() and puts them back
		in tearDown().  A test class that overrides setUp() without calling
		parent::setUp(), but keeps the inherited tearDown(), puts back nothing:
		$_SERVER, $_GET, $_POST and $_COOKIE become NULL for every test after
		it.  BreachedPasswordsTest did that (J-689's retest), and the suite
		gained a warning and a deprecation in tests that had nothing to do
		with it.  This reads the test files, so it fails on the class that
		does it, not on whichever test happens to run next.
	*/

	class GGCMSTestCaseTest extends GGCMSTestCase {
		public function testEverySetUpSavesTheRequestGlobals() {
			$missing = [];
			$tests = dirname(__DIR__);

			foreach(['src', 'cli'] as $folder) {
				$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tests . '/' . $folder, FilesystemIterator::SKIP_DOTS));
				foreach($iterator as $file) {
					if($file->getExtension() !== 'php') {
						continue;
					}

					$source = file_get_contents($file->getPathname());
					if(preg_match('/function\s+setUp\s*\(/', $source) && !preg_match('/function\s+tearDown\s*\(/', $source) && strpos($source, 'parent::setUp()') === FALSE) {
						$missing[] = substr(str_replace('\\', '/', $file->getPathname()), strlen($tests) + 1);
					}
				}
			}

			sort($missing);
			$this->assertSame([], $missing, 'these override setUp() without parent::setUp(), so the inherited tearDown() sets the request globals to NULL');
		}
	}

?>
