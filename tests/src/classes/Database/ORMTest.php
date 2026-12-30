<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'classes/Database/ORM.php');

		/*
			A database that records what it was asked, and what it was told had
			changed.  Every table is described, and none has a row unless a test
			gives it one.
		*/

	class ORMTestDBAccess {
		public $db_file_cache;
		public $ran = [];
		public $answers = [];
		public $page_marks = [];
		public $row_marks = [];

		public function FillArraysFromDB($args) {
			$this->ran[] = $args;

			return array_shift($this->answers) ?? [];
		}

		public function MarkPageCacheDirty($args) {
			$this->page_marks[] = $args;
		}

		public function MarkRowCacheDirty($args) {
			$this->row_marks[] = $args;
		}

		public function GetRecordDescription($args) {
			return (new HardcodedTableDescriptions([]))->{'HardcodedTable_' . $args['type']}();
		}
	}

		/*
			ORM::GetSiblings with a fake database holding one book's chapters.
			The fake answers the two ways the query has chosen siblings: by
			ListTitle alone, as it did, and by the sort key with ListTitle
			among equal keys and the id among equal titles, as it does now
			(J-259).  Either way it orders
			by the columns the query's own ORDER BY names, and rows it leaves
			tied come back in the order they were given.
		*/

	class ORMTest_SiblingsDatabase {
		public $rows;
		public $queries = [];

		public function FillArraysFromDB($args) {
			$sql = $args['query'];
			$values = $args['recordvalues'];
			$this->queries[] = $args;

			$older = strpos($sql, ' > ?') !== FALSE;
			$by_sort_key = strpos($sql, 'ListTitleSortKey ' . ($older ? '>' : '<') . ' ?') !== FALSE;

			$chosen = [];

			foreach($this->rows as $row) {
				if($by_sort_key) {
					$compared = strcmp($row['ListTitleSortKey'], $values[1]) ?: strcmp($row['ListTitle'], $values[3]);

					if(!$compared && strpos($sql, 'Entry1.id ' . ($older ? '>' : '<') . ' ?') !== FALSE) {
						$compared = $row['id'] <=> $values[5];
					}
				}
				else {
					$compared = strcmp($row['ListTitle'], $values[1]);
				}

				if(($older && $compared > 0) || (!$older && $compared < 0)) {
					$chosen[] = $row;
				}
			}

			preg_match('/ORDER BY (.+?) LIMIT/', $sql, $order_by);
			$orders = explode(', ', $order_by[1]);

			usort($chosen, function($a, $b) use ($orders) {
				foreach($orders as $order) {
					$column = str_replace(['Entry1.', ' DESC'], '', $order);
					$compared = $a[$column] <=> $b[$column];

					if($compared) {
						return strpos($order, ' DESC') !== FALSE ? -$compared : $compared;
					}
				}

				return 0;
			});

			return array_slice($chosen, 0, 10);
		}
	}

	class ORMTest_SiblingsORM extends ORM {
		public function GetRecordTree_StructureChildRecords($args) {
			return $args['entrieslist'];
		}

		public function GetRecordTree_GetEntryChildRecords($args) {
			return $args['entrieslist'];
		}
	}

	class ORMTest extends GGCMSTestCase {
		public function testCodeCanExist() {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);

			foreach(['people', 'emma-goldman', 'café', 'дерево', '中文', 7] as $code) {
				$this->assertTrue($orm->CodeCanExist(['code'=>$code]), (string)$code);
			}

			foreach(["foo\xC0\xAE", "foo\xFF", "foo\xE2\x82", "people\u{1F600}"] as $code) {
				$this->assertFalse($orm->CodeCanExist(['code'=>$code]), bin2hex($code));
			}
		}

			/*
				The walk is refused before any query: this ORM has no handler,
				so reaching the database at all would be an error.  On the live
				sites the query was reached, and MySQL's refusal was a 500.
			*/

		public function testGetRecordTree() {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);

			$this->assertSame([], $orm->GetRecordTree(['codelist'=>['people', "foo\xC0\xAE"]]));
			$this->assertSame([], $orm->GetRecordTree(['codelist'=>["people\u{1F600}"]]));
		}

		public function newORM() {
			$this->requireEngine(['file'=>'classes/Database/DBAccess.php']);

			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$orm->handler = new stdClass();
			$orm->handler->db_access = new ORMTestDBAccess();

			return $orm;
		}

			/*
				A deleted entry's rows and trees stayed in the row cache, so its old
				address still resolved: these four run their own SQL and none of them
				said that anything had changed.
			*/

		public function testDeletesMarkTheCachesDirty() {
			$entry = ['id'=>12];

			foreach([
				'DeleteEntry'=>[['entry'=>$entry], ['type'=>'Entry', 'where'=>['id'=>12]]],
				'DeleteAssignment'=>[['entry'=>$entry], ['type'=>'Assignment', 'where'=>['Childid'=>12]]],
				'DeleteChosenAssociations'=>[['entry'=>$entry], ['type'=>'Association', 'where'=>['ChosenEntryid'=>12]]],
				'DeleteChildRecords'=>[['parent'=>$entry, 'recordtype'=>'Image', 'recordidstokeep'=>[3]], ['type'=>'Image', 'where'=>['Entryid'=>12]]],
			] as $function => [$args, $marked]) {
				$orm = $this->newORM();
				$orm->$function($args);

				$this->assertSame([$marked], $orm->handler->db_access->page_marks, $function . ' and the page cache');
				$this->assertSame([$marked], $orm->handler->db_access->row_marks, $function . ' and the row cache');
				$this->assertCount(1, $orm->handler->db_access->ran);
			}
		}

			// Whoever credited the deleted entry has it in their own cached rows
		public function testDeleteChosenAssociationsMarksTheEntriesThatMadeThem() {
			$orm = $this->newORM();
			$orm->handler->db_access->db_file_cache = new stdClass();
			$orm->handler->db_access->answers = [[['Entryid'=>40], ['Entryid'=>41]]];

			$orm->DeleteChosenAssociations(['entry'=>['id'=>12]]);

			$this->assertSame([
				['type'=>'Association', 'where'=>['ChosenEntryid'=>12]],
				['type'=>'Association', 'where'=>['Entryid'=>40]],
				['type'=>'Association', 'where'=>['Entryid'=>41]],
			], $orm->handler->db_access->row_marks);
			$this->assertStringStartsWith('SELECT', $orm->handler->db_access->ran[0]['query'], 'read before they are gone');
			$this->assertStringStartsWith('DELETE', $orm->handler->db_access->ran[1]['query']);
		}

			// Both conditions' values are bound; the entry's used to replace the caller's
		public function testGetRecordImagesBindsEveryValue() {
			$orm = $this->newORM();
			$orm->GetRecordImages(['entry'=>['id'=>9], 'where'=>['sql'=>'WHERE Entry1.Publish = ? ', 'bind'=>'i', 'value'=>[1]]]);

			$this->assertSame('ii', $orm->handler->db_access->ran[0]['sqlbindstring']);
			$this->assertSame([1, 9], $orm->handler->db_access->ran[0]['recordvalues']);

			$orm = $this->newORM();
			$orm->GetRecordImages([]);
			$this->assertSame([], $orm->handler->db_access->ran[0]['recordvalues'], 'every image on the site has nothing to bind');
		}

			// With no other condition, the parent to leave out was put on the last LEFT JOIN, where it leaves out nothing
		public function testGetRecordAssociatedLeavesOutAParentOnItsOwn() {
			$orm = $this->newORM();
			$orm->GetRecordAssociated(['entry'=>['id'=>9], 'ignore_parent'=>'people']);
			$this->assertStringContainsString('EntryGreatGrandParent.id = Assignment3.Parentid WHERE (ISNULL(EntryParent.Code)', $orm->handler->db_access->ran[0]['query']);

			$orm = $this->newORM();
			$orm->GetRecordAssociated(['entry'=>['id'=>9], 'ignore_parent'=>'people', 'publish'=>1]);
			$this->assertStringContainsString('WHERE Entry1.Publish = 1 AND (ISNULL(EntryParent.Code)', $orm->handler->db_access->ran[0]['query']);
		}

			// Assignment has an id and two dates of its own, and SELECT * let them overwrite the entry's
		public function testGetLastChildEditedReadsTheEntryAlone() {
			$orm = $this->newORM();
			$orm->GetLastChildEdited(['entry'=>['id'=>9]]);

			$this->assertStringStartsWith('SELECT Entry.* FROM Entry ', $orm->handler->db_access->ran[0]['query']);
		}

		public function testBuildRecordTreeForEntryidsOfNothing() {
			$orm = $this->newORM();

			$this->assertSame([], $orm->buildRecordTreeForEntryids(['entryids'=>[]]));
			$this->assertSame([], $orm->handler->db_access->ran, 'IN () is a syntax error');
		}

			// A count is read from the table, and nothing is written that no read could use
		public function testGetRecordChildrenCount() {
			$orm = $this->newORM();
			$orm->handler->db_access->db_file_cache = new stdClass();		# has no functions, so any use of it is an error
			$orm->handler->db_access->answers = [[['ChildRecordCount'=>12736]]];

			$this->assertSame(12736, $orm->GetRecordChildrenCount(['entry'=>['id'=>9]]));
		}

			/*
				A field an administrator searches by is not always the column's own
				name: Link keeps an address in URL, and TextBody its words in Text.
			*/

		public function testSearchForEntries_ByChildFieldAsksForColumnsThatExist() {
			$descriptions = $this->newDescriptions();

			foreach(['Description', 'Quote', 'Link', 'TextBody', 'Tag', 'AvailabilityStart', 'AvailabilityEnd'] as $field) {
				$orm = $this->newORM();
				$orm->SearchForEntries(['fieldname'=>$field, 'fieldvalue'=>'x']);

				$this->assertSame(1, preg_match('/^SELECT \* FROM (\w+) WHERE (\w+) = \?$/', $orm->handler->db_access->ran[0]['query'], $matches), $field);
				$this->assertArrayHasKey($matches[2], $descriptions->{'HardcodedTable_' . $matches[1]}(), $field);
			}
		}

			// A field no child table has is no result, not SELECT * FROM nothing
		public function testSearchForEntries_ByAnUnknownField() {
			$orm = $this->newORM();

			$this->assertSame([], $orm->SearchForEntries(['fieldname'=>'Nonsense', 'fieldvalue'=>'x']));
			$this->assertSame([], $orm->handler->db_access->ran);
		}

		public function newDescriptions() {
			$this->requireEngine(['file'=>'classes/Database/HardcodedTableDescriptions.php']);

			return new HardcodedTableDescriptions([]);
		}

			// An ORM whose database gives these rows and keeps what it was asked
		public function ormAnswering($rows) {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$orm->handler = (object)['db_access'=>new class($rows) {
				public $rows;
				public $asked = [];

				public function __construct($rows) {
					$this->rows = $rows;
				}

				public function FillArraysFromDB($args) {
					$this->asked[] = $args;

					return $this->rows;
				}
			}];

			return $orm;
		}

		public function testGetExistingEntryids() {
			$orm = $this->ormAnswering([['id'=>'5'], ['id'=>'7']]);

			$this->assertSame([5, 7], $orm->GetExistingEntryids(['ids'=>['5', 7, '7', 9]]));
			$this->assertSame([5, 7, 9], $orm->handler->db_access->asked[0]['recordvalues']);
			$this->assertSame('iii', $orm->handler->db_access->asked[0]['sqlbindstring']);

			$this->assertSame([], $orm->GetExistingEntryids(['ids'=>[]]));
			$this->assertCount(1, $orm->handler->db_access->asked, 'no ids, no query');
			$this->assertSame([], $this->ormAnswering(FALSE)->GetExistingEntryids(['ids'=>[5]]));
		}

		public function testGetLastChildid() {
			$orm = $this->ormAnswering([['id'=>'809']]);

			$this->assertSame(809, $orm->GetLastChildid(['parentid'=>'802']));
			$this->assertSame([802], $orm->handler->db_access->asked[0]['recordvalues']);
			$this->assertSame(0, $this->ormAnswering([])->GetLastChildid(['parentid'=>802]));
			$this->assertSame(0, $this->ormAnswering(FALSE)->GetLastChildid(['parentid'=>802]));
		}

		public function newSiblingsORM($args) {
			$database = new ORMTest_SiblingsDatabase();
			$database->rows = $args['rows'];

			$orm = $this->newWithoutConstructor(['class'=>'ORMTest_SiblingsORM']);
			$orm->handler = (object) ['db_access'=>$database];

			return $orm;
		}

		public function siblingChapter($args) {
			$number = $args['number'];
			$sorted = $args['sorted'] ?? TRUE;

			return [
				'id'=>$args['id'] ?? $number,
				'ListTitle'=>'Chapter ' . $number,
				'ListTitleSortKey'=>$sorted ? 'Chapter ' . str_pad((string) $number, 10, '0', STR_PAD_LEFT) : '',
			];
		}

		public function siblingTitles($args) {
			return array_map(function($entry) { return $entry['ListTitle']; }, $args['entries']);
		}

			/*
				Chapter 5 of 21: chapters 1 to 4 come before it, nearest last,
				and 6 onwards after it.  By ListTitle alone the chapters before
				it were 12 to 21 and the one just before it was 21.
			*/

		public function testGetSiblings() {
			$rows = [];

			for($number = 1; $number <= 21; $number++) {
				$rows[] = $this->siblingChapter(['number'=>$number]);
			}

			$orm = $this->newSiblingsORM(['rows'=>$rows]);

			$siblings = $orm->GetSiblings([
				'entry'=>$this->siblingChapter(['number'=>5]),
				'parent'=>['id'=>535],
			]);

			$this->assertSame(['Chapter 1', 'Chapter 2', 'Chapter 3', 'Chapter 4'], $this->siblingTitles(['entries'=>$siblings['younger']]));
			$this->assertSame('Chapter 6', $siblings['older'][0]['ListTitle']);
			$this->assertSame('Chapter 15', $siblings['older'][9]['ListTitle']);

				// The values travel beside the query, never in it.

			foreach($orm->handler->db_access->queries as $query) {
				$this->assertSame('issssi', $query['sqlbindstring']);
				$this->assertSame([535, 'Chapter 0000000005', 'Chapter 0000000005', 'Chapter 5', 'Chapter 5', 5], $query['recordvalues']);
			}

				// With no sort keys -- a course of lessons, say -- ListTitle decides, as it did.

			$rows = [];

			foreach(['Lesson A', 'Lesson B', 'Lesson C'] as $index => $title) {
				$rows[] = ['id'=>$index + 1, 'ListTitle'=>$title, 'ListTitleSortKey'=>''];
			}

			$orm = $this->newSiblingsORM(['rows'=>$rows]);

			$siblings = $orm->GetSiblings([
				'entry'=>['id'=>2, 'ListTitle'=>'Lesson B', 'ListTitleSortKey'=>''],
				'parent'=>['id'=>1],
			]);

			$this->assertSame(['Lesson A'], $this->siblingTitles(['entries'=>$siblings['younger']]));
			$this->assertSame(['Lesson C'], $this->siblingTitles(['entries'=>$siblings['older']]));
		}

			/*
				Two chapters with the same sort key and the same title are each
				other's neighbours, by id: 5082 then 5083, seen from either one
				and from the chapters around them (Lola's finding, R-259.1).
			*/

		public function testGetSiblings_SameTitle() {
				// given out of order, so only the query's own order can right them
			$rows = [
				$this->siblingChapter(['number'=>7, 'id'=>12]),
				$this->siblingChapter(['number'=>6, 'id'=>5083]),
				$this->siblingChapter(['number'=>6, 'id'=>5082]),
				$this->siblingChapter(['number'=>5, 'id'=>9000]),
			];

			$reading_order = [9000, 5082, 5083, 12];

			$orm = $this->newSiblingsORM(['rows'=>$rows]);

			foreach($rows as $row) {
				$siblings = $orm->GetSiblings(['entry'=>$row, 'parent'=>['id'=>5074]]);
				$place = array_search($row['id'], $reading_order);

				$this->assertSame(array_slice($reading_order, 0, $place), array_column($siblings['younger'], 'id'), 'before ' . $row['id']);
				$this->assertSame(array_slice($reading_order, $place + 1), array_column($siblings['older'], 'id'), 'after ' . $row['id']);
			}

				// More alike than one page of siblings holds, and with no sort key: the nearest ten each way.

			$rows = [];

			for($id = 25; $id >= 1; $id--) {
				$rows[] = ['id'=>$id, 'ListTitle'=>'Untitled', 'ListTitleSortKey'=>''];
			}

			$orm = $this->newSiblingsORM(['rows'=>$rows]);

			$siblings = $orm->GetSiblings([
				'entry'=>['id'=>'13', 'ListTitle'=>'Untitled', 'ListTitleSortKey'=>''],
				'parent'=>['id'=>1],
			]);

			$this->assertSame(range(3, 12), array_column($siblings['younger'], 'id'));
			$this->assertSame(range(14, 23), array_column($siblings['older'], 'id'));
		}

			/*
				Four of Emma Goldman's quotes on one topic share a name: chosen
				by ListTitle, "Next" from the second passed over the rest.
			*/

		public function testSiblingsQuery() {
			$entry = ['id'=>506, 'ListTitle'=>'Emma Goldman on Anarchism and Revolution', 'ListTitleSortKey'=>'00006'];
			$args = ['parent'=>['id'=>296], 'selects'=>['Entry1.id'], 'operator'=>'>'];

			$numbered = $this->SiblingsORM(TRUE)->SiblingsQuery($args + ['entry'=>$entry]);
			$this->assertStringContainsString('(CAST(Entry1.ListTitleSortKey AS UNSIGNED), Entry1.id) > (?, ?)', $numbered['sql']);
			$this->assertStringContainsString('ORDER BY CAST(Entry1.ListTitleSortKey AS UNSIGNED), Entry1.id LIMIT 10', $numbered['sql']);
			$this->assertSame(['iii', [296, 6, 506]], [$numbered['types'], $numbered['values']]);

			$before = $this->SiblingsORM(TRUE)->SiblingsQuery(['operator'=>'<', 'entry'=>$entry] + $args);
			$this->assertStringContainsString('UNSIGNED) DESC, Entry1.id DESC LIMIT', $before['sql']);
		}

			/*
				Every other site, and an entry with no number, goes by sort
				key, title and id (J-259).  NULL is an identity that hasn't
				heard of the question.
			*/

		public function testSiblingsGoByNumber() {
			$entry = ['id'=>506, 'ListTitle'=>'Emma Goldman', 'ListTitleSortKey'=>'00006'];

			$this->assertTrue($this->SiblingsORM(TRUE)->SiblingsGoByNumber(['entry'=>$entry]));

			foreach([[FALSE, '00006'], [NULL, '00006'], [TRUE, 'goldman emma'], [TRUE, '']] as [$by_number, $key]) {
				$entry['ListTitleSortKey'] = $key;
				$orm = $this->SiblingsORM($by_number);
				$this->assertFalse($orm->SiblingsGoByNumber(['entry'=>$entry]));

				$query = $orm->SiblingsQuery(['parent'=>['id'=>296], 'selects'=>['Entry1.id'], 'operator'=>'>', 'entry'=>$entry]);
				$this->assertSame('SELECT Entry1.id FROM Entry AS Entry1 JOIN Assignment AS Assignment1 ON Assignment1.Childid = Entry1.id AND Assignment1.Parentid = ? WHERE Entry1.Publish = 1 AND (Entry1.ListTitleSortKey > ? OR (Entry1.ListTitleSortKey = ? AND (Entry1.ListTitle > ? OR (Entry1.ListTitle = ? AND Entry1.id > ?)))) ORDER BY Entry1.ListTitleSortKey, Entry1.ListTitle, Entry1.id LIMIT 10;', $query['sql']);
				$this->assertSame(['issssi', [296, $key, $key, 'Emma Goldman', 'Emma Goldman', 506]], [$query['types'], $query['values']]);
			}
		}

		private function SiblingsORM($by_number) {
			$site = $by_number === NULL ? new stdClass() : new class($by_number) {
				public $by_number;

				public function __construct($by_number) {
					$this->by_number = $by_number;
				}

				public function SiblingsByNumber() {
					return $this->by_number;
				}
			};

			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$orm->handler = (object)['abstractglobals'=>(object)['site'=>$site]];

			return $orm;
		}

			// A browse page's order is taken whole; without one, the old Entry1-prefixed order stands (J-257)
		public function testGetRecordChildren() {
			$orm = $this->newWithoutConstructor(['class'=>'ORM']);
			$db = new class {
				public $queries = [];

				public function FillArraysFromDB($args) {
					$this->queries[] = $args['query'];

					return [];
				}
			};
			$orm->handler = (object)['db_access'=>$db];

				// every key the two read, so the test hears only this change
			$base = ['entry'=>['id'=>3], 'startindex'=>31, 'endindex'=>30, 'orderby'=>'ListTitleSortKey,Entry1.ListTitle,Entry1.Title', 'where'=>[],
				'publish'=>FALSE, 'noassignment'=>FALSE, 'extraselect'=>'', 'alltext'=>FALSE, 'ignore_parent'=>'', 'list'=>NULL, 'association'=>FALSE];

			$this->assertSame([], $orm->GetRecordChildren($base));
			$this->assertStringContainsString(' ORDER BY Entry1.ListTitleSortKey,Entry1.ListTitle,Entry1.Title LIMIT 30,30;', $db->queries[0]);

			$orm->GetRecordChildren($base + ['orderbyraw'=>'Entry1.OriginalCreationDate DESC, Entry1.id DESC']);
			$this->assertStringContainsString(' ORDER BY Entry1.OriginalCreationDate DESC, Entry1.id DESC LIMIT 30,30;', $db->queries[1]);

			$orm->GetRecordAssociated($base + ['orderbyraw'=>'Entry1.OriginalCreationDate, Entry1.id']);
			$this->assertStringContainsString(' ORDER BY Entry1.OriginalCreationDate, Entry1.id LIMIT 30,30;', $db->queries[2]);
		}
	}

?>
