<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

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

			// A database that answers with the association rows given, and keeps the query it was asked
		public function subjectWithAssociations($rows) {
			$subject = $this->subject(NULL);
			$subject->handler->db_access = new class($rows) {
				public $rows;
				public $query;

				public function __construct($rows) {
					$this->rows = $rows;
				}

				public function GetRecords($query) {
					$this->query = $query;
					return $this->rows;
				}
			};

			return $subject;
		}

			// "Are We Good Enough?" on RevoltLib: its editor, Charlotte Wilson, was associated before its author
		public function testSetEventDateAuthorsTakesTheAuthorNotTheEditor() {
			$subject = $this->subjectWithAssociations([
				['Entryid'=>2960, 'Type'=>'Role', 'SubType'=>'Editor', 'Title'=>'Charlotte Wilson', 'Code'=>'charlotte'],
				['Entryid'=>2960, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>'Peter Kropotkin', 'Code'=>'peter'],
			]);

			$eventdates = $subject->SetEventDateAuthors(['eventdates'=>[['Entryid'=>2960]]]);

			$this->assertSame(['Title'=>'Peter Kropotkin', 'Code'=>'peter'], $eventdates[0]['author']);
			$this->assertStringContainsString('Association.Type', $subject->handler->db_access->query['select']);
			$this->assertStringContainsString('Association.SubType', $subject->handler->db_access->query['select']);
		}

		public function testSetEventDateAuthorsWithoutAnAuthorCredit() {
			$subject = $this->subjectWithAssociations([
				['Entryid'=>1, 'Type'=>'Role', 'SubType'=>'Translator', 'Title'=>'A Translator', 'Code'=>'translator'],
				['Entryid'=>2, 'Type'=>'Writing', 'SubType'=>'', 'Title'=>'A Recommended Writing', 'Code'=>'writing'],
				['Entryid'=>3, 'Type'=>'Role', 'SubType'=>'Preface Author', 'Title'=>'A Preface Author', 'Code'=>'preface'],
				['Entryid'=>4, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>'', 'Code'=>'untitled'],
			]);

			$eventdates = $subject->SetEventDateAuthors(['eventdates'=>[['Entryid'=>1], ['Entryid'=>2], ['Entryid'=>3], ['Entryid'=>4], ['Entryid'=>5]]]);

			foreach($eventdates as $eventdate) {
				$this->assertArrayNotHasKey('author', $eventdate, 'entry ' . $eventdate['Entryid'] . ' has no author to name');
			}
		}

			// Two dates of one work, and a work with two authors: the first author credited, on both dates
		public function testSetEventDateAuthorsWithRepeats() {
			$subject = $this->subjectWithAssociations([
				['Entryid'=>7, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>'First Author', 'Code'=>'first'],
				['Entryid'=>7, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>'Second Author', 'Code'=>'second'],
			]);

			$eventdates = $subject->SetEventDateAuthors(['eventdates'=>[['Entryid'=>7], ['Entryid'=>7]]]);

			$this->assertSame(['First Author', 'First Author'], array_column(array_column($eventdates, 'author'), 'Title'));
			$this->assertSame([], $subject->SetEventDateAuthors(['eventdates'=>[]]));
		}

			// "0" is a code and a title like any other; only an empty one can't be linked or printed
		public function testSetEventDateAuthorsWithAZero() {
			$subject = $this->subjectWithAssociations([
				['Entryid'=>1, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>'Zero', 'Code'=>'0'],
				['Entryid'=>2, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>'0', 'Code'=>'zero'],
				['Entryid'=>3, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>'No Code', 'Code'=>''],
				['Entryid'=>4, 'Type'=>'Role', 'SubType'=>'Author', 'Title'=>NULL, 'Code'=>NULL],
			]);

			$eventdates = $subject->SetEventDateAuthors(['eventdates'=>[['Entryid'=>1], ['Entryid'=>2], ['Entryid'=>3], ['Entryid'=>4]]]);

			$this->assertSame(['Title'=>'Zero', 'Code'=>'0'], $eventdates[0]['author'] ?? NULL);
			$this->assertSame(['Title'=>'0', 'Code'=>'zero'], $eventdates[1]['author'] ?? NULL);
			$this->assertArrayNotHasKey('author', $eventdates[2]);
			$this->assertArrayNotHasKey('author', $eventdates[3]);
		}
	}

?>
