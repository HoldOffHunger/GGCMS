<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			The belt, ChangeRecords, as modify.php and importer.php both wear it.
			Its own process, as ModifyPriceTest is: the scripts bring the HTML
			basicscript with them, and the rest of the suite must not see it.
		*/

		// Param() answered from a list, as a Query built from a post answers it
	class ChangeRecordsTestQuery {
		public $params;

		public function __construct($args) {
			$this->params = $args['params'];
		}

		public function Parameter($args) {
			return isset($this->params[$args['parameter']]) ? $this->params[$args['parameter']] : NULL;
		}
	}

		// The database, for the Backup stage: every RecordChange it is asked to write, and an answer for the rest
	class ChangeRecordsTestDatabase {
		public $written = [];
		public $fail = FALSE;
		public $fail_after = NULL;
		public $deleted = [];
		public $chosen = [];

		public function CreateRecord($args) {
			if($this->fail || ($this->fail_after !== NULL && count($this->written) >= $this->fail_after)) {
				return ['line'=>1, 'error'=>'refused'];
			}

			$this->written[] = $args['definition'];

			return $args['definition'] + ['id'=>count($this->written)];
		}

		public function GetStandardEntryRecordTypes() {
			return ['Tag'=>'tag', 'TextBody'=>'textbody'];
		}

		public function GetChosenAssociations($args) {
			return $this->chosen;
		}

		public $entryids = [50, 1317, 1359];

		public function GetExistingEntryids($args) {
			return array_values(array_intersect($this->entryids, $args['ids']));
		}

		public function DeleteRecords($args) {
			$this->deleted[] = $args;

			return [];
		}
	}

		// A site that has answered whether Rewarm may clear everything
	class ChangeRecordsTestSite {
		public $everything;

		public function __construct($args) {
			$this->everything = $args['everything'];
		}

		public function RewarmEverything() {
			return $this->everything;
		}
	}

	#[PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	class ChangeRecordsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
		}
		
			//  One script a process, as one script a request: both require the same traits.
		
		public function load($script) {
			$this->requireEngine(['file'=>'scripts/' . $script . '.php']);
		}

			// Answers Param() from a list, as a Query built from a post would
		public function subject($class, $params) {
			$subject = $this->newWithoutConstructor(['class'=>$class]);
			$subject->query_object = new ChangeRecordsTestQuery(['params'=>$params]);

			return $subject;
		}

			// Every stage, on both scripts, from the one set of traits
		public function testModifyRidesTheBelt() {
			$this->load('modify');
			$this->assertRidesTheBelt(['modify']);
		}
		
		public function testTheImporterRidesTheSameBelt() {
			$this->load('importer');
			$this->assertRidesTheBelt(['importer', 'importerrow']);
		}
		
		public function testImportPreservesUnchangedChildTypes() {
			$this->load('importer');
			$subject = $this->subject('importerrow', []);
			$subject->orm = new class {
				public function GetStandardEntryRecordTypes() {
					return ['Tag'=>'tag', 'Image'=>'image'];
				}
			};
			$subject->entry = ['id'=>20];
			$subject->entry_unset = ['id'=>20];
			$subject->import_touched = ['Entry'=>TRUE];

			$this->assertTrue($subject->SaveRecordFromQuery_Base(['objectname'=>'tag', 'objecttype'=>'Tag']));
			$this->assertTrue($subject->SaveRecordFromQuery_Image());
			$this->assertFalse($subject->DeleteChildRecordsForUpdate_OnForm(['type'=>'Tag']));
			$this->assertSame(['Entry'=>'entry'], $subject->RecordTypesForBackup());

			$subject->import_touched['Tag'] = TRUE;
			$subject->import_removes = ['Tag'];
			$this->assertFalse($subject->ImportKeepsChildType(['type'=>'Tag']));
			$this->assertTrue($subject->DeleteChildRecordsForUpdate_OnForm(['type'=>'Tag']));

			$subject->entry = ['id'=>21];
			$this->assertFalse($subject->ImportKeepsChildType(['type'=>'Image']), 'reader copy');
			$subject->import_touched = NULL;
			$subject->entry = ['id'=>20];
			$this->assertFalse($subject->ImportKeepsChildType(['type'=>'Image']), 'ride without a write scope');
		}

		public function testDetectChangedRecordsIncludesSubtitle() {
			$this->load('importer');
			$subject = $this->subject('importerrow', []);
			$old = ['id'=>20, 'Title'=>'The title', 'Subtitle'=>''];
			$subject->entry = array_replace($old, ['Subtitle'=>'A subtitle']);
			$changes = $subject->DetectChangedRecords([
				'recordtype'=>'entry',
				'records'=>[$old],
				'fields'=>$subject->GetRecordsPrimaryFields()['Entry'],
			]);

			$this->assertSame([$old + ['conflictingfield'=>'Subtitle']], $changes);
		}

		public function assertRidesTheBelt($classes) {
			$stages = [
				'SaveEntry', 'UpdateEntry', 'DeleteEntryWithChildRecords',
				'SetRecordFromQueryForAll', 'CleanseRecordFromQueryForAll', 'ValidateForSavingForAll',
				'PrepareRecordForSavingForAll', 'BackupOldRecord', 'DetectChangedRecords',
				'SaveRecordFromQueryForAll', 'SaveRecordFromQueryForUpdate', 'FormatSavedRecordFromQueryForAll',
				'DeleteChildRecordsForUpdate', 'FlushPageCacheAndReport', 'RecordsAsQuery', 'FormatDates',
			];

			foreach($classes as $class) {
				foreach($stages as $stage) {
					$method = new ReflectionMethod($class, $stage);
					$this->assertStringContainsString('/traits/scripts/ChangeRecords/', str_replace('\\', '/', $method->getFileName()), $class . '::' . $stage);
				}
			}
		}

			// modify.php's own updateFileName(), with its guard for an empty name, not SimpleORM's
		public function testTheBeltsUpdateFileNameWinsInModify() {
			$this->load('modify');
			$this->assertSame('', $this->newWithoutConstructor(['class'=>'modify'])->updateFileName(['filename'=>'']));
		}
		
		public function testTheBeltsUpdateFileNameWinsInTheImporter() {
			$this->load('importer');
			$this->assertSame('', $this->newWithoutConstructor(['class'=>'importerrow'])->updateFileName(['filename'=>'']));
		}

		public function testDebugStageCopiesDoNotChangeCleanseAndPrepareOutput() {
			$this->requireEngine(['file'=>'traits/ReverseDNSNotation.php']);
			$this->requireEngine(['file'=>'classes/System/AbstractGlobals.php']);
			$this->load('modify');
			$entry = array_fill_keys([
				'Title', 'Subtitle', 'ListTitle', 'ListTitleSortKey', 'Code', 'ChildAdjective',
				'ChildNoun', 'ChildNounPlural', 'GrandChildAdjective', 'GrandChildNoun',
				'GrandChildNounPlural', 'Publish', 'OriginalEntryid',
			], '');
			$entry['id'] = 42;
			$entry['Title'] = 'The example';
			$entry['Debug fixture'] = 'filtered at Cleanse';
			$dates = [[
				'AvailabilityStartDate'=>'2026-11-24', 'AvailabilityStartTime'=>'13:25',
				'AvailabilityEndDate'=>'2026-11-25', 'AvailabilityEndTime'=>'14:30',
			]];
			$previous = getenv('GGCMS_SAVE_BELT_KEEP_STAGES');
			$output = [];

			try {
				foreach([FALSE, TRUE] as $keep) {
					putenv('GGCMS_SAVE_BELT_KEEP_STAGES=' . ($keep ? '1' : '0'));
					$globals = $this->newWithoutConstructor(['class'=>'AbstractGlobals']);
					$subject = $this->subject('modify', []);
					$subject->handler = (object)['abstractglobals'=>$globals];
					$subject->entry = $entry;
					$subject->availabilitydaterange = $dates;
					$subject->CleanseRecordFromQuery_Entry();
					$subject->PrepareRecordForSaving_AvailabilityDates();
					$subject->FormatSavedRecordFromQuery_AvailabilityDates();
					$this->assertSame($keep ? $entry : NULL, $subject->entry_original);
					$this->assertSame($keep ? $dates : NULL, $subject->availabilitydaterange_unprepared);
					$output[] = [$subject->entry, $subject->availabilitydaterange];
				}
			} finally {
				putenv($previous === FALSE ? 'GGCMS_SAVE_BELT_KEEP_STAGES' : 'GGCMS_SAVE_BELT_KEEP_STAGES=' . $previous);
			}
			$this->assertSame($output[0], $output[1]);
			$this->assertSame(42, $output[0][0]['id']);
			$this->assertSame('2026-11-24 13:25:00', $output[0][1][0]['AvailabilityStart']);
		}

			// The Read stage takes its fields from the one table
		public function testEveryChildTypeIsInTheVocabulary() {
			$this->load('modify');
			$this->requireEngine(['file'=>'classes/Database/ORM.php']);
			
			$formal = array_column($this->newWithoutConstructor(['class'=>'modify'])->RecordQueryDefinitions(), 'formal');
			$orm = (new ReflectionClass('ORM'))->newInstanceWithoutConstructor()->GetChildRecordTypes();

			$this->assertSame([], array_values(array_diff(array_diff($orm, ['EntryPermission']), $formal)), 'every child record type the ORM knows is read from a request');
		}

			/*
				An entry's records posted back as RecordsAsQuery() writes them
				come off the Read stage as they went on.  That round trip is
				what lets the importer change one field and leave the rest.
			*/
		public function testRecordsComeBackAsTheyWent() {
			$this->load('importer');
			
			$records = [
				'tag'=>[['id'=>1, 'Tag'=>'verse', 'Language'=>'en'], ['id'=>2, 'Tag'=>'vers', 'Language'=>'fr']],
				'eventdate'=>[['id'=>3, 'EventDate'=>'-0500-03-01', 'EventTime'=>'12:00:00', 'Title'=>'Founded', 'Description'=>'', 'Language'=>'']],
				'link'=>[['id'=>4, 'Title'=>'Scans', 'URL'=>'https://archive.org/', 'Language'=>'']],
				'entrytranslation'=>[['id'=>5, 'Title'=>'coreano', 'Subtitle'=>'', 'ListTitle'=>'', 'ListTitleSortKey'=>'', 'Language'=>'es']],
			];

			$writer = $this->newWithoutConstructor(['class'=>'importerrow']);
			$post = $writer->RecordsAsQuery(['entry'=>['Title'=>'Korean', 'Code'=>'korean', 'Publish'=>'1'], 'records'=>$records]);

			$this->assertSame('Korean', $post['Title']);
			$this->assertSame(['verse', 'vers'], $post['Tag']);
			$this->assertSame(['en', 'fr'], $post['tag_Language']);

			$reader = $this->subject('importerrow', $post);

			foreach(['tag'=>'SetRecordFromQuery_Tag', 'eventdate'=>'SetRecordFromQuery_EventDate', 'link'=>'SetRecordFromQuery_Link', 'entrytranslation'=>'SetRecordFromQuery_EntryTranslation'] as $variable_name => $read) {
				$reader->$read();

				foreach($records[$variable_name] as $index => $record) {
					unset($record['id']);

					foreach($record as $field => $value) {
						$this->assertSame($value, $reader->$variable_name[$index][$field], $variable_name . ' ' . $index . ' ' . $field);
					}
				}
			}
		}

			// A text body's switches go one per text body, Spell Check Immune as it was stored and every cleaning off
		public function testTextBodySwitchesArePositional() {
			$this->load('importer');
			
			$post = $this->newWithoutConstructor(['class'=>'importerrow'])->RecordsAsQuery(['entry'=>[], 'records'=>['textbody'=>[
				['Text'=>'<p>One</p>', 'Source'=>'', 'Language'=>'en', 'SpellCheckImmune'=>'0'],
				['Text'=>'<p>Two</p>', 'Source'=>'', 'Language'=>'en', 'SpellCheckImmune'=>'1'],
			]]]);

			$this->assertSame(['', '1'], $post['textbody_SpellCheckImmune']);
			$this->assertSame(['', ''], $post['textbody_StripURLs']);
		}

			// Every field a reader sees is Americanized on every save, and no switch in the form or the site turns it off
		public function testEveryFieldIsAmericanizedWithNoSwitch() {
			$this->load('importer');

			$row = $this->newWithoutConstructor(['class'=>'importerrow']);
			$_POST = ['textbody_AmericanizeVocabulary'=>[''], 'title-americanize'=>''];

			$row->entry = ['Title'=>'The Independent Labour Party', 'Subtitle'=>'Colour and Honour', 'ListTitle'=>'Labour', 'ListTitleSortKey'=>'Labour', 'Code'=>'left-alone-labour'];
			$row->quote = [['Quote'=>'Our neighbours organise.', 'Source'=>'Labour Leader']];
			$row->tag = [['Tag'=>'labour'], ['Tag'=>'employees']];
			$row->description = [['Description'=>'Fred Brent and Poe favour theatre.', 'Source'=>'']];
			$row->link = [['Title'=>'LABOUR', 'URL'=>'https://example.com/labour/']];
			$row->eventdate = [['Title'=>'Défense du travail, labour', 'Language'=>'fr', 'Description'=>'']];

			$row->AmericanizeEveryField();
			$row->AmericanizeEveryField();		# a second pass must not need the word files again

			$this->assertSame(['Title'=>'The Independent Labor Party', 'Subtitle'=>'Color and Honor', 'ListTitle'=>'Labor', 'ListTitleSortKey'=>'Labor', 'Code'=>'left-alone-labour'], $row->entry);
			$this->assertSame([['Quote'=>'Our neighbors organize.', 'Source'=>'Labor Leader']], $row->quote);
			$this->assertSame([['Tag'=>'labor'], ['Tag'=>'employees']], $row->tag);
			$this->assertSame('Fred Brent and Poe favor theater.', $row->description[0]['Description']);
			$this->assertSame([['Title'=>'LABOR', 'URL'=>'https://example.com/labour/']], $row->link);
			$this->assertSame('Défense du travail, labour', $row->eventdate[0]['Title']);

				// The importer saves each entry through an object of its own
			$next_row = $this->newWithoutConstructor(['class'=>'importerrow']);
			$next_row->entry = ['Title'=>'The Labour Leader'];
			$next_row->AmericanizeEveryField();

			$this->assertSame('The Labor Leader', $next_row->entry['Title']);
		}

			// The importer is an administrator's page
		public function testTheImporterIsAdminOnly() {
			$this->load('importer');
			
			$importer = $this->newWithoutConstructor(['class'=>'importer']);

			$this->assertTrue($importer->IsSecure());
			$this->assertTrue($importer->RequiresLogin());
			$this->assertTrue($importer->AdminOnly());
		}

			// The Backup stage
			// -----------------------------------------------

		public function backup() {
			$this->load('importer');

			$database = new ChangeRecordsTestDatabase();

			$subject = $this->newWithoutConstructor(['class'=>'importerrow']);
			$subject->db_access_object = $database;
			$subject->orm = $database;
			$subject->authentication_object = (object)['user_session'=>['id'=>7]];
			$subject->errors = [];
			$subject->textbody = [];

			return $subject;
		}

			/*
				One tag deleted and another changed, in one update: the deleted
				one filed whole, the changed one by its field.  Until 11 November
				2026 neither was filed -- the deletion was kept under its id,
				40314, the change appended after it at 40315, and the loop
				counted 0 and 1.
			*/
		public function testADeletedRecordIsFiledWholeBesideAChangedOne() {
			$subject = $this->backup();

			$old_tags = [
				['id'=>'40314', 'Tag'=>'verse', 'Language'=>'en', 'Entryid'=>'50'],
				['id'=>'40320', 'Tag'=>'rhyme', 'Language'=>'en', 'Entryid'=>'50'],
			];

			$subject->entry = ['id'=>'50', 'Title'=>'Poetry', 'Code'=>'poetry'];
			$subject->entry_unset = ['id'=>'50', 'Title'=>'Poetry', 'Code'=>'poetry', 'tag'=>$old_tags];
			$subject->tag = [['id'=>'40320', 'Tag'=>'metre', 'Language'=>'en']];

			$this->assertTrue($subject->BackupOldRecord());

			$written = $subject->db_access_object->written;
			$this->assertCount(2, $written);

			$this->assertSame('*', $written[0]['RecordField']);
			$this->assertSame(40314, $written[0]['Recordid']);
			$this->assertSame('Tag', $written[0]['RecordType']);
			$this->assertSame(['id'=>'40314', 'Tag'=>'verse', 'Language'=>'en', 'Entryid'=>'50'], json_decode($written[0]['OldValue'], TRUE), 'every column, enough to put it back');

			$this->assertSame('Tag', $written[1]['RecordField']);
			$this->assertSame('40320', $written[1]['Recordid']);
			$this->assertSame('rhyme', $written[1]['OldValue']);
			$this->assertSame(7, $written[1]['Userid']);
		}

			/*
				entry_unset has the associations just posted by the time Backup
				runs, for the author's name in a new code, so until December
				2026 neither a changed association nor a deleted one was filed.
			*/
		public function testAssociationsAreFiledFromWhatTheyWere() {
			$subject = $this->backup();
			$subject->orm = new class extends ChangeRecordsTestDatabase {
				public function GetStandardEntryRecordTypes() {
					return ['Association'=>'association'];
				}
			};
			$subject->db_access_object = $subject->orm;

			$posted = [
				['id'=>'8', 'ChosenEntryid'=>'13', 'Type'=>'Role', 'SubType'=>'Author'],
				['id'=>'9', 'ChosenEntryid'=>'', 'Type'=>'', 'SubType'=>''],
			];

			$subject->entry = ['id'=>'50', 'Title'=>'Poetry', 'Code'=>'poetry'];
			$subject->entry_unset = ['id'=>'50', 'Title'=>'Poetry', 'Code'=>'poetry', 'association'=>$posted];
			$subject->association_unset = [
				['id'=>'8', 'ChosenEntryid'=>'12', 'Type'=>'Role', 'SubType'=>'Author'],
				['id'=>'9', 'ChosenEntryid'=>'1317', 'Type'=>'Recommendation', 'SubType'=>'1'],
			];
			$subject->association = $posted;

			$this->assertTrue($subject->BackupOldRecord());

			$written = $subject->db_access_object->written;
			$this->assertCount(2, $written);
			$this->assertSame(['Association', 'ChosenEntryid', '12'], [$written[0]['RecordType'], $written[0]['RecordField'], $written[0]['OldValue']]);
			$this->assertSame(['Association', '*'], [$written[1]['RecordType'], $written[1]['RecordField']]);
			$this->assertSame('Recommendation', json_decode($written[1]['OldValue'], TRUE)['Type'], 'enough to put it back');
		}

			// The Validate stage: what an entry recommends
			// -----------------------------------------------

		public function recommending($chosen_ids, $args = []) {
			$subject = $this->backup();
			$subject->handler = (object)['desired_action'=>$args['action'] ?? 'Update'];
			$subject->entry_unset = ['id'=>'50'];
			$subject->import_unmade_recommendations = $args['unmade'] ?? 0;
			$subject->association = [['ChosenEntryid'=>'999', 'Type'=>'Role', 'SubType'=>'Author']];

			foreach($chosen_ids as $chosen_id) {
				$subject->association[] = ['ChosenEntryid'=>$chosen_id, 'Type'=>$args['type'] ?? 'Recommendation', 'SubType'=>''];
			}

			return [$subject->ValidateRecordForSaving_Association_Recommendations(), array_column($subject->errors, 0)];
		}

		public function testARecommendationNamesAnotherEntryOfTheSite() {
			$this->load('importer');

			$this->assertSame([TRUE, []], $this->recommending([]));
			$this->assertSame([TRUE, []], $this->recommending(['1317', 1359]));
			$this->assertSame([TRUE, []], $this->recommending(['']), 'a row emptied to remove it');

			$this->assertSame([FALSE, ['An entry may not recommend itself (Entry 50).']], $this->recommending(['50']));
			$this->assertSame([FALSE, ['An entry may not recommend itself (Entry 50).']], $this->recommending(['1317', '050']), 'the second of two');
			$this->assertSame([TRUE, []], $this->recommending(['50'], ['action'=>'Save']), 'a new entry may recommend the one it is filed under');

			$this->assertSame([FALSE, ['There is no Entry 7777 on this site to recommend.']], $this->recommending(['1317', '7777']));
			$this->assertSame([FALSE, ['An entry may not recommend itself (Entry 50).']], $this->recommending(['50'], ['type'=>'recommendation']), 'in any case');
			$this->assertFalse($this->recommending(['/anarchism/sabotage/'])[0]);
			$this->assertFalse($this->recommending(['-5'])[0]);

				// The belt says how many 0s stand for entries a preview has yet to make; no other passes
			$this->assertFalse($this->recommending(['0'])[0]);
			$this->assertTrue($this->recommending(['0'], ['unmade'=>1])[0]);
			$this->assertFalse($this->recommending(['0', '0'], ['unmade'=>1])[0]);
		}

			// A removed record usually comes back as a blank row wearing its id, which Remove then deletes: still a deletion
		public function testARecordLeftBlankIsFiledWhole() {
			$subject = $this->backup();

			$subject->entry = ['id'=>'50418', 'Title'=>'Punjabi', 'Code'=>'punjabi'];
			$subject->entry_unset = ['id'=>'50418', 'Title'=>'Punjabi', 'Code'=>'punjabi', 'entrytranslation'=>[['id'=>'40312', 'Title'=>'panyabí', 'Language'=>'es']]];
			$subject->entrytranslation = [['id'=>'40312', 'Title'=>'', 'Language'=>'']];

			$subject->orm = new class extends ChangeRecordsTestDatabase {
				public function GetStandardEntryRecordTypes() {
					return ['EntryTranslation'=>'entrytranslation'];
				}
			};
			$subject->db_access_object = $subject->orm;

			$this->assertTrue($subject->BackupOldRecord());

			$written = $subject->db_access_object->written;
			$this->assertCount(1, $written);
			$this->assertSame('*', $written[0]['RecordField']);
			$this->assertSame(['id'=>'40312', 'Title'=>'panyabí', 'Language'=>'es'], json_decode($written[0]['OldValue'], TRUE));
		}

			/*
				Found shipping EarthFluent's Japanese, 11 November 2026: with
				RecordChange in latin1 the Entry's backups were written, the
				translation's could not be, the update stopped -- and the Entry
				rows and the old code's reservations stayed behind for an entry
				still under that code.  Now the written backups are taken back,
				and the reservation is not Backup's to make.
			*/
		public function testAFailedBackupLeavesNoBackupBehind() {
			$subject = $this->backup();
			$subject->db_access_object->fail_after = 1;

			$subject->entry = ['id'=>'53000', 'Title'=>'日本人', 'Code'=>'nihonjin'];
			$subject->entry_unset = ['id'=>'53000', 'Title'=>'Japanese', 'Code'=>'japanese', 'tag'=>[['id'=>'8', 'Tag'=>'民族']]];
			$subject->tag = [['id'=>'8', 'Tag'=>'民族性']];

			$this->assertFalse($subject->BackupOldRecord());

			$this->assertCount(1, $subject->db_access_object->written, 'the Entry backup was written');
			$this->assertCount(1, $subject->db_access_object->deleted, 'and taken back');
			$this->assertSame('RecordChange', $subject->db_access_object->deleted[0]['type']);
			$this->assertSame('id IN (?)', $subject->db_access_object->deleted[0]['where']);
			$this->assertSame([1], $subject->db_access_object->deleted[0]['wherevalues']);
			$this->assertCount(1, $subject->errors);
		}

		public function testTheOldCodeIsReservedOnlyAfterTheSave() {
			$this->load('importer');

			$verbs = (new ReflectionMethod('importerrow', 'UpdateEntry'))->getFileName();
			$source = file_get_contents($verbs);

			$backup = new ReflectionMethod('importerrow', 'BackupOldRecord');
			$backup_lines = array_slice(file($backup->getFileName()), $backup->getStartLine() - 1, $backup->getEndLine() - $backup->getStartLine() + 1);

			$this->assertStringNotContainsString('Reserv', implode('', $backup_lines), 'BackupOldRecord() reserves no code');
			$this->assertMatchesRegularExpression('/SaveRecordFromQueryForUpdate\(\)\) \{\s*\$this->ReserveOldEntryCode\(\);/', $source, 'UpdateEntry reserves it once the entry is saved under its new code');
		}

		public function testAFailedBackupStopsTheUpdate() {
			$subject = $this->backup();
			$subject->db_access_object->fail = TRUE;

			$subject->entry = ['id'=>'50', 'Title'=>'Prose', 'Code'=>'poetry'];
			$subject->entry_unset = ['id'=>'50', 'Title'=>'Poetry', 'Code'=>'poetry', 'tag'=>[]];
			$subject->tag = [];

			$this->assertFalse($subject->BackupOldRecord());
			$this->assertCount(1, $subject->errors);
		}

			// A deleted entry: the entry, its child records, its assignment and the associations to it, before anything goes
		public function testDeletingAnEntryFilesEverythingFirst() {
			$subject = $this->backup();
			$subject->db_access_object->chosen = [['id'=>'9', 'Entryid'=>'12', 'ChosenEntryid'=>'50', 'Type'=>'author']];

			$subject->entry = ['id'=>'50', 'Title'=>'Poetry', 'Code'=>'poetry', 'tag'=>[['id'=>'1']], 'description'=>NULL];
			$subject->parent = ['id'=>'4', 'Title'=>'Books'];
			$subject->tag = [['id'=>'1', 'Tag'=>'verse'], ['id'=>'2', 'Tag'=>'rhyme']];
			$subject->textbody = [['id'=>'3', 'Text'=>'<p>Dans le jardin, l\'été.</p>'], ['Text'=>'']];

			$this->assertTrue($subject->BackupDeletedEntry());

			$filed = array_map(function($row) { return $row['RecordType'] . ' ' . $row['Recordid']; }, $subject->db_access_object->written);
			$this->assertSame(['Entry 50', 'Tag 1', 'Tag 2', 'TextBody 3', 'Assignment 0', 'Association 9'], $filed, 'the blank text body that was never saved is not filed');

			foreach($subject->db_access_object->written as $row) {
				$this->assertSame('*', $row['RecordField']);
				$this->assertSame('50', $row['Entryid']);
			}

			$this->assertSame(['id'=>'50', 'Title'=>'Poetry', 'Code'=>'poetry'], json_decode($subject->db_access_object->written[0]['OldValue'], TRUE), 'the entry\'s own columns, not the child lists hung on it');
			$this->assertSame(['Parentid'=>'4', 'Childid'=>'50'], json_decode($subject->db_access_object->written[4]['OldValue'], TRUE));
			$this->assertStringContainsString('l\'été', json_decode($subject->db_access_object->written[3]['OldValue'], TRUE)['Text']);
		}

		public function testADeleteThatCannotBeBackedUpIsNotMade() {
			$subject = $this->backup();
			$subject->db_access_object->fail = TRUE;

			$subject->entry = ['id'=>'50', 'Title'=>'Poetry'];
			$subject->tag = [];

			$this->assertFalse($subject->BackupDeletedEntry());
		}

			// Text-body switches
			// -----------------------------------------------

		public function switches($args) {
			$this->load('modify');
			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/modify-text-body.php']);

			$module = $this->newWithoutConstructor(['class'=>'module_modifytextbody']);
			$module->form = new module_form;
			$module->adding = FALSE;

			ob_start();
			$module->DisplaySwitches($args);

			return ob_get_clean();
		}

			/*
				Every row, the hidden one Add Text copies included, posts every
				switch -- a select always posts, where a clear checkbox posted
				nothing and moved the next text's value onto this one.
			*/
		public function testEveryTextBodyPostsEverySwitch() {
			$row = $this->switches(['record'=>['Text'=>'<p>Two</p>', 'SpellCheckImmune'=>'1'], 'mode'=>'row']);

			foreach(['textbody_StripURLs', 'textbody_HTMLFormatting', 'textbody_SpellCheckImmune'] as $name) {
				$this->assertStringContainsString('<select  name="' . $name . '[]"', $row, $name);
			}

			$this->assertStringNotContainsString('checkbox', $row);
			$this->assertMatchesRegularExpression('/name="textbody_SpellCheckImmune\[\]".*?<option value="1" selected="SELECTED">Yes/s', $row, 'immune, as stored');
			$this->assertMatchesRegularExpression('/name="textbody_StripURLs\[\]".*?<option value="" selected="SELECTED">No/s', $row, 'an existing text has every cleaning off');

			$hidden = $this->switches(['record'=>NULL, 'mode'=>'hidden']);
			$this->assertStringContainsString('name="textbody_SpellCheckImmune-Hidden"', $hidden, 'the row Add Text copies has them too, renamed to [] when copied');
		}

			// modify.php as one user of a site, for the Rewarm dropdown (J-937)
		public function rewarmSubject($params, $admin = TRUE, $everything = NULL) {
			$subject = $this->subject('modify', $params);
			$subject->handler = new stdClass();
			$subject->handler->authentication = new stdClass();
			$subject->handler->authentication->user_session = ['UserAdmin.id'=>$admin ? 1 : 0];
			$subject->handler->abstractglobals = new stdClass();
			$subject->handler->abstractglobals->site = new stdClass();

			if($everything !== NULL) {
				$subject->handler->abstractglobals->site = new ChangeRecordsTestSite(['everything'=>$everything]);
			}

			return $subject;
		}

		public function testRewarmChoice() {
			$this->load('modify');

			$this->assertSame('parents', $this->rewarmSubject([])->RewarmChoice(), 'the default');
			$this->assertSame('parents', $this->rewarmSubject(['Rewarm'=>'all of it'])->RewarmChoice());
			$this->assertSame('parents', $this->rewarmSubject(['Rewarm'=>['nothing']])->RewarmChoice());

			foreach(['siblings', 'parents', 'entry', 'nothing'] as $choice) {
				$this->assertSame($choice, $this->rewarmSubject(['Rewarm'=>$choice])->RewarmChoice());
				$this->assertSame('parents', $this->rewarmSubject(['Rewarm'=>$choice], FALSE)->RewarmChoice(), 'only an administrator chooses');
			}

			$this->assertSame('parents', $this->rewarmSubject(['Rewarm'=>'everything'])->RewarmChoice(), 'a site older than the switch');
			$this->assertSame('parents', $this->rewarmSubject(['Rewarm'=>'everything'], TRUE, FALSE)->RewarmChoice(), 'greyed out, and posted all the same');
			$this->assertSame('everything', $this->rewarmSubject(['Rewarm'=>'everything'], TRUE, TRUE)->RewarmChoice());
			$this->assertSame('parents', $this->rewarmSubject(['Rewarm'=>'everything'], FALSE, TRUE)->RewarmChoice());
		}

		public function testRewarmPlan() {
			$this->load('modify');
			$subject = $this->rewarmSubject([]);
			$plan = function($choice, $paths, $below = []) use ($subject) {
				return array_map(function($step) {
					return $step['reach'] . ' ' . $step['path'];
				}, $subject->RewarmPlan(['choice'=>$choice, 'paths'=>$paths, 'below'=>$below]));
			};

			$this->assertSame(['page /a/b/c/', 'page /a/b/', 'page /a/', 'page /'], $plan('parents', ['/a/b/c/']));
			$this->assertSame(['page /a/b/c/', 'page /a/b/', 'children /a/b/', 'page /a/', 'page /'], $plan('siblings', ['/a/b/c/']));
			$this->assertSame(['page /a/b/c/'], $plan('entry', ['/a/b/c/']));
			$this->assertSame([], $plan('nothing', ['/a/b/c/'], ['/a/b/c/']));
			$this->assertSame(['page /'], $plan('siblings', ['/']), 'the front page has nothing beside it');
			$this->assertSame(['page /a/c/', 'page /a/', 'page /', 'page /b/c/', 'page /b/'], $plan('parents', ['/a/c/', '/b/c/']), 'two parents');
			$this->assertSame(['page /a/', 'section /a/'], $plan('entry', ['/a/'], ['/a/', '/']), 'never the whole site');
		}

		public function testRewarmPathsBelow() {
			$this->load('modify');
			$subject = $this->rewarmSubject([]);
			$entry = ['Title'=>'One', 'ListTitle'=>'One', 'Publish'=>1];
			$below = function($new, $new_paths, $choice = 'parents') use ($subject, $entry) {
				return $subject->RewarmPathsBelow(['choice'=>$choice, 'oldentry'=>$entry, 'newentry'=>$new, 'oldpaths'=>['/a/one/'], 'newpaths'=>$new_paths]);
			};

			$this->assertSame([], $below(['Publish'=>'1'] + $entry, ['/a/one/']), 'a new picture leaves the pages below alone');
			$this->assertSame(['/a/one/'], $below($entry, ['/a/two/'], 'entry'), 'renamed: the old address leads nowhere');
			$this->assertSame(['/a/one/'], $below(['Publish'=>0] + $entry, ['/a/one/'], 'entry'), 'unpublished');
			$this->assertSame(['/a/one/'], $below([], []), 'deleted');
			$this->assertSame(['/a/one/'], $below(['Title'=>'Two'] + $entry, ['/a/one/']), 'its title is in the breadcrumbs below');
			$this->assertSame([], $below(['Title'=>'Two'] + $entry, ['/a/one/'], 'entry'));
		}
	}

?>
