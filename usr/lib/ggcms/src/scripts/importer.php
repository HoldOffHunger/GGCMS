<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		To keep copies of the save belt's intermediate stages, enable
		AbstractGlobals::SaveBeltKeepsStages(). Locally, use the machine
		setting save-belt-keep-stages in GGCMS_CONFIG_DIR, or set
		GGCMS_SAVE_BELT_KEEP_STAGES=1 for the PHP process.

		Imports a file of records: new entries, changes to old ones, and
		deletions, every one of them through the belt modify.php uses -- see
		traits/scripts/ChangeRecords.php and traits/scripts/ImportRecords.php.

		The page is the manual.  From a shell, the same script is reached by
		cli/scripts/internal/entries/import_entries.php.

			display   the manual, and the form
			Fields    a table's columns, as JSON, for the header builder
			Preview   the file run with the belt stopped at Prepare: a report, nothing written
			Import    the file run for real: a report of what each row did
	*/

		// Guarded so that userstatus.php, already wearing some of these, can load the belt too (J-313)
	foreach(['DBFunctions', 'SimpleErrors', 'SimpleForms', 'SimpleImages', 'SimpleLanguages', 'SimpleLookupLists', 'SimpleORM', 'UserAccounts', 'ChangeRecords', 'ImportRecords'] as $trait) {
		if(!trait_exists($trait, FALSE)) {
			ggreq('traits/scripts/' . $trait . '.php');
		}
	}

	class importer extends basicscript {
						// Traits
						// ---------------------------------------------

		use DBFunctions;
		use SimpleErrors;
		use SimpleForms;
		use SimpleImages;
		use SimpleLanguages;
		use SimpleLookupLists;
		use UserAccounts;
		use ImportRecords;

		use SimpleORM, ChangeRecords {
			ChangeRecords::updateFileName insteadof SimpleORM;
			ChangeRecords::startsWith insteadof SimpleORM;
		}

		public $import_tables;
		public $import_formats;
		public $import_fields;
		public $import_token;
		public $import_upload_error;
		public $import_constructor_args;
		public $header_title_text;
		
			/*
				The args this request's format built this script with, kept: every
				rider is built from a copy of them, as a script for a request of
				its own would be.  HTML builds its own list rather than asking
				SetScriptConstructorArgs(), so they are taken here, where both
				arrive.
			*/
		
		public function __construct($args) {
			$this->import_constructor_args = $args;
			
			parent::__construct($args);
		}

						// Security Data
						// ---------------------------------------------

			/*
				An administrator's tool.  It sets Code and Publish, deletes
				entries by the hundred, and puts files on the server; the
				belt's isUserAdmin() checks would refuse a reader those field
				by field, but a reader has no business with a mass delete.
			*/

		public function IsSecure() {
			return TRUE;
		}

		public function RequiresLogin() {
			return TRUE;
		}

		public function AdminOnly() {
			return TRUE;
		}

						// The Manual
						// ---------------------------------------------

		public function display() {
			$this->SetOrmBasics();

			if(!$this->ValidateOrm()) {
				return FALSE;	# 404
			}

			$this->header_title_text = $this->master_record['Title'];
			$this->import_tables = array_keys($this->ImportTables());
			$this->import_formats = (new ImportFile())->Formats();

			return TRUE;
		}

			/*
				importer.json?action=Fields&table=Tag -- what the header builder
				asks when a table is chosen.  The JSON format prints the
				script's record_to_use, so that is what this sets.
			*/

		public function Fields() {
			$table = $this->ImportTableName(['table'=>(string)$this->Param('table')]);

			if(!$table) {
				$this->import_fields = ['error'=>'No such table.'];
				return TRUE;
			}

			$fields = $this->ImportTableFields(['table'=>$table]);

			$this->import_fields = [
				'table'=>$table,
				'fields'=>$fields,
				'header'=>implode("\t", array_keys($fields)),
			];

			return TRUE;
		}

		public function SetRecordToUseForMetadata() {
			if($this->import_fields) {
				return $this->import_fields;
			}

			return parent::SetRecordToUseForMetadata();
		}

						// Preview and Import
						// ---------------------------------------------

		public function Preview() {
			return $this->ImportFromRequest(['apply'=>FALSE]);
		}

		public function Import() {
			return $this->ImportFromRequest(['apply'=>TRUE]);
		}

		public function ImportFromRequest($args) {
			set_time_limit(0);

			if(!$this->display()) {
				return FALSE;
			}

			$upload = $this->ImportUploadedFile(['name'=>'ImportFile']);

			if($upload === NULL && strlen((string)$this->Param('ImportText'))) {
				$upload = ['content'=>(string)$this->Param('ImportText'), 'name'=>''];
			}

			$images = $this->ImportUploadedFile(['name'=>'ImportImages']);

				//  Import from a preview: the same files, kept under a token rather than sent twice.

			if($upload === NULL && strlen((string)$this->Param('ImportToken'))) {
				$kept = $this->ImportKeptFiles(['token'=>(string)$this->Param('ImportToken')]);

				if($kept) {
					$upload = $kept['upload'];
					$images = $kept['images'];
				}
			}

			if($upload === NULL) {
				$this->import_upload_error = $this->import_upload_error ? $this->import_upload_error : 'Choose a file, or paste one, to import.';
				return TRUE;
			}

			if(!$args['apply']) {
				$this->import_token = $this->ImportKeepFiles(['upload'=>$upload, 'images'=>$images]);
			}

			$this->RunImport([
				'content'=>$upload['content'],
				'name'=>$upload['name'],
				'imagezip'=>$images ? $images['content'] : '',
				'table'=>(string)$this->Param('ImportTable'),
				'apply'=>$args['apply'],
				'limit'=>(int)$this->Param('ImportLimit'),
				'keepcache'=>(string)$this->Param('ImportKeepCache') === '1',	# import_entries.php --keep-cache; the page's own form never sends it
			]);

			if($args['apply'] && strlen((string)$this->Param('ImportToken'))) {
				$this->ImportForgetFiles(['token'=>(string)$this->Param('ImportToken')]);
			}

			return TRUE;
		}

			/*
				An uploaded file's content.  Only a file PHP received in this
				request, or one the shell staged and CLIHandler vouches for, is
				read: a path in a form field is never opened.
			*/

		public function ImportUploadedFile($args) {
			$name = $args['name'];

			if(!isset($_FILES[$name]) || !is_array($_FILES[$name])) {
				return NULL;
			}

			$file = $_FILES[$name];

			if(is_array($file['tmp_name'])) {
				return NULL;
			}

			if((int)$file['error'] === UPLOAD_ERR_NO_FILE) {
				return NULL;
			}

			if((int)$file['error'] !== UPLOAD_ERR_OK) {
				$this->import_upload_error = 'The upload of ' . $file['name'] . ' failed (PHP upload error ' . (int)$file['error'] . '); a file over upload_max_filesize is the usual reason.';
				return NULL;
			}

			if(!is_uploaded_file($file['tmp_name']) && !$this->handler->IsCLIUpload(['file'=>$file['tmp_name']])) {
				return NULL;
			}

			return [
				'content'=>(string)file_get_contents($file['tmp_name']),
				'name'=>(string)$file['name'],
			];
		}

			/*
				A preview's files, kept for the Import button that follows it.
				The token is the SHA-256 of what was kept, and the only thing
				the form carries; a token that names nothing kept, or names a
				file whose content no longer hashes to it, is no token.
			*/

		public function ImportKeptPath($args) {
			return sys_get_temp_dir() . '/ggcms-import-' . $args['token'] . '.json';
		}

		public function ImportKeepFiles($args) {
			$kept = json_encode([
				'upload'=>['content'=>base64_encode($args['upload']['content']), 'name'=>$args['upload']['name']],
				'images'=>$args['images'] ? ['content'=>base64_encode($args['images']['content']), 'name'=>$args['images']['name']] : NULL,
			]);

			$token = hash('sha256', $kept);

			if(file_put_contents($this->ImportKeptPath(['token'=>$token]), $kept) === FALSE) {
				return '';
			}

			return $token;
		}

		public function ImportKeptFiles($args) {
			$token = $args['token'];

			if(!preg_match('/^[0-9a-f]{64}$/', $token)) {
				return NULL;
			}

			$kept = @file_get_contents($this->ImportKeptPath(['token'=>$token]));

			if($kept === FALSE || !hash_equals($token, hash('sha256', $kept))) {
				return NULL;
			}

			$decoded = json_decode($kept, TRUE);

			return [
				'upload'=>['content'=>base64_decode($decoded['upload']['content']), 'name'=>$decoded['upload']['name']],
				'images'=>$decoded['images'] ? ['content'=>base64_decode($decoded['images']['content']), 'name'=>$decoded['images']['name']] : NULL,
			];
		}

		public function ImportForgetFiles($args) {
			if(preg_match('/^[0-9a-f]{64}$/', $args['token']) && is_file($this->ImportKeptPath(['token'=>$args['token']]))) {
				unlink($this->ImportKeptPath(['token'=>$args['token']]));
			}

			return TRUE;
		}

				// ** HTML FORMAT DATA ** //

		public function GetHTMLFormatData_Title() {
			return 'Importer';
		}
	}

		/*
			One entry's ride on the belt.  ImportRider() builds one of these
			for every entry an import touches, the way the format builds a
			script for every request, and runs one of its verbs.  It wears
			exactly what modify.php wears, so that what it does to an entry is
			what modify.php does.
		*/

	class importerrow extends basicscript {
		use DBFunctions;
		use SimpleErrors;
		use SimpleForms;
		use SimpleImages;
		use SimpleLanguages;
		use SimpleLookupLists;
		use UserAccounts;

		use SimpleORM, ChangeRecords {
			ChangeRecords::updateFileName insteadof SimpleORM;
			ChangeRecords::startsWith insteadof SimpleORM;
			ChangeRecords::DeleteChildRecordsForUpdate_OnForm as ChangeRecordsOnForm;
			ChangeRecords::SaveRecordFromQuery_Image as ChangeRecordsSaveImage;
			SimpleORM::SaveRecordFromQuery_Base as SimpleORMSaveRecord;
		}

		public $ride_results;
		public $import_removes = [];
		public $import_touched;
		public $import_unmade_recommendations = 0;

			// The form posts all children back, but an in-place import saves only
			// the child types it changes. Even a no-op UPDATE stamps their dates.

		public function ImportKeepsChildType($args) {
			return $this->import_touched !== NULL && $this->UpdatesInPlace()
				&& array_key_exists($args['type'], $this->GetStandardChildRecordTypes())
				&& !isset($this->import_touched[$args['type']]);
		}

		public function RecordTypesForBackup() {
			return array_filter($this->GetRecordTypes(), function($type) {
				return !$this->ImportKeepsChildType(['type'=>$type]);
			}, ARRAY_FILTER_USE_KEY);
		}

		public function SaveRecordFromQuery_Base($args) {
			if($this->ImportKeepsChildType(['type'=>$args['objecttype']])) {
				return TRUE;
			}

			return $this->SimpleORMSaveRecord($args);
		}

		public function SaveRecordFromQuery_Image() {
			if($this->ImportKeepsChildType(['type'=>'Image'])) {
				return TRUE;
			}

			return $this->ChangeRecordsSaveImage();
		}

		public $import_exact_text = [];
		public $import_exact_side_effects;

		public function FinishExactTextImportPreparation() {
			if(!$this->RestorePreparedImportTextBody()) {
				return FALSE;
			}
			if($this->import_exact_side_effects) {
				$changes = ($this->import_exact_side_effects)($this);
				if($changes) {
					$this->errors[] = array_merge(['Exact TextBody update refused during apply:'], $changes);
					return FALSE;
				}
			}
			return TRUE;
		}

		private function RestorePreparedImportTextBody() {
			$prepared = $this->textbody;
			if(!$prepared || !$this->import_exact_text) {
				return $prepared;
			}

			$old = array_column($this->entry_unset['textbody'], 'Text', 'id');
			$matched = [];
			foreach($prepared as $index => $record) {
				$id = $record['id'];
				if(!isset($this->import_exact_text[$id])) {
					continue;
				}
				$exact = $this->import_exact_text[$id];
				if(!isset($old[$id]) || !hash_equals($exact['hash'], hash('sha256', $old[$id]))) {
					$this->errors[] = ['Exact TextBody ' . $id . ' refused: the current body changed before save preparation.'];
					return FALSE;
				}
				$prepared_comparison = $this->ExactTextComparison($record['Text']);
				if($prepared_comparison === NULL || $prepared_comparison !== $this->ExactTextComparison($exact['text'])) {
					$this->errors[] = ['Exact TextBody ' . $id . ' refused: preparation changed more than line endings, outer whitespace, paragraph padding or Unicode entity representation.'];
					return FALSE;
				}
				$prepared[$index]['Text'] = $exact['text'];
				$prepared[$index]['CharacterCount'] = strlen($exact['text']);
				$matched[$id] = TRUE;
			}
			if(count($matched) !== count($this->import_exact_text)) {
				$this->errors[] = ['One or more exact TextBody records did not survive the regular save preparation.'];
				return FALSE;
			}
			return $this->textbody = $prepared;
		}

		private function ExactTextComparison($text) {
			$text = trim(str_replace(["\r\n", "\r"], "\n", $text), " \t\n");
			// The normal preparer also trims padding inside bare paragraph tags.
			// Do not fold padding inside literal blocks, comments or tag attributes.
			$paragraph_padding = <<<'REGEX'
~<!--.*?(?:-->|$)(*SKIP)(*F)|<(pre|script|style|textarea)\b[^>]*>.*?(?:</\1\s*>|$)(*SKIP)(*F)|(<p>)[ \t]+|[ \t]+(</p>)|<[a-z!/?](?:[^"'<>]++|"[^"]*"|'[^']*')*>(*SKIP)(*F)~is
REGEX;
			$text = preg_replace($paragraph_padding, '$2$3', $text);
			if($text === NULL) {
				return NULL;
			}
			return preg_replace_callback('/&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]+);/i', static function($match) {
				$value = html_entity_decode($match[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
				return preg_match('/^[^\x00-\x7f]+$/D', $value) ? $value : $match[0];
			}, $text);
		}

			/*
				Remove leaves alone a type the site's form does not show, so an
				Update cannot wipe what nobody saw.  A record the import file
				deletes by its id was seen: that type is on the form for this
				ride.  Without this, a WordPiece delete reported "Deleted" and
				kept the row, since EarthFluent's form has no WordPiece (17
				November 2026, the Russian and Polish aspect corrections).
			*/

		public function DeleteChildRecordsForUpdate_OnForm($args) {
			if($this->ImportKeepsChildType($args)) {
				return FALSE;
			}

			if(in_array($args['type'], $this->import_removes, TRUE)) {
				return TRUE;
			}

			return $this->ChangeRecordsOnForm($args);
		}

			/*
				The entry as modify.php's Edit() reads it for its form, and no
				further: no blank rows filled in, nothing about the last edit.
			*/

		public function ImportReadForEdit() {
			$this->SetOrmBasics();

			if(!$this->ValidateOrm()) {
				return FALSE;
			}

			$this->FormatEntryInformation();

			if(!$this->canUserAccess()) {
				return FALSE;
			}

			$this->SetEntryFromCode();
			$this->OrderAndFillChildRecords();
			$this->SetAssociationRecords();
			$this->FormatDates();

			return TRUE;
		}

			/*
				The entry moved beneath the entry target-parent names, the way
				transfer.php moves one: the assignment that places it is pointed
				at its new parent, and everything beneath it comes along.  The
				old path is reserved first.  The reservation also keeps each
				child's old path, and takes the children from $this->children,
				which nothing on this ride has filled, so they are read first.

				ImportMovePlan() has already asked whether the move may be made.
			*/

		public function ImportMoveEntry() {
			$this->SetOrmBasics();

			if(!count($this->object_list) || !$this->ValidateOrm()) {
				return FALSE;
			}

			$this->FormatEntryInformation();

			if(!$this->canUserAccess()) {
				return FALSE;
			}

			$target_parent = (int)$this->Param('target-parent');
			$assignment = $this->entry['assignment'][0];

			if(!$target_parent || !$assignment['id']) {
				return FALSE;
			}

			$this->SetChildrenForReservation();

			$this->BackupEntryCodeReservation(['entry'=>$this->entry, 'old_entry'=>$this->entry, 'record_list'=>$this->record_list]);

			$assignment['Parentid'] = $target_parent;

			$update_results = $this->handler->db_access->UpdateRecord([
				'type'=>'Assignment',
				'update'=>$assignment,
				'where'=>[
					'id'=>$assignment['id'],
				],
			]);

			if(!empty($update_results['line'])) {
				return FALSE;
			}

			return TRUE;
		}
	}

?>
