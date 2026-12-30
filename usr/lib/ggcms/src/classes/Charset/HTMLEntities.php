<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class HTMLEntities {
		public function CleanseInput_HTMLEntities($args) {
			$input = $args['input'];
			$format = $args['format'];
			
			$cleansed_input = htmlentities($input, $this->CleanseInput_HTMLEntities_Flags(), $format);
			
			$cleansed_input_results = [
				'cleansedinput'=>$cleansed_input,
			];
			
			return $cleansed_input_results;
		}
		
		public function CleanseInput_HTMLEntities_Flags() {
			return ENT_COMPAT | ENT_HTML401;
		}
	}

?>