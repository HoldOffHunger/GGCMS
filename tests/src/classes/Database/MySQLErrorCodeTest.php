<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class MySQLErrorCodeTest extends GGCMSTestCase {
			// Loading the list used to print an entry of it into the page
		public function testLoadingItPrintsNothing() {
			ob_start();

			try {
				$this->requireEngine(['file'=>'classes/Database/MySQLErrorCode.php']);
			} finally {
				$printed = ob_get_clean();
			}

			$this->assertSame('', $printed);
		}

		public function testErrorCode() {
			$this->requireEngine(['file'=>'classes/Database/MySQLErrorCode.php']);

			$error_codes = new MySQLErrorCode();

			$this->assertSame('ER_DUP_ENTRY', $error_codes->ErrorCode(['errornumber'=>1062])['internal_code']);
			$this->assertSame('ER_DUP_ENTRY', $error_codes->ErrorCode(['errornumber'=>'1062'])['internal_code']);
			$this->assertNull($error_codes->ErrorCode(['errornumber'=>0]), 'no error');
			$this->assertNull($error_codes->ErrorCode(['errornumber'=>99999]), 'one this list does not have');
		}
	}

?>
