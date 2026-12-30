<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Belt stage two: Cleanse.  Each record is cut down to exactly the
		fields its table stores, so nothing the request carried beyond them
		goes any further.  What Read produced is kept as <type>_original.

		One stage of the belt described in ChangeRecords.php.
	*/

	trait ChangeRecordsCleanse {
		public $entry;
		public $entry_original;
		public $images;
		public $entrypermission;
		public $entrypermission_unset;
		public $entrypermission_unformatted;
		
		public function CleanseRecordFromQueryForAll() {
			$cleanse_results = TRUE;
			
			if(!$this->CleanseRecordFromQuery_Entry()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_EntryTranslation()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Description()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Quote()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_TextBody()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Image()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_ImageTranslation()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Tag()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Link()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Price()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_AcademicReference()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Publication()) {
				$cleanse_results = FALSE;
			}

			if(!$this->CleanseRecordFromQuery_WordPiece()) {
				$cleanse_results = FALSE;
			}

			if(!$this->CleanseRecordFromQuery_WordForm()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_EventDate()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Association()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_AvailabilityDates()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_EntryPermission()) {
				$cleanse_results = FALSE;
			}
			
			if(!$this->CleanseRecordFromQuery_Definition()) {
				$cleanse_results = FALSE;
			}
			
			return $cleanse_results;
		}
		
						// Record Cleansing
						// ---------------------------------------------
		
		public function CleanseRecordFromQuery_Entry() {
			$entry = $this->entry;
			$this->KeepSaveBeltStage(['property'=>'entry_original', 'records'=>$entry]);
			$this->entry = [
				'Title'=>$entry['Title'],
				'Subtitle'=>$entry['Subtitle'],
				'ListTitle'=>$entry['ListTitle'],
				'ListTitleSortKey'=>$entry['ListTitleSortKey'],
				'Code'=>$entry['Code'],
				'ChildAdjective'=>$entry['ChildAdjective'],
				'ChildNoun'=>$entry['ChildNoun'],
				'ChildNounPlural'=>$entry['ChildNounPlural'],
				'GrandChildAdjective'=>$entry['GrandChildAdjective'],
				'GrandChildNoun'=>$entry['GrandChildNoun'],
				'GrandChildNounPlural'=>$entry['GrandChildNounPlural'],
				'Publish'=>$entry['Publish'],
				'OriginalEntryid'=>$entry['OriginalEntryid'],
			];
			
			if($entry['id']) {
				$this->entry['id'] = $entry['id'];
			}
			
			return TRUE;
		}
		
		public function CleanseRecordFromQuery_EntryTranslation() {
			$cleanse_record_from_query_args = [
				'variablename'=>'entrytranslation',
				'datastructure'=>[
					'Title',
					'Subtitle',
					'ListTitle',
					'ListTitleSortKey',
					'Language',
				],
			];
			
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Description() {
			$cleanse_record_from_query_args = [
				'variablename'=>'description',
				'datastructure'=>[
					'Description',
					'Source',
					'Language',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Quote() {
			$cleanse_record_from_query_args = [
				'variablename'=>'quote',
				'datastructure'=>[
					'Quote',
					'Source',
					'Language',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_TextBody() {
			$cleanse_record_from_query_args = [
				'variablename'=>'textbody',
				'datastructure'=>[
					'Text',
					'Source',
					'Language',
				],
			];
			$this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Image() {
			$cleanse_record_from_query_args = [
				'variablename'=>'image',
				'datastructure'=>[
					'Title',
					'FileName',
					'Description',
				],
			];
			return $this->images = $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_ImageTranslation() {
			$cleanse_record_from_query_args = [
				'variablename'=>'imagetranslation',
				'datastructure'=>[
					'Title',
					'FileName',
					'Description',
					'Language',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Tag() {
			$cleanse_record_from_query_args = [
				'variablename'=>'tag',
				'datastructure'=>[
					'Tag',
					'Language',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Link() {
			$cleanse_record_from_query_args = [
				'variablename'=>'link',
				'datastructure'=>[
					'Title',
					'URL',
					'Language',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Price() {
			$cleanse_record_from_query_args = [
				'variablename'=>'price',
				'datastructure'=>[
					'PriceValue',
					'Currency',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_AcademicReference() {
			$cleanse_record_from_query_args = [
				'variablename'=>'academicreference',
				'datastructure'=>[
					'ReferenceEntryid',
					'Headword',
					'VolumeNumber',
					'VolumeTitle',
					'ChapterNumber',
					'ChapterTitle',
					'Page',
					'Verdict',
					'Note',
					'Heading',
					'WriteUp',
					'Quote',
					'Priority',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Publication() {
			$cleanse_record_from_query_args = [
				'variablename'=>'publication',
				'datastructure'=>[
					'Authors',
					'Editors',
					'Translators',
					'Publisher',
					'Edition',
					'Year',
					'ISBN',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_WordPiece() {
			$cleanse_record_from_query_args = [
				'variablename'=>'wordpiece',
				'datastructure'=>[
					'Language',
					'Position',
					'Piece',
					'Role',
					'Answers',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_WordForm() {
			$cleanse_record_from_query_args = [
				'variablename'=>'wordform',
				'datastructure'=>[
					'BuiltFromEntryid',
					'Language',
					'BaseWord',
					'FormText',
					'Features',
					'Source',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_EventDate() {
			$cleanse_record_from_query_args = [
				'variablename'=>'eventdate',
				'datastructure'=>[
					'EventDate',
					'EventTime',
					'Title',
					'Description',
					'Language',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Association() {
			$cleanse_record_from_query_args = [
				'variablename'=>'association',
				'datastructure'=>[
					'ChosenEntryid',
					'Type',
					'SubType',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_AvailabilityDates() {
			$cleanse_record_from_query_args = [
				'variablename'=>'availabilitydaterange',
				'datastructure'=>[
					'AvailabilityStartDate',
					'AvailabilityStartTime',
					'AvailabilityEndDate',
					'AvailabilityEndTime',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_Definition() {
			$cleanse_record_from_query_args = [
				'variablename'=>'definition',
				'datastructure'=>[
					'Term',
					'Definition',
				],
			];
			return $this->CleanseRecordFromQuery($cleanse_record_from_query_args);
		}
		
		public function CleanseRecordFromQuery_EntryPermission() {
			$entry_permission = [
				'Userid'=>$this->authentication_object->user_session['User.id'],
			];
			$entry_permissions = [
				$entry_permission,
			];
			
			$this->KeepSaveBeltStage(['property'=>'entrypermission_unset', 'records'=>$entry_permissions]);
			$this->KeepSaveBeltStage(['property'=>'entrypermission_unformatted', 'records'=>$entry_permissions]);

			return $this->entrypermission = $entry_permissions;
		}
	}

?>
