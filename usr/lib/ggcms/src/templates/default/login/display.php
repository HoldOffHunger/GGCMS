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
	
	ggreq('modules/html/header.php');
	$header = new module_header;
	
			// Display Header
		
		// -------------------------------------------------------------
	
	ggreq('modules/html/entry-header.php');
	ggreq('modules/html/entry-index-header.php');
	$entryindexheader = new module_entryindexheader([
		'that'=>$this,
		'main_text'=>'Login to ' . $this->domain_object->primary_domain,
		'sub_text'=>'',
	]);
	
	$entryindexheader->Display();
		
				// Start Top Bar
			
			// -------------------------------------------------------------
		
		print('<div class="horizontal-center margin-top-5px" style="width:100%;">');
		
				// Breadcrumbs Info
			
			// -------------------------------------------------------------
			
		ggreq('modules/html/breadcrumbs.php');
		$breadcrumbs = new module_breadcrumbs([
			'that'=>$this,
			'subpage'=>'Login',
		]);
		$breadcrumbs->Display();
		
				// Login Info
			
			// -------------------------------------------------------------
			
		ggreq('modules/html/auth.php');
		$auth = new module_auth(['that'=>$this]);
		$auth->Display();
		
			// Ben's note: "Tell Me If Javascript is Off Upon Login" (J-294).  The Google button needs it; the form below doesn't.
		print('<noscript><div class="horizontal-center width-80percent margin-top-5px border-2px"><p class="margin-5px">');
		print('JavaScript is off in your browser, so the Google sign-in button can\'t load. Turn JavaScript on to sign in with Google, or use a username and password below if you have one.');
		print('</p></div></noscript>');
		
		print('<div class="clear-float"></div>');
		
			// Display Login Failure Message
		
		// -------------------------------------------------------------
	
	if($this->handler->signup_refused) {
		$divider_padding_start_args = [
			'class'=>'horizontal-center width-40percent margin-top-5px border-2px background-color-red15',
		];
		
		$divider->displaystart($divider_padding_start_args);
		
		print('<b>' . htmlspecialchars($this->handler->signup_refused, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</b>');
		
		$divider->displayend([]);
	}
	
	if($this->query_object->Parameter(['parameter'=>'failure'])) {
		$divider_padding_start_args = [
			'class'=>'horizontal-center width-40percent margin-top-5px border-2px background-color-red15',
		];
		
		$divider->displaystart($divider_padding_start_args);
		
		print('<b>Login attempt failed.  Please try again.</b>');
		
		$divider_end_args = [
		];
		$divider->displayend($divider_end_args);
	}
	
			// Display Form Dividers
		
		// -------------------------------------------------------------
	
	$divider_padding_start_args = [
		'class'=>'horizontal-center width-80percent margin-top-5px border-2px',
	];
	
	$divider->displaystart($divider_padding_start_args);
		
			// Display Form Elements : Start
		
		// -------------------------------------------------------------
	
	print('<FORM method="POST" class="margin-0px">');
		
			// Display Form Elements : Fields
		
		// -------------------------------------------------------------
	
	$divider_fields_args = [
		'class'=>'horizontal-center width-80percent margin-top-5px margin-bottom-5px',
	];
	
	$divider->displaystart($divider_fields_args);
	
	$table_start_args = [
		'id'=>'user-login-credentials-table',
		'tableclass'=>'width-100percent margin-5px font-family-tahoma',
		'tableborder'=>'3',
	];
	
	$table->DisplayComponent_StartTable($table_start_args);
	
	print('Username');
	
	$separate_cells_args = [
		'cellwidth'=>'99%',
	];
	$table->DisplayComponent_SeparateCells($separate_cells_args);
	
	$username_args = [
		'type'=>'text',
		'name'=>'username',
		'size'=>40,
		'autofocus'=>true,
	];
	
	$form->DisplayFormField($username_args);
	
	$separate_cells_and_rows_args = [
	];
	$table->DisplayComponent_SeparateCellsAndRows($separate_cells_and_rows_args);
	
	print('Password');
	
	$table->DisplayComponent_SeparateCells($separate_cells_args);
	
	$password_args = [
		'type'=>'password',
		'name'=>'password',
		'size'=>40,
	];
	
	$form->DisplayFormField($password_args);
	
	$separate_cells_and_rows_args = [
		'cellcolspan'=>2,
	];
	$table->DisplayComponent_SeparateCellsAndRows($separate_cells_and_rows_args);
	
		// J-244: where the site has it on.  It is in the same form as the Google button, so it counts for both.
	if($this->handler->authentication->TrustedDevices()->Enabled()) {
		print('<div class="horizontal-center margin-bottom-10px">');
		print('<label for="trust_device"><input type="checkbox" name="trust_device" id="trust_device" value="1" aria-describedby="trust_device_note"> Trust this device</label>');
		print('<br><small id="trust_device_note">Stay signed in here for ' . (int)TrustedDevices::LIFETIME_DAYS . ' days. Don\'t tick this on a computer other people use.</small>');
		print('</div>');
	}
	
	$divider_fields_args = [
		'class'=>'horizontal-center',
	];
	
	$divider->displaystart($divider_fields_args);
	
	print('<input type="submit" value="Login" id="submit" />');
	
	$divider_end_args = [
	];
	$divider->displayend($divider_end_args);
	
	$table_end_args = [
	];
	$table->DisplayComponent_EndTable($table_end_args);
	
	$divider_end_args = [
	];
	$divider->displayend($divider_end_args);
	
			// Display Form Elements : Google Login
		
		// -------------------------------------------------------------
	
	print('<BR>');
	
	print('<center>');
	print('<div class="g-signin2" data-onsuccess="onSignIn"></div>');
	print('</center>');
	
	print('<BR>');
	
			// Display Form Elements : Hidden
		
		// -------------------------------------------------------------
	
	$hidden_action_args = [
		'name'=>'action',
		'value'=>'Authenticate',
		'type'=>'hidden',
	];
	
	$form->DisplayFormField($hidden_action_args);
	
	print('<input type="hidden" name="google_token_id" id="google_token_id" class="google_token_id">');
	print('<input type="hidden" id="redirect" name="redirect" value="' . htmlspecialchars($this->param('redirect'), ENT_QUOTES, 'UTF-8') . '">');
	
			// Display Form Elements : End
		
		// -------------------------------------------------------------
	
	print('</form>');
	print('</div>');
	
	ggreq('modules/html/navigation.php');
	$navigation_args = [
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'divider'=>$divider,
		'domainobject'=>$this->domain_object,
	];
	$navigation = new module_navigation($navigation_args);
	
			// Display Final Ending Navigation
		
		// -------------------------------------------------------------
	
	$bottom_navigation_args = [
		'thispage'=>'Login',
	];
	$navigation->DisplayBottomNavigation($bottom_navigation_args);

?>