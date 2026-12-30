<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// What other writers said of an entry, as its page prints it (J-952)
	class EntryHistoricalCitationsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-historical-citations.php']);
		}

		public function subject($entry, $enabled = TRUE) {
			$module = $this->newWithoutConstructor(['class'=>'module_entryhistoricalcitations']);
			$module->first = 8;
			$module->that = (object)[
				'entry'=>$entry,
				'handler'=>(object)[
					'abstractglobals'=>(object)['child_types'=>new class($enabled) {
						public $enabled;
						public function __construct($enabled) { $this->enabled = $enabled; }
						public function AcademicReference_enabled() { return $this->enabled; }
					}],
					'db_access'=>new class {
						public function RunQuery($args) { return [['id'=>1560, 'Assignmentid'=>2201]]; }
					},
				],
			];

			return $module;
		}

		public function citation($fields = []) {
			return $fields + [
				'ReferenceEntryid'=>'1560', 'Verdict'=>'mentions', 'Heading'=>'Too optimistic, but largely right',
				'WriteUp'=>'Russell read it as a plan and tested it.', 'Quote'=>'The plan is not chimerical.',
				'Note'=>'Bertrand Russell, Proposed Roads to Freedom (1918)',
			];
		}

		public function testOneCitationIsHeadingWriteUpQuoteAndALinkedSourceLine() {
			$html = $this->subject([])->Citation(['citation'=>$this->citation(), 'source'=>['id'=>1560, 'Assignmentid'=>2201]]);

			$this->assertSame(
				'<article class="historical-citation"><h3 class="historical-citation-heading">Too optimistic, but largely right</h3>' .
				'<p class="historical-citation-writeup">Russell read it as a plan and tested it.</p>' .
				'<figure class="pull-quote"><blockquote><p>The plan is not chimerical.</p></blockquote>' .
				'<figcaption><a href="/?id=2201">Bertrand Russell, Proposed Roads to Freedom (1918)</a></figcaption></figure></article>',
				$html
			);
		}

			// A source that is not published has no page, so its line is plain words

		public function testASourceWithNoPageIsNotLinked() {
			$html = $this->subject([])->Citation(['citation'=>$this->citation(), 'source'=>NULL]);

			$this->assertStringContainsString('<figcaption>Bertrand Russell, Proposed Roads to Freedom (1918)</figcaption>', $html);
			$this->assertStringNotContainsString('<a ', $html);
		}

		public function testEveryFieldIsEscaped() {
			$html = $this->subject([])->Citation(['source'=>NULL, 'citation'=>$this->citation([
				'Heading'=>'<b>x</b>', 'WriteUp'=>"a &\n b", 'Quote'=>'<script>1</script>', 'Note'=>'"q" <i>',
			])]);

			$this->assertStringNotContainsString('<b>', $html);
			$this->assertStringNotContainsString('<script>', $html);
			$this->assertStringContainsString('a &amp; b', $html);
			$this->assertStringContainsString('&quot;q&quot; &lt;i&gt;', $html);
		}

			// A reference book's row has no heading; a conflicts is for review; both are left out

		public function testOnlyRowsWithAHeadingAndAQuoteThatAgreeAreCitations() {
			$entry = ['academicreference'=>[
				$this->citation(),
				$this->citation(['Heading'=>'']),
				$this->citation(['Quote'=>' ']),
				$this->citation(['Verdict'=>'conflicts']),
				$this->citation(['Verdict'=>'supports', 'Heading'=>'Second']),
			]];

			$this->assertSame(['Too optimistic, but largely right', 'Second'], array_column($this->subject($entry)->Citations(), 'Heading'));
			$this->assertSame([], $this->subject($entry, FALSE)->Citations());
			$this->assertSame([], $this->subject([])->Citations());
		}

		public function many($count) {
			$entry = ['academicreference'=>[]];

			for($number = 1; $number <= $count; $number++) {
				$entry['academicreference'][] = $this->citation(['Heading'=>'Voice ' . $number]);
			}

			return $entry;
		}

		public function testTheFirstEightShowAndALinkLeadsToTheRest() {
			ob_start();
			$this->subject($this->many(11))->Display([]);
			$html = ob_get_clean();

			$this->assertStringContainsString('<h2 class="block-title">What others have said</h2>', $html);
			$this->assertSame(8, substr_count($html, '<article class="historical-citation">'));
			$this->assertStringContainsString('>Voice 8<', $html);
			$this->assertStringNotContainsString('>Voice 9<', $html);
				// A real link, to the script that runs at the entry's own address
			$this->assertStringContainsString('<p class="historical-citations-all"><a href="citations.php">See all 11</a></p>', $html);
			$this->assertStringNotContainsString('<details', $html);
		}

		public function testEightOrFewerShowWholeWithNoLink() {
			ob_start();
			$this->subject($this->many(8))->Display([]);
			$html = ob_get_clean();

			$this->assertSame(8, substr_count($html, '<article class="historical-citation">'));
			$this->assertStringNotContainsString('citations.php', $html);
			$this->assertFalse($this->subject($this->many(8))->HasMoreThanShown());
			$this->assertTrue($this->subject($this->many(9))->HasMoreThanShown());

			ob_start();
			$this->subject([])->Display([]);
			$this->assertSame('', ob_get_clean());
		}

		public function testPriorityOneIsFirstAndThoseWithNoneComeAfterInSavedOrder() {
			$entry = ['academicreference'=>[
				$this->citation(['Heading'=>'Saved first']),
				$this->citation(['Heading'=>'Third', 'Priority'=>'3']),
				$this->citation(['Heading'=>'Saved third', 'Priority'=>'0']),
				$this->citation(['Heading'=>'Top', 'Priority'=>'1']),
				$this->citation(['Heading'=>'Also third', 'Priority'=>'3']),
			]];

			$this->assertSame(
				['Top', 'Third', 'Also third', 'Saved first', 'Saved third'],
				array_column($this->subject($entry)->Citations(), 'Heading')
			);
		}

		public function testTheWholeListIsEveryCitationAndNothingIsFalse() {
			ob_start();
			$this->assertTrue($this->subject($this->many(11))->DisplayAll([]));
			$html = ob_get_clean();

			$this->assertSame(11, substr_count($html, '<article class="historical-citation">'));
			$this->assertStringNotContainsString('citations.php', $html);

			ob_start();
			$this->assertFalse($this->subject([])->DisplayAll([]));
			$this->assertSame('', ob_get_clean());
		}

		public function testABookCitationEndsItsSourceLineWithTheChapterAndThePage() {
			$html = $this->subject([])->Citation(['source'=>['id'=>20001, 'Assignmentid'=>30001], 'citation'=>$this->citation([
				'Note'=>'Paul Avrich, Anarchist Portraits (1988)', 'ChapterTitle'=>'Kropotkin in <America>', 'Page'=>'88',
			])]);

			$this->assertStringContainsString('<a href="/?id=30001">Paul Avrich, Anarchist Portraits (1988)</a>, “Kropotkin in &lt;America&gt;”, p. 88</figcaption>', $html);
			$this->assertSame(', pp. 88–90', $this->subject([])->Place(['citation'=>['Page'=>'88–90']]));
				// A text of the site's own library has no chapter and no page
			$this->assertSame('', $this->subject([])->Place(['citation'=>$this->citation()]));
		}
	}

?>