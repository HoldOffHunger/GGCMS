<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require(GGCMS_DIR . 'scripts/view.php');

	class register extends view {
		use DBFunctions;
		use SimpleForms;
		use SimpleORM;
		
		public $redirect_script;
		
			// Security Data
		
		public function IsSecure() {
			return TRUE;
		}
		
		public function RequiresLogin() {
			return FALSE;
		}
		
			// Login
			//
			// Just show the login screen, i.e., username/password.
			//
			// ---------------------------------------------
		
		public function Display() {
			$this->SetORMBasics();
			
			if(!$this->ValidateOrm()) {
				return FALSE;	# 404
			}
			
			$this->redirect_script = 'login';
			
			return FALSE;
		}
	}

?>