<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-1010: the statistics files are named for the calendar's month.
		PHP's 'o' is the ISO week's year, and it named 1 to 3 January 2027
		2026-Jan.
	*/

	class UserTrackingTest extends GGCMSTestCase {
		public function newTracking($args) {
			$this->requireEngine(['file'=>'classes/Networking/UserTracking.php']);

			$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
			unset($_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);
			$_SERVER['REQUEST_URI'] = '/view.php';

			$handler = new stdClass();
			$handler->time = (object)['time'=>$args['time']];
			$handler->domain = (object)['primary_domain_lowercased'=>'example.com'];
			$handler->language = new class {
				public function GetLanguageCode() { return 'en'; }
				public function GetLanguage() { return 'English'; }
			};

			return new UserTracking(['handler'=>$handler]);
		}

			// The last case is the other way about: ISO already calls it 2026

		public static function days() {
			return [
				'the last day of 2026'=>[2026, 12, 31, '2026-Dec'],
				'1 January 2027'=>[2027, 1, 1, '2027-Jan'],
				'2 January 2027'=>[2027, 1, 2, '2027-Jan'],
				'3 January 2027'=>[2027, 1, 3, '2027-Jan'],
				'4 January 2027'=>[2027, 1, 4, '2027-Jan'],
				'29 December 2025'=>[2025, 12, 29, '2025-Dec'],
			];
		}

		#[\PHPUnit\Framework\Attributes\DataProvider('days')]
		public function testFilesAndStampsUseTheCalendarYear($year, $month, $day, $expected) {
			$time = mktime(12, 0, 0, $month, $day, $year);
			$tracking = $this->newTracking(['time'=>$time]);

			$this->assertSame('example.com/stats/' . $expected . '.txt', $tracking->RecordUserTracking_getLogFilename());
			$this->assertSame('example.com/stats/' . $expected . '_humans.txt', $tracking->RecordHumanBeacon_getLogFilename());
			$this->assertSame('example.com/stats/' . $expected . '_memory.txt', $tracking->RecordUserTracking_getLogFilename_Memory());

			$stamp = sprintf('%s-%02d 12:00:00 [%d] ', $expected, $day, $time);

			$this->assertStringStartsWith($stamp, $tracking->RecordUserTracking_getLogString(['show_memory'=>TRUE]));
		}

			// The request log named nginx's address, and so one visitor for everybody (J-1013)

		public function testTheRequestLogNamesTheVisitor() {
			$tracking = $this->newTracking(['time'=>1000000000]);
			$address = fn() => explode(' ', $tracking->RecordUserTracking_getLogString(['show_memory'=>TRUE]))[3];

			$this->assertSame('127.0.0.1', $address(), 'nothing better to go on');

			$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.7, 203.0.113.9';
			$this->assertSame('203.0.113.9', $address(), 'the one nginx appended, never what the client claimed before it');

			$_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.9, not an address';
			$this->assertSame('127.0.0.1', $address());

			$_SERVER['HTTP_CF_CONNECTING_IP'] = '2001:db8::5';
			$this->assertSame('2001:db8::5', $address());

			unset($_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);
		}

			/*
				The writer, the statistics page and the archiver each name these
				files, and the beacon's stamp can't be reached without an upload.
				So no date() in the engine may ask for the ISO year by itself.
			*/

		public function testNoDateAsksForTheIsoYear() {
			$found = [];
			$read = 0;

			foreach(['src', 'cli'] as $folder) {
				$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 4) . '/usr/lib/ggcms/' . $folder, FilesystemIterator::SKIP_DOTS));

				foreach($files as $file) {
					if($file->getExtension() !== 'php') {
						continue;
					}

					$read++;
					preg_match_all('/\b(?:gm)?date\(\s*([\'"])((?:(?!\1)[^$])*)\1/', file_get_contents($file->getPathname()), $formats);

					foreach($formats[2] as $format) {
						if(strpos(preg_replace('/\\\\./', '', $format), 'o') !== FALSE) {
							$found[] = $file->getFilename() . ': ' . $format;
						}
					}
				}
			}

			$this->assertGreaterThan(100, $read);
			$this->assertSame([], $found);
		}
	}
