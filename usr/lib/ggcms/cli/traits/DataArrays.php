<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	trait DataArrays {
		public function ArrayToHash($args) {
			$array = $args['array'];
			
			$hash = [];
			
			foreach ($array as $element) {
				$hash[$element] = TRUE;
			}
			
			return $hash;
		}
	}

?>