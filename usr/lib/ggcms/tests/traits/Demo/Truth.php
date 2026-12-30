<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
	trait TruthTrait {
		public function testTruth() {
			$condition = TRUE;
			
			$this->assertTrue($condition, 'True is True');
			$this->assertEquals($condition, TRUE, 'True is equal to True');
			
			return TRUE;
		}
	}
?>