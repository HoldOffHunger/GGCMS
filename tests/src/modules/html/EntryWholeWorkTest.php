<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			A page that stands for a whole work (J-1045): a book's contents
			page holds few words of its own, so its template may say how
			long the work is and how many chapters it has.  The catalogue
			record and the title block use that when it is there, and a
			page whose template says nothing reads as it always did.
		*/

		// Stands in for the page script, which the list asks how many children it may show
	class EntryWholeWorkTestPage {
		public $entry;
		public $counts;
		public $children_count;
		public $record_list;
		public $object_list;
		public $whole_work;
		public $child_record_stats;

		public function __construct($args) {
			foreach($args as $property => $value) {
				$this->$property = $value;
			}
		}

		public function maxChildren() {
			return 100;
		}
	}

	class EntryWholeWorkTestSort {
		public function Sort($args) {
			return $args['entries'];
		}
	}

	class EntryWholeWorkTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-record.php']);
			$this->requireEngine(['file'=>'modules/html/entry-header.php']);
			$this->requireEngine(['file'=>'modules/html/entry-children.php']);
		}

		private function page($args) {
			return (object) ($args + [
				'entry'=>['id'=>7, 'OriginalCreationDate'=>'2026-12-28 00:00:00', 'textbody'=>[['WordCount'=>'1200'], ['WordCount'=>'288']], 'association'=>[]],
				'counts'=>['textbody'=>2],
				'children_count'=>9,
				'record_list'=>[['Title'=>'A book']],
				'object_list'=>['book'],
				'whole_work'=>NULL,
			]);
		}

		private function module($args) {
			$module = $this->newWithoutConstructor(['class'=>$args['class']]);
			$module->that = $this->page($args['page']);

			return $module;
		}

			// The citation gives the page's permalink, the address a move or a rename leaves true, and never its path

		public function testTheCitationCarriesThePermalink() {
			$domain = new class {
				public $primary_domain = 'example.com';

				public function GetPrimaryDomain($args) {
					return 'https://example.com';
				}
			};

			$module = $this->module(['class'=>'module_entryrecord', 'page'=>[
				'entry'=>['id'=>7, 'Title'=>'A book', 'OriginalCreationDate'=>'2026-12-28 00:00:00', 'textbody'=>[], 'association'=>[], 'assignment'=>[['id'=>431]]],
				'object_list'=>['seo'],
				'master_record'=>['Title'=>'A library'],
				'handler'=>(object)['domain'=>$domain],
			]]);

			$this->assertSame('https://example.com/?id=431', $module->PermalinkURL());

			ob_start();
			$module->DisplayCitation();
			$html = ob_get_clean();

			$this->assertStringContainsString('https://example.com/?id=431', $html);
			$this->assertStringNotContainsString('view.php', $html, 'the path address is not a citation');

			$module->that->entry['assignment'] = [];
			$this->assertSame('https://example.com/', $module->PermalinkURL(), 'the front page is its own permalink');
		}

		public function testAPageCountsItsOwnWordsWhenItsTemplateSaysNothing() {
			foreach(['module_entryrecord', 'module_entryheader'] as $class) {
				$this->assertSame(1488, $this->module(['class'=>$class, 'page'=>[]])->WordCount(), $class);
				$this->assertSame(1488, $this->module(['class'=>$class, 'page'=>['whole_work'=>[]]])->WordCount(), $class);
				$this->assertSame(1488, $this->module(['class'=>$class, 'page'=>['whole_work'=>['words'=>0, 'chapters'=>0]]])->WordCount(), $class);
			}
		}

		public function testAWholeWorksWordsReplaceThePagesOwn() {
			foreach(['module_entryrecord', 'module_entryheader'] as $class) {
				$module = $this->module(['class'=>$class, 'page'=>['whole_work'=>['words'=>'422612', 'chapters'=>23]]]);

				$this->assertSame(422612, $module->WordCount(), $class);
				$this->assertSame('About 28 hours', $module->ReadingTime(['words'=>$module->WordCount()]), $class);
			}
		}

		public function testAWholeWorkIsCountedEvenWhenThePageHasNoTextOfItsOwn() {
			$module = $this->module(['class'=>'module_entryrecord', 'page'=>['entry'=>['id'=>7, 'OriginalCreationDate'=>'2026-12-28 00:00:00', 'textbody'=>[], 'association'=>[]], 'counts'=>['textbody'=>0], 'whole_work'=>['words'=>5000]]]);

			$this->assertSame(5000, $module->WordCount());
		}

		public function testTheCatalogueRecordGivesTheWorksChaptersNotThePagesChildren() {
			$fields = $this->module(['class'=>'module_entryrecord', 'page'=>['whole_work'=>['words'=>422612, 'chapters'=>23]]])->RecordFields();

			$this->assertSame('422,612 words', $fields['Length']);
			$this->assertSame('About 28 hours', $fields['Reading time']);
			$this->assertSame('23', $fields['Chapters']);

			$fields = $this->module(['class'=>'module_entryrecord', 'page'=>[]])->RecordFields();

			$this->assertSame('1,488 words', $fields['Length']);
			$this->assertSame('About 6 minutes', $fields['Reading time']);
			$this->assertSame('9', $fields['Chapters']);

				// words given, chapters not: the page's own children still count
			$fields = $this->module(['class'=>'module_entryrecord', 'page'=>['whole_work'=>['words'=>422612]]])->RecordFields();

			$this->assertSame('9', $fields['Chapters']);
		}

			// The head of the list of parts, as it is printed: no child is listed under it
		private function childrenHead($args) {
			$module = $this->module(['class'=>'module_entrychildren', 'page'=>$args['page'] + [
				'child_record_stats'=>['ChildRecordCount'=>'194', 'ChildWordCount'=>'598724', 'LastModificationDate'=>'2026-12-28 00:00:00'],
			]]);
			$module->that = new EntryWholeWorkTestPage((array) $module->that);
			$module->header = 'In this book';
			$module->counted = 'pages';
			$module->entrysort = new EntryWholeWorkTestSort();

			ob_start();
			$module->Display_Entries(['entries'=>[], 'count'=>9, 'stats'=>TRUE, 'alts'=>FALSE, 'datefield'=>NULL, 'url_prefix'=>NULL, 'url_action'=>NULL]);

			return trim(html_entity_decode(strip_tags(ob_get_clean())));
		}

			/*
				All three places that print a length: the title block, the
				catalogue record and the head of the list of parts.  The list
				gave the children's own total, 598,724, beside 422,612.
			*/

		public function testEveryPlaceThatGivesTheLengthGivesTheSameOne() {
			$page = ['whole_work'=>['words'=>422612, 'chapters'=>23]];

			$this->assertSame(422612, $this->module(['class'=>'module_entryheader', 'page'=>$page])->WordCount());
			$this->assertSame('422,612 words', $this->module(['class'=>'module_entryrecord', 'page'=>$page])->RecordFields()['Length']);
			$this->assertStringEndsWith("194 pages \u{b7} 422,612 words", $this->childrenHead(['page'=>$page]));
		}

		public function testTheListOfPartsGivesItsOwnTotalWhenTheTemplateSaysNothing() {
			$this->assertStringEndsWith("194 pages \u{b7} 598,724 words", $this->childrenHead(['page'=>[]]));

				// chapters given, words not
			$this->assertStringEndsWith("194 pages \u{b7} 598,724 words", $this->childrenHead(['page'=>['whole_work'=>['chapters'=>23]]]));
		}
	}

?>
