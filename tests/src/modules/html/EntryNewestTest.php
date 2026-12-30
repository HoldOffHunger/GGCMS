<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class EntryNewestTest extends GGCMSTestCase {
			/*
				J-165: "Recently cataloged" linked every entry as
				"feminism/a-dolls-house/act-3//act-3/", relative.
			*/

		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-newest.php']);
		}

		private function module() {
			return new module_entrynewest(['that'=>NULL]);
		}

		private function ledger($entry) {
			$that = new class {
				public $newest_entries;
				public $master_record = ['id'=>1];
				public $domain_object;

				public function __construct() {
					$this->domain_object = new class {
						public function GetPrimaryDomain($args) { return 'https://www.example.test'; }
					};
				}
			};
			$that->newest_entries = [$entry];

			ob_start();
			(new module_entrynewest(['that'=>$that]))->Display();
			return ob_get_clean();
		}

		public function testAChapterIsLinkedOnceFromTheTop() {
			$entry = ['id'=>9, 'Code'=>'act-3', 'parents'=>[['id'=>2, 'Code'=>'feminism'], ['id'=>5, 'Code'=>'a-dolls-house'], ['id'=>9, 'Code'=>'act-3']]];

			$this->assertSame('feminism/a-dolls-house/act-3/', $this->module()->EntryPath(['entry'=>$entry]));
		}

		public function testAnEntryWhoseParentsLeaveItOutStillEndsWithItsCode() {
			$entry = ['id'=>9, 'Code'=>'william-ralston', 'parents'=>[['id'=>2, 'Code'=>'people']]];

			$this->assertSame('people/william-ralston/', $this->module()->EntryPath(['entry'=>$entry]));
		}

		public function testAChildSharingItsParentsCodeIsNotTakenForTheParent() {
			$entry = ['id'=>9, 'Code'=>'history', 'parents'=>[['id'=>5, 'Code'=>'history']]];

			$this->assertSame('history/history/', $this->module()->EntryPath(['entry'=>$entry]));
		}

		public function testAnEntryWithNoParentsIsItsOwnPath() {
			$this->assertSame('about/', $this->module()->EntryPath(['entry'=>['id'=>3, 'Code'=>'about', 'parents'=>NULL]]));
		}

		public function testTheLedgerLinksAbsolutelyWithNoDoubledSlash() {
			$html = $this->ledger(['id'=>9, 'Code'=>'act-3', 'Title'=>'Act 3', 'OriginalCreationDate'=>'2026-12-21 10:00:00',
				'parents'=>[['id'=>2, 'Code'=>'feminism', 'Title'=>'Feminism'], ['id'=>5, 'Code'=>'a-dolls-house', 'Title'=>"A Doll's House"], ['id'=>9, 'Code'=>'act-3', 'Title'=>'Act 3']]]);

			$this->assertStringContainsString('href="https://www.example.test/feminism/a-dolls-house/act-3/"', $html);
			$this->assertStringNotContainsString('//act-3', $html);
		}
	}

?>
