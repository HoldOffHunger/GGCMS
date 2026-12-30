<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class module_spacing {
		public function DisplayDoubleLineBreak () {
			$this->DisplayLineBreak();
			$this->DisplayLineBreak();
		}
		
		public function DisplayLineBreak () {
			print("\n");
		}
	}
?>