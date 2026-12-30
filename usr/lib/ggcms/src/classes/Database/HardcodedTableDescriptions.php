<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class HardcodedTableDescriptions {
		public function __construct($args) {
		}
		
		public function HardcodedTable_APIQuota() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Service' => [
					'Type' => 'varchar(64)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 64,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'QuotaDate' => [
					'Type' => 'date',
					'TypeBase' => 'date',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00',
					'Extra' => '',
				],
				
				'RequestCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_AcademicReference() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'ReferenceEntryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Headword' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'VolumeNumber' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'VolumeTitle' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ChapterNumber' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ChapterTitle' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Page' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Verdict' => [
					'Type' => "enum('supports','conflicts','mentions')",
					'TypeBase' => 'enum',
					'TypeAttribute' => "'supports','conflicts','mentions'",
					'Null' => 'NO',
					'Key' => '',
					'Default' => 'supports',
					'Extra' => '',
				],
				
				'Note' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Heading' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'WriteUp' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Quote' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Priority' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Assignment() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Parentid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Childid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_AssociatedRecordStats() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'AssociatedRecordCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'AssociatedWordCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'AssociatedCharacterCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'IgnoreParents' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
			/*
				Association's own columns.  This once held a copy of Assignment's
				(Parentid, Childid), so the read-back after an Update selected
				columns the table does not have, and modify.php died halfway
				through saving any entry that carried associations -- after its
				other records were written, so each retry added another set.
				Found 18 October 2026 by modify_entry.php on yallhearingthis.
			*/

		public function HardcodedTable_Association() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],

				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],

				'ChosenEntryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],

				'Type' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],

				'SubType' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],

				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_AvailabilityDateRange() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'AvailabilityStart' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'AvailabilityEnd' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_ChildRecordStats() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'ChildRecordCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'ChildWordCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'ChildCharacterCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Comment() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Approved' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Rejected' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'IPAddress' => [
					'Type' => 'varchar(39)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 39,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Comment' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Definition() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Term' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'AlternateSpelling' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => '255',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Pronunciation' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'PartOfSpeech' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Etymology' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Definition' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Dictionaryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Description() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Description' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Source' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Entry() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => 0,
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Title' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Publish' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Subtitle' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ListTitle' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'ListTitleSortKey' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Code' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'ChildAdjective' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ChildNoun' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ChildNounPlural' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ChildAction' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'GrandChildAdjective' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'GrandChildNoun' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'GrandChildNounPlural' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'GrandChildAction' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalEntryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_EntryCodeReservation() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Assignmentid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Code' => [
					'Type' => 'varchar(510)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 510,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_EntryPermission() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_EntryTranslation() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Title' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Subtitle' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ListTitle' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ListTitleSortKey' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_EventDate() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment', 
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'EventDateTime' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'Title' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Description' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Approximate' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Image() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Title' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Description' => [
					'Type' => 'varchar(1023)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1023,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'FileName' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'FileDirectory' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'IconFileName' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'StandardFileName' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'PixelWidth' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'PixelHeight' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'IconPixelWidth' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'IconPixelHeight' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'StandardPixelWidth' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'StandardPixelHeight' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_ImageSearch() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Term' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'UNI',
					'Default' => '',
					'Extra' => '',
				],
				
				'ResultCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'LastSearchDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_ImageSearchResult() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'ImageSearchid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'URL' => [
					'Type' => 'varchar(2048)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 2048,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ThumbnailURL' => [
					'Type' => 'varchar(2048)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 2048,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Ordering' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_ImageTranslation() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Title' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Description' => [
					'Type' => 'varchar(1023)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1023,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'FileName' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_InternalServerError() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Signature' => [
					'Type' => 'char(64)',
					'TypeBase' => 'char',
					'TypeAttribute' => 64,
					'Null' => 'NO',
					'Key' => 'UNI',
					'Default' => '',
					'Extra' => '',
				],
				
				'Script' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'IncidentCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 1,
					'Extra' => '',
				],
				
				'Resolved' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'ErrorMessage' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'URL' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ServerVariable' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'PostVariable' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'GetVariable' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'EnvironmentVariables' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_InternalServerErrorInstance() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Errorid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'URL' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'UserReport' => [
					'Type' => 'text',
					'TypeBase' => 'text',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => NULL,
					'Extra' => '',
				],

				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_InternalServerIssue() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Signature' => [
					'Type' => 'char(64)',
					'TypeBase' => 'char',
					'TypeAttribute' => 64,
					'Null' => 'NO',
					'Key' => 'UNI',
					'Default' => '',
					'Extra' => '',
				],
				
				'Script' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'IncidentCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 1,
					'Extra' => '',
				],
				
				'IssueType' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'URL' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Description' => [
					'Type' => 'varchar(2048)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 2048,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Resolved' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'ServerVariable' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'PostVariable' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'GetVariable' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_InternalServerIssueInstance() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Issueid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'URL' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_LikeDislike() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'LikeOrDislike' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Active' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => '',
					'Default' => 1,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Link() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Title' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'URL' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => ''
				],
			];
		}
		
		public function HardcodedTable_Price() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'PriceValue' => [
					'Type' => 'decimal(10,2)',
					'TypeBase' => 'decimal',
					'TypeAttribute' => '10,2',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0.00',
					'Extra' => '',
				],
				
				'Currency' => [
					'Type' => "enum('USD','EUR','GBP','CAD','AUD')",
					'TypeBase' => 'enum',
					'TypeAttribute' => "'USD','EUR','GBP','CAD','AUD'",
					'Null' => 'NO',
					'Key' => '',
					'Default' => 'USD',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Publication() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Authors' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Editors' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Translators' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Publisher' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Edition' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Year' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'ISBN' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Quote() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Quote' => [
					'Type' => 'varchar(2048)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 2048,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Source' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => '512',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_RecordChange() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'RecordField' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Recordid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'RecordType' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OldValue' => [
					'Type' => 'mediumtext',
					'TypeBase' => 'mediumtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Suggestion() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'SuggestionType' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Suggestion' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Explanation' => [
					'Type' => 'varchar(1024)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 1024,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Approved' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Rejected' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'IPAddress' => [
					'Type' => 'varchar(39)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 39,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_Tag() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Tag' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],

			];
		}
		
		public function HardcodedTable_TextBody() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Text' => [
					'Type' => 'longtext',
					'TypeBase' => 'longtext',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Source' => [
					'Type' => 'varchar(512)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 512,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'WordCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'CharacterCount' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],

				'SpellCheckImmune' => [
					'Type' => 'tinyint(1)',
					'TypeBase' => 'tinyint',
					'TypeAttribute' => 1,
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],

				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_User() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Username' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Password' => [
					'Type' => 'binary(32)',
					'TypeBase' => 'binary',
					'TypeAttribute' => '32',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0x30',
					'Extra' => '',
				],
				
				'PasswordHash' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'EmailAddress' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_UserAdmin() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}

		public function HardcodedTable_UserTrustedDevice() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],

				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],

				'UserSessionid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],

				'Selector' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => 'UNI',
					'Default' => '',
					'Extra' => '',
				],

				'ValidatorHash' => [
					'Type' => 'binary(32)',
					'TypeBase' => 'binary',
					'TypeAttribute' => '32',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],

				'PreviousValidatorHash' => [
					'Type' => 'binary(32)',
					'TypeBase' => 'binary',
					'TypeAttribute' => '32',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],

				'PasswordMark' => [
					'Type' => 'binary(32)',
					'TypeBase' => 'binary',
					'TypeAttribute' => '32',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],

				'Label' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],

				'RotationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],

				'LastUsed' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],

				'ExpirationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],

				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],

				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}

		public function HardcodedTable_UserHiddenHouseAd() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],

				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],

				'AdCode' => [
					'Type' => 'varchar(64)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 64,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],

				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],

				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}

		public function HardcodedTable_UserPermission() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Usernameid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'PermissionTypeid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OwnedTable' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'Ownedid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],

			];
		}
		
		public function HardcodedTable_UserPermissionType() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Permission' => [
					'Type' => "enum('View','Edit')",
					'TypeBase' => 'enum',
					'TypeAttribute' => "'View','Edit'",
					'Null' => 'NO',
					'Key' => '',
					'Default' => 'View',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_UserSession() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Userid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'CookieToken' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => '',
					'Extra' => '',
				],
				
				'LastAccess' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_WordForm() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'BuiltFromEntryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'BaseWord' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'FormText' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Features' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Source' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
		
		public function HardcodedTable_WordPiece() {
			return [
				'id' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'PRI',
					'Default' => '',
					'Extra' => 'auto_increment',
				],
				
				'Entryid' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => 'MUL',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Language' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Position' => [
					'Type' => 'int',
					'TypeBase' => 'int',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => 0,
					'Extra' => '',
				],
				
				'Piece' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Role' => [
					'Type' => 'varchar(32)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 32,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'Answers' => [
					'Type' => 'varchar(255)',
					'TypeBase' => 'varchar',
					'TypeAttribute' => 255,
					'Null' => 'NO',
					'Key' => '',
					'Default' => '',
					'Extra' => '',
				],
				
				'OriginalCreationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
				
				'LastModificationDate' => [
					'Type' => 'datetime',
					'TypeBase' => 'datetime',
					'TypeAttribute' => '',
					'Null' => 'NO',
					'Key' => '',
					'Default' => '0000-00-00 00:00:00',
					'Extra' => '',
				],
			];
		}
	}

?>