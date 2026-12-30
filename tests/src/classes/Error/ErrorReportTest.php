<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	use PHPUnit\Framework\TestCase;

	if(!class_exists('ErrorReportStore', FALSE)) {
		ggreq('classes/Error/ErrorReportStore.php');
	}

	class ErrorReportTest extends TestCase {
		private $directory;

		protected function setUp(): void {
			$this->directory = GGCMS_DATA_DIR . 'tests/error-report-' . bin2hex(random_bytes(8));
			mkdir($this->directory, 0700, TRUE);
		}

		protected function tearDown(): void {
			foreach(glob($this->directory . '/*') as $file) {
				unlink($file);
			}
			rmdir($this->directory);
		}

		public function testSubmitBindsReportsToTheSignedOccurrence(): void {
			$db = new class {
				public $records = [12=>''];
				public $writes = 0;

				public function UpdateRecord($args) {
					$id = $args['where']['id'];
					if($args['where']['UserReport'] !== '' || ($this->records[$id] ?? NULL) !== '') {
						return [];
					}
					$this->records[$id] = $args['update']['UserReport'];
					$this->writes++;
					return [['id'=>$id]];
				}
			};
			$secret = ErrorReportStore::Secret(['directory'=>$this->directory]);
			$this->assertSame($secret, ErrorReportStore::Secret(['directory'=>$this->directory]));
			$token = ErrorReportStore::Token(['secret'=>$secret, 'domain'=>'example.test', 'id'=>12]);
			$args = [
				'db'=>$db,
				'directory'=>$this->directory,
				'domain'=>'example.test',
				'address'=>'192.0.2.9',
				'now'=>180,
				'post'=>['instance'=>'12', 'token'=>$token, 'message'=>'<b>Opened</b> the page & waited.'],
			];
			$wrong_id = $args;
			$wrong_id['post']['instance'] = '13';
			$this->assertSame(403, ErrorReportStore::Submit($wrong_id));
			$this->assertSame(403, ErrorReportStore::Submit(array_replace($args, ['domain'=>'other.test'])));
			$this->assertSame(200, ErrorReportStore::Submit($args));
			$this->assertSame(409, ErrorReportStore::Submit($args));
			$this->assertSame(1, $db->writes);
			$this->assertSame('Opened the page & waited.', $db->records[12]);
		}

		public function testAllowAppliesARollingMinutePerAddress(): void {
			$args = ['directory'=>$this->directory, 'secret'=>random_bytes(32), 'address'=>'192.0.2.10', 'now'=>119];
			for($i = 0; $i < 3; $i++) {
				$this->assertTrue(ErrorReportStore::Allow($args));
			}
			$this->assertFalse(ErrorReportStore::Allow(array_replace($args, ['now'=>120])));
			$this->assertTrue(ErrorReportStore::Allow(array_replace($args, ['address'=>'192.0.2.11', 'now'=>120])));
			$this->assertTrue(ErrorReportStore::Allow(array_replace($args, ['now'=>179])));
		}

		public function testCleanMessageLimitsCharactersAndRefusesUnexpectedInput(): void {
			$character = "\u{00E9}";
			$this->assertSame(str_repeat($character, 2000),
				ErrorReportStore::CleanMessage(['message'=>str_repeat($character, 2001)]));
			$this->assertSame('', ErrorReportStore::CleanMessage(['message'=>[]]));
			$this->assertSame('', ErrorReportStore::CleanMessage(['message'=>"\xFF"]));
		}

		public function testFatalRoutingSkipsAdministratorsUnlessOverridden(): void {
			$logger = new class(['handler'=>(object)[]]) extends ErrorLogging {
				public $saved = 0;
				public $page_args;

				public function __construct($args) {
					$this->handler = $args['handler'];
				}
				public function IsSignedInAdmin() {
					return TRUE;
				}
				public function backupError($args) {
					$this->saved++;
					return 71;
				}
				public function indicateError($args) {
					$this->page_args = $args;
				}
			};
			$original = $_GET;
			try {
				$_GET = [];
				$logger->mylog('example error', 'fatal', 'example trace');
				$this->assertSame(0, $logger->saved);
				$this->assertFalse($logger->page_args['instance']);
				$this->assertTrue($logger->page_args['admin']);

				$_GET = ['ignoredevstatus'=>'1'];
				$logger->mylog('example error', 'fatal', 'example trace');
				$this->assertSame(1, $logger->saved);
				$this->assertSame(71, $logger->page_args['instance']);
			} finally {
				$_GET = $original;
			}
		}
	}

?>
