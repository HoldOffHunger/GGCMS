<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		suggest.php's own save, against a stand-in database.  J-1015: the
		review pages print each suggestion's address, and none was ever saved.
	*/

		# Its own process: see ViewVotesTest
	#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	class SuggestTest extends GGCMSTestCase {
		private function savedSuggestion($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/suggest.php']);

			unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CF_CONNECTING_IP']);
			$_SERVER = array_merge($_SERVER, ['REMOTE_ADDR'=>'127.0.0.1'], $args['server']);

			$params = ['suggestion'=>'https://example.com/', 'suggestionexplanation'=>'A better copy.', 'suggestiontype'=>'URL'];

			$suggest = $this->getMockBuilder('suggest')
				->disableOriginalConstructor()
				->onlyMethods(['SetORMBasics', 'SetRecordTree', 'ValidateOrm', 'Param'])
				->getMock();
			$suggest->method('ValidateOrm')->willReturn(TRUE);
			$suggest->method('Param')->willReturnCallback(fn($name) => $params[$name] ?? '');
			$suggest->entry = ['id'=>31];

				// The engine's own reader of the address, without the login around it
			$authentication = (new ReflectionClass('Authentication'))->newInstanceWithoutConstructor();
			$authentication->user_session = ['User.id'=>$args['userid'] ?? 7];

			$suggest->handler = (object)[
				'globals'=>NULL,
				'authentication'=>$authentication,
				'db_access'=>new SuggestFixtureDB,
			];

			$this->assertTrue($suggest->display());

			return $suggest->handler->db_access->created;
		}

		public function testASuggestionIsSavedWithItsWritersAddress() {
			$this->assertSame([[
				'type'=>'Suggestion',
				'definition'=>[
					'Userid'=>7,
					'Entryid'=>31,
					'Suggestion'=>'https://example.com/',
					'Explanation'=>'A better copy.',
					'SuggestionType'=>'URL',
					'IPAddress'=>'203.0.113.9',
				],
			]], $this->savedSuggestion(['server'=>['HTTP_X_FORWARDED_FOR'=>'203.0.113.9']]));
		}

		public function testAWriterCannotChooseTheAddress() {
			$address = fn($server) => $this->savedSuggestion(['server'=>$server])[0]['definition']['IPAddress'];

			$this->assertSame('203.0.113.9', $address(['HTTP_X_FORWARDED_FOR'=>'198.51.100.7, 203.0.113.9', 'HTTP_CF_CONNECTING_IP'=>'198.51.100.8']));
			$this->assertSame('127.0.0.1', $address(['HTTP_X_FORWARDED_FOR'=>'<b>not an address</b>']));
		}

		public function testNobodySignedInSavesNothing() {
			$this->assertSame([], $this->savedSuggestion(['server'=>[], 'userid'=>0]));
		}
	}

	class SuggestFixtureDB {
		public $created = [];

		public function CreateRecord($args) {
			$this->created[] = $args;

			return $args;
		}
	}

?>
