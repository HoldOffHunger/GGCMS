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
	
	ggreq('modules/html/languages.php');
	$languages_args = [
		'languageobject'=>$this->language_object,
		'domainobject'=>$this->domain_object,
	];
	$languages = new module_languages($languages_args);
	
	ggreq('modules/html/navigation.php');
	$navigation_args = [
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'divider'=>$divider,
		'domainobject'=>$this->domain_object,
	];
	$navigation = new module_navigation($navigation_args);
	
	ggreq('modules/html/entry-header.php');
	ggreq('modules/html/entry-index-header.php');
	$entryindexheader = new module_entryindexheader([
		'that'=>$this,
		'main_text'=>'About ' . $this->master_record['Title'],
		'sub_text'=>$this->master_record['Subtitle'] ? 'A Little Bit More about ' . $this->master_record['Subtitle'] : '',
		'sub2_text'=>$sub2_text,
		'sub_title'=>$sub_title,
	]);
	
			// Display Header
		
		// -------------------------------------------------------------
	
	$entryindexheader->Display();
	
			// Admin Controls
		
		// -------------------------------------------------------------
	
	if($this->authentication_object->user_session['UserAdmin.id']) {
		ggreq('modules/html/entry-controls.php');
		$entry_controls = new module_entrycontrols;
		$entry_controls->Display(['that'=>$this, 'file'=>__FILE__]);
	}
	
			// Basic Divider Arguments
		
		// -------------------------------------------------------------
	
	$divider_navigation_args = [
		'class'=>'width-95percent horizontal-center margin-top-14px border-2px',
	];
	
	$divider_instruction_area_start_args = [
		'class'=>'width-50percent border-1px horizontal-center margin-top-22px',
	];
	
			// Get About Info Language
		
		// -------------------------------------------------------------
	
	$about_header_title_text = $this->handler->abstractglobals->script->GetAboutSubHeader();
	$about_content_text = $this->handler->abstractglobals->script->GetAboutContent();
	
			// Display About Info
		
		// -------------------------------------------------------------
	
	print('<section class="block about" aria-labelledby="about-title">');
	print('<h2 class="block-title" id="about-title">' . $about_header_title_text . '</h2>');
	print('<div class="prose">' . $about_content_text . '</div>');
	print('</section>');
	
			// Display Final Ending Navigation
		
		// -------------------------------------------------------------
	
	$languages->Display();
	
	$bottom_navigation_args = [
		'thispage'=>'About',
	];
	$navigation->DisplayBottomNavigation($bottom_navigation_args);
	
?>