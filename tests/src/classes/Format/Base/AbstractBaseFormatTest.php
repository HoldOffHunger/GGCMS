<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		?forceregen=1 rebuilt a book from every chapter for anyone who asked,
		crawlers included: the most expensive request in the engine.  Only an
		administrator's is honoured now; anyone else's is ignored (J-558).
	*/

	class AbstractBaseFormatTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Format/Base/AbstractBaseFormat.php']);
		}

		protected function tearDown(): void {
			unset($_GET['forceregen']);

			parent::tearDown();
		}

		private function format($is_admin) {
			$format = (new ReflectionClass('AbstractBaseFormat'))->newInstanceWithoutConstructor();
			$format->handler = (object)['authentication'=>new class($is_admin) {
				public function __construct(public $is_admin) {}

				public function CheckAuthenticationForCurrentObject_IsAdmin() {
					return $this->is_admin;
				}
			}];

			return $format;
		}

		public function testForceRegen() {
			$this->assertFalse($this->format(TRUE)->ForceRegen(), 'nobody asked');

			$_GET['forceregen'] = '1';

			$this->assertTrue($this->format(TRUE)->ForceRegen(), 'an administrator');
			$this->assertFalse($this->format(FALSE)->ForceRegen(), 'a visitor or a crawler');

			$format = $this->format(FALSE);
			$format->handler = (object)[];

			$this->assertFalse($format->ForceRegen(), 'no authentication at all');
		}
	}

?>
