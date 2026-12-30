<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('traits/scripts/DBFunctions.php');
	ggreq('traits/scripts/SimpleErrors.php');
	ggreq('traits/scripts/SimpleForms.php');
	ggreq('traits/scripts/SimpleLookupLists.php');
	ggreq('traits/scripts/SimpleORM.php');
	ggreq('traits/scripts/SimpleSocialMedia.php');

	class searchlink extends basicscript {
						// Traits
						// ---------------------------------------------
		
		use DBFunctions;
		use SimpleErrors;
		use SimpleForms;
		use SimpleLookupLists;
		use SimpleORM;
		use SimpleSocialMedia;
		
		public $search_results_count;
		public $entries;
		public $search_term_pieces;
		public $search_term;
		public $orm_search;
		public $search_results;
		
						// Security Data
						// ---------------------------------------------
		
		public function IsSecure() {
			return FALSE;
		}
		
		public function RequiresLogin() {
			return FALSE;
		}
		
						// View Functionality
						// ---------------------------------------------
		
		public function display() {
			$this->SetORMBasics();
			$this->SetRecordTree();
			
			if(!$this->ValidateOrm()) {
				return FALSE;	# 404
			}
			
			$this->SetEntryChildRecordStats([]);
			
			$this->SetSearchTerm();
			
			if($this->search_term) {
				$this->SetORMSearch();
				$this->PerformSearch();
				$search_results_count = count($this->search_results);
				$this->search_results_count = $search_results_count;
				if($this->search_results) {
					if($search_results_count) {
						$this->SetSearchEntries();
						$this->SetSearchEntryChildRecords();
						$this->SetEntryParents();
						$this->FormatSearchTermInput();
					}
				}
			}
			
			return TRUE;
		}
		
		public function SetSearchEntryChildRecords() {
			return $this->entries = $this->GetChildRecords(['entries'=>$this->entries]);
		}
		
		public function SetEntryParents() {
			foreach($this->entries as $entry_key => $entry) {
				$this->entries[$entry_key]['parents'] = $this->GetEntryParents(['entry'=>$entry])['parents'];
			}
			
			return TRUE;
		}
		
		public function FormatSearchTermInput() {
			$search_term = $this->search_term;
			$search_term_pieces = explode(' ', $search_term);
			
			foreach($search_term_pieces as $search_term_piece_key => $search_term_piece) {
				$search_term_pieces[$search_term_piece_key] = trim($search_term_pieces[$search_term_piece_key]);
				
				if(!$search_term_pieces[$search_term_piece_key]) {
					unset($search_term_pieces[$search_term_piece_key]);
				}
			}
			
			return $this->search_term_pieces = $search_term_pieces;
		}
		
		public function SetSearchTerm() {
			$this->search_term = $this->Param('search');
			
			return TRUE;
		}
		
		public function SetORMSearch() {
			ggreq('classes/Database/ORMSearchURL.php');
			
			return $this->orm_search = new ORMSearchURL(['dbaccessobject'=>$this->handler->db_access]);
		}
		
		public function PerformSearch() {
			return $this->search_results = $this->orm_search->Search([
				'url'=>$this->search_term,
			]);
		}
		
		public function SetSearchEntries() {
			$search_results_count = count($this->search_results);
			
			$search_results = $this->search_results;
			$entry_ids = [];
			
			for($i = 0; $i < $search_results_count; $i++) {
				$search_result = $search_results[$i];
				
				$entry_ids[] = $search_result['Entryid'];
			}
			
			$get_record_where = [
				'type'=>'Entry',
				'definition'=>[
					'RAW'=>[
						'id'=>[
							'IN',
							'(' . implode(',', array_map('intval', $entry_ids)) . ')',	# cast: a RAW condition is SQL text and can't carry a binding (J-420)
						],
					],
				],
				'limit'=>count($entry_ids),
			];
			
			return $this->entries = $this->handler->db_access->GetRecords($get_record_where);
		}
	}

?>