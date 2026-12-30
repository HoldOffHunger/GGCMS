<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			Which GGCMS this is, int or production, from the machine (J-419).
			And the INT strip: drawn by int's web servers after the page cache
			is written, so nothing a warm or a deploy carries can hold it.
		*/

	class EnvironmentTest extends GGCMSTestCase {
		private $file;

		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/System/Environment.php']);
			$this->file = tempnam(sys_get_temp_dir(), 'ggcms-environment-');
		}

		protected function tearDown(): void {
			if($this->file && is_file($this->file)) {
				unlink($this->file);
			}

			parent::tearDown();
		}

		public function testTheFileSaysInt() {
			file_put_contents($this->file, "int\n");

			$this->assertSame('int', Environment::Name(['variable'=>FALSE, 'file'=>$this->file]));
			$this->assertTrue(Environment::IsInt(['variable'=>FALSE, 'file'=>$this->file]));
			$this->assertFalse(Environment::IsProduction(['variable'=>FALSE, 'file'=>$this->file]));
		}

			// Production has no file at all

		public function testNoFileIsProduction() {
			unlink($this->file);

			$this->assertSame('production', Environment::Name(['variable'=>FALSE, 'file'=>$this->file]));
			$this->assertTrue(Environment::IsProduction(['variable'=>FALSE, 'file'=>$this->file]));
		}

			// Anything it isn't sure of is production, so an int-only step refuses

		public function testAnythingElseIsProduction() {
			foreach(['', 'production', 'INTEGRATION', 'dev', "int\nint"] as $written) {
				file_put_contents($this->file, $written);

				$this->assertSame('production', Environment::Name(['variable'=>FALSE, 'file'=>$this->file]), var_export($written, TRUE));
			}
		}

			// A file longer than the marker is malformed, not int: read only
			// in its first 64 bytes, "int", sixty spaces and "production"
			// passed for int (Lola's retest of J-419, 20 Dec 2026)

		public function testAMarkerLongerThanItCouldBeIsProduction() {
			foreach(['int' . str_repeat(' ', 61) . 'production', 'int' . str_repeat("\n", 70), str_repeat(' ', 64) . 'int'] as $written) {
				file_put_contents($this->file, $written);

				$this->assertSame('production', Environment::Name(['variable'=>FALSE, 'file'=>$this->file]), var_export($written, TRUE));
			}

			file_put_contents($this->file, 'int' . str_repeat(' ', 61));

			$this->assertSame('int', Environment::Name(['variable'=>FALSE, 'file'=>$this->file]), 'a marker that fits is still read');
		}

		public function testTheVariableWinsOverTheFile() {
			file_put_contents($this->file, 'int');

			$this->assertSame('production', Environment::Name(['variable'=>'production', 'file'=>$this->file]));

			unlink($this->file);

			$this->assertSame('int', Environment::Name(['variable'=>' INT ', 'file'=>$this->file]));
		}

		public function testAnEmptyVariableFallsBackToTheFile() {
			file_put_contents($this->file, 'int');

			$this->assertSame('int', Environment::Name(['variable'=>'', 'file'=>$this->file]));
		}

		public function repositoryFiles() {
			$root = realpath(GGCMS_DIR . '../../../..');
			$found = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
				new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
				function($file) { return !in_array($file->getFilename(), ['.git', 'vendor', 'tests', 'Docs', 'data', '.phpunit.cache'], TRUE); }
			));

			$files = [];

			foreach($found as $file) {
				if(in_array($file->getExtension(), ['php', 'sh', 'conf', 'inc', 'html', 'css', 'js'], TRUE)) {
					$files[substr($file->getPathname(), strlen($root) + 1)] = $file->getPathname();
				}
			}

			return $files;
		}

			// The strip and the "int" file are int's web servers' and local_sync's alone:
			// no engine code, template or deploy step could bake them into a page or a host

		public function testOnlyLocalSyncDrawsTheStripOrWritesTheFile() {
			$found = [];

			foreach($this->repositoryFiles() as $name => $path) {
				$text = file_get_contents($path);

				if(strpos($text, 'ggcms-int-banner') !== FALSE || preg_match('/>\s*\/etc\/ggcms-environment/', $text)) {
					$found[] = str_replace('\\', '/', $name);
				}
			}

			$this->assertSame(['bin/local_sync.sh'], $found);
		}

			// Apache's strip on error pages too (R-419.1's retest): AddOutputFilterByType
			// runs through mod_filter, which skips every response but a 200 unless
			// filter-errordocs is set, so a 404 or a 500 straight to :8443 had no strip.
			// By type, never SetOutputFilter, which would rewrite a script holding "</body>"

		public function testApacheDrawsTheStripOnErrorPagesToo() {
			$sync = file_get_contents(realpath(GGCMS_DIR . '../../../..') . '/bin/local_sync.sh');

			$this->assertSame(1, preg_match('/<If "-z req\(\'X-Forwarded-Proto\'\)">(.*?)<\/If>/s', $sync, $match));
			$this->assertMatchesRegularExpression('/^\s*SetEnv filter-errordocs 1$/m', $match[1]);
			$this->assertMatchesRegularExpression('/^\s*AddOutputFilterByType SUBSTITUTE text\/html$/m', $match[1]);
			$this->assertStringNotContainsString('SetOutputFilter', $match[1]);
		}
	}

?>