<?php

		// What other writers said of an entry, as its page prints it (J-952)
	class EntryHistoricalCitationsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-historical-citations.php']);
		}

		public function subject($entry, $enabled = TRUE) {
			$module = $this->newWithoutConstructor(['class'=>'module_entryhistoricalcitations']);
			$module->first = 3;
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

		public function testTheFirstThreeShowAndTheRestOpenFromShowMore() {
			$entry = ['academicreference'=>[]];

			foreach(['One', 'Two', 'Three', 'Four', 'Five'] as $heading) {
				$entry['academicreference'][] = $this->citation(['Heading'=>$heading]);
			}

			ob_start();
			$this->subject($entry)->Display([]);
			$html = ob_get_clean();

			$this->assertStringContainsString('<h2 class="block-title">What others have said</h2>', $html);
			$this->assertSame(5, substr_count($html, '<article class="historical-citation">'));
			$this->assertStringContainsString('<summary>Show 2 more</summary>', $html);
			$this->assertLessThan(strpos($html, '<details'), strpos($html, '>Three<'));
			$this->assertGreaterThan(strpos($html, '<details'), strpos($html, '>Four<'));

			ob_start();
			$this->subject(['academicreference'=>array_slice($entry['academicreference'], 0, 3)])->Display([]);
			$this->assertStringNotContainsString('<details', ob_get_clean());

			ob_start();
			$this->subject([])->Display([]);
			$this->assertSame('', ob_get_clean());
		}
	}

?>
