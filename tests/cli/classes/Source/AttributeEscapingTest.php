<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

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

		public function testAQueryJoinedWithAnEntityAndReturnedIntoGgurlIsFound() {
			$directory = $this->emptyScratchDirectory();
				// The list pager before 8ec41a9e: PageURL() joined with '&amp;', and Display() printed it through ggurl().
			file_put_contents($directory . '/sample.php', "<?php\nclass Pager {\n\tpublic function Display(\$args) {\n\t\tprint('<a href=\"' . ggurl(\$this->PageURL(['page'=>2])) . '\">Next</a>');\n\t}\n\n\tpublic function PageURL(\$args) {\n\t\t\$query = ['page'=>\$args['page']];\n\t\treturn 'view.php?' . http_build_query(\$query, '', '&amp;');\n\t}\n\n\tpublic function FeedURL(\$args) {\n\t\treturn 'feed.php?' . http_build_query(\$args, '', '&amp;');\n\t}\n}\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:9: escaped by hand, then by ggurl()'], $findings);
		}

		public function testAQueryJoinedWithAnEntityInAVariableIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nfunction pages(\$query) {\n\t\$tail = http_build_query(\$query, '', '&amp;');\n\tprint('<a href=\"' . ggurl('view.php?' . \$tail) . '\">');\n}\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:3: escaped by hand, then by ggurl()'], $findings);
		}

		public function testAGgurlCallWhoseLiteralIsOnTheNextLineIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nprint('<a href=\"' . ggurl(\n\t'view.php?a=1&amp;b=2'\n) . '\">');\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:3: escaped by hand, then by ggurl()'], $findings);
		}

		public function testAnAssignmentContinuedOnTheNextLineIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\n\$url = 'view.php?a=1'\n\t. '&amp;b=2';\nprint('<a href=\"' . ggurl(\$url) . '\">');\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:3: escaped by hand, then by ggurl()'], $findings);
		}

		public function testALiteralAboveAnInlineClosureIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nfunction links(\$rows) {\n\t\$url = 'view.php?a=1&amp;b=2';\n\t\$ids = array_map(function (\$row) { return \$row['id']; }, \$rows);\n\tprint('<a href=\"' . ggurl(\$url) . '\">');\n}\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:3: escaped by hand, then by ggurl()'], $findings);
		}

		public function testAQueryReturnedInAVariableIntoGgurlIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nclass Pager {\n\tpublic function Display(\$args) {\n\t\tprint('<a href=\"' . ggurl(\$this->PageURL(\$args)) . '\">Next</a>');\n\t}\n\n\tpublic function PageURL(\$args) {\n\t\t\$query = 'view.php?page=' . \$args['page'] . '&amp;sort=title';\n\t\treturn \$query;\n\t}\n}\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:8: escaped by hand, then by ggurl()'], $findings);
		}

		public function testASeparatorKeptInAVariableAndReturnedIntoGgurlIsFound() {
			$directory = $this->emptyScratchDirectory();
			file_put_contents($directory . '/sample.php', "<?php\nclass Pager {\n\tpublic function Display() {\n\t\tprint('<a href=\"' . ggurl(\$this->PageURL([])) . '\">');\n\t}\n\n\tpublic function PageURL(\$args) {\n\t\t\$sep = '&amp;';\n\t\treturn 'view.php?' . http_build_query(\$args, '', \$sep);\n\t}\n}\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:8: escaped by hand, then by ggurl()'], $findings);
		}

		public function testAPropertyAssignedAndPassedToGgurlIsFound() {
			$directory = $this->emptyScratchDirectory();
				// A property in another function is another value: only the first is named.
			file_put_contents($directory . '/sample.php', "<?php\nfunction page(\$view) {\n\t\$view->url = 'view.php?headless=1&amp;action=browse';\n\tprint('<iframe src=\"' . ggurl(\$view->url) . '\">');\n}\nfunction other(\$view) {\n\t\$view->title = 'Tom &amp; Jerry';\n\tprint('<a href=\"' . ggurl(\$view->url) . '\">' . \$view->title . '</a>');\n}\n");

			$findings = $this->checker()->findings(['roots'=>[$directory]]);

			$this->assertSame([$directory . '/sample.php:3: escaped by hand, then by ggurl()'], $findings);
		}

		public function testTheEngineAndThePrivateTemplatesAreClean() {
			$checker = $this->checker();

			$this->assertSame([], $checker->findings(['roots'=>$checker->sourceRoots()]));
		}
	}

?>
