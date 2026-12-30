<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class module_form extends module_spacing {
		public function StartForm ($args) {
			$action = $args['action'];
			$method = $args['method'];
			$files = $args['files'];
			
			$formid = $args['formid'];
			$formclass = $args['formclass'];
			
			print('<form');
			
			if($formid)
			{
				print(' id="' . ggattr($formid) . '"');
			}
			
			if($formclass)
			{
				print(' class="' . ggattr($formclass) . '"');
			}
			
			if($action)
			{
				print(' action="' . ggurl($action) . '"');
			}
			
			if(strcasecmp($method, 'get'))	# returns 0 if equal
			{
				print(' method="post"');
			}
			else
			{
				print(' method="get"');
				
			}
			
			if($files)
			{
				print(' enctype="multipart/form-data"');
			}
			
			print('>');
			
			$this->DisplayDoubleLineBreak();
		}
		
		public function EndForm ($args) {
			print('</form>');
			
			$this->DisplayDoubleLineBreak();
		}
		
		public function DisplayFormField ($args)
		{
			$form_element_type = $args['type'];
			$form_element_title = $args['title'];
			$form_element_value = $args['value'];
			
			$form_element_name = $args['name'];
			$form_element_size = $args['size'];
			$form_element_cols = $args['cols'];
			$form_element_rows = $args['rows'];
			$form_element_multiple = $args['multiple'];
			$form_element_options = $args['options'];
			$form_element_maxlength = $args['maxlength'];
			
			$form_element_id = $args['id'];
			$form_element_class = $args['class'];
			$form_element_checked = $args['checked'];
			$form_element_selected = $args['selected'];
			$form_element_disabled = $args['disabled'];
			$form_element_readonly = $args['readonly'];
			$form_element_autofocus = $args['autofocus'];
			
			if($form_element_type) {
				switch($form_element_type)
				{
					case 'textarea':
						print('<textarea');
						break;
					
					case 'select':
						print('<select ');
						break;
					
					case 'button':
						print('<button ');
						break;
					
					default:
						print('<input type="' . ggattr($form_element_type) . '"');
						break;
				}
				
				if($form_element_title)
				{
					print(' title="' . ggattr($form_element_title) . '"');
				}
				
				if($form_element_name)
				{
					print(' name="' . ggattr($form_element_name) . '"');
				}
				
				if($form_element_size)
				{
					print(' size="' . ggattr($form_element_size) . '"');
				}
				
				if($form_element_cols)
				{
					print(' cols="' . ggattr($form_element_cols) . '"');
				}
				
				if($form_element_rows)
				{
					print(' rows="' . ggattr($form_element_rows) . '"');
				}
				
				if($form_element_id)
				{
					print(' id="' . ggattr($form_element_id) . '"');
				}
				
				if($form_element_class)
				{
					print(' class="' . ggattr($form_element_class) . '"');
				}
				
				if($form_element_checked)
				{
					print(' checked="checked"');
				}
				
				if($form_element_selected)
				{
					print(' selected="selected"');
				}
				
				if($form_element_disabled)
				{
					print(' disabled="disabled"');
				}
				
				if($form_element_readonly)
				{
					print(' readonly="readonly"');
				}
				
				if($form_element_multiple)
				{
					print(' multiple="multiple"');
				}
				
				if($form_element_maxlength)
				{
					print(' maxlength="' . ggattr($form_element_maxlength) . '"');
				}
				
				if($form_element_autofocus) {
					print(' autofocus');
				}
				
				switch($form_element_type) {
					case 'textarea':
						print('>');
						
						if($form_element_value !== '') {
							print(ggattr($form_element_value));
						}
						
						print('</textarea>');
						break;
						
					case 'button':
						print('>');
						
						if($form_element_value !== '') {
							print(ggattr($form_element_value));
						}
						
						print('</button>');
						break;
					
					case 'select':
						print('>');
						
						$this->DisplayDoubleLineBreak();
						
						foreach($form_element_options as $option_key => $options) {
							$option_value = $options['optionvalue'];
							$option_title = $options['optiontitle'];
							$option_mouseover = $options['optionmouseover'];
							
							print('<option');
							
							print(' value="');
							
							print(ggattr($option_value));
							print('"');
							
							if($option_mouseover) {
								print(' title="' . ggattr($option_mouseover) . '"');
							}
							
							if($option_value == $form_element_selected) {
								print(' selected="SELECTED"');
							}
							
							print('>');
							
							print($option_title);
							
							print('</option>');
							
							$this->DisplayDoubleLineBreak();
						}
						
						print('</select>');
						
						break;
					
					default:
						if($form_element_value !== '') {
							print(' value="' . ggattr($form_element_value) . '"');
						}
						
						print('>');
						break;
				}
				
				$this->DisplayDoubleLineBreak();
				
				return TRUE;
			}
			
			return FALSE;
		}
	}
?>