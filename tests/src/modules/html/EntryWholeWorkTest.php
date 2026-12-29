<?php

		/*
			A page that stands for a whole work (J-1045): a book's contents
			page holds few words of its own, so its template may say how
			long the work is and how many chapters it has.  The catalogue
			record and the title block use that when it is there, and a
			page whose template says nothing reads as it always did.
		*/

	class EntryWholeWorkTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-record.php']);
			$this->requireEngine(['file'=>'modules/html/entry-header.php']);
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
	}

?>
