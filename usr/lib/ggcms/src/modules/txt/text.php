<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class module_text extends module_spacing {
				// Script-Level Components
			
			// -------------------------------------------------------------
		
		//header, span, p, etc.?
		
		public function Display ($args) {
			
			$text = $args['text'];
			
			print($text);
			
			$this->DisplayDoubleLineBreak();
		}
	} 

?>