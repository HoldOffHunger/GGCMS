<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// A page's script, as far as read-next.php looks at it
	class ReadNextTestScript {
		public $entry;
		public $record_list;
		public $orm;
		public $asked = [];
		public $recommended = [];

		public function GetRecommendedEntries($args) {
			$this->asked[] = $args;

			return $this->recommended;
		}
	}

		// Which child each parent ends with, counting how often it is asked
	class ReadNextTestORM {
		public $last = [];
		public $questions = 0;

		public function GetLastChildid($args) {
			$this->questions++;

			return $this->last[$args['parentid']] ?? 0;
		}
	}

	#[PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	class ReadNextTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();
			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/read-next.php']);
		}

			// [section, work, part, chapter] cut to length: the last of them is the page's own entry
		public function page($args) {
			$ids = [1, 20, 30, 40];
			$that = new ReadNextTestScript();
			$that->orm = new ReadNextTestORM();
			$that->orm->last = $args['last'] ?? [];

			for($i = 0; $i < $args['depth']; $i++) {
				$record = ['id'=>(string)$ids[$i], 'Title'=>'Entry ' . $ids[$i]];

				if(in_array($ids[$i], $args['recommending'], TRUE)) {
					$record['recommendation'] = [['ChosenEntryid'=>'99']];
				}

				$that->record_list[] = $record;
			}

			$that->entry = end($that->record_list);

			return $that;
		}

		public function source($args) {
			$that = $this->page($args);
			$source = (new module_readnext(['that'=>$that, 'chapter'=>$args['chapter']]))->Source();

			return [$source ? (int)$source['id'] : NULL, $that->orm->questions];
		}

		public function testSource() {
				// A text on one page, and a work over its chapters: what it recommends itself, and nothing else's
			$this->assertSame([20, 0], $this->source(['depth'=>2, 'chapter'=>FALSE, 'recommending'=>[20]]));
			$this->assertSame([20, 0], $this->source(['depth'=>2, 'chapter'=>TRUE, 'recommending'=>[20]]), 'a text laid out without chapters is not a chapter');
			$this->assertSame([NULL, 0], $this->source(['depth'=>2, 'chapter'=>FALSE, 'recommending'=>[1]]), 'a section is not a work');

				// The last chapter: its own first, then its work's
			$this->assertSame([20, 1], $this->source(['depth'=>3, 'chapter'=>TRUE, 'recommending'=>[20], 'last'=>[20=>30]]));
			$this->assertSame([30, 1], $this->source(['depth'=>3, 'chapter'=>TRUE, 'recommending'=>[20, 30], 'last'=>[20=>30]]));

				// Any other chapter: nothing, even its own
			$this->assertSame([NULL, 1], $this->source(['depth'=>3, 'chapter'=>TRUE, 'recommending'=>[20], 'last'=>[20=>31]]));
			$this->assertSame([NULL, 1], $this->source(['depth'=>3, 'chapter'=>TRUE, 'recommending'=>[30], 'last'=>[20=>31]]));

				// Nothing anywhere to recommend: no question asked of the database
			$this->assertSame([NULL, 0], $this->source(['depth'=>3, 'chapter'=>TRUE, 'recommending'=>[]]));
			$this->assertSame([NULL, 0], $this->source(['depth'=>3, 'chapter'=>TRUE, 'recommending'=>[1]]));

				// A book in parts: finished with the last chapter of its last part
			$this->assertSame([20, 2], $this->source(['depth'=>4, 'chapter'=>TRUE, 'recommending'=>[20], 'last'=>[30=>40, 20=>30]]));
			$this->assertSame([NULL, 2], $this->source(['depth'=>4, 'chapter'=>TRUE, 'recommending'=>[20], 'last'=>[30=>40, 20=>31]]));
			$this->assertSame([30, 1], $this->source(['depth'=>4, 'chapter'=>TRUE, 'recommending'=>[20, 30], 'last'=>[30=>40, 20=>31]]));
		}

		public function testDisplay() {
			$that = $this->page(['depth'=>2, 'recommending'=>[20]]);
			$that->recommended = [
				[
					'id'=>99, 'Code'=>'sabotage', 'Title'=>'Sabotage & Co', 'parents'=>[['id'=>1, 'Code'=>'anarchism'], ['id'=>0, 'Code'=>NULL]],
					'association'=>[['Type'=>'Role', 'SubType'=>'Author', 'entry'=>['Title'=>'Elizabeth Gurley Flynn']]],
					'image'=>[['FileDirectory'=>'12', 'IconFileName'=>'flynn.jpg']],
				],
				['id'=>98, 'Code'=>'bare', 'Title'=>'Bare', 'parents'=>[['id'=>1, 'Code'=>'anarchism']], 'association'=>NULL, 'image'=>[]],
				[
					'id'=>2945, 'Code'=>'across-the-north-sea', 'Title'=>'Across the North Sea', 'parents'=>[['id'=>1, 'Code'=>'anarchism']],
					'association'=>[['Type'=>'Role', 'SubType'=>'Editor', 'entry'=>['Title'=>'Charlotte Wilson']]], 'image'=>[],
				],
			];

			ob_start();
			$shown = (new module_readnext(['that'=>$that, 'chapter'=>FALSE]))->Display();
			$output = ob_get_clean();

			$this->assertTrue($shown);
			$this->assertSame(3, $that->asked[0]['max']);
			$this->assertSame(1, substr_count($output, '<h2 class="block-title">Read next</h2>'));
			$this->assertSame(3, substr_count($output, '<article class="author-card">'));
			$this->assertStringContainsString('<a href="' . ggurl('/anarchism/sabotage/view.php') . '">Sabotage & Co</a>', $output);
			$this->assertStringContainsString('src="/image/1/2/flynn.jpg"', $output);
			$this->assertSame(1, substr_count($output, '<img'), 'no picture, no frame for one');
			$this->assertSame(1, substr_count($output, '>by '), 'no author, no by');
			$this->assertStringContainsString('by Elizabeth Gurley Flynn', $output);
			$this->assertStringNotContainsString('Charlotte Wilson', $output, 'an editor is not an author');

				// Recommendations that no longer lead anywhere print nothing, not an empty heading
			$that->recommended = [];
			ob_start();
			$shown = (new module_readnext(['that'=>$that, 'chapter'=>FALSE]))->Display();
			$this->assertSame('', ob_get_clean());
			$this->assertFalse($shown);

				// And with none at all, nothing is fetched
			$that = $this->page(['depth'=>2, 'recommending'=>[]]);
			ob_start();
			(new module_readnext(['that'=>$that, 'chapter'=>FALSE]))->Display();
			$this->assertSame('', ob_get_clean());
			$this->assertSame([], $that->asked);
		}

		public function testAuthorName() {
			$module = new module_readnext(['that'=>NULL]);
			$name = function($type, $subtype, $title) {
				return ['Type'=>$type, 'SubType'=>$subtype, 'entry'=>['Title'=>$title]];
			};

			$this->assertSame('B', $module->AuthorName(['entry'=>['association'=>[$name('Role', 'Editor', 'A'), $name('Role', 'Author', 'B')]]]));
			$this->assertSame('B', $module->AuthorName(['entry'=>['association'=>[$name('Role', 'Author', 'B'), $name('Role', 'Author', 'C')]]]), 'the first of two authors');

				// Lola's case (R-46.1): "Across the North Sea" on RevoltLib has an editor and no author.  Nobody else is ever called the author.
			foreach([['Role', 'Editor'], ['Role', 'Translator'], ['Role', 'Preface Author'], ['Role', ''], ['Role', NULL], ['', 'Author'], ['Writing', 'Author'], [NULL, NULL]] as $credit) {
				$this->assertSame('', $module->AuthorName(['entry'=>['association'=>[$name($credit[0], $credit[1], 'Charlotte Wilson')]]]), json_encode($credit) . ' is not an author credit');
			}

				// A song's artist made it, and is credited so on Y'all Hearing This; a book's illustrator gives way to its author
			$this->assertSame('A', $module->AuthorName(['entry'=>['association'=>[$name('Role', 'Editor', 'E'), $name('Role', 'Artist', 'A'), $name('Role', 'Artist', 'C')]]]));
			$this->assertSame('B', $module->AuthorName(['entry'=>['association'=>[$name('Role', 'Artist', 'A'), $name('Role', 'Author', 'B')]]]));
			$this->assertSame('', $module->AuthorName(['entry'=>['association'=>[$name('', 'Artist', 'A'), $name('Role', 'Artist', "\u{A0}")]]]));

				// "0" is a name like any other; one with nothing to see in it is not
			$this->assertSame('0', $module->AuthorName(['entry'=>['association'=>[$name('Role', 'Author', '0'), $name('Role', 'Author', 'B')]]]));
			$this->assertSame('B', $module->AuthorName(['entry'=>['association'=>[$name('Role', 'Author', ''), $name('Role', 'Author', "\u{A0}\u{200B} "), $name('Role', 'Author', 'B')]]]));
			$this->assertSame('', $module->AuthorName(['entry'=>['association'=>[$name('Writing', '', 'A Book')]]]));
			$this->assertSame('', $module->AuthorName(['entry'=>['association'=>[['Type'=>'Role', 'SubType'=>'Author']]]]), 'an author who is not published');
			$this->assertSame('', $module->AuthorName(['entry'=>['association'=>NULL]]));
		}

		public function testEntryURL() {
			$module = new module_readnext(['that'=>NULL]);

			$this->assertSame('/anarchism/imogen/book-1/view.php', $module->EntryURL(['entry'=>['id'=>'803', 'Code'=>'book-1', 'parents'=>[
				['id'=>1, 'Code'=>'anarchism'], ['id'=>802, 'Code'=>'imogen'], ['id'=>803, 'Code'=>'book-1'],
			]]]));
			$this->assertSame('/anarchism/0/1/view.php', $module->EntryURL(['entry'=>['id'=>'9', 'Code'=>'1', 'parents'=>[
				['id'=>1, 'Code'=>'anarchism'], ['id'=>8, 'Code'=>'0'], ['id'=>0, 'Code'=>NULL], ['id'=>7, 'Code'=>''],
			]]]), 'a code of "0" is a code');
		}

			// In its own order, published only, each once, never the entry itself nor the page's own
		public function testGetRecommendedEntries() {
			$this->requireEngine(['file'=>'traits/scripts/SimpleORM.php']);

			$recommends = function($ids) {
				return ['id'=>'20', 'recommendation'=>array_map(function($id) { return ['ChosenEntryid'=>(string)$id]; }, $ids)];
			};

				// Made here rather than above, since the trait is loaded only now
			$subject = new class {
				use SimpleORM;

				public $found = [];
				public $fetched = [];
				public $unreachable = [];

				public function GetRecordsAndChildren($args) {
					$this->fetched[] = $args['ids'];

					return array_intersect_key($this->found, array_flip($args['ids']));
				}

				public function GetEntriesParents($args) {
					$entries = [];

					foreach($args['entries'] as $entry) {
						if(!in_array($entry['id'], $this->unreachable, TRUE)) {
							$entry['parents'] = [['id'=>1, 'Code'=>'anarchism']];
						}

						$entries[] = $entry;
					}

					return $entries;
				}
			};

			foreach([5, 6, 7, 8, 9, 20, 30] as $id) {
				$subject->found[$id] = ['id'=>$id, 'Code'=>'e' . $id, 'association'=>NULL];
			}

			$ids = function($args) use($subject) {
				return array_column($subject->GetRecommendedEntries($args), 'id');
			};

			$this->assertSame([7, 5, 6], $ids(['entry'=>$recommends([7, 5, 7, 6, 8]), 'max'=>3]));
			$this->assertSame([5], $ids(['entry'=>$recommends([20, 30, 0, 5]), 'max'=>3, 'except'=>'30']));
			$this->assertSame([9, 5, 6], $ids(['entry'=>$recommends([4, 9, 3, 5, 6]), 'max'=>3]), 'one unpublished does not use up a place');

			$subject->unreachable = [9];
			$this->assertSame([5, 6], $ids(['entry'=>$recommends([9, 5, 6]), 'max'=>3]), 'nor one filed nowhere');

			$subject->fetched = [];
			$this->assertSame([], $ids(['entry'=>$recommends([20]), 'max'=>3]));
			$this->assertSame([], $ids(['entry'=>['id'=>'20'], 'max'=>3]));
			$this->assertSame([], $subject->fetched, 'nothing to look for, nothing asked');
		}
	}

?>
