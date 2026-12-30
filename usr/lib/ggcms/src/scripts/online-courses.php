<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('traits/scripts/DBFunctions.php');
	ggreq('traits/scripts/SimpleORM.php');

	class onlinecourses extends basicscript {
		use DBFunctions;
		use SimpleORM;

		public $course_directory;

		public function IsSecure() {
			return FALSE;
		}

		public function RequiresLogin() {
			return FALSE;
		}

		public function display() {
			if($this->object_list || $this->script_format_lower !== 'html') {
				return FALSE;
			}

			$file = 'clonefrom/online-courses.json';
			if(!conf_isfile($file)) {
				return FALSE;
			}

			$directory = json_decode(file_get_contents(GGCMS_CONFIG_DIR . $file), TRUE);
			if(!is_array($directory) || !count($directory)) {
				return FALSE;
			}

			$this->SetORM();
			$this->SetMasterRecord();
			$this->course_directory = $directory;

			return TRUE;
		}

		public function GetHTMLFormatData_Title() {
			return 'Online courses and resources';
		}
	}

?>
