<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'classes/Database/AssociationTypes.php');

	class ORM {
		public $handler;
		
		
			// Construction
			// -------------------------------------------------
		
		public function __construct($args) {
			$this->handler = $args['handler'];
		}
		
		public function GetAllEntryRecordTypes() {
			$entry_record_types = [
				'Entry'=>'entry',
				'EntryTranslation'=>'entrytranslation',
				'Description'=>'description',
				'Quote'=>'quote',
				'TextBody'=>'textbody',
				'Image'=>'image',
				'ImageTranslation'=>'imagetranslation',
				'Tag'=>'tag',
				'Link'=>'link',
				'Price'=>'price',
				'AcademicReference'=>'academicreference',
				'Publication'=>'publication',
				'WordPiece'=>'wordpiece',
				'WordForm'=>'wordform',
				'EventDate'=>'eventdate',
				'AvailabilityDateRange'=>'availabilitydaterange',
				'Assignment'=>'assignment',
				'Association'=>'association',
				'EntryPermission'=>'entrypermission',
				'Definition'=>'definition',
			];
			
			return $entry_record_types;
		}
		
		public function GetStandardEntryRecordTypes() {
			$entry_record_types = [
				'EntryTranslation'=>'entrytranslation',
				'Description'=>'description',
				'Quote'=>'quote',
				'TextBody'=>'textbody',
				'Image'=>'image',
				'ImageTranslation'=>'imagetranslation',
				'Tag'=>'tag',
				'Link'=>'link',
				'Price'=>'price',
				'AcademicReference'=>'academicreference',
				'Publication'=>'publication',
				'WordPiece'=>'wordpiece',
				'WordForm'=>'wordform',
				'EventDate'=>'eventdate',
				'Association'=>'association',
				'AvailabilityDateRange'=>'availabilitydaterange',
				'Definition'=>'definition',
			];
			
			return $entry_record_types;
		}
		
		public function GetChildRecordTypes() {
			return [
				'EntryTranslation',
				'Description',
				'Quote',
				'TextBody',
				'Image',
				'ImageTranslation',
				'Tag',
				'Link',
				'Price',
				'AcademicReference',
				'Publication',
				'WordPiece',
				'WordForm',
				'EventDate',
				'AvailabilityDateRange',
				'Association',
				'Definition',
				'EntryPermission',
			];
		}
		
		public function GetRecordTypeByField($args) {
			$field = $args['field'];
			
			switch($field) {
				case 'EntryTranslation':
				case 'Description':
				case 'Quote':
				case 'Image':
				case 'ImageTranslation':
				case 'Link':
				case 'TextBody':
				case 'Tag':
				case 'EventDate':
				case 'Association':
				case 'Definition':
					$recordtype = $field;
					break;
				case 'PriceValue':
				case 'Currency':
					$recordtype = 'Price';
					break;
				case 'ReferenceEntryid':
				case 'Headword':
				case 'Verdict':
					$recordtype = 'AcademicReference';
					break;
				case 'Publisher':
				case 'ISBN':
					$recordtype = 'Publication';
					break;
				case 'Piece':
					$recordtype = 'WordPiece';
					break;
				case 'BaseWord':
				case 'FormText':
				case 'BuiltFromEntryid':
					$recordtype = 'WordForm';
					break;
				case 'AvailabilityStart':
				case 'AvailabilityEnd':
					$recordtype = 'AvailabilityDateRange';
					break;
			}
			
			return $recordtype ?? NULL;
		}
		
			/*
				The column a searched field is kept in, where it is not the field's
				own name.  Asking Link for a column called Link was a 500.
			*/
		
		public function GetRecordColumnByField($args) {
			$columns = [
				'Link'=>'URL',
				'TextBody'=>'Text',
			];
			
			return $columns[$args['field']] ?? $args['field'];
		}
		
		public function SearchForEntries($args) {
			$fieldname = $args['fieldname'];
			
			if(
				($fieldname == 'id') ||
				($fieldname == 'Title') ||
				($fieldname == 'Subtitle') ||
				($fieldname == 'Code')
			) {
				return $this->SearchForEntries_ByRecordField($args);
			} else if($fieldname == 'Level') {
				return $this->SearchForEntries_ByRecordLevel($args);
			}
			
			return $this->SearchForEntries_ByChildField($args);
		}
		
		public function SearchForEntries_ByRecordLevel($args) {
			$fieldname = $args['fieldname'];
			$fieldvalue = $args['fieldvalue'];
			
			$level = max(1, min((int)$fieldvalue, 10));
			
			$limit = $level;
			
			$selects = [
				'Entry' . $limit . '.id AS Entry' . $limit . '_id, ' .
				'Entry' . $limit . '.Title AS Entry' . $limit . '_Title, ' .
				'Entry' . $limit . '.Subtitle AS Entry' . $limit . '_Subtitle, ' .
				'Entry' . $limit . '.Code AS Entry' . $limit . '_Code '
			];
			
			$joins = [];
			
			$limit--;
			
			while($limit >= 1) {
				$previous_limit = $limit + 1;
				$join = 
					'JOIN Assignment AS Assignment' . $limit . ' ' .
					'ON Assignment' . $limit . '.Parentid = Entry' . $previous_limit . '.id ' .
					'JOIN Entry AS Entry' . $limit . ' ON Entry' . $limit . '.id = Assignment' . $limit . '.Childid ';
					
					if(!$args['includeunpublished']) {
						$join .= 'AND Entry' . $limit . '.Publish = 1 ';
					}
				$joins[] = $join;
				
				$selects[] =
					'Entry' . $limit . '.id AS Entry' . $limit . '_id, ' .
					'Entry' . $limit . '.Title AS Entry' . $limit . '_Title, ' .
					'Entry' . $limit . '.Subtitle AS Entry' . $limit . '_Subtitle, ' .
					'Entry' . $limit . '.Code AS Entry' . $limit . '_Code '
				;
				
				$limit--;
			}
			
			$sql = 'SELECT ' . implode(',', $selects) . ' ';
			
			$sql .= 'FROM Assignment AS Assignment' . $level . ' ';
			$sql .= 'JOIN Entry AS Entry' . $level . ' ON Entry' . $level . '.id = Assignment' . $level . '.Parentid and Assignment' . $level . '.Childid = 0 ';
			
			if(!$args['includeunpublished']) {
				$sql .= 'AND Entry' . $level . '.Publish = 1 ';
			}
			
			$sql .= implode('', $joins);
		
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>'',
				'recordvalues'=>[],
			];
			
			$results = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			$entries = [];
			
			foreach($results as $result) {
				$entry = [
					'id'=>$result['Entry1_id'],
					'Title'=>$result['Entry1_Title'],
					'Code'=>$result['Entry1_Code'],
				];
				
				$entry['parents'] = [];
				
				$limit = $level;
				
				while($limit >= 1) {
					$entry['parents'][] = [
						'id'=>$result['Entry' . $limit . '_id'],
						'Title'=>$result['Entry' . $limit . '_Title'],
						'Code'=>$result['Entry' . $limit . '_Code'],
					];
					$limit--;
				}
				
				$entries[] = $entry;
			}
			
			return $entries;
		}
		
		public function SearchForEntries_ByChildField($args) {
			$child_records = $this->SearchForEntries_ByChildField_ChildRecords($args);
			
			if(!count($child_records)) {
				return [];
			}
			
			$args['childrecords'] = $child_records;
			
			$entry_records = $this->SearchForEntries_ByChildField_EntryRecords($args);
			
			$args['entryrecords'] = $entry_records;
			
			$entry_records = $this->SearchForEntries_ByChildField_SortRecords($args);
			
			$args['entryrecords'] = $entry_records;
			
			$entry_records = $this->SearchForEntries_ByChildField_ParentRecords($args);
			
			return $entry_records;
		}
		
		public function SearchForEntries_ByChildField_ParentRecords($args) {
			$entry_records = $args['entryrecords'];
			
			$entry_records_with_parents = [];
			
			foreach($entry_records as $entry_record) {
				$get_entry_parents_args = [
					'entry'=>$entry_record,
				];
				$parents_results = $this->GetEntryParents($get_entry_parents_args);
				$entry_record['parents'] = $parents_results['parents'];
				$entry_record['assignment'] = $parents_results['assignment'];
				
				$entry_records_with_parents[] = $entry_record;
			}
			
			return $entry_records_with_parents;
		}
		
		public function SearchForEntries_ByChildField_SortRecords($args) {
			$child_records = $args['childrecords'];
			$entry_records = $args['entryrecords'];
			$field_name = $args['fieldname'];
			
			$record_type_args = [
				'field'=>$field_name,
			];
			
			$record_type = $this->GetRecordTypeByField($record_type_args);
			$record_type_key = strtolower($record_type);
			
			$new_entries = [];
			
			foreach ($entry_records as $entry) {
				$entry[$record_type_key] = [];
				
				foreach ($child_records as $child_record) {
					if($child_record['Entryid'] == $entry['id']) {
						$entry[$record_type_key][] = $child_record;
					}
				}
				
				$new_entries[] = $entry;
			}
			
			return $new_entries;
		}
		
		public function SearchForEntries_ByChildField_EntryRecords($args) {
			$child_records = $args['childrecords'];
			
			$entry_ids = [];
			
			foreach ($child_records as $child_record) {
				$entry_ids[] = $child_record['Entryid'];
			}
			
			$entry_ids = array_unique($entry_ids);
			
			$question_marks = array_fill(0, count($entry_ids), '?');
			$question_marks_imploded = implode(', ', $question_marks);
			$sql = 'SELECT * FROM Entry WHERE id IN(' . $question_marks_imploded . ')';
			
			$sql_bind_string = str_repeat('i', count($entry_ids));
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$entry_ids,
			];
			
			$record_results = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $record_results;
		}
		
			// SearchForEntries_ByChildField_ChildRecords()
			// Tests: ORMTest::testSearchForEntries_ByChildFieldAsksForColumnsThatExist()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function SearchForEntries_ByChildField_ChildRecords($args) {
			$fieldname = $args['fieldname'];
			$fieldvalue = $args['fieldvalue'];
			$matchlike = $args['matchlike'];
			
			$record_type_args = [
				'field'=>$fieldname,
			];
			
			$recordtype = $this->GetRecordTypeByField($record_type_args);
			
			if(!$recordtype) {
				return [];
			}
			
			$sql = 'SELECT * FROM ' . $recordtype . ' WHERE ' . $this->GetRecordColumnByField($record_type_args) . ' ';
			
			if($matchlike) {
				$sql .= 'RLIKE';
			} else {
				$sql .= '=';
			}
			
			$sql .= ' ?';
			
			$bind_string = 's';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$bind_string,
				'recordvalues'=>[$fieldvalue],
			];
			
			$record_results = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $record_results;
		}
		
		public function SearchForEntries_ByRecordField($args) {
			$fieldname = $args['fieldname'];
			$fieldvalue = $args['fieldvalue'];
			$matchlike = $args['matchlike'];
			
			$sql = 'SELECT * FROM Entry WHERE ' . $fieldname . ' ';
			
			if($matchlike) {
				$sql .= 'RLIKE ';
			} else {
				$sql .= '= ';
			}
			
			$sql .= '? ';
			
			if(!$args['includeunpublished']) {
				$sql .= ' AND Entry.Publish = 1 ';
			}
			
			$get_description_args = [
				'type'=>'Entry',
			];
			$record_description = $this->handler->db_access->GetRecordDescription($get_description_args);
			
			$record_results = [];
			
			if($record_description && $record_description[$fieldname]) {
				if($record_description[$fieldname]['TypeBase'] === 'int') {
					$bind_string = 'i';
				} else {
					$bind_string = 's';
				}
				
				$record_values = [$fieldvalue];
				
				$fill_arrays_from_db_args = [
					'query'=>$sql,
					'sqlbindstring'=>$bind_string,
					'recordvalues'=>$record_values,
				];
				
				$record_results = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			}
			
			if($record_results && count($record_results)) {
				$new_record_results = [];
				
				foreach ($record_results as $record_result) {
					$get_parents_args = [
						'entry'=>$record_result,
						'assignmentid'=>$args['assignmentid'],
					];
					$parents_results = $this->GetEntryParents($get_parents_args);
					$record_result['assignment'] = $parents_results['assignment'];
					$record_result['parents'] = $parents_results['parents'];
					
					$new_record_results[] = $record_result;
				}
				
				$record_results = $new_record_results;
			}
			
			return $record_results;
		}
		
		public function GetEntryParents($args) {
			$parents = $this->GetEntryParents_GetRecords($args);
			$args['parents'] = $parents;
			
			$child_assignment = [
				'id'=>$parents['Assignment_1_id'],
				'Parentid'=>$parents['Assignment_1_Parentid'],
				'Childid'=>$parents['Assignment_1_Childid'],
			];
			
			$args['entry']['assignment'] = $child_assignment;
			
			$parents = $this->GetEntryParents_SortRecords($args);
			
			return [
				'parents'=>$parents,
				'assignment'=>$child_assignment,
			];
		}
		
		public function GetEntriesParents($args) {
			$entries = $args['entries'];
			$entries_count = count($entries);
			$entry_ids = [];
			for($i = 0; $i < $entries_count; $i++) {
				$entry = $entries[$i];
				$entry_ids[] = $entry['id'];
			}
			
			$parents = $this->GetEntriesParents_GetRecords(['entryids'=>$entry_ids]);
			$entries_with_parents = $this->GetEntriesParents_SortRecords(['entries'=>$entries, 'parents'=>$parents]);
		//	print_r($entries_with_parents);
			return $entries_with_parents;
		}
		
		public function GetEntriesParents_SortRecords($args) {
			$entries = $args['entries'];
			$entries_count = count($entries);
			
			$entries_hash = [];
			
			for($i = 0; $i < $entries_count; $i++) {
				$entry = $entries[$i];
				$entries_hash[$entry['id']] = $entry;
			//	print_r($entry);
			//	print("<BR><BR>");
			}
			
			$parents = $args['parents'];
			$parents_count = count($parents);
			
			$parents_hash = [];
			for($i = 0; $i < $parents_count; $i++) {
				$parent = $parents[$i];
				$entry_id = $parent['Assignment_1_Childid'];
				
				if(!$entry_id) {
					$entry_id = $parent['Assignment_1_Parentid'];
				}
				
				$entry = $entries_hash[$entry_id];
				$entries_hash[$entry_id]['parents'] = $this->GetEntryParents_SortRecords(['parents'=>$parent, 'entry'=>$entry]);
			}
			
			return array_values($entries_hash);
			
	//		print_r($parents_hash);
			/*
			for($i = 0; $i < $entries_count; $i++) {
				$entry = $entries[$i];
				
				$parents = [];
				
				$current_entry = $entry;
				
				while($parents_hash[$current_entry['id']]) {
					$new_parent = $parents_hash[$current_entry['id']];
					$parents[] = $new_parent;
					$current_entry = $new_parent;
				}
				
				$entry['parents'] = $parents;
				
				$entries[$i] = $entry;
			}*/
			
			return $entries;
		}
		
		public function EntrySelects() {
			$selects = [
				'Entry1.id as Entry_1_id',
				'Entry1.Title as Entry_1_Title',
				'Entry1.Subtitle as Entry_1_Subtitle',
				'Entry1.ListTitle as Entry_1_ListTitle',
				'Entry1.ListTitleSortKey as Entry_1_ListTitleSortKey',
				'Entry1.Code as Entry_1_Code',
				'Entry1.ChildAdjective as Entry_1_ChildAdjective',
				'Entry1.ChildNoun as Entry_1_ChildNoun',
				'Entry1.ChildNounPlural as Entry_1_ChildNounPlural',
				'Entry1.ChildAction as Entry_1_ChildAction',
				'Entry1.GrandChildAdjective as Entry_1_GrandChildAdjective',
				'Entry1.GrandChildNoun as Entry_1_GrandChildNoun',
				'Entry1.GrandChildNounPlural as Entry_1_GrandChildNounPlural',
				'Entry1.GrandChildAction as Entry_1_GrandChildAction',
				'Entry1.Publish as Entry_1_Publish',
				'Entry1.OriginalCreationDate as Entry_1_OriginalCreationDate',
				'Entry1.LastModificationDate as Entry_1_LastModificationDate',
			];
			
			return $selects;
		}
		
		public function GetEntriesParents_GetRecords($args) {
			$entry_ids = $args['entryids'];
			
			if(!$entry_ids || count($entry_ids) === 0) {
				return [];
			}
			
			$sql = 'SELECT ';
			
			$sql .= 'Assignment1.id as Assignment_1_id, Assignment1.Parentid as Assignment_1_Parentid, Assignment1.Childid as Assignment_1_Childid ';
			
			$joins = [];
			$selects = $this->EntrySelects();
			
			$max_depth = 10;
			
			for($i = 2; $i <= $max_depth; $i++) {
				$previous_index = $i - 1;
				
				$selects[] = 'Assignment' . $i . '.id as Assignment_' . $i . '_id';
				$selects[] = 'Assignment' . $i . '.Parentid as Assignment_' . $i . '_Parentid';
				$selects[] = 'Assignment' . $i . '.Childid as Assignment_' . $i . '_Childid';
				
				$selects[] = 'Entry' . $i . '.id as Entry_' . $i . '_id';
				$selects[] = 'Entry' . $i . '.Title as Entry_' . $i . '_Title';
				$selects[] = 'Entry' . $i . '.Subtitle as Entry_' . $i . '_Subtitle';
				$selects[] = 'Entry' . $i . '.ListTitle as Entry_' . $i . '_ListTitle';
				$selects[] = 'Entry' . $i . '.ListTitleSortKey as Entry_' . $i . '_ListTitleSortKey';
				$selects[] = 'Entry' . $i . '.Code as Entry_' . $i . '_Code';
				$selects[] = 'Entry' . $i . '.ChildAdjective as Entry_' . $i . '_ChildAdjective';
				$selects[] = 'Entry' . $i . '.ChildNoun as Entry_' . $i . '_ChildNoun';
				$selects[] = 'Entry' . $i . '.ChildNounPlural as Entry_' . $i . '_ChildNounPlural';
				$selects[] = 'Entry' . $i . '.ChildAction as Entry_' . $i . '_ChildAction';
				$selects[] = 'Entry' . $i . '.GrandChildAdjective as Entry_' . $i . '_GrandChildAdjective';
				$selects[] = 'Entry' . $i . '.GrandChildNoun as Entry_' . $i . '_GrandChildNoun';
				$selects[] = 'Entry' . $i . '.GrandChildNounPlural as Entry_' . $i . '_GrandChildNounPlural';
				$selects[] = 'Entry' . $i . '.GrandChildAction as Entry_' . $i . '_GrandChildAction';
				$selects[] = 'Entry' . $i . '.Publish as Entry_' . $i . '_Publish';
				$selects[] = 'Entry' . $i . '.OriginalCreationDate as Entry_' . $i . '_OriginalCreationDate';
				$selects[] = 'Entry' . $i . '.LastModificationDate as Entry_' . $i . '_LastModificationDate';
				
				$joins[] = 'LEFT JOIN Assignment AS Assignment' . $i . ' ON Assignment' . $i . '.Childid = Entry' . $previous_index . '.id';
				$joins[] = 'LEFT JOIN Entry AS Entry' . $i . ' ON Assignment' . $i . '.Parentid = Entry' . $i . '.id';
			}
			
			if(count($selects)) {
				$sql .= ', ' . implode(', ', $selects) . ' ';
			}
			$sql .= 'FROM Assignment Assignment1 ';
			$sql .= 'LEFT JOIN Entry AS Entry1 ON Entry1.id = Assignment1.Parentid ';
			
			$sql .= implode(' ', $joins);
			$question_marks = implode(', ', array_fill(0, count($entry_ids), '?'));
			$sql .= ' WHERE (Assignment1.Childid IN (' . $question_marks . ')';
			$sql .= ' OR (Assignment1.Parentid IN (' . $question_marks . ') AND Assignment1.Childid = 0))';
			
			$record_values = array_merge($entry_ids, $entry_ids);
			$bind_string = str_repeat('i', count($record_values));
			
			if($args['assignmentid']) {
				$sql .= ' AND Assignment1.id = ?';
				$bind_string .= 'i';
				$record_values[] = $args['assignmentid'];
			}
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$bind_string,
				'recordvalues'=>$record_values,
			];
			
			$parents = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $parents;
		}
		
		public function GetEntryParents_GetRecords($args) {
			$entry = $args['entry'];
			
			$ids = [
				$entry['id'],
				$entry['id'],
			];
			
			$sql = 'SELECT ';
			
			$sql .= 'Assignment1.id as Assignment_1_id, Assignment1.Parentid as Assignment_1_Parentid, Assignment1.Childid as Assignment_1_Childid ';
			
			$joins = [];
			$selects = [
				'Entry1.id as Entry_1_id',
				'Entry1.Title as Entry_1_Title',
				'Entry1.Subtitle as Entry_1_Subtitle',
				'Entry1.ListTitle as Entry_1_ListTitle',
				'Entry1.ListTitleSortKey as Entry_1_ListTitleSortKey',
				'Entry1.Code as Entry_1_Code',
				'Entry1.ChildAdjective as Entry_1_ChildAdjective',
				'Entry1.ChildNoun as Entry_1_ChildNoun',
				'Entry1.ChildNounPlural as Entry_1_ChildNounPlural',
				'Entry1.ChildAction as Entry_1_ChildAction',
				'Entry1.GrandChildAdjective as Entry_1_GrandChildAdjective',
				'Entry1.GrandChildNoun as Entry_1_GrandChildNoun',
				'Entry1.GrandChildNounPlural as Entry_1_GrandChildNounPlural',
				'Entry1.GrandChildAction as Entry_1_GrandChildAction',
				'Entry1.Publish as Entry_1_Publish',
				'Entry1.OriginalCreationDate as Entry_1_OriginalCreationDate',
				'Entry1.LastModificationDate as Entry_1_LastModificationDate',
			];
			
			$max_depth = 10;
			
			for($i = 2; $i <= $max_depth; $i++) {
				$previous_index = $i - 1;
				
				$selects[] = 'Assignment' . $i . '.id as Assignment_' . $i . '_id';
				$selects[] = 'Assignment' . $i . '.Parentid as Assignment_' . $i . '_Parentid';
				$selects[] = 'Assignment' . $i . '.Childid as Assignment_' . $i . '_Childid';
				
				$selects[] = 'Entry' . $i . '.id as Entry_' . $i . '_id';
				$selects[] = 'Entry' . $i . '.Title as Entry_' . $i . '_Title';
				$selects[] = 'Entry' . $i . '.Subtitle as Entry_' . $i . '_Subtitle';
				$selects[] = 'Entry' . $i . '.ListTitle as Entry_' . $i . '_ListTitle';
				$selects[] = 'Entry' . $i . '.ListTitleSortKey as Entry_' . $i . '_ListTitleSortKey';
				$selects[] = 'Entry' . $i . '.Code as Entry_' . $i . '_Code';
				$selects[] = 'Entry' . $i . '.ChildAdjective as Entry_' . $i . '_ChildAdjective';
				$selects[] = 'Entry' . $i . '.ChildNoun as Entry_' . $i . '_ChildNoun';
				$selects[] = 'Entry' . $i . '.ChildNounPlural as Entry_' . $i . '_ChildNounPlural';
				$selects[] = 'Entry' . $i . '.ChildAction as Entry_' . $i . '_ChildAction';
				$selects[] = 'Entry' . $i . '.GrandChildAdjective as Entry_' . $i . '_GrandChildAdjective';
				$selects[] = 'Entry' . $i . '.GrandChildNoun as Entry_' . $i . '_GrandChildNoun';
				$selects[] = 'Entry' . $i . '.GrandChildNounPlural as Entry_' . $i . '_GrandChildNounPlural';
				$selects[] = 'Entry' . $i . '.GrandChildAction as Entry_' . $i . '_GrandChildAction';
				$selects[] = 'Entry' . $i . '.Publish as Entry_' . $i . '_Publish';
				$selects[] = 'Entry' . $i . '.OriginalCreationDate as Entry_' . $i . '_OriginalCreationDate';
				$selects[] = 'Entry' . $i . '.LastModificationDate as Entry_' . $i . '_LastModificationDate';
				
				$joins[] = 'LEFT JOIN Assignment AS Assignment' . $i . ' ON Assignment' . $i . '.Childid = Entry' . $previous_index . '.id';
				$joins[] = 'LEFT JOIN Entry AS Entry' . $i . ' ON Assignment' . $i . '.Parentid = Entry' . $i . '.id';
			}
			
			if(count($selects)) {
				$sql .= ', ' . implode(', ', $selects) . ' ';
			}
			$sql .= 'FROM Assignment Assignment1 ';
			$sql .= 'LEFT JOIN Entry AS Entry1 ON Entry1.id = Assignment1.Parentid ';
			
			$sql .= implode(' ', $joins);
			$sql .= ' WHERE (Assignment1.Childid = ? OR (Assignment1.Parentid = ? AND Assignment1.Childid = 0))';
			
			$bind_string = 'ii';
			
			if($args['assignmentid']) {
				$sql .= ' AND Assignment1.id = ?';
				$bind_string .= 'i';
				$ids[] = $args['assignmentid'];
			}
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$bind_string,
				'recordvalues'=>$ids,
			];
			
			$parents = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $parents[0];
		}
		
		public function GetEntryParents_SortRecords($args) {
			$entry = $args['entry'];
			$parents = $args['parents'];

				/*
					No row at all means the entry has no Assignment -- deleted, or
					never placed.  An association left pointing at a deleted entry
					lands here, and count(null) is a fatal in PHP 8, so one stale
					row took down every page that loaded it.
				*/

			if(!is_array($parents)) {
				return [$entry];
			}

			$parents_count = count($parents);
			
			$parent_objects = [];
			
			for($i = 1; $i <= $parents_count; $i++) {
				$next_increment = $i + 1;
				$assignment_id = $parents['Assignment_' . $next_increment . '_id'];
				
				if($assignment_id) {
					$assignment_parentid = $parents['Assignment_' . $next_increment . '_Parentid'];
					$assignment_childid = $parents['Assignment_' . $next_increment . '_Childid'];
					
					$entry_id = $parents['Entry_' . $i . '_id'];
					$entry_title = $parents['Entry_' . $i . '_Title'];
					$entry_subtitle = $parents['Entry_' . $i . '_Subtitle'];
					$entry_listtitle = $parents['Entry_' . $i . '_ListTitle'];
					$entry_listtitlesortkey = $parents['Entry_' . $i . '_ListTitleSortKey'];
					$entry_code = $parents['Entry_' . $i . '_Code'];
					$entry_childadjective = $parents['Entry_' . $i . '_ChildAdjective'];
					$entry_childnoun = $parents['Entry_' . $i . '_ChildNoun'];
					$entry_childnounplural = $parents['Entry_' . $i . '_ChildNounPlural'];
					$entry_childaction = $parents['Entry_' . $i . '_ChildAction'];
					$entry_grandchildadjective = $parents['Entry_' . $i . '_GrandChildAdjective'];
					$entry_grandchildnoun = $parents['Entry_' . $i . '_GrandChildNoun'];
					$entry_grandchildnounplural = $parents['Entry_' . $i . '_GrandChildNounPlural'];
					$entry_grandchildaction = $parents['Entry_' . $i . '_GrandChildAction'];
					$entry_publish = $parents['Entry_' . $i . '_Publish'];
					$entry_originalcreationdate = $parents['Entry_' . $i . '_OriginalCreationDate'];
					$entry_latsmodificationdate = $parents['Entry_' . $i . '_LastModificationDate'];
					
					$parent = [
						'id'=>$entry_id,
						'Title'=>$entry_title,
						'Subtitle'=>$entry_subtitle,
						'ListTitle'=>$entry_listtitle,
						'ListTitleSortKey'=>$entry_listtitlesortkey,
						'Code'=>$entry_code,
						'ChildAdjective'=>$entry_childadjective,
						'ChildNoun'=>$entry_childnoun,
						'ChildNounPlural'=>$entry_childnounplural,
						'ChildAction'=>$entry_childaction,
						'GrandChildAdjective'=>$entry_grandchildadjective,
						'GrandChildNoun'=>$entry_grandchildnoun,
						'GrandChildNounPlural'=>$entry_grandchildnounplural,
						'GrandChildAction'=>$entry_grandchildaction,
						'Publish'=>$entry_publish,
						'OriginalCreationDate'=>$entry_originalcreationdate,
						'LastModificationDate'=>$entry_latsmodificationdate,
						'assignment'=>[
							'id'=>$assignment_id,
							'Parentid'=>$assignment_parentid,
							'Childid'=>$assignment_childid,
						],
					];
					
					$parent_objects[] = $parent;
				} else {
					$i = $parents_count + 1;
				}
			}
			
			$parent_objects = array_reverse($parent_objects);
			
			$parent_objects[] = $entry;
			
			return $parent_objects;
		}
		
		public function GetMasterRecord() {
			if($this->handler->db_access->db_file_cache) {
				$db_file_cache_results = $this->handler->db_access->db_file_cache->ReadCache([
					'type'=>'ggcms_MasterRecord',
					'arguments'=>['1',],
				]);
			} else {
				$db_file_cache_results = FALSE;
			}
			
			if(is_array($db_file_cache_results)) {
				$master_records = $db_file_cache_results;
			} else {
				$sql = 'SELECT ';
				
				$sql .= 
					'Entry.id as Entry_id, ' .
					'Entry.Title as Entry_Title, ' .
					'Entry.Subtitle as Entry_Subtitle, ' .
					'Entry.ListTitle as Entry_ListTitle, ' .
					'Entry.ListTitleSortKey as Entry_ListTitleSortKey, ' .
					'Entry.Code as Entry_Code, ' .
					'Entry.ChildAdjective as Entry_ChildAdjective, ' .
					'Entry.ChildNoun as Entry_ChildNoun, ' .
					'Entry.ChildNounPlural as Entry_ChildNounPlural, ' .
					'Entry.ChildAction as Entry_ChildAction, ' .
					'Entry.GrandChildAdjective as Entry_GrandChildAdjective, ' .
					'Entry.GrandChildNoun as Entry_GrandChildNoun, ' .
					'Entry.GrandChildNounPlural as Entry_GrandChildNounPlural, ' .
					'Entry.GrandChildAction as Entry_GrandChildAction, ' .
					'Entry.Publish as Entry_Publish, ' .
					'Entry.OriginalCreationDate as Entry_OriginalCreationDate, ' .
					'Entry.LastModificationDate as Entry_LastModificationDate, ' .
					'Assignment.id as Assignment_id, ' .
					'Assignment.Parentid as Assignment_Parentid, ' .
					'Assignment.Childid as Assignment_Childid ' ;
				
				$sql .= 'FROM Entry JOIN Assignment ON Assignment.Parentid = Entry.id AND Assignment.Childid = 0;';
				
				$bind_string = '';
				
				$fill_arrays_from_db_args = [
					'query'=>$sql,
					'sqlbindstring'=>$bind_string,
					'recordvalues'=>[],
				];
				
				$master_records = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
				
					/*
						No field, deliberately.

						There is one master record per domain and it is asked
						for as argument '1' -- a name, not an id.  Naming
						Entry_id here made WriteCache bucket the rows by the
						master entry's own id and then write only the bucket
						called '1', so the file appeared only on a site whose
						master entry happened to BE id 1.  wordweight's is, and
						it cached; revoltlib's is 3, and it had never written
						the file once, re-running this query on every render
						since the cache was introduced.

						Without a field the rows carry no 'id' of their own --
						the columns are aliased Entry_id, Entry_Title and so on
						-- so they fall through to the argument name and land in
						one blob under '1', which is what ReadCache asks for.
					*/

				if($this->handler->db_access->db_file_cache) {
					$this->handler->db_access->db_file_cache->WriteCache([
						'type'=>'ggcms_MasterRecord',
						'arguments'=>['1',],
						'data'=>$master_records,
					]);
				}
			}
			
			$new_master_records = [];
			
			foreach($master_records as $master_record) {
				$new_master_record = [
					'id'=>$master_record['Entry_id'],
					'Title'=>$master_record['Entry_Title'],
					'Subtitle'=>$master_record['Entry_Subtitle'],
					'ListTitle'=>$master_record['Entry_ListTitle'],
					'ListTitleSortKey'=>$master_record['Entry_ListTitleSortKey'],
					'Code'=>$master_record['Entry_Code'],
					'ChildAdjective'=>$master_record['Entry_ChildAdjective'],
					'ChildNoun'=>$master_record['Entry_ChildNoun'],
					'ChildNounPlural'=>$master_record['Entry_ChildNounPlural'],
					'ChildAction'=>$master_record['Entry_ChildAction'],
					'GrandChildAdjective'=>$master_record['Entry_GrandChildAdjective'],
					'GrandChildNoun'=>$master_record['Entry_GrandChildNoun'],
					'GrandChildNounPlural'=>$master_record['Entry_GrandChildNounPlural'],
					'GrandChildAction'=>$master_record['Entry_GrandChildAction'],
					'Publish'=>$master_record['Entry_Publish'],
					'OriginalCreationDate'=>$master_record['Entry_OriginalCreationDate'],
					'LastModificationDate'=>$master_record['Entry_LastModificationDate'],
					'assignment'=>[
						'id'=>$master_record['Assignment_id'],
						'Parentid'=>$master_record['Assignment_Parentid'],
						'Childid'=>$master_record['Assignment_Childid'],
					],
				];
				
				$new_master_records[] = $new_master_record;
			}

				/*
					Once, with every record, rather than once per record.

					GetRecordTree_GetEntryChildRecords batches by design -- it builds
					WHERE Entryid IN(?, ?, ?, ...) from the list it is given -- but it
					was called inside the loop with a list of one, so every IN held a
					single id and the batching did nothing.

					Measured on the revoltlib front page: 68 entries times eight child
					types was 544 queries where 8 will do, and each one costs about
					2.3 ms of waiting on the managed database.

					It walks the list it is handed and attaches each table's records by
					entry id, returning them in the order given, so a whole list comes
					back exactly as a list of one did.
				*/

			if(count($new_master_records)) {
				$new_master_records = $this->GetRecordTree_GetEntryChildRecords([
					'entrieslist'=>$new_master_records,
				]);
			}

			return $new_master_records;
		}
		
			// CodeCanExist()
			// Tests: ORMTest::testCodeCanExist()
			// Test file: tests/src/classes/Database/ORMTest.php
			/*
				Whether an entry could have this code at all.  The path's codes
				come straight from the URL, and Entry.Code is utf8mb3: given
				bytes that are not UTF-8, or an emoji, MySQL throws rather than
				answer, and every such link was a 500 where it should be a 404.
				A code the column cannot hold names nothing, so there is no
				need to ask.  After a move to utf8mb4, only the first test
				stays true.
			*/
		
		public function CodeCanExist($args) {
			$code = $args['code'];
			
			if(!is_string($code)) {
				return TRUE;
			}
			
			if(!mb_check_encoding($code, 'UTF-8')) {
				return FALSE;
			}
			
			return !preg_match('/[\x{10000}-\x{10FFFF}]/u', $code);
		}
		
		public function GetRecordTree($args) {
			if(count($args['codelist']) === 0) {
				return [];
			}
			
			foreach($args['codelist'] as $code) {
				if(!$this->CodeCanExist(['code'=>$code])) {
					return [];		# names no entry, and MySQL would throw at being asked
				}
			}
			
			$entries_list = $this->GetRecordTree_GetEntries($args);
			
			$entries_list_args = $args;
			$entries_list_args['entrieslist'] = $entries_list;
			$entries_list = $this->GetRecordTree_StructureRecords($entries_list_args);
			
			$entries_list_args['entrieslist'] = $entries_list;
			
			$entries_list = $this->GetRecordTree_GetEntryChildRecords($entries_list_args);
			
			return $entries_list;
		}
		
		public function GetRecordTree_GetEntries($args) {
			$code_list = $args['codelist'];
			
			$code_list_cache_code = implode('%2F', $code_list);

			if($this->handler->db_access->db_file_cache) {			
				$db_file_cache_results = $this->handler->db_access->db_file_cache->ReadCache([
					'type'=>'ggcms_RecordTree',
					'arguments'=>[$code_list_cache_code,],
				]);
			} else {
				$db_file_cache_results = FALSE;
			}
			
			if(is_array($db_file_cache_results)) {
				$record_tree = $db_file_cache_results;
			} else {
				$code_list_count = count($code_list);
				
				$code_index = 1;
				$joins = [];
				$wheres = [];
				
				$get_base_select_args = [
					'index'=>$code_index,
				];
				
				$selects = $this->GetRecordTree_GetEntries_GetBaseSelect($get_base_select_args);
				
				if($code_list_count) {
					$joins[] = 'JOIN Assignment AS Assignment' . $code_index . ' ON Assignment1.Childid = Entry' . $code_index . '.id';
				} else {
					$joins[] = 'JOIN Assignment AS Assignment' . $code_index . ' ON Assignment1.Parentid = Entry' . $code_index . '.id AND Assignment' . $code_index . '.Childid = 0';
				}
				
				if($code_list_count) {
					$wheres[] = 'Entry' . $code_index . '.Code = ?'; #. $code_list[0];
				}
				
				$code_index++;
				
				$parseable_code_list = $code_list;
				array_shift($parseable_code_list);
				
				foreach ($parseable_code_list as $code) {
					$previous_code_index = $code_index - 1;
					
					$get_base_select_args = [
						'index'=>$code_index,
						'list'=>$selects,
					];
					
					$selects = $this->GetRecordTree_GetEntries_GetBaseSelect($get_base_select_args);
					
					$joins[] = 'JOIN Assignment AS Assignment' . $code_index . ' ON Assignment' . $code_index . '.Parentid = Entry' . $previous_code_index . '.id';
					$joins[] = 'JOIN Entry AS Entry' . $code_index . ' ON Assignment' . $code_index . '.Childid = Entry' . $code_index . '.id';
					
					$wheres[] = 'Entry' . $code_index . '.Code = ?'; # . $code_list[$previous_code_index];
					
					$code_index++;
				}
				
				$joins[] = 'JOIN Assignment AS Assignmentx ON Assignmentx.Childid = 0 ';
				$joins[] = 'JOIN Assignment AS Assignmenty ON Assignmenty.Parentid = Assignmentx.Parentid AND Assignmenty.Childid = Entry1.id ';
				
				$sql = 'SELECT ';
				$sql .= implode(', ', $selects) . ' ';
				$sql .= 'FROM ';
				$sql .= 'Entry as Entry1 ';
				$sql .= implode(' ', $joins) . ' ';
				
				if($code_list_count) {
					$sql .= 'WHERE ';
					$sql .= implode(' AND ', $wheres);
				}
				
				$sql_bind_string = str_repeat('s', $code_list_count);
				
				$fill_arrays_from_db_args = [
					'query'=>$sql,
					'sqlbindstring'=>$sql_bind_string,
					'recordvalues'=>$code_list,
				];
				
	#			print($sql);
	#			print("<BR><BR>");
	#			print_r($code_list);
				
				$record_tree = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
				/*
					if($_GET['soybeans']) {
						print("BT:!");
						print_r($record_tree);
					#	die('soybeans');
					}
				*/
				if($this->handler->db_access->db_file_cache && is_array($record_tree) && count($record_tree) !== 0) {
					$this->handler->db_access->db_file_cache->WriteCache([
						'type'=>'ggcms_RecordTree',
						'arguments'=>[$code_list_cache_code,],
					#	'field'=>'Entry_1_id',
						'data'=>$record_tree,
					]);
				}
			}
			
			return $record_tree;
		}
		
		public function GetRecordTree_StructureChildRecords($args) {
			$entries_list = $args['entrieslist'];
			$entries_list_count = count($entries_list);
			
			if($args['extraselect']) {
				$new_select = explode(',',$args['extraselect']);
			}
			
			$new_entries_list = [];
			
			for($i = 0; $i < $entries_list_count; $i++) {
				$entry = $entries_list[$i];
				
				$new_entry = [
					'id'=>$entry['Entry_1_id'],
					'Title'=>$entry['Entry_1_Title'],
					'Subtitle'=>$entry['Entry_1_Subtitle'],
					'ListTitle'=>$entry['Entry_1_ListTitle'],
					'ListTitleSortKey'=>$entry['Entry_1_ListTitleSortKey'],
					'Code'=>$entry['Entry_1_Code'],
					'ChildAdjective'=>$entry['Entry_1_ChildAdjective'],
					'ChildNoun'=>$entry['Entry_1_ChildNoun'],
					'ChildNounPlural'=>$entry['Entry_1_ChildNounPlural'],
					'ChildAction'=>$entry['Entry_1_ChildAction'],
					'GrandChildAdjective'=>$entry['Entry_1_GrandChildAdjective'],
					'GrandChildNoun'=>$entry['Entry_1_GrandChildNoun'],
					'GrandChildNounPlural'=>$entry['Entry_1_GrandChildNounPlural'],
					'GrandChildAction'=>$entry['Entry_1_GrandChildAction'],
					'Publish'=>$entry['Entry_1_Publish'],
					'OriginalCreationDate'=>$entry['Entry_1_OriginalCreationDate'],
					'LastModificationDate'=>$entry['Entry_1_LastModificationDate'],
					'assignment'=>[
						[
							'id'=>$entry['Assignment_1_id'],
							'Parentid'=>$entry['Assignment_1_Parentid'],
							'Childid'=>$entry['Assignment_1_Childid'],
						],
					],
				];
				
				if($new_select) {
					foreach($new_select as $select_field) {
						$select_pieces = explode(' AS ', $select_field);
						$new_entry[$select_pieces[1]] = $entry[$select_pieces[1]];
					}
				}
				
				$new_entries_list[] = $new_entry;
			}
			
			return $new_entries_list;
		}
		
		public function GetRecordTree_StructureRecords($args) {
			$entries_list = $args['entrieslist'];
			$entry_data = $entries_list[0];
			$code_list_count = $args['codelistcount'];
			
			if(!$code_list_count) {
				$code_list = $args['codelist'];
				$code_list_count = count($code_list);
			}
			
			$new_entries_list = [];
			
			for($i = 1; $i <= $code_list_count; $i++) {
				if($entry_data['Entry_' . $i . '_id']) {
					$new_entries_list[] = [
						'id'=>$entry_data['Entry_' . $i . '_id'],
						'Title'=>$entry_data['Entry_' . $i . '_Title'],
						'Subtitle'=>$entry_data['Entry_' . $i . '_Subtitle'],
						'ListTitle'=>$entry_data['Entry_' . $i . '_ListTitle'],
						'ListTitleSortKey'=>$entry_data['Entry_' . $i . '_ListTitleSortKey'],
						'Code'=>$entry_data['Entry_' . $i . '_Code'],
						'ChildAdjective'=>$entry_data['Entry_' . $i . '_ChildAdjective'],
						'ChildNoun'=>$entry_data['Entry_' . $i . '_ChildNoun'],
						'ChildNounPlural'=>$entry_data['Entry_' . $i . '_ChildNounPlural'],
						'ChildAction'=>$entry_data['Entry_' . $i . '_ChildAction'],
						'GrandChildAdjective'=>$entry_data['Entry_' . $i . '_GrandChildAdjective'],
						'GrandChildNoun'=>$entry_data['Entry_' . $i . '_GrandChildNoun'],
						'GrandChildNounPlural'=>$entry_data['Entry_' . $i . '_GrandChildNounPlural'],
						'GrandChildAction'=>$entry_data['Entry_' . $i . '_GrandChildAction'],
						'Publish'=>$entry_data['Entry_' . $i . '_Publish'],
						'OriginalCreationDate'=>$entry_data['Entry_' . $i . '_OriginalCreationDate'],
						'LastModificationDate'=>$entry_data['Entry_' . $i . '_LastModificationDate'],
						'assignment'=>[
							[
								'id'=>$entry_data['Assignment_' . $i . '_id'],
								'Parentid'=>$entry_data['Assignment_' . $i . '_Parentid'],
								'Childid'=>$entry_data['Assignment_' . $i . '_Childid'],
							],
						],
					];
				}
			}
			
			return $new_entries_list;
		}
		
			// GetRecordChildrenCount()
			// Tests: ORMTest::testGetRecordChildrenCount()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function GetRecordChildrenCount($args) {
			$entry = $args['entry'];
			
			/*
				Counted every time.  There was a row cache of these, ggcms_ChildRecordCount,
				and it could never answer: ReadCache only reassembles elements that
				are arrays carrying an 'id' key, and this wrote a bare integer.  Nor
				could it have been right, since publishing a child changes its
				parent's count and names only the child.  So each count cost a read
				that missed and left a file nothing would read, 120,306 of the
				422,078 files looked at on int on 23 Dec 2026.
			*/
			
			$sql = 'SELECT COUNT(Entry1.id) AS ChildRecordCount ';
			$sql .= 'FROM ';
			$sql .= 'Entry AS Entry1 ';
			$sql .= 'JOIN Assignment as Assignment1 ON Assignment1.Parentid = ? AND Assignment1.Childid = Entry1.id ';
			$sql .= 'WHERE Entry1.Publish = 1 ';
			
			$sql_bind_string = 'i';
			$sql_bind_values = [$entry['id']];
			
			$sql .= ';';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			$child_record_count = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			$child_count = $child_record_count[0]['ChildRecordCount'];
			
			return $child_count;
		}
		
		public function GetRecordAssociationCount($args) {
			$entry = $args['entry'];
			$ignore_parent = $args['ignore_parent'];
			
			$sql = 'SELECT COUNT(Entry1.id) AS ChildRecordCount ';
			$sql .= 'FROM ';
			$sql .= 'Entry AS Entry1 ';
			$sql .= 'JOIN Association as Association1 ON Association1.ChosenEntryid = ? AND Association1.Entryid = Entry1.id AND ' . AssociationTypes::CreditsSQL(['table'=>'Association1']) . ' ';
			
			if($ignore_parent) {
				$sql .= 'LEFT JOIN Assignment Assignment1 ON Assignment1.Childid = Entry1.id ';
				$sql .= 'LEFT JOIN Entry EntryParent ON EntryParent.id = Assignment1.Parentid ';
				
				$sql .= 'LEFT JOIN Assignment Assignment2 ON Assignment2.Childid = EntryParent.id ';
				$sql .= 'LEFT JOIN Entry EntryGrandParent ON EntryGrandParent.id = Assignment2.Parentid ';
				
				$sql .= 'LEFT JOIN Assignment Assignment3 ON Assignment3.Childid = EntryGrandParent.id ';
				$sql .= 'LEFT JOIN Entry EntryGreatGrandParent ON EntryGreatGrandParent.id = Assignment3.Parentid ';
			}
			
			$sql .= 'WHERE Entry1.Publish = 1 ';
			
			$sql_bind_string = 'i';
			$sql_bind_values = [$entry['id']];
			
			if($ignore_parent) {
				$sql .= 'AND (ISNULL(EntryParent.Code) || EntryParent.Code != ?) ';
				$sql .= 'AND (ISNULL(EntryGrandParent.Code) || EntryGrandParent.Code != ?) ';
				$sql .= 'AND (ISNULL(EntryGreatGrandParent.Code) || EntryGreatGrandParent.Code != ?) ';
				
				$sql_bind_string .= 'sss';
				$sql_bind_values[] = $ignore_parent;
				$sql_bind_values[] = $ignore_parent;
				$sql_bind_values[] = $ignore_parent;
			}
			
			$sql .= ';';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
		#	print("<!-- BT:!!!\n\n");
			
		#	print_r($sql);
		#	print_r($sql_bind_values);
			
		#	print("\n\n-->");
			
			$child_record_count = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			return $child_record_count[0]['ChildRecordCount'];
		}
		
		public function GetRecordEntryCount($args) {
			$where = $args['where'];
			
			$sql = 'SELECT COUNT(Entry1.id) AS ChildRecordCount ';
			$sql .= 'FROM ';
			$sql .= 'Entry AS Entry1 ';
			
			$sql_bind_string = '';
			$sql_bind_values = [];
			
			if($where && count($where)) {
				$sql .= $where['sql'];
				$sql_bind_string .= $where['bind'];
				foreach($where['value'] as $where_value) {
					$sql_bind_values[] = $where_value;
				}
			}
			
			$sql .= ';';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			$child_record_count = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			return $child_record_count[0]['ChildRecordCount'];
		}
		
		public function GetUserCommentsCount($args) {
			$user = $args['user'];
			
			$sql = 'SELECT COUNT(Comment.id) AS CommentCount ';
			$sql .= 'FROM ';
			$sql .= 'Comment ';
			$sql .= 'WHERE Comment.Userid = ? AND Approved = 1 AND Rejected = 0;';
			
			$sql_bind_string = 'i';
			$sql_bind_values = [$user['id']];
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			$comment_record_count = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $comment_record_count[0]['CommentCount'];
		}
		
		public function GetUserLikesCount($args) {
			$user = $args['user'];
			
			$sql = 'SELECT COUNT(LikeDislike.id) AS LikeDislikeCount ';
			$sql .= 'FROM ';
			$sql .= 'LikeDislike ';
			$sql .= 'WHERE LikeDislike.Userid = ? AND LikeDislike.LikeOrDislike = 1 AND LikeDislike.Active = 1;';
			
			$sql_bind_string = 'i';
			$sql_bind_values = [$user['id']];
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			$likedislikes_record_count = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $likedislikes_record_count[0]['LikeDislikeCount'];
		}
		
		public function GetUserDisLikesCount($args) {
			$user = $args['user'];
			
			$sql = 'SELECT COUNT(LikeDislike.id) AS LikeDislikeCount ';
			$sql .= 'FROM ';
			$sql .= 'LikeDislike ';
			$sql .= 'WHERE LikeDislike.Userid = ? AND LikeDislike.LikeOrDislike = 0 AND LikeDislike.Active = 1;';
			
			$sql_bind_string = 'i';
			$sql_bind_values = [$user['id']];
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			$likedislikes_record_count = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $likedislikes_record_count[0]['LikeDislikeCount'];
		}
		
			// GetRecordImages()
			// Tests: ORMTest::testGetRecordImagesBindsEveryValue()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function GetRecordImages($args) {
		#	print("BT: GetRecordImages()!");
			$entry = $args['entry'];
			$start_index = $args['startindex'];
			$end_index = $args['endindex'];
			$order_by = $args['orderby'];
			$where = $args['where'];
			$publish = $args['publish'];
			
			$sql = 'SELECT ';
			
			$sql .= 'Image.*, Assignment.id AS Assignment_1_id, ' . implode(',', $this->EntrySelects()) . ' ';
			
			$sql .= 'FROM ';
			$sql .= 'Entry AS Entry1 ';
			
			$sql .= 'JOIN Assignment ON Assignment.Childid = Entry1.id ';
			$sql .= 'JOIN Image ON Image.Entryid = Entry1.id ';
			
			$sql_bind_string = '';
			$sql_bind_values = [];
			
			if($where && count($where)) {
				$sql .= $where['sql'];
				$sql_bind_string .= $where['bind'];
				foreach($where['value'] as $where_value) {
					$sql_bind_values[] = $where_value;
				}
				
				if($entry && $entry['id']) {
					$sql .= 'AND Entry1.id = ? ';
					
					$sql_bind_string .= 'i';
					$sql_bind_values[] = $entry['id'];
				}
			} elseif($publish) {
				$sql .= 'WHERE Entry1.Publish = 1 ';
				
				if($entry && $entry['id']) {
					$sql .= 'AND Entry1.id = ? ';
					
					$sql_bind_string .= 'i';
					$sql_bind_values[] = $entry['id'];
				}
			} else {
				if($entry && $entry['id']) {
					$sql .= 'WHERE Entry1.id = ? ';
					
					$sql_bind_string .= 'i';
					$sql_bind_values[] = $entry['id'];
				}
			}
			
			$sql .= 'GROUP BY Image.id ';
			
			if($start_index && $end_index) {
				if($order_by) {
					$sql .= ' ORDER BY ';
					if($order_by === 'RAND()') {	
						$sql .= 'RAND() ';
					} else {
						$sql .= 'Entry1.' . $order_by . ' ';
					}
				}
				
					// Cast rather than bound, as ORMSiteMap does: LIMIT will not take a
					// bound string, and an int cast cannot carry anything but a number (J-420).
				$sql .= 'LIMIT ' . ((int)$start_index - 1) . ',' . ((int)$end_index) ;
			}
			
			$sql .= ';';
			
		#	print_r($sql_bind_values);
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
		#	print("<!-- BT:!!!\n\n");
		#	print_r($sql);
		#	print("\n\n-->");
			
		#	print("<PRE>");
		#	print($sql . "\n\n");
			
		#	print_r($args);
		#	print("SQL");
			$child_entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			#print("BT: IMAGE entrieS!");
			
			#print("<PRE>");
			
			#print_r($child_entries);
			#print("\n\n");
			
			$child_entries = $this->GetRecordTree_StructureImageRecords([
				'entrieslist'=>$child_entries,
				'extraselect'=>$args['extraselect'],
			]);
			
			#print_r($child_entries);
			
			$no_textbodies = 1;		
			if($args['alltext']) {
				$no_textbodies = 0;
			}
			
			$child_entries = $this->GetRecordTree_GetEntryChildRecords(['entrieslist'=>$child_entries, 'notextbodies'=>$no_textbodies]);
			#print_r(count($child_entries));
			
			return $child_entries;
		}
		
		public function GetRecordTree_StructureImageRecords($args) {
			$entries_list = $args['entrieslist'];
			$entries_list_count = count($entries_list);
			
			if($args['extraselect']) {
				$new_select = explode(',',$args['extraselect']);
			}
			
			$new_entries_list = [];
			
			for($i = 0; $i < $entries_list_count; $i++) {
				$entry = $entries_list[$i];
				
				$new_entry = [
					'id'=>$entry['Entry_1_id'],
					'Title'=>$entry['Entry_1_Title'],
					'Subtitle'=>$entry['Entry_1_Subtitle'],
					'ListTitle'=>$entry['Entry_1_ListTitle'],
					'ListTitleSortKey'=>$entry['Entry_1_ListTitleSortKey'],
					'Code'=>$entry['Entry_1_Code'],
					'ChildAdjective'=>$entry['Entry_1_ChildAdjective'],
					'ChildNoun'=>$entry['Entry_1_ChildNoun'],
					'ChildNounPlural'=>$entry['Entry_1_ChildNounPlural'],
					'ChildAction'=>$entry['Entry_1_ChildAction'],
					'GrandChildAdjective'=>$entry['Entry_1_GrandChildAdjective'],
					'GrandChildNoun'=>$entry['Entry_1_GrandChildNoun'],
					'GrandChildNounPlural'=>$entry['Entry_1_GrandChildNounPlural'],
					'GrandChildAction'=>$entry['Entry_1_GrandChildAction'],
					'Publish'=>$entry['Entry_1_Publish'],
					'OriginalCreationDate'=>$entry['Entry_1_OriginalCreationDate'],
					'LastModificationDate'=>$entry['Entry_1_LastModificationDate'],
					'assignment'=>[
						[
							'id'=>$entry['Assignment_1_id'],
							'Parentid'=>$entry['Assignment_1_Parentid'],
							'Childid'=>$entry['Assignment_1_Childid'],
						],
					],
					'image_base'=>[
						'id'=>$entry['id'],
						'Title'=>$entry['Title'],
						'Description'=>$entry['Description'],
						'FileName'=>$entry['FileName'],
						'FileDirectory'=>$entry['FileDirectory'],
						'IconFileName'=>$entry['IconFileName'],
						'StandardFileName'=>$entry['StandardFileName'],
						'PixelWidth'=>$entry['PixelWidth'],
						'PixelHeight'=>$entry['PixelHeight'],
						'IconPixelWidth'=>$entry['IconPixelWidth'],
						'IconPixelHeight'=>$entry['IconPixelHeight'],
						'StandardPixelWidth'=>$entry['StandardPixelWidth'],
						'StandardPixelHeight'=>$entry['StandardPixelHeight'],
						'OriginalCreationDate'=>$entry['OriginalCreationDate'],
						'LastModificationDate'=>$entry['LastModificationDate'],
					],
				];
				
				if($new_select) {
					foreach($new_select as $select_field) {
						$select_pieces = explode(' AS ', $select_field);
						$new_entry[$select_pieces[1]] = $entry[$select_pieces[1]];
					}
				}
				
				$new_entries_list[] = $new_entry;
			}
			
			return $new_entries_list;
		}
		
			// GetRecordAssociated()
			// Tests: ORMTest::testGetRecordAssociatedLeavesOutAParentOnItsOwn()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function GetRecordAssociated($args) {
			$entry = $args['entry'];
			$start_index = $args['startindex'];
			$end_index = $args['endindex'];
			$order_by = $args['orderby'];
			$where = $args['where'];
			$publish = $args['publish'];
			$ignore_parent = $args['ignore_parent'];
			
			$selects = $this->GetRecordTree_GetEntries_GetBaseSelect([
				'index'=>1,
				'noassignment'=>TRUE,
				'association'=>TRUE,
			]);
			
			$sql = 'SELECT ';
			$sql .= implode(', ', $selects) . ' ';
			
			if($args['extraselect']) {
				$sql .= ',' . $args['extraselect'] . ' ';
			}
			
			$sql .= 'FROM ';
			$sql .= 'Entry AS Entry1 ';
			
			$sql .= 'JOIN Association AS Association1 ON Association1.ChosenEntryid = ? AND Association1.Entryid = Entry1.id AND ' . AssociationTypes::CreditsSQL(['table'=>'Association1']) . ' ';
			
			$sql_bind_string = 'i';
			$sql_bind_values = [$entry['id']];
			
			if($ignore_parent) {
				$sql .= 'LEFT JOIN Assignment Assignment1 ON Assignment1.Childid = Entry1.id ';
				$sql .= 'LEFT JOIN Entry EntryParent ON EntryParent.id = Assignment1.Parentid ';
				
				$sql .= 'LEFT JOIN Assignment Assignment2 ON Assignment2.Childid = EntryParent.id ';
				$sql .= 'LEFT JOIN Entry EntryGrandParent ON EntryGrandParent.id = Assignment2.Parentid ';
				
				$sql .= 'LEFT JOIN Assignment Assignment3 ON Assignment3.Childid = EntryGrandParent.id ';
				$sql .= 'LEFT JOIN Entry EntryGreatGrandParent ON EntryGreatGrandParent.id = Assignment3.Parentid ';
			}
			
			if($where && count($where)) {
				$sql .= $where['sql'];
				$sql_bind_string .= $where['bind'];
				foreach($where['value'] as $where_value) {
					$sql_bind_values[] = $where_value;
				}
			} elseif($publish) {
				$sql .= 'WHERE Entry1.Publish = 1 ';
			}
			
			if($ignore_parent) {
				$sql .= (($where && count($where)) || $publish) ? 'AND ' : 'WHERE ';
				$sql .= '(ISNULL(EntryParent.Code) || EntryParent.Code != ?) ';
				$sql .= 'AND (ISNULL(EntryGrandParent.Code) || EntryGrandParent.Code != ?) ';
				$sql .= 'AND (ISNULL(EntryGreatGrandParent.Code) || EntryGreatGrandParent.Code != ?) ';
				$sql .= 'GROUP BY Entry1.id ';
				
				$sql_bind_string .= 'sss';
				$sql_bind_values[] = $ignore_parent;
				$sql_bind_values[] = $ignore_parent;
				$sql_bind_values[] = $ignore_parent;
			}
			
			if($start_index && $end_index) {
				if(!empty($args['orderbyraw'])) {
					$sql .= ' ORDER BY ' . $args['orderbyraw'] . ' ';	# whole, and from code only: a browse page's order (J-257)
				} elseif($order_by) {
					$sql .= ' ORDER BY ';
					if($order_by === 'RAND()') {	
						$sql .= 'RAND() ';
					} else {
						$sql .= 'Entry1.' . $order_by . ' ';
					}
				}
				
					// Cast rather than bound, as ORMSiteMap does: LIMIT will not take a
					// bound string, and an int cast cannot carry anything but a number (J-420).
				$sql .= 'LIMIT ' . ((int)$start_index - 1) . ',' . ((int)$end_index) ;
			}
			
			$sql .= ';';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			
			if($ignore_parent) {
	#		print("<!-- BT:!!!\n\n");
	#		print_r($sql);
	#		print_r($sql_bind_values);
	#		print("\n\n-->");
		
			}
			
			#print("<PRE>");
			#print($sql . "\n\n");
			#print("SQL");
			$child_entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			
			
		
		#	print("<!-- BT:!!!\n\n");
		#	print_r($child_entries);
		#	print_r($sql);
		#	print("\n\n-->");
			
			#print("BT: ASSOC entrieS!");
			
			#print_r($child_entries);
			$child_entries = $this->GetRecordTree_StructureChildRecords(['entrieslist'=>$child_entries, 'extraselect'=>$args['extraselect']]);
			
			$no_textbodies = 1;		
			if($args['alltext']) {
				$no_textbodies = 0;
			}
			
			$child_entries = $this->GetRecordTree_GetEntryChildRecords(['entrieslist'=>$child_entries, 'notextbodies'=>$no_textbodies]);
			
			return $child_entries;
		}
		
		public function GetRecordChildren($args) {
			$entry = $args['entry'];
			$start_index = $args['startindex'];
			$end_index = $args['endindex'];
			$order_by = $args['orderby'];
			$where = $args['where'];
			$publish = $args['publish'];
			
			$selects = $this->GetRecordTree_GetEntries_GetBaseSelect(['index'=>1, 'noassignment'=>$args['noassignment']]);
			
			$sql = 'SELECT ';
			$sql .= implode(', ', $selects) . ' ';
			
			if($args['extraselect']) {
				$sql .= ',' . $args['extraselect'] . ' ';
			}
			
			$sql .= 'FROM ';
			$sql .= 'Entry AS Entry1 ';
			
			if(!$args['noassignment']) {
				$sql .= 'JOIN Assignment AS Assignment1 ON Assignment1.Parentid = ? AND Assignment1.Childid = Entry1.id ';
				$sql_bind_string = 'i';
				$sql_bind_values = [$entry['id']];
			}
			
			if($where && count($where)) {
				$sql .= $where['sql'];
				$sql_bind_string .= $where['bind'];
				foreach($where['value'] as $where_value) {
					$sql_bind_values[] = $where_value;
				}
			} elseif($publish) {
				$sql .= 'WHERE Entry1.Publish = 1 ';
			}
		#	print_r($sql_bind_values);
		#	print_r($sql);
			if($start_index && $end_index) {
				if(!empty($args['orderbyraw'])) {
					$sql .= ' ORDER BY ' . $args['orderbyraw'] . ' ';	# whole, and from code only: a browse page's order (J-257)
				} elseif($order_by) {
					$sql .= ' ORDER BY ';
					if($order_by === 'RAND()') {	
						$sql .= 'RAND() ';
					} else {
						$sql .= 'Entry1.' . $order_by . ' ';
					}
				}
				
					// Cast rather than bound, as ORMSiteMap does: LIMIT will not take a
					// bound string, and an int cast cannot carry anything but a number (J-420).
				$sql .= 'LIMIT ' . ((int)$start_index - 1) . ',' . ((int)$end_index) ;
			}
#			print("BT:");
#			print_r($sql_bind_values);
#			print_r($sql);
			$sql .= ';';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			
			
		#	print("\n\n<!-- BT:ORM\n\n");
			#print_r($child_entries);
			
		#	print("sql . " . $sql . "|" . $sql_bind_string . "|");
		#	print_r($sql_bind_values);
		#	print("\n\n-->");
			
		#	print("<sql . " . $sql_bind_string . "|");
		#	print_r($sql_bind_values);
		#	print(">\n\n\n");
			
			$child_entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
		#	if($_GET['coolass']) {
		#		print_r($child_entries);
		#	}
			
##			print_r($child_entries);
#			print_r($sql_bind_values);
#			print_r($sql);
			$child_entries = $this->GetRecordTree_StructureChildRecords(['entrieslist'=>$child_entries, 'extraselect'=>$args['extraselect']]);
			

			
			$no_textbodies = 1;		
			if($args['alltext']) {
				$no_textbodies = 0;
			}
#			print_r($args);
			if(count($child_entries) !== 0) {
				$child_entries = $this->GetRecordTree_GetEntryChildRecords(['entrieslist'=>$child_entries, 'notextbodies'=>$no_textbodies]);
			}
			
			return $child_entries;
		}
		
		/*
			The plural of GetRecordChildren, for when a caller holds a list of
			parents and wants the same limited, ordered slice of children for
			each of them.

			The singular form is a per-parent query -- a JOIN on one Parentid
			with an ORDER BY and a LIMIT -- so a caller with fifteen parents
			paid for fifteen round trips, and then fifteen more sets of child
			record lookups behind them.  On the revoltlib front page that was
			seventy-five of the render's queries.

			MySQL 8 can express a per-group limit directly, so the whole thing
			collapses into one: rank the children within each parent with
			ROW_NUMBER, then keep the rows whose rank falls in the window the
			caller asked for.  The rank is computed over the same ORDER BY the
			singular form uses, RAND() included, so a random slice is still a
			random slice and still varies per parent.

			The result is keyed by parent id.  A parent with no children is
			absent from it rather than present and empty, so callers should
			treat a missing key the way they would an empty list.
		*/

		public function GetRecordsChildren($args) {
			$parent_ids = $args['parentids'];

			if(!$parent_ids || !count($parent_ids)) {
				return [];
			}

			$parent_ids = array_values(array_unique($parent_ids));
			$parent_ids_count = count($parent_ids);

			$start_index = (int) $args['startindex'];
			$end_index = (int) $args['endindex'];
			$order_by = $args['orderby'];

			$selects = $this->GetRecordTree_GetEntries_GetBaseSelect(['index'=>1]);

			$order_by_sql = '';

			if($order_by) {
				if($order_by === 'RAND()') {
					$order_by_sql = 'RAND()';
				} else {
					$order_by_sql = 'RankEntry.' . $order_by;
				}
			} else {
				$order_by_sql = 'RankEntry.id';
			}

			// Rank on bare ids, then fetch whole rows for the winners only.
			// Ranking with every Entry column selected made MySQL scan all of
			// Entry and sort every child row at full width: earthfluent's
			// fourteen language parents have 15,000 children between them, so
			// keeping five apiece took thirty seconds and pinned the database
			// at 100% CPU through November 2026.  STRAIGHT_JOIN makes it start
			// from the Parentid index; the sort is then two integers wide.

			$inner = 'SELECT RankAssignment.id AS ggcms_assignment_id, ';
			$inner .= 'ROW_NUMBER() OVER (PARTITION BY RankAssignment.Parentid ORDER BY ' . $order_by_sql . ') AS ggcms_row_number ';
			$inner .= 'FROM Assignment AS RankAssignment ';
			$inner .= 'STRAIGHT_JOIN Entry AS RankEntry ON RankEntry.id = RankAssignment.Childid ';
			$inner .= 'WHERE RankAssignment.Parentid IN(';
			$inner .= implode(', ', array_fill(0, $parent_ids_count, '?'));
			$inner .= ') ';

			if($args['publish']) {
				$inner .= 'AND RankEntry.Publish = 1 ';
			}

			$sql = 'SELECT ' . implode(', ', $selects) . ', ggcms_ranked.ggcms_row_number ';
			$sql .= 'FROM (' . $inner . ') AS ggcms_ranked ';
			$sql .= 'JOIN Assignment AS Assignment1 ON Assignment1.id = ggcms_ranked.ggcms_assignment_id ';
			$sql .= 'JOIN Entry AS Entry1 ON Entry1.id = Assignment1.Childid ';

			$between_values = [];

			if($start_index && $end_index) {
				$first_row = $start_index;
				$last_row = ($start_index - 1) + $end_index;

				$sql .= 'WHERE ggcms_ranked.ggcms_row_number BETWEEN ? AND ? ';
				$between_values = [(int)$first_row, (int)$last_row];
			}

			$sql .= 'ORDER BY Assignment1.Parentid, ggcms_ranked.ggcms_row_number;';

				// The parents' ids bind the inner query; the row range, when paged, binds the outer one (J-420)
			$child_entries = $this->handler->db_access->FillArraysFromDB([
				'query'=>$sql,
				'sqlbindstring'=>str_repeat('i', $parent_ids_count + count($between_values)),
				'recordvalues'=>array_merge(array_values($parent_ids), $between_values),
			]);

			if(!count($child_entries)) {
				return [];
			}

			$child_entries_count = count($child_entries);

			for($i = 0; $i < $child_entries_count; $i++) {
				unset($child_entries[$i]['ggcms_row_number']);
			}

			$child_entries = $this->GetRecordTree_StructureChildRecords(['entrieslist'=>$child_entries]);

			$no_textbodies = 1;

			if($args['alltext']) {
				$no_textbodies = 0;
			}

			if(count($child_entries) !== 0) {
				$child_entries = $this->GetRecordTree_GetEntryChildRecords([
					'entrieslist'=>$child_entries,
					'notextbodies'=>$no_textbodies,
				]);
			}

			$children_by_parent = [];

			foreach($child_entries as $child_entry) {
				$parent_id = $child_entry['assignment'][0]['Parentid'];

				if(!array_key_exists($parent_id, $children_by_parent)) {
					$children_by_parent[$parent_id] = [];
				}

				$children_by_parent[$parent_id][] = $child_entry;
			}

			return $children_by_parent;
		}

		public function SetAssociationEntryParentRelatedRecords($args) {
			$entries = $args['entries'];
			
			$entries_count = count($entries);
			
			if($entries_count === 0) {
				return $entries;
			}
			
			$entries = $this->SetAssociationEntryParentRelatedRecords_fillParentAssociations([
				'entries'=>$entries,
				'count'=>$entries_count,
			]);
			
			$entries = $this->SetAssociationEntryParentRelatedRecords_fillAssociationEntries([
				'entries'=>$entries,
				'count'=>$entries_count,
			]);
			
			$entries = $this->SetAssociationEntryParentRelatedRecords_fillChildEntries([
				'entries'=>$entries,
				'count'=>$entries_count,
			]);
			
			return $entries;
		}
		
		public function SetAssociationEntryParentRelatedRecords_fillParentAssociations($args) {
			$entries = $args['entries'];
			$entries = $this->SetAssociationEntryParentRelatedRecords_fillParentRecords([
				'entries'=>$entries,
				'count'=>$args['count'],
				'record_key'=>'association',
				'record_type'=>'Association',
			]);
			
			$entries = $this->SetAssociationEntryParentRelatedRecords_fillParentRecords([
				'entries'=>$entries,
				'count'=>$args['count'],
				'record_key'=>'image',
				'record_type'=>'Image',
			]);
			
			return $entries;
		}
		
		public function SetAssociationEntryParentRelatedRecords_fillParentRecords($args) {
			$entries = $args['entries'];
			$count = $args['count'];
			
			$record_key = $args['record_key'];
			$record_type = $args['record_type'];
			
			$parent_ids = [];
			
			for($i = 0; $i < $count; $i++) {
				$entry = $entries[$i];
				
				if(!$entry[$record_key] || !$entry[$record_key][0]) {
					$parent_ids[$entry['Parent_id'] ?? ''] = TRUE;
				}
			}
			
			$parent_ids_array = array_keys($parent_ids);
			
				/*
					When every entry already has its own records there are no
					parents to fill from, and an empty IN() is a syntax error --
					the reason revoltlib's news.rss and news.atom never rendered.
				*/
			
			if(!count($parent_ids_array)) {
				return $entries;
			}
			
			$sql = 'SELECT * FROM ' . $record_type . ' WHERE Entryid IN(' . implode(', ', array_fill(0, count($parent_ids_array), '?')) . ')';

			if($record_type === 'Association') {
				$sql .= ' AND ' . AssociationTypes::CreditsSQL(['table'=>'Association']);	# a chapter takes its book's author, not what its book recommends
			}

			$sql_bind_string = str_repeat('i', count($parent_ids_array));
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$parent_ids_array,
			];
			
			$parent_related_records = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			$parent_related_record_hash = [];
			
			for($i = 0; $i < count($parent_related_records); $i++) {
				$parent_related_record = $parent_related_records[$i];
				if(!$parent_related_record_hash[$parent_related_record['Entryid']]) {
					$parent_related_record_hash[$parent_related_record['Entryid']] = [];
				}
				$parent_related_record_hash[$parent_related_record['Entryid']][] = $parent_related_record;
			}
			
			for($i = 0; $i < $count; $i++) {
				$entry = $entries[$i];
				
				if(!$entry[$record_key] || !$entry[$record_key][0]) {
					$entry[$record_key] = $parent_related_record_hash[$entry['Parent_id'] ?? ''];
				}
				
				$entries[$i] = $entry;
			}
			
			return $entries;
		}
		
		public function SetAssociationEntryParentRelatedRecords_fillChildEntries($args) {
			$entries = $args['entries'];
			$count = $args['count'];
			
			$association_entries = [];
			
			for($i = 0; $i < $count; $i++) {
				$entry = $entries[$i];
				
				$associations = $entry['association'];
				
				if($associations) {
					for($j = 0; $j < count($associations); $j++) {
						$association = $associations[$j];
						
						$association_entries[] = $association['entry'];
					}
				}
			}
			
			$filled_association_entries = $this->GetRecordTree_GetEntryChildRecords(['entrieslist'=>$association_entries, 'notextbodies'=>1]);
			$filled_association_entries_count = count($filled_association_entries);
			$filled_association_entries_hash = [];
			
			for($i = 0; $i < $filled_association_entries_count; $i++) {
				$filled_association_entry = $filled_association_entries[$i];
				$filled_association_entries_hash[$filled_association_entry['id']] = $filled_association_entry;
			}
			
			for($i = 0; $i < $count; $i++) {
				$entry = $entries[$i];
				$associations = $entry['association'];
				
				if($associations) {				
					for($j = 0; $j < count($associations); $j++) {
						$association = $associations[$j];
						$association['entry'] = $filled_association_entries_hash[$association['entry']['id']];
						$associations[$j] = $association;
					}
					
					$entry['association'] = $associations;
				}
				$entries[$i] = $entry;
			}
			
			return $entries;
		}
		
		public function SetAssociationEntryParentRelatedRecords_fillAssociationEntries($args) {
			$entries = $args['entries'];
			$count = $args['count'];

			$association_entry_ids = [];
			
			for($i = 0; $i < $count; $i++) {
				$entry = $entries[$i];
				
				$associations = $entry['association'];
				
				if($associations) {
					for($j = 0; $j < count($associations); $j++) {
						$association = $associations[$j];
						$association_entry_ids[] = $association['ChosenEntryid'];
					}
				}
			}
			
			if(!count($association_entry_ids)) {
				return $entries;
			}
			
			$sql = 'SELECT * FROM Entry  WHERE id IN(' . implode(', ', array_fill(0, count($association_entry_ids), '?')) . ')';
			$sql_bind_string = str_repeat('i', count($association_entry_ids));
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$association_entry_ids,
			];
			
			$association_entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			$association_entries_count = count($association_entries);
			
			$association_entries_hash = [];
			
			for($i = 0; $i < $association_entries_count; $i++) {
				$association_entry = $association_entries[$i];
				$association_entries_hash[$association_entry['id']] = $association_entry;
			}
			
			for($i = 0; $i < $count; $i++) {
				$entry = $entries[$i];
				$associations = $entry['association'];
				
				if($associations) {
					for($j = 0; $j < count($associations); $j++) {
						$association = $associations[$j];
						$association_entry = $association_entries_hash[$association['ChosenEntryid']];
						$association['entry'] = $association_entry;
						$associations[$j] = $association;
					}
					
					$entry['association'] = $associations;
				}
				$entries[$i] = $entry;
			}
			
			return $entries;
		}
		
		public function GetRecordAndChildren($args) {
			$entry = $args['entry'];
			$where = $args['where'];
			
			$selects = $this->GetRecordTree_GetEntries_GetBaseSelect(['index'=>1, 'noassignment'=>1]);
			
			$sql = 'SELECT ';
			$sql .= implode(', ', $selects) . ' ';
			$sql .= 'FROM ';
			$sql .= 'Entry as Entry1 ';
			
			$sql_bind_string = '';
			$sql_bind_values = [];
			
				/*
					Asked for one entry by id, and given no id, this used to
					drop the WHERE and return every published entry on the site
					-- 74,900 of them on earthfluent.  The list then went
					straight to GetRecordTree_GetEntryChildRecords(), which
					builds `WHERE Entryid IN(?, ?, ?, ...)` with one placeholder
					apiece, and MySQL refuses a prepared statement past 65,535
					of them.  So a single missing id became a fatal nine
					thousand placeholders over the cap.

					It reached that state through SetAssociationRecordsForEntries(),
					which passes $association['ChosenEntryid'] straight in.  An
					association row without one asks for the entry with no id,
					and got the whole site.

					Every caller passes an id and then takes [0], so nobody wants
					the unbounded branch.  It stays only for a caller that passes
					a `where` instead, which is a deliberate query rather than an
					accident.  Neither, now, returns nothing.
				*/

			if($entry && $entry['id']) {
				$sql .= 'WHERE Entry1.id = ? AND Entry1.Publish = 1 ';
				$sql_bind_string .= 'i';
				$sql_bind_values[] = $entry['id'];
			} elseif($where && count($where)) {
				$sql .= 'WHERE Entry1.Publish = 1 ';
			} else {
				return [];
			}
			
			if($where && count($where)) {
				$sql .= $where['sql'];
				$sql_bind_string .= $where['bind'];
				foreach($where['value'] as $where_value) {
					$sql_bind_values[] = $where_value;
				}
			}
			
			$sql .= ';';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$sql_bind_values,
			];
			
			$child_entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			$child_entries = $this->GetRecordTree_StructureChildRecords(['entrieslist'=>$child_entries]);
			$no_textbodies = 1;			
			if($args['alltext']) {
				$no_textbodies = 0;
			}
			$child_entries = $this->GetRecordTree_GetEntryChildRecords(['entrieslist'=>$child_entries, 'notextbodies'=>$no_textbodies]);
			
			return $child_entries;
		}
		
		/*
			GetRecordAndChildren for a list of ids instead of one.

			SetAssociationRecordsForEntries walks every entry, then every
			association on it, and asks for each associated entry separately.  On
			the revoltlib front page that was 240 of the 390 queries in a render,
			each one waiting about 2.3 ms on the managed database.

			The work per entry is identical either way -- the same structuring, the
			same child-record batch -- so the only difference is how many times the
			question crosses the network.

			Returned keyed by id, because the caller has associations to match them
			back to and no reason to care what order the database chose.
		*/

		public function GetRecordsAndChildren($args) {
			$ids = $args['ids'];

			if(!$ids || !count($ids)) {
				return [];
			}

			$ids = array_values(array_unique($ids));

				/*
					One row per id, and nothing outside the id list changes the
					answer, so this decomposes into the per-id files the row
					cache stores.  About ten of the fifty-seven queries a
					revoltlib page costs.

					Worth more than the query count suggests: the database is a
					managed instance reached over the network on port 25060, so
					every query saved is a TLS round trip saved rather than a
					local socket read.

					Safe to cache only since invalidation exists -- before
					3 September nothing ever removed a row, and adding a query
					here would have multiplied a staleness bug rather than
					saved anything.  DBAccess::FlushRowCacheNow drops
					ggcms_EntryRecords for an entry when it is written to.
				*/

			$entries = FALSE;

			if($this->handler->db_access->db_file_cache) {
				$entries = $this->handler->db_access->db_file_cache->ReadCache([
					'type'=>'ggcms_EntryRecords',
					'arguments'=>$ids,
				]);
			}

			if(!is_array($entries)) {
				$selects = $this->GetRecordTree_GetEntries_GetBaseSelect(['index'=>1, 'noassignment'=>1]);

				$sql = 'SELECT ';
				$sql .= implode(', ', $selects) . ' ';
				$sql .= 'FROM ';
				$sql .= 'Entry as Entry1 ';
				$sql .= 'WHERE Entry1.id IN(' . implode(', ', array_fill(0, count($ids), '?')) . ') ';
				$sql .= 'AND Entry1.Publish = 1;';

				$entries = $this->handler->db_access->FillArraysFromDB([
					'query'=>$sql,
					'sqlbindstring'=>str_repeat('i', count($ids)),
					'recordvalues'=>$ids,
				]);

				if($this->handler->db_access->db_file_cache) {
					$this->handler->db_access->db_file_cache->WriteCache([
						'type'=>'ggcms_EntryRecords',
						'arguments'=>$ids,
						'data'=>$entries,
						'field'=>'Entry_1_id',
					]);
				}
			}

			$entries = $this->GetRecordTree_StructureChildRecords(['entrieslist'=>$entries]);

			$no_textbodies = 1;

			if($args['alltext']) {
				$no_textbodies = 0;
			}

			$entries = $this->GetRecordTree_GetEntryChildRecords([
				'entrieslist'=>$entries,
				'notextbodies'=>$no_textbodies,
			]);

			$entries_by_id = [];

			foreach($entries as $entry) {
				$entries_by_id[$entry['id']] = $entry;
			}

			return $entries_by_id;
		}

			/*
				The ten siblings on one side of an entry, nearest first.

				They are chosen by sort key, title and id (J-259).  A site
				whose identity says
				SiblingsByNumber() has its numbered entries chosen by the
				number in ListTitleSortKey instead, compared as a number since
				"00006" and "0000000019" are both in use, and by id where two
				share a number (J-938).
			*/

		public function SiblingsQuery($args) {
			$entry = $args['entry'];
			$operator = $args['operator'];
			$direction = ($operator === '<') ? ' DESC' : '';

			$sql = 'SELECT ' . implode(', ', $args['selects']) . ' ';
			$sql .= 'FROM Entry AS Entry1 ';
			$sql .= 'JOIN Assignment AS Assignment1 ON Assignment1.Childid = Entry1.id AND Assignment1.Parentid = ? ';
			$sql .= 'WHERE Entry1.Publish = 1 ';

			if($this->SiblingsGoByNumber(['entry'=>$entry])) {
				$number = 'CAST(Entry1.ListTitleSortKey AS UNSIGNED)';

				$sql .= 'AND (' . $number . ', Entry1.id) ' . $operator . ' (?, ?) ';
				$sql .= 'ORDER BY ' . $number . $direction . ', Entry1.id' . $direction . ' ';

				$types = 'iii';
				$values = [$args['parent']['id'], (int)$entry['ListTitleSortKey'], $entry['id']];
			} else {
					/*
						Chosen in the same order they are sorted in: by the sort
						key, then by ListTitle among entries whose keys are the
						same.  Chosen by ListTitle alone, "Chapter 12" came
						before "Chapter 5", so a book's chapter 5 named chapter
						21 as the one before it and listed 12 to 21 above
						itself (J-259).  An entry with no sort key keeps the
						old answer, since its siblings' keys are empty too.

						The id decides between two with the same key and the
						same title (a book with two "Chapter 6"s), which would
						otherwise be neither before nor after each other and
						drop out of both lists.
					*/

				$sql .= 'AND (Entry1.ListTitleSortKey ' . $operator . ' ? OR (Entry1.ListTitleSortKey = ? AND (Entry1.ListTitle ' . $operator . ' ? OR (Entry1.ListTitle = ? AND Entry1.id ' . $operator . ' ?)))) ';

					/*
						The siblings are chosen by ListTitle, so they are ordered
						by it too once the sort key has had its say.  Most entries
						leave ListTitleSortKey empty -- every EarthFluent lesson
						does -- and ordering by that alone handed back ten
						lessons in no order, so "previous" and "next" named
						lessons from elsewhere in the course.
					*/

				$sql .= 'ORDER BY Entry1.ListTitleSortKey' . $direction . ', Entry1.ListTitle' . $direction . ', Entry1.id' . $direction . ' ';

				$key = (string)$entry['ListTitleSortKey'];
				$types = 'issssi';
				$values = [$args['parent']['id'], $key, $key, $entry['ListTitle'], $entry['ListTitle'], (int)$entry['id']];
			}

			return ['sql'=>$sql . 'LIMIT 10;', 'types'=>$types, 'values'=>$values];
		}

		public function SiblingsGoByNumber($args) {
			$site = $this->handler->abstractglobals->site ?? NULL;

			return is_object($site) && method_exists($site, 'SiblingsByNumber') && $site->SiblingsByNumber() && ctype_digit((string)$args['entry']['ListTitleSortKey']);
		}

			// GetSiblings()
			// Tests: ORMTest::testGetSiblings()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function GetSiblings($args) {
			$entry = $args['entry'];
			$parent = $args['parent'];
			
			$selects = $this->GetRecordTree_GetEntries_GetBaseSelect(['index'=>1, 'noassignment'=>1]);
			
			$siblings = [];
			$types = [
				'younger'=>'<',
				'older'=>'>',
			];
			
			foreach($types as $type_key => $type_operator) {
				$query = $this->SiblingsQuery(['entry'=>$entry, 'parent'=>$parent, 'operator'=>$type_operator, 'selects'=>$selects]);
				
				$fill_arrays_from_db_args = [
					'query'=>$query['sql'],
					'sqlbindstring'=>$query['types'],
					'recordvalues'=>$query['values'],
				];
				
				$type_siblings = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
				$type_siblings = $this->GetRecordTree_StructureChildRecords(['entrieslist'=>$type_siblings]);
				$type_siblings = $this->GetRecordTree_GetEntryChildRecords(['entrieslist'=>$type_siblings, 'notextbodies'=>1]);
				
				$siblings[$type_key] = $type_siblings;
			}
			
			$given_younger_siblings = $siblings['younger'];
			$given_younger_siblings_count = count($given_younger_siblings);
			$younger_siblings = [];
			
			for($i = $given_younger_siblings_count - 1; $i >= 0; $i--) {
				$younger_sibling = $given_younger_siblings[$i];
				$younger_siblings[] = $younger_sibling;
			}
			
			$siblings['younger'] = $younger_siblings;
			
			return $siblings;
		}
		
		public function GetRecordTree_GetEntryChildRecords_PostProcessing($args) {
			$table = $args['table'];
			$records = $args['records'];
			
			switch($table) {
				case 'TextBody':
					$record_count = count($records);
					for($i = 0; $i < $record_count; $i++) {
						$record = $records[$i];
						$record['FirstThousandCharacters'] = mb_substr($record['FirstThousandCharacters'], 0, -1);
						$records[$i] = $record;
					}
					break;
					
				case 'EventDate':
					$record_count = count($records);
					for($i = 0; $i < $record_count; $i++) {
						$record = $records[$i];
						$record_datetime = $record['EventDateTime'];
						$record_datetime_pieces = explode('-', $record_datetime);
						$year = $record_datetime_pieces[0];
		#				print("<!-- BT: New datetime!!!\n\n");
		#				print_r($year);
		#				print("-->");
						if((int)$year >= 3000) {
							$diff = $year - 3000;
							$real_year_number = 1000 - $diff;
							
							$bce_date = FALSE;
							if($real_year_number < 0) {
								$bce_date = TRUE;
							}
							
							$real_year = strval($real_year_number);
							
							if($bce_date) {
								$real_year = str_replace('-', '', $real_year);
							}
							
							if(strlen($real_year) < 4) {
						#		$real_year = '0' . $real_year;
							}
							
							if($bce_date) {
								$real_year = 'bce' . $real_year;
							}
							
							$record_datetime_pieces[0] = $real_year;
					
							$record['EventDateTime'] = implode('-', $record_datetime_pieces);
					#		print("<!-- BT: New datetime!!!\n\n");
					#		print_r($record);
					#		print_r(implode('-', $record_datetime_pieces));
					#		print("-->");
							$records[$i] = $record;
						}
					}
				#case 'Image':
		#			print("<!-- BT: IMAGE!\n\n");
		#			print_r($record);
		#			print("-->");
			#		$record['Title'] = '';
			#		$record['Description'] .= 'doo';
					break;
			}
			
			return $records;
		}
		
		public function GetRecordTree_GetEntryChildRecords($args) {
			$entries_list = $args['entrieslist'];
			$no_textbodies = $args['notextbodies'];
			$child_records = [];
			
			if(count($entries_list)) {
				$queries = [];
				$query_values = [];
				$query_bindstrings = [];
				
				$bindstring = '';
				
				$ids = [];
				foreach($entries_list as $entry) {
					$ids[] = $entry['id'];
					$bindstring .= 'i';
				}
				
				$question_marks = array_fill(0, count($entries_list), '?');
				$question_mark_string = implode(', ', $question_marks);
				
				$tables = $this->GetChildRecordTypes();
				
				foreach($tables as $table) {
					$config_table_name = $table . '_enabled';
					if($this->handler->abstractglobals->child_types->$config_table_name()) {
						$sql = 'SELECT ';
						
						if($table === 'TextBody' && $no_textbodies) {
							$sql .= 'id, substring(Text,1,1000) as FirstThousandCharacters, Language, WordCount, CharacterCount, Source, Entryid, OriginalCreationDate, LastModificationDate ';
						} else {
							$sql .= '* ';
						}
						
						$sql .= 'FROM ' . $table . ' WHERE Entryid IN(' . $question_mark_string . ')';
						
						$queries[$table] =  $sql;
					}
				}
				
				$queries['Associated'] = 'SELECT * FROM Association JOIN Entry ON Entry.id = Association.Entryid AND Entry.Publish = 1 WHERE ChosenEntryid IN(' . $question_mark_string . ') AND ' . AssociationTypes::CreditsSQL(['table'=>'Association']);
				$tables[] = 'Associated';
				
				$query_results = [];
				
				foreach ($queries as $table => $query) {
					$fill_arrays_from_db_args = [
						'query'=>$query,
						'sqlbindstring'=>$bindstring,
						'recordvalues'=>$ids,
					];
					
					$subtype = $no_textbodies && $table === 'TextBody' ? $table . '_short' : $table;
					
					if($this->handler->db_access->db_file_cache) {
						$db_file_cache_results = $this->handler->db_access->db_file_cache->ReadCache([
							'type'=>'ggcms_EntryChildRecords',
							'subtype'=>$subtype,
							'arguments'=>$ids,
						]);
					} else {
						$db_file_cache_results = FALSE;
					}
					
					if(is_array($db_file_cache_results)) {
						$query_results[$table] = $db_file_cache_results;
					} else {
						$query_results[$table] = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
						
						if($this->handler->db_access->db_file_cache) {
							if($table === 'Associated') {
								$field = 'ChosenEntryid';
							} else {
								$field = 'Entryid';
							}/*
							if($_GET['soybeans'] && $table === 'EntryTranslation') {
								print('huh');
								print($subtype);
								print_r($ids);
								print_r($query_results[$table]);
								print("<BR><BR>");
							}*/
							$this->handler->db_access->db_file_cache->WriteCache([
								'type'=>'ggcms_EntryChildRecords',
								'subtype'=>$subtype,
								'field'=>$field,
								'arguments'=>$ids,
								'data'=>$query_results[$table],
							]);
						}
					}
					
					$query_results[$table] = $this->GetRecordTree_GetEntryChildRecords_PostProcessing(['table'=>$table, 'records'=>$query_results[$table]]);
				}
			
				$query_results_by_entryid_and_table = [];
				
				foreach ($query_results as $table => $query_result) {
					$query_results_by_entryid_and_table[$table] = [];
					foreach ($query_result as $record_result) {
						$record_key = 'Entryid';
						
						if($table === 'Associated') {
							$record_key = 'ChosenEntryid';
						}
						
						if(!$query_results_by_entryid_and_table[$table][$record_result[$record_key]]) {
							$query_results_by_entryid_and_table[$table][$record_result[$record_key]] = [];
						}
						
						$query_results_by_entryid_and_table[$table][$record_result[$record_key]][] = $record_result;
					}
					
				}
				
				foreach ($entries_list as $entry) {
					foreach($tables as $table) {
						$entry[strtolower($table)] = $query_results_by_entryid_and_table[$table][$entry['id']];
					}

						//  What to read next is kept apart from who wrote it, and named only when there is some (J-46).

					$recommendations = AssociationTypes::Recommendations(['associations'=>$entry['association'] ?? []]);

					if(count($recommendations)) {
						$entry['recommendation'] = $recommendations;
						$entry['association'] = AssociationTypes::Credits(['associations'=>$entry['association']]);
					}
					
					$new_entries_list[] = $entry;
				}
				
#				print_r($new_entries_list);
				
				$entries_list = $new_entries_list;
			} else {
			#	print("GET ZERO ENTRY LIST ENTRIES!");
			}
			
			return $entries_list;
		}
		
		public function GetRecordTree_GetEntries_GetBaseSelect($args) {
			$index = $args['index'];
			
			if($args['list']) {
				$selects = $args['list'];
			} else {
				$selects = [];
			}
			
			$selects[] = 'Entry' . $index . '.id as Entry_' . $index . '_id';
			$selects[] = 'Entry' . $index . '.Title as Entry_' . $index . '_Title';
			$selects[] = 'Entry' . $index . '.Subtitle as Entry_' . $index . '_Subtitle';
			$selects[] = 'Entry' . $index . '.ListTitle as Entry_' . $index . '_ListTitle';
			$selects[] = 'Entry' . $index . '.ListTitleSortKey as Entry_' . $index . '_ListTitleSortKey';
			$selects[] = 'Entry' . $index . '.Code as Entry_' . $index . '_Code';
			$selects[] = 'Entry' . $index . '.ChildAdjective as Entry_' . $index . '_ChildAdjective';
			$selects[] = 'Entry' . $index . '.ChildNoun as Entry_' . $index . '_ChildNoun';
			$selects[] = 'Entry' . $index . '.ChildNounPlural as Entry_' . $index . '_ChildNounPlural';
			$selects[] = 'Entry' . $index . '.ChildAction as Entry_' . $index . '_ChildAction';
			$selects[] = 'Entry' . $index . '.GrandChildAdjective as Entry_' . $index . '_GrandChildAdjective';
			$selects[] = 'Entry' . $index . '.GrandChildNoun as Entry_' . $index . '_GrandChildNoun';
			$selects[] = 'Entry' . $index . '.GrandChildNounPlural as Entry_' . $index . '_GrandChildNounPlural';
			$selects[] = 'Entry' . $index . '.GrandChildAction as Entry_' . $index . '_GrandChildAction';
			$selects[] = 'Entry' . $index . '.Publish as Entry_' . $index . '_Publish';
			$selects[] = 'Entry' . $index . '.OriginalCreationDate as Entry_' . $index . '_OriginalCreationDate';
			$selects[] = 'Entry' . $index . '.LastModificationDate as Entry_' . $index . '_LastModificationDate';
			
			if(!$args['noassignment']) {
				$selects[] = 'Assignment' . $index . '.id as Assignment_' . $index . '_id';
				$selects[] = 'Assignment' . $index . '.Parentid as Assignment_' . $index . '_Parentid';
				$selects[] = 'Assignment' . $index . '.Childid as Assignment_' . $index . '_Childid';
			}
			
			if($args['association']) {
				$selects[] = 'Association' . $index . '.id as Association_' . $index . '_id';
				$selects[] = 'Association' . $index . '.ChosenEntryid as Association_' . $index . '_ChosenEntryid';
				$selects[] = 'Association' . $index . '.Entryid as Association_' . $index . '_Entryid';
			}
			
			return $selects;
		}
		
			// GetExistingEntryids()
			// Tests: ORMTest::testGetExistingEntryids()
			// Test file: tests/src/classes/Database/ORMTest.php
			// Which of these ids are entries on this site, published or not.

		public function GetExistingEntryids($args) {
			$ids = array_values(array_unique(array_map('intval', $args['ids'])));

			if(!count($ids)) {
				return [];
			}

			$entries = $this->handler->db_access->FillArraysFromDB([
				'query'=>'SELECT id FROM Entry WHERE id IN(' . implode(', ', array_fill(0, count($ids), '?')) . ')',
				'sqlbindstring'=>str_repeat('i', count($ids)),
				'recordvalues'=>$ids,
			]);

			return is_array($entries) ? array_map('intval', array_column($entries, 'id')) : [];
		}

			// GetLastChildid()
			// Tests: ORMTest::testGetLastChildid()
			// Test file: tests/src/classes/Database/ORMTest.php
			// The entry a parent's published children end with, in the order its page lists them; 0 for none.

		public function GetLastChildid($args) {
			$entries = $this->handler->db_access->FillArraysFromDB([
				'query'=>'SELECT Entry.id FROM Entry JOIN Assignment ON Assignment.Childid = Entry.id WHERE Assignment.Parentid = ? AND Entry.Publish = 1 ORDER BY Entry.ListTitleSortKey DESC, Entry.ListTitle DESC, Entry.Title DESC, Entry.id DESC LIMIT 1',
				'sqlbindstring'=>'i',
				'recordvalues'=>[(int)$args['parentid']],
			]);

			return (is_array($entries) && count($entries)) ? (int)$entries[0]['id'] : 0;
		}

			/*
				The importer's three questions of the database: which entries
				beneath a parent already carry a title, which entry a child
				record belongs to, and where in the tree an entry sits.

				The child record's table comes from the importer's own list of
				record types -- never from a file -- since a table name cannot
				be bound.
			*/

		public function GetChildEntriesTitled($args) {
			$sql = 'SELECT Entry.id, Entry.Title, Entry.Code FROM Entry JOIN Assignment ON Assignment.Childid = Entry.id WHERE Assignment.Parentid = ? AND Entry.Title = ? ORDER BY Entry.id';

			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>'is',
				'recordvalues'=>[(int)$args['parentid'], (string)$args['title']],
			];

			$entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);

			return is_array($entries) ? $entries : [];
		}

		public function GetChildRecordEntryid($args) {
			$type = $args['type'];

			if(!in_array($type, $this->GetChildRecordTypes(), TRUE)) {
				return 0;
			}

			$sql = 'SELECT Entryid FROM ' . $type . ' WHERE id = ?';

			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>'i',
				'recordvalues'=>[(int)$args['id']],
			];

			$records = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);

			return (is_array($records) && count($records)) ? (int)$records[0]['Entryid'] : 0;
		}

			/*
				What an import asks before it moves an entry: where the entry is
				filed now, whether one entry sits at or beneath another, and
				which entries a parent holds -- those with a given code, or all
				of them with the assignment that places each.
			*/

		public function GetEntryPlacements($args) {
			$sql = 'SELECT id, Parentid, Childid FROM Assignment WHERE Childid = ? ORDER BY id';

			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>'i',
				'recordvalues'=>[(int)$args['entryid']],
			];

			$placements = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);

			return is_array($placements) ? $placements : [];
		}

		public function IsEntryBeneath($args) {
			$current = (int)$args['entryid'];
			$ancestorid = (int)$args['ancestorid'];

			for($steps = 0; $current && $steps < 50; $steps++) {
				if($current === $ancestorid) {
					return TRUE;
				}

				$placements = $this->GetEntryPlacements(['entryid'=>$current]);

				$current = count($placements) ? (int)$placements[0]['Parentid'] : 0;
			}

			return FALSE;
		}

		public function GetChildEntriesCoded($args) {
			$sql = 'SELECT Entry.id, Entry.Title, Entry.Code FROM Entry JOIN Assignment ON Assignment.Childid = Entry.id WHERE Assignment.Parentid = ? AND Entry.Code = ? ORDER BY Entry.id';

			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>'is',
				'recordvalues'=>[(int)$args['parentid'], (string)$args['code']],
			];

			$entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);

			return is_array($entries) ? $entries : [];
		}

		public function GetChildEntryPlacements($args) {
			$sql = 'SELECT Entry.id, Entry.Code, Assignment.id AS Assignmentid FROM Entry JOIN Assignment ON Assignment.Childid = Entry.id WHERE Assignment.Parentid = ? ORDER BY Entry.id';

			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>'i',
				'recordvalues'=>[(int)$args['parentid']],
			];

			$entries = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);

			return is_array($entries) ? $entries : [];
		}

			/*
				The codes from the top of the tree down to the entry, which is
				the path modify.php is reached by: /spanish/lesson-3/ is
				['spanish', 'lesson-3'].  The master record is the top and is
				not part of any path.  An entry with several parents is placed
				by its first assignment.  NULL when it cannot be placed.
			*/

		public function GetEntryCodePath($args) {
			$entryid = (int)$args['entryid'];
			$masterid = (int)$args['masterid'];

			$codes = [];
			$seen = [];
			$current = $entryid;

			while($current && $current !== $masterid) {
				if(isset($seen[$current]) || count($codes) > 50) {
					return NULL;		# a loop in the tree
				}

				$seen[$current] = TRUE;

				$sql = 'SELECT Entry.Code, Assignment.Parentid FROM Entry LEFT JOIN Assignment ON Assignment.Childid = Entry.id WHERE Entry.id = ? ORDER BY Assignment.id LIMIT 1';

				$fill_arrays_from_db_args = [
					'query'=>$sql,
					'sqlbindstring'=>'i',
					'recordvalues'=>[$current],
				];

				$records = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);

				if(!is_array($records) || !count($records)) {
					return NULL;
				}

				array_unshift($codes, $records[0]['Code']);
				$current = (int)$records[0]['Parentid'];
			}

			return $codes;
		}

			/*
				Every address an entry answers at, each as GetEntryCodePath()
				gives its one: an entry filed under three parents has three.
				A branch that loops, or runs too deep, is left out.
			*/

		public function GetEntryCodePaths($args) {
			$entryid = (int)$args['entryid'];
			$masterid = (int)$args['masterid'];
			$seen = $args['seen'] ?? [];

			if(!$entryid || $entryid === $masterid) {
				return [[]];
			}

			if(isset($seen[$entryid]) || count($seen) > 10) {
				return [];
			}

			$seen[$entryid] = TRUE;

			$records = $this->handler->db_access->FillArraysFromDB([
				'query'=>'SELECT Entry.Code, Assignment.Parentid FROM Entry LEFT JOIN Assignment ON Assignment.Childid = Entry.id WHERE Entry.id = ? ORDER BY Assignment.id LIMIT 50',
				'sqlbindstring'=>'i',
				'recordvalues'=>[$entryid],
			]);

			$paths = [];

			foreach(is_array($records) ? $records : [] as $record) {
				foreach($this->GetEntryCodePaths(['entryid'=>$record['Parentid'], 'masterid'=>$masterid, 'seen'=>$seen]) as $path) {
					$path[] = $record['Code'];
					$paths[implode('/', $path)] = $path;
				}
			}

			return array_values($paths);
		}

			/*
				The deletes below write their own SQL, so they say for themselves
				what DBAccess's write functions say for everything else: that the
				page cache and the row cache now hold something that is gone.
				They used not to, and a deleted entry went on answering at its old
				address from its row-cached tree.
			*/

		public function MarkCachesDirty($args) {
			$this->handler->db_access->MarkPageCacheDirty($args);
			$this->handler->db_access->MarkRowCacheDirty($args);

			return TRUE;
		}

			// DeleteEntry()
			// Tests: ORMTest::testDeletesMarkTheCachesDirty()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function DeleteEntry($args) {
			$entry = $args['entry'];
			
			$this->MarkCachesDirty(['type'=>'Entry', 'where'=>['id'=>$entry['id']]]);
			
			$sql = 'DELETE FROM Entry WHERE id = ?;';
			$sql_bind_string = 'i';
			$record_values = [$entry['id']];
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$record_values,
			];
			
			return $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
		}
		
		/*
			An entry is joined to its parent by an Assignment row, which is not
			one of the child record types, so DeleteChildRecordsForUpdate() never
			reached it.  Deleting an entry therefore left the link behind,
			pointing at an id that no longer existed.

			Harmless to read -- every query joins Entry, so an orphan matches
			nothing -- but it accumulates, and a row that refers to nothing is a
			lie the next person has to work out.
		*/

		public function DeleteAssignment($args) {
			$entry = $args['entry'];
			
			$this->MarkCachesDirty(['type'=>'Assignment', 'where'=>['Childid'=>$entry['id']]]);
			
			$sql = 'DELETE FROM Assignment WHERE Childid = ?;';
			$sql_bind_string = 'i';
			$record_values = [$entry['id']];
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$record_values,
			];
			
			return $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
		}
		
		/*
			An Association row belongs to the entry that made it (Entryid), so
			DeleteChildRecordsForUpdate() takes those away with the entry.  The
			rows other entries made pointing AT this one (ChosenEntryid) stayed
			behind.

			Not harmless, unlike an orphaned Assignment: the other entry still
			loads the association, asks for the parents of an entry that has
			no Assignment any more, and its Edit form fataled on count(null).
		*/

			//  What DeleteChosenAssociations() is about to remove, read first so the Backup stage can file it.

		public function GetChosenAssociations($args) {
			$fill_arrays_from_db_args = [
				'query'=>'SELECT * FROM Association WHERE ChosenEntryid = ?',
				'sqlbindstring'=>'i',
				'recordvalues'=>[(int)$args['entry']['id']],
			];

			return $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
		}

			// DeleteChosenAssociations()
			// Tests: ORMTest::testDeleteChosenAssociationsMarksTheEntriesThatMadeThem()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function DeleteChosenAssociations($args) {
			$entry = $args['entry'];

			$this->MarkCachesDirty(['type'=>'Association', 'where'=>['ChosenEntryid'=>$entry['id']]]);

			if($this->handler->db_access->db_file_cache) {
				foreach($this->GetChosenAssociations(['entry'=>$entry]) as $association) {
					if(!empty($association['Entryid'])) {		# the entry that made it has it in its own cached rows
						$this->MarkCachesDirty(['type'=>'Association', 'where'=>['Entryid'=>$association['Entryid']]]);
					}
				}
			}

			$sql = 'DELETE FROM Association WHERE ChosenEntryid = ?;';
			$sql_bind_string = 'i';
			$record_values = [$entry['id']];

			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>$record_values,
			];

			return $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
		}

		public function DeleteChildRecords($args) {
			$entry = $args['parent'];
			$record_type = $args['recordtype'];
			$record_ids_to_keep = $args['recordidstokeep'];
			
			$this->MarkCachesDirty(['type'=>$record_type, 'where'=>['Entryid'=>$entry['id']]]);
			
			if($record_type == 'Association') {
				$sql = 'DELETE Association FROM ' . $record_type;
				$sql .= ' LEFT JOIN Entry ON Entry.id = Association.Entryid ';
				
				$sql .= ' WHERE ChosenEntryid = ? ';
				$sql .= ' AND Entry.id IS NULL ';
				$sql_bind_string = 'i';
				
				$fill_arrays_from_db_args = [
					'query'=>$sql,
					'sqlbindstring'=>$sql_bind_string,
					'recordvalues'=>[$entry['id']],
				];
				
				if(!empty($this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args)['line'])) {
					return FALSE;
				}
			}
			
			$sql = 'DELETE FROM ' . $record_type;
			
			$sql .= ' WHERE Entryid = ?';
			
			if(count($record_ids_to_keep)) {
				$sql .= ' AND id NOT IN (' ;
				
				$sql .= implode(', ', array_fill(0, count($record_ids_to_keep), '?'));
			
				$sql .= ')';
				
				$sql_bind_string = str_repeat('i', 1 + count($record_ids_to_keep));
			} else {
				$sql_bind_string = 'i';
			}
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>array_merge([$entry['id']], $record_ids_to_keep),
			];
			
			if(!empty($this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args)['line'])) {
				return FALSE;
			}
			
			return TRUE;
		}
		
		public function GetLastChildAdded($args) {
			$entry = $args['entry'];
			$where = $args['where'];
			
			$sql = 'SELECT Entry.* FROM Entry ';
			$sql .= 'JOIN Assignment ON Parentid = ? and Childid = Entry.id ';
			
			if($where) {
				$sql .= 'WHERE ' . $where . ' ';
			} else {
				$sql .= 'WHERE Entry.Publish = 1 ';
			}
			
			$sql .= 'ORDER BY Entry.OriginalCreationDate DESC LIMIT 1';
			
			$sql_bind_string = 'i';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>[$entry['id']],
			];
			
			$results = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			if($results) {
				return $results[0];
			}
			
			return FALSE;
		}
		
			// GetLastChildEdited()
			// Tests: ORMTest::testGetLastChildEditedReadsTheEntryAlone()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function GetLastChildEdited($args) {
			$entry = $args['entry'];
			$where = $args['where'];
			
			$sql = 'SELECT Entry.* FROM Entry ';
			$sql .= 'JOIN Assignment ON Parentid = ? and Childid = Entry.id ';
			
			if($where) {
				$sql .= 'WHERE ' . $where . ' ';
			} else {
				$sql .= 'WHERE Entry.Publish = 1 ';
			}
			
			$sql .= 'ORDER BY Entry.LastModificationDate DESC LIMIT 1';
			
			$sql_bind_string = 'i';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$sql_bind_string,
				'recordvalues'=>[$entry['id']],
			];
			
			$results = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			if($results) {
				return $results[0];
			}
			
			return FALSE;
		}
		
		public function GetTagCounts($args) {
			$tags = $args['tags'];
			
			if($tags && count($tags)) {
				$sql = 'SELECT DISTINCT Tag, Count(Tag.id) AS Count ';
				$sql .= 'FROM Tag ';
				$sql .= 'WHERE Tag.Tag IN(';
	
				$question_marks = array_fill(0, count($tags), '?');
				$question_mark_string = implode(', ', $question_marks);
				$sql .= $question_mark_string;
				
				$sql .= ') ';
				$sql .= 'GROUP BY Tag.Tag ';
				$sql .= 'ORDER BY Tag.Tag;';
				
				$sql_bind_string = str_repeat('s', count($tags));
				
				$sql_args = [];
				
				foreach($tags as $tag) {
					$sql_args[] = $tag;
				}
				
				$fill_arrays_from_db_args = [
					'query'=>$sql,
					'sqlbindstring'=>$sql_bind_string,
					'recordvalues'=>$sql_args,
				];
				
				$tag_counts = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
				
				$tag_counts_hash = [];
				
			#	print_r($tag_counts);
				
				foreach($tag_counts as $tag_count) {
					$tag_counts_hash[$tag_count['Tag']] = $tag_count['Count'];
				}
				
				return $tag_counts_hash;
			}
			
			return [];
		}
		
			// buildRecordTreeForEntryids()
			// Tests: ORMTest::testBuildRecordTreeForEntryidsOfNothing()
			// Test file: tests/src/classes/Database/ORMTest.php
		public function buildRecordTreeForEntryids($args) {
			$entry_ids = $args['entryids'];
			
			if(!$entry_ids) {
				return [];
			}
			
			$max = $this->handler->globals->buildRecordTreeForEntryid_MaxDepth();
			
			$sql = 'SELECT ';
			
			for($i = 1; $i <= $max; $i++) {
				$sql .= 'Entry' . $i . '.id AS Entry' . $i . '_id, ';
				$sql .= 'Entry' . $i . '.Code AS Entry' . $i . '_Code, ';
				$sql .= 'Entry' . $i . '.Title AS Entry' . $i . '_Title, ';
				
				$sql .= 'Assignment' . $i . '.id AS Assignment' . $i . '_id';
				
				if($i !== $max) {
					$sql .= ',';
				}
				$sql .= ' ';
			}
			
			$sql .= 'FROM Entry Entry1 ';
			$sql .= 'LEFT JOIN Assignment Assignment1 ON Assignment1.Childid = Entry1.id ';
			
			#$sql .= 'SELECT Entry1.id as Entry1_id, Entry1.Code, Entry1.Title, Assignment1.Parentid, ';
			#$sql .= 'Entry2.id as Entry2_id, Entry2.Code, Entry2.Title, Assignment2.Parentid ';
			#$sql .= 'FROM Entry Entry1 ';
			#$sql .= 'LEFT JOIN Assignment Assignment1 ON Assignment1.Childid = Entry1.id ';
			
			
			for($i = 2; $i <= $max; $i++) {
				$previous = $i - 1;
				
			#	$sql .= 'LEFT JOIN Entry Entry2 ON Entry2.id = Assignment1.Parentid ';
			#	$sql .= 'LEFT JOIN Assignment Assignment2 ON Assignment2.Childid = Entry2.id ';
				
				$sql .= 'LEFT JOIN Entry Entry' . $i . ' ON Entry' . $i . '.id = Assignment' . $previous . '.Parentid ';
				$sql .= 'LEFT JOIN Assignment Assignment' . $i . ' ON Assignment' . $i . '.Childid = Entry' . $i . '.id ';
			}
			
			$sql .= 'WHERE Entry1.id IN (' . implode(', ', array_fill(0, count($entry_ids), '?')) . ')';
			
			$bindstring = implode('', array_fill(0, count($entry_ids), 's'));
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>$bindstring,
				'recordvalues'=>$entry_ids,
			];
			
			$record_list = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			$good_records = [];
			
			for($i = 0; $i < count($record_list); $i++) {
				$record_set = $record_list[$i];
				
				$good_record_set = $this->buildRecordSetFromResults(['record_set'=>$record_set]);
				
				$good_records[] = $good_record_set;
			}
			
		#	print("<PRE>");
		#	print_r($record_list);
		#	print_r($good_records);
		#	print("</PRE>");
			
			return $good_records;
		}
		
		public function buildRecordSetFromResults($args) {
			$record_set = $args['record_set'];
			
			$good_set = [];
			$max = $this->handler->globals->buildRecordTreeForEntryid_MaxDepth();
			
			for($i = 1; $i <= $max; $i++) {
				$entry_key = 'Entry' . $i;
				if($record_set[$entry_key . '_id']) {
					$assignment_key = 'Assignment' . $i;
					
					$new_entry = [
						'id'=>$record_set[$entry_key . '_id'],
						'Code'=>$record_set[$entry_key . '_Code'],
						'Title'=>$record_set[$entry_key . '_Title'],
						'Assignmentid'=>$record_set[$assignment_key . '_id'],
					];
					
					$good_set[] = $new_entry;
				}
			}
			
			return $good_set;
		}
		
		public function getPrimaryChildren() {
			$sql = '';
			$sql .= 'SELECT Entry.* ';
			$sql .= 'FROM Entry ';
			$sql .= 'JOIN Assignment ON Assignment.Childid = Entry.id ';
			$sql .= 'JOIN Entry Parent ON Parent.id = Assignment.Parentid ';
			$sql .= 'JOIN Assignment ParentAssignment ON ParentAssignment.Parentid = Parent.id AND ParentAssignment.Childid = 0 ';
			$sql .= 'ORDER BY ListTitleSortKey ';
			
			$fill_arrays_from_db_args = [
				'query'=>$sql,
				'sqlbindstring'=>'',
				'recordvalues'=>[],
			];
			
			$primary_children = $this->handler->db_access->FillArraysFromDB($fill_arrays_from_db_args);
			
			return $primary_children;
		}
	}

?>