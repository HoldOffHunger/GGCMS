<?php

	/*
		The attribute lint names a concatenated value that is not escaped,
		and stays quiet when the value goes through ggattr() or ggurl().
		The engine and the private templates are part of the run, so a new
		hand-built attribute fails the suite.
	*/

	class AttributeEscapingTest extends GGCMSTestCase {
		public function checker() {
			$this->requireCLI(['file'=>'classes/Source/AttributeEscaping.php']);

			return new AttributeEscaping();
		}

		public function testAllowListStaysShort() {
			$checker = $this->checker();
			$list = $checker->allowList();

			$this->assertLessThanOrEqual(40, count($list));
			$this->assertNotEmpty($list);

			foreach($list as $entry) {
				$this->assertNotSame('', $entry['pattern']);
				$this->assertNotSame('', $entry['reason']);
			}
		}

		public function testARawAttributeIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nprint('<a href=\"' . \$title . '\">');\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertCount(1, $findings);
			$this->assertStringContainsString('href', $findings[0]);
			$this->assertStringContainsString('$title', $findings[0]);
		}

		public function testAnAttributeSplitAcrossStatementsIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\n\$code .= 'title=\"';\n\$code .= \$image['Title'];\n\$code .= ' - more';\n\$code .= '\" ';\n\$code .= \$after;\n\$code .= 'alt=\" ';\n\$code .= ggattr(\$image['Title']);\n\$code .= '\" ';\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertCount(1, $findings);
			$this->assertStringContainsString(':3 title $image[\'Title\']', $findings[0]);
		}

		public function testAnEscapedAttributeIsQuiet() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nprint('<a href=\"' . ggurl(\$title) . '\" title=\"' . ggattr(\$title) . '\">');\n");

			$this->assertSame([], $this->checker()->findings(['roots'=>[$directory]]));
		}

		public function testAValueEscapedByHandThenByGgurlIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nfunction frame(\$code) {\n\t\$url = '/' . urlencode(\$code);\n\t\$url .= '/view.php?headless=1&amp;action=browse';\n\tprint('<iframe src=\"' . ggurl(\$url) . '\"></iframe>');\n}\nfunction link() {\n\tprint('<a title=\"' . ggattr('Tom &amp; Jerry') . '\">');\n}\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:4: escaped by hand, then by ggurl()', $directory . '/sample.php:8: escaped by hand, then by ggattr()'], $findings);
		}

		public function testAnEntityThatNeverReachesTheEscapersIsQuiet() {
			$directory = $this->emptyScratchDirectory();
				// The sitemap's &amp; is XML and never goes through ggurl(); a bare & that
				// does is right; and the same name in another function is another variable.
			file_put_contents($directory . '/sample.php', "<?php\nfunction sitemap() {\n\t\$url = 'view.php?a=1&amp;b=2';\n\tprint('<loc>' . \$url . '</loc>');\n}\nfunction frame() {\n\t\$url = 'view.php?a=1&b=2';\n\tprint('<iframe src=\"' . ggurl(\$url) . '\">');\n}\n");

			$this->assertSame([], $this->checker()->findings(['roots'=>[$directory]]));
		}

		public function testTheEngineAndThePrivateTemplatesAreClean() {
			$checker = $this->checker();

			$this->assertSame([], $checker->findings(['roots'=>$checker->sourceRoots()]));
		}
	}

?>
