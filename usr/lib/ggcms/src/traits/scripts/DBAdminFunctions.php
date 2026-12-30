<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	trait DBAdminFunctions {
		public $StatusDataArray;
		public $db_admin;
		public $primary_hosts;
		
		public function ViewMySQLInformationSchemaBase($args) {
			$this->SetDBAdmin();
			$information_schema_function_name = 'GetMySQL' . $args['field'];
			return $this->StatusDataArray = $this->db_admin->$information_schema_function_name();
		}
		
		public function SetDBAdmin() {
			ggreq('classes/Database/DBAdmin.php');
			$this->db_admin = new DBAdmin([
				'handler'=>$this->handler,
				'dbaccessobject'=>$this->handler->db_access,
				'globals'=>$this->globals,
			]);
		}
		
		public function DBAdminDetectBlankListTitles($args) {
			return $this->db_admin->DetectBlankListTitles($args);
		}
		
		public function DBAdminClonePrimaryHostDatabase($args) {
			return $this->db_admin->ClonePrimaryHostDatabase($args);
		}
		
		public function DBAdminCloneAdminAccountsToNewDatabase($args) {
			return $this->db_admin->CloneAdminAccountsToNewDatabase($args);
		}
		
		public function DBAdminCloneFilesToNewDatabase($args) {
			return $this->db_admin->CloneFilesToNewDatabase($args);
		}
		
		public function CloneStatsToNewDatabase($args) {
			return $this->db_admin->CloneStatsToNewDatabase($args);
		}
		
		public function CloneDataToNewDatabase($args) {
			return $this->db_admin->CloneDataToNewDatabase($args);
		}
		
		public function SetPrimaryHostList() {
			return $this->primary_hosts = $this->db_admin->ViewAllPrimaryHosts();
		}
		
		public function GetPrimaryHostSelectList() {
			$primary_host_options = [];
			
			foreach($this->primary_hosts as $primary_host) {
				if($primary_host !== GGCMS_REFERENCE_DOMAIN) {
					$primary_host_options[] = [
						'optiontitle'=>$primary_host,
						'optionvalue'=>$primary_host,
						'optionmouseover'=>'See Statistics For ' . $primary_host,
					];
				}
			}
			
			$primary_host_options[] = [
				'optiontitle'=>'All Hosts',
				'optionvalue'=>'allhosts',
				'optionmouseover'=>'See Statistics For All Hosts',
			];
			
			return $primary_host_options;
		}
	}

?>