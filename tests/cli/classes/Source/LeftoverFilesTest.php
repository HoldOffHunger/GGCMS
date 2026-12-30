<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-295: the leftover finder names test, experiment and scratch files
		among the code, and leaves real files that only sound like them.
	*/

	class LeftoverFilesTest extends GGCMSTestCase {
		public function finder() {
			$this->requireCLI(['file'=>'classes/Source/LeftoverFiles.php']);

			return new LeftoverFiles();
		}

		public function put($root, $files) {
			foreach($files as $path => $content) {
				if(!is_dir(dirname($root . '/' . $path))) {
					mkdir(dirname($root . '/' . $path), 0777, TRUE);
				}
				file_put_contents($root . '/' . $path, $content);
			}
		}

		public function names($findings, $root) {
			return array_map(fn($finding) => substr($finding['path'], strlen($root) + 1), $findings);
		}

		public function testLeftoversAreNamed() {
			$root = $this->emptyScratchDirectory();
			$this->put($root, [
				'html/test.php'=>"<?php phpinfo();\n",
				'src/oldHeader.php'=>"<?php\n",
				'src/scratch_2.js'=>"x();\n",
				'src/view.php.bak'=>"<?php\n",
				'src/notes.txt~'=>"\n",
				'src/Working Copy of Search.php'=>"<?php\n",
				'src/try.php'=>"<?php\n\t// Experimental: a new search, do not deploy\n",
			]);

			$names = $this->names($this->finder()->findings(['roots'=>[$root]]), $root);

			$this->assertSame(['html/test.php', 'src/Working Copy of Search.php', 'src/notes.txt~', 'src/oldHeader.php', 'src/scratch_2.js', 'src/try.php', 'src/view.php.bak'], $names);
		}

		public function testRealFilesThatSoundLikeLeftoversAreLeft() {
			$root = $this->emptyScratchDirectory();
			$this->put($root, [
				'src/holdoffhunger.php'=>"<?php\n",
				'src/latest.php'=>"<?php\n",
				'src/backup_database.php'=>"<?php\n",
				'src/CopyPasteIssues.php'=>"<?php\n",
				'src/SysGetTempDir.php'=>"<?php\n",
				'src/Dates.php'=>"<?php\n\t// Tests: DatesTest\n\t// Test file: tests/src/DatesTest.php\n",
				'image/testing-the-technology.jpg'=>"jpeg",
				'Development/loaddump.sh'=>"#!/bin/bash\n# Loads a mysqldump into a scratch database\n",
				'tests/SearchTest.php'=>"<?php\n",
				'vendor/thing/test.php'=>"<?php\n",
			]);

			$this->assertSame([], $this->finder()->findings(['roots'=>[$root]]));
		}

		public function testWordsAreWholeWords() {
			$finder = $this->finder();

			$this->assertSame('old', $finder->leftoverWord(['name'=>'old-header']));
			$this->assertSame('test', $finder->leftoverWord(['name'=>'searchTest']));
			$this->assertSame('', $finder->leftoverWord(['name'=>'holdoffhunger']));
			$this->assertSame('', $finder->leftoverWord(['name'=>'contestant']));
		}
	}

?>
