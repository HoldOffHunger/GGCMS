<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			A browse card's counts (J-257): a book's chapters, by its own
			ChildNoun where it has one, and a person's works.
		*/

	class EntryListCardCountsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-list.php']);
		}

		public function testCardCounts() {
			$list = new module_entrylist(['that'=>(object)['entry'=>[]], 'entrydate'=>NULL]);

			$this->assertSame(['<span class="entry-card-count">239 chapters</span>'], $list->CardCounts(['child'=>['ChildNounPlural'=>''], 'counts'=>['children'=>239, 'associated'=>0]]));
			$this->assertSame(['<span class="entry-card-count">1 chapter</span>'], $list->CardCounts(['child'=>[], 'counts'=>['children'=>1]]));
			$this->assertSame(['<span class="entry-card-count">2 biographies</span>'], $list->CardCounts(['child'=>['ChildNounPlural'=>'Biographies'], 'counts'=>['children'=>2]]));
			$this->assertSame(['<span class="entry-card-count">1,372 works</span>'], $list->CardCounts(['child'=>[], 'counts'=>['associated'=>1372]]));
			$this->assertSame([], $list->CardCounts(['child'=>[], 'counts'=>[]]));
		}
	}

?>
