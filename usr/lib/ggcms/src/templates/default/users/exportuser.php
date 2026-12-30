<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('modules/spacing.php');
	
	ggreq('modules/html/entry-sort.php');
	$entrysort = new module_entrysort(['that'=>$this]);
	
		// Sort Comments for Display
	
	$comment_display = $entrysort->Sort(['entries'=>$this->comments]);
	
		// Sort Likes/Dislikes for Display
	
	$likedislike_display = $entrysort->Sort(['entries'=>$this->likedislikes]);
	
		// Handle Multi-Formats
	
	$html_document = '';
	
	if(	($this->script_format_lower == 'pdf') ||
		($this->script_format_lower == 'rtf') ||
		($this->script_format_lower == 'epub') ||
		($this->script_format_lower == 'daisy') ||
		($this->script_format_lower == 'sgml') ||
		($this->script_format_lower == 'tex') ||
		($this->script_format_lower == 'xml') ||
		($this->script_format_lower == 'csv') ||
		($this->script_format_lower == 'sgml') ||
		($this->script_format_lower == 'json') ||
		($this->script_format_lower == 'opds') ||
		($this->script_format_lower == 'txt') ||
		($this->script_format_lower == 'rdf') ||
		($this->script_format_lower == 'html' && $this->Param('printerfriendly')) ||
		($this->script_format_lower == 'html' && $this->Param('invertedcolors'))
	) {
		$html_document .= '<h1>';
		$html_document .= 'User Export For : ';
		$html_document .= htmlspecialchars($this->user['Username'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, $this->handler->cleanser->utf8_characters->SystemCharSet());
		$html_document .= '</h1>';
		
		$html_document .= "\n";
		
		$html_document .= '<h2>';
		$html_document .= 'User # : ' . $this->user['id'];
		$html_document .= '</h2>';
		
		$html_document .= "\n";
			
		$date_time_pieces = explode(' ', $this->user['OriginalCreationDate']);
		$event_date = $date_time_pieces[0];
		$event_time = $date_time_pieces[1];
		$date_epoch_time = strtotime($event_date);
		$full_date = date("F d, Y", $date_epoch_time);
		
		$html_document .= '<p><b>Joined the Community on :</b> ' . $full_date . '</p>';
		
		$html_document .= "\n";
		
		$html_document .= '<h3>';
		$html_document .= 'Comments : ';
		$html_document .= $this->comments_count;
		$html_document .= '</h3>';
		
		$html_document .= "\n";
		
		$type_nicename = 'Comment';
		
		foreach(array_reverse($comment_display) as $comment)
		{
			$entry = $comment['entry'];
			
			$html_document .= '<p>' . $type_nicename . ' id : ' . $comment['id'];
			
			$html_document .=  ' ; ' . $type_nicename . ' Posted on : ' . $comment['OriginalCreationDate'];
			
			$html_document .=  ' ; ' . $type_nicename . ' Entryid : ' . $entry['id'];
			
			$html_document .= '</p>';
			
			$html_document .= "\n";
			
			$html_document .= '<p>';
			
			$parent_codes = [];
			
			for($i = 0; $i < count($entry['parents']); $i++) {
				$parent = $entry['parents'][$i];
				
				$parent_codes[] = htmlspecialchars($parent['Title'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, $this->handler->cleanser->utf8_characters->SystemCharSet());
			}
			
			$html_document .= implode(' :: ', $parent_codes);
			
			$html_document .= "\n";
			
			$html_document .= htmlspecialchars($comment['Comment'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, $this->handler->cleanser->utf8_characters->SystemCharSet());
			
			$html_document .= '</p>';
			
			$html_document .= "\n";
		}
		
		$html_document .= "\n";
		
		$html_document .= '<h3>';
		$html_document .= 'Likes/Dislikes : ';
		$html_document .= $this->likes_count;
		$html_document .= '</h3>';
		
		$html_document .= "\n";
		
		$type_nicename = 'Like/Dislike';
		
		foreach(array_reverse($likedislike_display) as $comment)
		{
			$entry = $comment['entry'];
			
			$html_document .= '<p>' . $type_nicename . ' id : ' . $comment['id'] . ' ; ';
			
			$html_document .= 'Liked or Disliked : ';
			
			if($comment['LikeOrDislike'] == 1) {
				$html_document .= 'Liked';
			} else {
				$html_document .= 'Disliked';
			}
			
			$html_document .=  ' ; ' . $type_nicename . ' Posted on : ' . $comment['OriginalCreationDate'];
			
			$html_document .=  ' ; ' . $type_nicename . ' Entryid : ' . $entry['id'];
			
			$html_document .= '</p>';
			
			$html_document .= "\n";
			
			$html_document .= '<p>';
			
			$parent_codes = [];
			
			for($i = 0; $i < count($entry['parents']); $i++) {
				$parent = $entry['parents'][$i];
				
				$parent_codes[] = htmlspecialchars($parent['Title'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, $this->handler->cleanser->utf8_characters->SystemCharSet());
			}
			
			$html_document .= implode(' :: ', $parent_codes);
			
			$html_document .= '</p>';
			
			$html_document .= "\n";
		}
	}
	
	if($this->script_format_lower == 'txt') {
		$text_document = html_entity_decode(strip_tags($html_document), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, $this->handler->cleanser->utf8_characters->SystemCharSet());
		
		if($this->Param('wrapped'))
		{
			$text_document = wordwrap($text_document, 75, "\n", FALSE);
		}
		
		print($text_document);
	} elseif ($this->script_format_lower == 'pdf') {
		$this->source_content = $html_document;
	} elseif($this->script_format_lower == 'epub') {
		$this->record_to_use = $this->entry;
		$this->source_content = $html_document;
	} elseif ($this->script_format_lower == 'daisy') {
		$this->source_content = $html_document;
	} elseif($this->script_format_lower == 'tex') {
		$this->source_content = $html_document;
	} elseif($this->script_format_lower == 'opds' || $this->script_format_lower == 'rdf') {
		$this->record_to_use['comments'] = $comment_display;
		$this->record_to_use['likesdislikes'] = $likedislike_display;
		$this->record_to_use['userdata'] = $html_document;
	} elseif($this->script_format_lower == 'xml' || $this->script_format_lower == 'csv') {
		$this->record_to_use['comments'] = $comment_display;
		$this->record_to_use['likesdislikes'] = $likedislike_display;
		$this->record_to_use['userdata'] = $html_document;
		$this->source_content = $this->record_to_use;
	} elseif ($this->script_format_lower == 'rtf') {
		$this->source_content = $html_document;
	} elseif ($this->script_format_lower == 'sgml') {
		$this->source_content = $html_document;
	} elseif($this->script_format_lower == 'json') {
		$this->record_to_use['comments'] = $comment_display;
		$this->record_to_use['likesdislikes'] = $likedislike_display;
		$this->record_to_use['userdata'] = $html_document;
	} elseif($this->script_format_lower == 'html' && $this->Param('printerfriendly')) {
		print('<div class="font-family-arial">');
		
		print($html_document);
		
		print('</div>');
	} elseif ($this->script_format_lower == 'html') {
		
			// Standard Requires
		
		// -------------------------------------------------------------
	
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
	
	ggreq('modules/html/navigation.php');
	$navigation_args = [
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'divider'=>$divider,
		'domainobject'=>$this->domain_object,
	];
	$navigation = new module_navigation($navigation_args);
	
			// Mouseover Values
		
		// -------------------------------------------------------------
	
	$div_mouseover = '';
	$image_mouseover = '';
	
	if($this->entry['quote'] && $this->entry['quote'][0])
	{
		$random_quote = $this->entry['quote'][array_rand($this->entry['quote'], 1)];
		
		$div_mouseover = '"' . $random_quote['Quote'] . '" -- ' . $random_quote['Source'];
	}
	
	if($this->entry['description'] && $this->entry['description'][0])
	{
		$description = $this->entry['description'][0];
		
		$image_mouseover = $description['Description'];
	}
	
			// Display Header
		
		// -------------------------------------------------------------
	
	$header_primary_args = [
		'title'=>'Export User : ' . htmlspecialchars($this->user['Username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
		'image'=>'3/f/0/k/marina_ginesta-icon.jpg',
		'divmouseover'=>$div_mouseover,
		'imagemouseover'=>$image_mouseover,
		'level'=>1,
		'divclass'=>'horizontal-center width-100percent border-2px margin-top-5px background-color-gray13',
		'textclass'=>'padding-0px margin-0px horizontal-center vertical-center padding-top-22px',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>1,
	];
	
	$header->display($header_primary_args);
	
			// Basic Divider Arguments
		
		// -------------------------------------------------------------
	
	$divider_one_third_start_args = [
		'class'=>'width-33percent float-left',
	];
	
	$divider_case_start_args = [
		'class'=>'width-100percent height-400px overflow-auto',
	];
	
	$divider_frame_start_args = [
		'class'=>'width-100percent border-2px',
	];
	
	$divider_padding_start_args = [
		'class'=>'margin-5px padding-5px',
	];
	
	$divider_end_args = [
	];
		
				// Start Top Bar
			
			// -------------------------------------------------------------
		
		print('<div class="horizontal-center width-95percent margin-top-5px">');
		
				// Breadcrumbs Info
			
			// -------------------------------------------------------------
		

		$breadcrumbs_title = '<a href="users.php?action=viewuser';
		if(!$this->Param('userid')) {
			$breadcrumbs_title .= '&user=' . urlencode($this->user['Username']);
		} else {
			$breadcrumbs_title .= '&userid=' . $this->user['id'];
		}
		$breadcrumbs_title .= '">';
		$breadcrumbs_title .= htmlspecialchars($this->user['Username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$breadcrumbs_title .= '</a>';
		$breadcrumbs_title .= ' &gt;&gt; ';
		$breadcrumbs_title .= 'Export User Data';
		
		ggreq('modules/html/breadcrumbs.php');
		$breadcrumbs = new module_breadcrumbs(['that'=>$this, 'title'=>$breadcrumbs_title]);
		$breadcrumbs->Display();
		
				// Login Info
			
			// -------------------------------------------------------------
			
		ggreq('modules/html/auth.php');
		$auth = new module_auth(['that'=>$this]);
		$auth->Display();
		
				// End Top Bar
			
			// -------------------------------------------------------------
		
		print('</div>');
	
			// Finish Breadcrumb Trails
		
		// -------------------------------------------------------------
							
	$clear_float_divider_start_args = [
		'class'=>'clear-float',
	];
	
	$divider->displaystart($clear_float_divider_start_args);
	
	$clear_float_divider_end_args = [
	];
	
	$divider->displayend($clear_float_divider_end_args);
			
				// Alternate Formats Info
			
			// -------------------------------------------------------------
			
		ggreq('modules/html/alternateformats.php');
		$auth = new module_alternateformats(['that'=>$this]);
		$auth->Display();
	
			// View Browsing Numbers
		
		// -------------------------------------------------------------
	
	print('<center>');
	print('<div class="border-2px background-color-gray13 margin-5px horizontal-center width-90percent font-family-tahoma">');
	print('<div class="horizontal-left margin-5px">');
			
		$date_time_pieces = explode(' ', $this->user['OriginalCreationDate']);
		$event_date = $date_time_pieces[0];
		$event_time = $date_time_pieces[1];
		$date_epoch_time = strtotime($event_date);
		$full_date = date("F d, Y", $date_epoch_time);
		
		print('<p><b>Joined the Community on :</b> ' . $full_date . '</p>');
	
	print('</div>');
	print('</div>');
	print('</center>');
	
			// View Browsing Numbers
		
		// -------------------------------------------------------------
	
	$header_secondary_args = [
		'title'=>'View Comments : ' . $this->comments_count . ' Comments',
		'imagemouseover'=>$this->total_pages . ' Total Pages Available',
		'divmouseover'=>$this->total_children_viewed . ' Items Viewed, ' . $this->total_children_left . ' Remaining to Be Viewed',
		'level'=>3,
		'divclass'=>'width-33percent border-2px background-color-gray13 margin-5px float-left',
		'textclass'=>'font-family-arial padding-0px margin-5px horizontal-center vertical-center',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>0,
		'rightimageenable'=>0,
	];
	$header->display($header_secondary_args);
	
			// Finish Top Two Displays
		
		// -------------------------------------------------------------
							
	$clear_float_divider_start_args = [
		'class'=>'clear-float',
	];
	
	$divider->displaystart($clear_float_divider_start_args);
	
	$clear_float_divider_end_args = [
	];
	
	$divider->displayend($clear_float_divider_end_args);
	
			// View Selected Record List Pages
		
		// -------------------------------------------------------------
	
	print('<div class="horizontal-center width-95percent">');
	
	$header_secondary_args = [
		'title'=>'Start Comments',
		'divmouseover'=>'Navigate to another page of results by using these links.',
		'level'=>3,
		'divclass'=>'width-100percent border-2px background-color-gray13',
		'textclass'=>'padding-0px margin-5px horizontal-center vertical-center font-family-arial',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>0,
		'rightimageenable'=>0,
	];
	$header->display($header_secondary_args);
	
	print('</div>');
	
			// View Selected Record List Pages
		
		// -------------------------------------------------------------
	
	$type_nicename = 'Comment';
	
	foreach(array_reverse($comment_display) as $comment)
	{
		$entry = $comment['entry'];
		
		print('<center><div class="horizontal-center width-90percent">');
	
		print('<div class="horizontal-left width-100percent background-color-gray14 border-2px margin-top-5px font-family-arial">');
		
		print('<div class="horizontal-center width-90percent">');
		print('<div class="horizontal-left width-100percent">');
		
		print('<p>' . $type_nicename . ' id : ' . $comment['id'] . '</p>');
		print('<p>' . $type_nicename . ' Posted on : ' . $comment['OriginalCreationDate'] . '</p>');
		print('<p>' . $type_nicename . ' Last edited on : ' . $comment['LastModificationDate'] . '</p>');
		print('<p>' . $type_nicename . ' Entry id : ' . $entry['id'] . '</p>');
		print('<p>' . $type_nicename . ' Entry : ');
		
		print('<a href="/');
		
		$parent_codes = [];
		
		for($i = 0; $i < count($entry['parents']); $i++) {
			$parent = $entry['parents'][$i];
			
			$parent_codes[] = $parent['Code'];
		}
		
		print(implode('/', $parent_codes));
		
		print('/view.php">');
		
		print($entry['Title']);
		
		if($entry['Subtitle']) {
			print(' : ');
			print($entry['Subtitle']);
		}
		
		print('</a>');
		print('</p>');
		print('<p>' . $type_nicename . ' : ' . htmlspecialchars($comment['Comment']) . '</p>');
		
	#	print_r($comment);
		
		print('</div>');
		print('</div>');
		#print_r($comment);
		
		print('</div>');
		print('</div>');
	}
	
	#print_r($child_display);
	
			// View Selected Record List Pages
		
		// -------------------------------------------------------------
	
	print('<div class="horizontal-center width-95percent">');
	
	$header_secondary_args = [
		'title'=>'End Comments',
		'divmouseover'=>'Navigate to another page of results by using these links.',
		'level'=>3,
		'divclass'=>'width-100percent border-2px background-color-gray13 margin-top-5px',
		'textclass'=>'padding-0px margin-5px horizontal-center vertical-center font-family-arial',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>0,
		'rightimageenable'=>0,
	];
	$header->display($header_secondary_args);
	
	print('</div>');
	
			// View Browsing Numbers
		
		// -------------------------------------------------------------
	
	$header_secondary_args = [
		'title'=>'View Likes/Dislikes : ' . $this->likes_count . ' Likes/Dislikes',
		'imagemouseover'=>$this->total_pages . ' Total Pages Available',
		'divmouseover'=>$this->total_children_viewed . ' Items Viewed, ' . $this->total_children_left . ' Remaining to Be Viewed',
		'level'=>3,
		'divclass'=>'width-33percent border-2px background-color-gray13 margin-5px float-left',
		'textclass'=>'font-family-arial padding-0px margin-5px horizontal-center vertical-center',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>0,
		'rightimageenable'=>0,
	];
	$header->display($header_secondary_args);
	
			// Finish Top Two Displays
		
		// -------------------------------------------------------------
							
	$clear_float_divider_start_args = [
		'class'=>'clear-float',
	];
	
	$divider->displaystart($clear_float_divider_start_args);
	
	$clear_float_divider_end_args = [
	];
	
	$divider->displayend($clear_float_divider_end_args);
	
			// View Selected Record List Pages
		
		// -------------------------------------------------------------
	
	print('<div class="horizontal-center width-95percent">');
	
	$header_secondary_args = [
		'title'=>'Start Likes/Dislikes',
		'divmouseover'=>'Navigate to another page of results by using these links.',
		'level'=>3,
		'divclass'=>'width-100percent border-2px background-color-gray13',
		'textclass'=>'padding-0px margin-5px horizontal-center vertical-center font-family-arial',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>0,
		'rightimageenable'=>0,
	];
	$header->display($header_secondary_args);
	
	print('</div>');
	
			// View Selected Record List Pages
		
		// -------------------------------------------------------------
	
	$type_nicename = 'Like/Dislike';
	
	foreach(array_reverse($likedislike_display) as $comment)
	{
		$entry = $comment['entry'];
		
		print('<center><div class="horizontal-center width-90percent">');
	
		print('<div class="horizontal-left width-100percent background-color-gray14 border-2px margin-top-5px font-family-arial">');
		
		print('<div class="horizontal-center width-90percent">');
		print('<div class="horizontal-left width-100percent">');
		
		print('<p>' . $type_nicename . ' id : ' . $comment['id'] . '</p>');
		print('<p>');
		print('Liked or Disliked : ');
		
		if($comment['LikeOrDislike'] == 1) {
			print('Liked');
		} else {
			print('Disliked');
		}
		
		print('</p>');
		print('<p>' . $type_nicename . ' Posted on : ' . $comment['OriginalCreationDate'] . '</p>');
		print('<p>' . $type_nicename . ' Entry id : ' . $entry['id'] . '</p>');
		print('<p>' . $type_nicename . ' Entry : ');
		
		print('<a href="/');
		
		$parent_codes = [];
		
		for($i = 0; $i < count($entry['parents']); $i++) {
			$parent = $entry['parents'][$i];
			
			$parent_codes[] = $parent['Code'];
		}
		
		print(implode('/', $parent_codes));
		
		print('/view.php">');
		
		print($entry['Title']);
		
		if($entry['Subtitle']) {
			print(' : ');
			print($entry['Subtitle']);
		}
		
		print('</a>');
		print('</p>');
		
	#	print_r($comment);
		
		print('</div>');
		print('</div>');
		#print_r($comment);
		
		print('</div>');
		print('</div>');
	}
	
	#print_r($child_display);
	
			// View Selected Record List Pages
		
		// -------------------------------------------------------------
	
	print('<div class="horizontal-center width-95percent">');
	
	$header_secondary_args = [
		'title'=>'End Likes/Dislikes',
		'divmouseover'=>'Navigate to another page of results by using these links.',
		'level'=>3,
		'divclass'=>'width-100percent border-2px background-color-gray13 margin-top-5px',
		'textclass'=>'padding-0px margin-5px horizontal-center vertical-center font-family-arial',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>0,
		'rightimageenable'=>0,
	];
	$header->display($header_secondary_args);
	
	print('</div>');
	
			// Display Final Ending Navigation
		
		// -------------------------------------------------------------
	
	$bottom_navigation_args = [
		'thispage'=>'',
	];
	$navigation->DisplayBottomNavigation($bottom_navigation_args);
	
	/*
	print("BT: view.php script, display.php template<BR><BR>");
	print("<PRE>RECORD LIST:");
	print_r($this->record_list);
	print("\n\nMASTER RECORD:\n\n");
	print_r($this->master_record);
	print("\n\nPARENT:\n\n");
	print_r($this->parent);
	print("\n\nENTRY:\n\n");
	print_r($this->entry);
	print("\n\nCHILDREN:\n\n");
	print_r($this->children);
	print("</PRE>");
	*/
	}
	
?>