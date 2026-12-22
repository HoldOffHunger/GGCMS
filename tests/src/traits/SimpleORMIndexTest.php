<?php

		// ChangeRecordsTest loads view.php, which brings the trait, and ggreq is a plain require
	if(!trait_exists('SimpleORM', FALSE)) {
		ggreq('traits/scripts/SimpleORM.php');
	}

		// The index page's helpers on their own: no database, globals as given
	class SimpleORMIndexTestSubject {
		use SimpleORM;

		public $handler;
	}

		// J-256: the switches an index page reads from a site's abstract globals, and Ben's newest-first sort
	class SimpleORMIndexTest extends GGCMSTestCase {
		public function subject($globals) {
			$subject = new SimpleORMIndexTestSubject();
			$subject->handler = new stdClass();
			$subject->handler->globals = $globals;

			return $subject;
		}

		public function testIndexSetting() {
			$old_site = $this->subject(new class {});
			$this->assertFalse($old_site->IndexSetting(['name'=>'IndexRandomNewestFirst', 'default'=>FALSE]), 'globals without the switch get the default');

			$new_site = $this->subject(new class {
				public function IndexRandomNewestFirst() { return TRUE; }
			});
			$this->assertTrue($new_site->IndexSetting(['name'=>'IndexRandomNewestFirst', 'default'=>FALSE]));

			$no_globals = $this->subject(NULL);
			$this->assertSame(0, $no_globals->IndexSetting(['name'=>'IndexTagMinimumCount', 'default'=>0]));
		}

		public function testSortNewestFirst() {
			$subject = $this->subject(NULL);

			$sorted = $subject->SortNewestFirst(['entries'=>[
				3=>['id'=>1, 'OriginalCreationDate'=>'2017-02-02 15:56:45'],
				5=>['id'=>2, 'OriginalCreationDate'=>'2022-02-16 10:42:02'],
				8=>['id'=>3, 'OriginalCreationDate'=>'2021-01-03 17:52:33'],
				9=>['id'=>4, 'OriginalCreationDate'=>'2022-02-16 10:42:02'],
				1=>['id'=>5],
			]]);

			$this->assertSame([2, 4, 3, 1, 5], array_column($sorted, 'id'), 'newest first, a tie in its order, an undated entry last');
			$this->assertSame([0, 1, 2, 3, 4], array_keys($sorted));
			$this->assertSame([], $subject->SortNewestFirst(['entries'=>NULL]));
		}
	}

?>
