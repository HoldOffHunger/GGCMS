<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			A text document's date line, 19 Dec 2026 (J-728).

			RevoltLib's chapter templates took the year from module_entrydate
			and then, in an older block left over from before the module, added
			the Publication year again.  view.txt read "18511851" under the
			title, and view.brf the number 18,511,851.  The module writes the
			date once; a template that starts from its text mustn't add a year
			of its own.
		*/

	class EntryDateTextTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-date.php']);
		}

		public function subject($events) {
			$module = $this->newWithoutConstructor(['class'=>'module_entrydate']);
			$module->that = (object)[
				'entry'=>['Title'=>'Study 2', 'eventdate'=>$events],
				'record_list'=>[],
			];
			$module->entry_event_count = count($events);

			return $module;
		}

		public function testPublicationYearOnce() {
			$module = $this->subject([
				['id'=>1, 'Title'=>'Publication', 'EventDateTime'=>'1851-00-00 00:00:00'],
			]);

			$this->assertSame("1851\n\n", @$module->getSimpleDisplay_TXT());
		}

			// Written and published: the publication year, still once

		public function testPublicationOverWrittenOnce() {
			$module = $this->subject([
				['id'=>1, 'Title'=>'Written', 'EventDateTime'=>'1849-00-00 00:00:00'],
				['id'=>2, 'Title'=>'Publication', 'EventDateTime'=>'1851-00-00 00:00:00'],
			]);

			$this->assertSame("1851\n\n", @$module->getSimpleDisplay_TXT());
		}

		public function templates() {
			$roots = [GGCMS_DIR . 'templates'];

			if(getenv('GGCMS_CONFIG_REPO')) {
				$roots[] = getenv('GGCMS_CONFIG_REPO') . '/usr/lib/ggcms/src/templates';
			}

			$files = [];

			foreach($roots as $root) {
				if(!is_dir($root)) {
					continue;
				}

				$found = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

				foreach($found as $file) {
					if($file->getExtension() === 'php') {
						$files[] = $file->getPathname();
					}
				}
			}

			return $files;
		}

			// A template whose $time_frame comes from the module adds no year to it

		public function testNoTemplateAddsTheYearAgain() {
			$doubled = [];

			foreach($this->templates() as $file) {
				$source = file_get_contents($file);
				$seeded = strpos($source, "\$time_frame = \$time_data['text'];");

				if($seeded === FALSE) {
					continue;
				}

				if(preg_match('/\$time_frame\s*\.=\s*(\$year|\'\?\')/', substr($source, $seeded))) {
					$doubled[] = $file;
				}
			}

			$this->assertSame([], $doubled);
		}
	}

?>
