<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class Time {
		public $handler;
		
		public $time;
		
		public function __construct($args) {
			$this->handler = $args['handler'];
			$this->time = time();
		}
	}

?>