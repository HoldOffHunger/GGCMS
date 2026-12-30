<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-295's try-to-break pass (19 Dec 2026): a checkout whose .git git
		can't read (not a repository, or unreadable to the user running the
		check) gave an empty file list and an empty status, and the report
		said "changed 0, missing 0, local 0" from no data.  It must stop, as
		it does for a checkout with no .git at all.
	*/

	class SourceDriftRetestTest extends GGCMSTestCase {
		private $ceiling;

		protected function setUp(): void {
			parent::setUp();
			$this->requireCLI(['file'=>'classes/Source/SourceDrift.php']);
			$this->ceiling = getenv('GIT_CEILING_DIRECTORIES');
		}

		protected function tearDown(): void {
			putenv($this->ceiling === FALSE ? 'GIT_CEILING_DIRECTORIES' : 'GIT_CEILING_DIRECTORIES=' . $this->ceiling);
			parent::tearDown();
		}

			// A folder with a .git that isn't a repository; the ceiling stops git
			// walking up into whatever repository the scratch folder sits in
		public function brokenCheckout() {
			$scratch = $this->emptyScratchDirectory();
			mkdir($scratch . '/checkout/.git', 0777, TRUE);
			putenv('GIT_CEILING_DIRECTORIES=' . $scratch);

			return $scratch . '/checkout';
		}

		public function testAnUnreadableCheckoutStopsTheFileList() {
			$checkout = $this->brokenCheckout();
			$this->expectException(RuntimeException::class);
			$this->expectExceptionMessage('git could not read');

			(new SourceDrift())->expectedFiles(['checkouts'=>[$checkout]]);
		}

		public function testAnUnreadableCheckoutStopsTheLocalChanges() {
			$checkout = $this->brokenCheckout();
			$this->expectException(RuntimeException::class);

			(new SourceDrift())->localChanges(['repo'=>$checkout]);
		}
	}

?>
