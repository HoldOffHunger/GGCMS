<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
		
			// Standard Requires
		
		// -------------------------------------------------------------

	ggreq('modules/spacing.php');
	
	ggreq('modules/html/text.php');
	$text = new module_text;
	
	ggreq('modules/html/form.php');
	$form = new module_form;
	
	ggreq('modules/html/divider.php');
	$divider = new module_divider;
	
	ggreq('modules/html/table.php');
	$table = new module_table;
	
	ggreq('modules/html/list/generic.php');
	$generic_list = new module_genericlist;
	
	ggreq('modules/html/header.php');
	$header = new module_header;
	
			// Basic Divider Arguments
		
		// -------------------------------------------------------------
	
	$divider_padding_start_args = [
		'class'=>'margin-5px padding-5px',
	];
	
	$divider_end_args = [
	];
	
			// Display Header
		
		// -------------------------------------------------------------
	
	$header_primary_args = [
		'title'=>$this->domain_object->primary_domain . ' System Status : Users',
		'image'=>'system-status-icon.jpg',
		'divmouseover'=>'The Grand Master C.',
		'imagemouseover'=>'Master C is in the house!',
		'level'=>1,
		'divclass'=>'horizontal-center width-100percent border-2px margin-top-5px background-color-gray13',
		'textclass'=>'margin-0px horizontal-center vertical-center padding-top-22px margin-bottom-10px',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px height-75px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>1,
		'rightimageenable'=>1,
	];
	
	$header->display($header_primary_args);
	
			// Display The List Of Pages
		
		// -------------------------------------------------------------
	
	foreach($this->pages as $group => $pages) {
		$list = [];
		
		foreach($pages as $page) {
			$list[] = ['<a href="' . ggurl($page['link']) . '">' . ggattr($page['text']) . '</a>'];
		}
		
		$header->display([
			'title'=>$group,
			'level'=>3,
			'divclass'=>'horizontal-center width-70percent border-2px margin-top-5px background-color-gray13',
			'textclass'=>'margin-0px horizontal-center vertical-center',
			'domainobject'=>$this->domain_object,
		]);
		
		$generic_list->Display([
			'options'=>[
				'tableheaders'=>0,
				'tableclass'=>'width-70percent horizontal-center border-2px background-color-gray13 margin-top-5px',
				'rowclass'=>'border-1px horizontal-left',
				'cellclass'=>['border-1px width-100percent vertical-top'],
			],
			'list'=>$list,
		]);
	}

?>