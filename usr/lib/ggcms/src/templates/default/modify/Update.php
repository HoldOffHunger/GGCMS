<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
	print('<div style="font-family:arial, tahoma;">');
		
			// Standard Requires
		
		// -------------------------------------------------------------

	require(GGCMS_DIR . 'modules/spacing.php');
	
	require(GGCMS_DIR . 'modules/html/text.php');
	$text = new module_text;
	
	require(GGCMS_DIR . 'modules/html/form.php');
	$form = new module_form;
	
	require(GGCMS_DIR . 'modules/html/divider.php');
	$divider = new module_divider;
	
	require(GGCMS_DIR . 'modules/html/table.php');
	$table = new module_table;
	
	require(GGCMS_DIR . 'modules/html/list/generic.php');
	$generic_list = new module_genericlist;
	
	require(GGCMS_DIR . 'modules/html/header.php');
	$header = new module_header;
	
	require(GGCMS_DIR . 'modules/html/navigation.php');
	$navigation_args = [
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'divider'=>$divider,
		'domainobject'=>$this->domain_object,
	];
	$navigation = new module_navigation($navigation_args);
	
			// Display Header
		
		// -------------------------------------------------------------
	
	ggreq('modules/html/modify-header.php');
	$modifyheader = new module_modifyheader([
		'that'=>$this,
		'heading'=>!empty($this->saveattemptresults) ? 'Updated!' : 'Update result',
		'subpage'=>!empty($this->saveattemptresults) ? 'Updated Entry' : 'Update Result',
	]);
	$modifyheader->Display();

		
			// Display Notices
		
		// -------------------------------------------------------------
	
	ggreq('modules/html/modify-notices.php');
	$modifynotices = new module_modifynotices([
		'that'=>$this,
	]);
	$modifynotices->DisplayStatus();
	$modifynotices->DisplayPrimaryRecordNotice();
	$modifynotices->DisplayErrors();
	
			// Display Form Elements : Start
		
		// -------------------------------------------------------------
	
	$divider_padding_start_args = array(
		'class'=>'horizontal-center width-80percent margin-top-5px border-2px',
	);
	
	$divider->displaystart($divider_padding_start_args);
	
			// Display Form Save Results
		
		// -------------------------------------------------------------
	
	ggreq('modules/html/modify-results.php');
	$modifyresults = new module_modifyresults(['that'=>$this]);
	
			// Re-Display Form
		
		// -------------------------------------------------------------
	
	ggreq('modules/html/modify-form.php');
	$modifyform = new module_modifyform(['that'=>$this]);
	
	if($this->saveattemptresults) {
		$modifyresults->Display();
	} else {
		$modifyform->Display();
	}
	
			// Display Form Elements : End
		
		// -------------------------------------------------------------
	
	$modifyform->DisplayEnd();
	
	$divider_end_args = [
	];
	$divider->displayend($divider_end_args);
	
	$bottom_navigation_args = [
		'thispage'=>'Update',
	];
	$navigation->DisplayBottomNavigation($bottom_navigation_args);
	
	print('</div>');
	
?>