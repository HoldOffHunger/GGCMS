<?php

	class module_divider extends module_spacing {
		public function displaystart ($args) {
			print('<div');
			
			if($args['id'])
			{
				print(' id="' . ggattr($args['id']) . '"');
			}
			
			if($args['class'])
			{
				print(' class="' . ggattr($args['class']) . '"');
			}
			
			if($args['title'])
			{
				print(' title="' . ggattr($args['title']) . '"');
			}
			
			print('>');
			
			$this->DisplayDoubleLineBreak();
		}
		
		public function displayend ($args) {
			print('</div>');
			
			$this->DisplayDoubleLineBreak();
		}
	}
?>