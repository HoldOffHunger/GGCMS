<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// The page of a book the site cites and does not hold (J-952)
	class EntryReferenceBookTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-reference-book.php']);
		}

		public function subject() {
			return $this->newWithoutConstructor(['class'=>'module_entryreferencebook']);
		}

		public function testTheCardShowsWhatThePublicationGivesAndNothingForWhatItLeavesEmpty() {
			$html = $this->subject()->Card(['publication'=>[
				'Authors'=>'Michael Bakunin', 'Editors'=>'Marshall Shatz', 'Translators'=>'', 'Publisher'=>'Cambridge <University> Press',
				'Edition'=>'', 'Year'=>'1990', 'ISBN'=>'9780521361828',
			]]);

			$this->assertSame('<dl class="reference-book-card"><dt>By</dt><dd>Michael Bakunin</dd><dt>Edited by</dt><dd>Marshall Shatz</dd>' .
				'<dt>Publisher</dt><dd>Cambridge &lt;University&gt; Press</dd><dt>Year</dt><dd>1990</dd><dt>ISBN</dt><dd>9780521361828</dd></dl>', $html);
			$this->assertSame('', $this->subject()->Card(['publication'=>[]]));
		}

		public function testEachEntryTheBookIsCitedForLinksToThatEntrysCitations() {
			$html = $this->subject()->CitedFor(['rows'=>[
				['id'=>411, 'Title'=>'The Spirit of Revolt', 'Heading'=>'Not a call for <terrorism>', 'ChapterTitle'=>'The End', 'Assignmentid'=>415],
				['id'=>987, 'Title'=>'Evolution and Revolution', 'Heading'=>'', 'ChapterTitle'=>'', 'Assignmentid'=>991],
			]]);

			$this->assertStringContainsString('<li><a href="/?id=415#citations">The Spirit of Revolt</a>: Not a call for &lt;terrorism&gt; <span class="reference-book-place">(“The End”)</span></li>', $html);
			$this->assertStringContainsString('<li><a href="/?id=991#citations">Evolution and Revolution</a></li>', $html);
			$this->assertSame('', $this->subject()->CitedFor(['rows'=>[]]));
		}
	}

?>
