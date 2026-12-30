<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('scripts/view.php');
	
	class suggest extends view {
		const SUGGESTION_TYPES = ['URL'];
		
		public $suggestion_definition;
		public $suggestion_record;
		public $suggestion;
		public $suggestion_refused;
		public $suggestionexplanation;
		public $suggestiontype;
		
		
						// Security Data
						// ---------------------------------------------
		
		public function IsSecure() {
			return TRUE;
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
			
			$this->SetSuggestion();
			
				// J-283: no links or addresses on blocked domains, .xyz to begin with
			$blocked_domains = new BlockedDomains(['globals'=>$this->handler->globals]);
			$blocked_found = $blocked_domains->FindBlockedDomains($this->suggestion . "\n" . $this->suggestionexplanation);
			if(count($blocked_found)) {
				$this->suggestion_refused = $blocked_domains->RefusalMessage($blocked_found);
				return TRUE;
			}
			
			if(strlen($this->suggestion) > 0 && strlen($this->suggestiontype) > 0) {
				// make suggestion record
				
				$user_id = $this->handler->authentication->user_session['User.id'];
				
				if($user_id && $this->entry['id']) {
					$suggestion_create_args = [
						'type'=>'Suggestion',
						'definition'=>[
							'Userid'=>$user_id,
							'Entryid'=>$this->entry['id'],
							'Suggestion'=>$this->suggestion,
							'Explanation'=>$this->suggestionexplanation,
							'SuggestionType'=>$this->suggestiontype,
							'IPAddress'=>$this->handler->authentication->LoginAttempt_ClientAddress(),
						],
					];
					
					$this->suggestion_definition = $suggestion_create_args;
					$this->suggestion_record = $this->handler->db_access->CreateRecord($suggestion_create_args);
				}
			}
			
			return TRUE;
		}
		
		public function SetSuggestion() {
			$this->suggestion = $this->Param('suggestion');
			$this->suggestionexplanation = $this->Param('suggestionexplanation');
			$this->suggestiontype = $this->Param('suggestiontype');
			
				// J-313: only what this page's form offers.  A suggested tag has rules and a daily limit of its own, in user-tags.php
			if(!in_array($this->suggestiontype, self::SUGGESTION_TYPES, TRUE)) {
				$this->suggestiontype = '';
			}
			
			return TRUE;
		}
	}

?>