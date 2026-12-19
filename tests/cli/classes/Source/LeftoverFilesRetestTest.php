<?php

	/*
		J-295's try-to-break pass (19 Dec 2026): the finder skips every
		folder named "data" or "build", wherever it is, but the engine keeps
		loaded code in one (src/modules/html/data/, six master-c-*.php
		modules).  A test file left there is never named.  This fails until
		the skip is narrowed to the folders it was meant for.
	*/

	class LeftoverFilesRetestTest extends GGCMSTestCase {
		public function testALeftoverAmongTheHtmlModulesIsNamed() {
			$this->requireCLI(['file'=>'classes/Source/LeftoverFiles.php']);
			$root = $this->emptyScratchDirectory();
			mkdir($root . '/usr/lib/ggcms/src/modules/html/data', 0777, TRUE);
			file_put_contents($root . '/usr/lib/ggcms/src/modules/html/data/master-c-users.php', "<?php\n");
			file_put_contents($root . '/usr/lib/ggcms/src/modules/html/data/test.php', "<?php phpinfo();\n");

			$paths = array_column((new LeftoverFiles())->findings(['roots'=>[$root]]), 'path');

			$this->assertContains($root . '/usr/lib/ggcms/src/modules/html/data/test.php', $paths);
		}
	}

?>
