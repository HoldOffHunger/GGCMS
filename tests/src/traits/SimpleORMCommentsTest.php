<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// ChangeRecordsTest loads view.php, which brings the trait, and ggreq is a plain require
	if(!trait_exists('SimpleORM', FALSE)) {
		ggreq('traits/scripts/SimpleORM.php');
	}

	class SimpleORMCommentsTestSubject {
		use SimpleORM;

		public $handler;
		public $authentication_object;
		public $language_object;

		public function Param($name) {
			return ['Comments'=>'A fine book.'][$name] ?? '';
		}

		public function isUserLoggedIn() {
			return TRUE;
		}
	}

	class SimpleORMCommentsTestDatabase {
		public $created = [];

		public function GetRecords($args) {
			return [];
		}

		public function CreateRecord($args) {
			$this->created[] = $args;
			return $args;
		}
	}

		// J-1014: every comment was saved as written from 127.0.0.1, which is nginx
	class SimpleORMCommentsTest extends GGCMSTestCase {
		public $server_before;

		protected function setUp(): void {
			parent::setUp();
			$this->server_before = $_SERVER;
		}

		protected function tearDown(): void {
			$_SERVER = $this->server_before;
			parent::tearDown();
		}

		public function savedAddress($server) {
			unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CF_CONNECTING_IP']);
			$_SERVER = array_merge($_SERVER, ['REMOTE_ADDR'=>'127.0.0.1'], $server);

			$subject = new SimpleORMCommentsTestSubject();
			$subject->entry = ['id'=>7];
			$subject->handler = new stdClass();
			$subject->handler->globals = NULL;
			$subject->handler->db_access = new SimpleORMCommentsTestDatabase();
			$subject->language_object = new class {
				public function getLanguageCode() { return 'en'; }
			};

				// The engine's own reader of the address, without the login around it
			$subject->authentication_object = (new ReflectionClass('Authentication'))->newInstanceWithoutConstructor();
			$subject->authentication_object->user_session = ['User.id'=>3, 'User.Username'=>'emma'];

			$subject->SaveComments();

			$this->assertCount(1, $subject->handler->db_access->created);
			$this->assertSame('A fine book.', $subject->handler->db_access->created[0]['definition']['Comment']);

			return $subject->handler->db_access->created[0]['definition']['IPAddress'];
		}

		public function testACommentIsSavedWithItsWritersAddress() {
			$this->assertSame('203.0.113.9', $this->savedAddress(['HTTP_X_FORWARDED_FOR'=>'203.0.113.9']));
			$this->assertSame('2001:db8::5', $this->savedAddress(['HTTP_X_FORWARDED_FOR'=>'2001:0db8:0:0:0:0:0:5']));
		}

		public function testAWriterCannotChooseTheAddress() {
			$this->assertSame('203.0.113.9', $this->savedAddress(['HTTP_X_FORWARDED_FOR'=>'198.51.100.7, 203.0.113.9', 'HTTP_CF_CONNECTING_IP'=>'198.51.100.8']));
			$this->assertSame('127.0.0.1', $this->savedAddress(['HTTP_X_FORWARDED_FOR'=>'<b>not an address</b>']));
			$this->assertSame('127.0.0.1', $this->savedAddress([]));
		}

			// The column is varchar(39)
		public function testTheLongestAddressFits() {
			$this->assertLessThanOrEqual(39, strlen($this->savedAddress(['HTTP_X_FORWARDED_FOR'=>'2001:0db8:1111:2222:3333:4444:5555:6666'])));
		}
	}

?>
