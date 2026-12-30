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
		'title'=>$this->domain_object->primary_domain . ' System Status : View Error',
		'image'=>'system-status-icon.jpg',
		'divmouseover'=>'Hey, no fighting!',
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
			
			// Display 'Back to Master C.' Link
		
		// -------------------------------------------------------------
	
	$return_to_master_c_args = [
		'title'=>'Return to the Master Control Program',
		'image'=>'master-c-icon.jpg',
		'divmouseover'=>'The Grand Master C.',
		'imagemouseover'=>'Master C is in the house!',
		'level'=>3,
		'divclass'=>'width-400px border-2px margin-left-20px margin-top-5px background-color-gray13',
		'textclass'=>'margin-0px horizontal-center vertical-center',
		'imagedivclass'=>'border-2px margin-5px background-color-gray10',
		'imageclass'=>'border-1px height-75px',
		'domainobject'=>$this->domain_object,
		'leftimageenable'=>1,
		'rightimageenable'=>0,
		'link'=>'master-c.php',
	];
	
	$header->display($return_to_master_c_args);
			
			// Display Instructions
		
		// -------------------------------------------------------------
	
	$error = $this->error;
	$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	
	$primary_url = $this->domain_object->GetPrimaryDomain(['lowercase'=>1, 'www'=>1]);
	
	$version_list_display_args = [
		'options'=>[
			'tableheaders'=>0,
			'tableclass'=>'width-70percent horizontal-center border-2px background-color-gray13 margin-top-14px',
			'rowclass'=>'border-1px horizontal-left',
			'cellclass'=>[
				'border-1px vertical-top',
				'border-1px width-100percent vertical-top',
			],
		],
		'list'=>[[
			'Viewing InternalServerError #' . $error['id'] . ' for ' . $this->client . '.',
		]],
	];
	$generic_list->Display($version_list_display_args);
	
			// Display Error
		
		// -------------------------------------------------------------
		
	print('<div class="horizontal-center width-70percent margin-top-5px margin-bottom-5px border-2px">');
	print('<h3>Error</h3>');
	print('</div>');
	
	print("<PRE>");
	print($escape(print_r($this->error, TRUE)));
	print("</PRE>");
	
			// Display Occurrences
		
		// -------------------------------------------------------------
	
		/*
			The ticket above is the defect.  These are the times it happened, and
			the URLs it happened on -- the fifty most recent of them.
		*/
	
	$error_instances = $this->error_instances;
	$error_instances_count = $error_instances ? count($error_instances) : 0;
	
	if($error_instances_count) {
		print('<div class="horizontal-center width-70percent margin-top-5px margin-bottom-5px border-2px">');
		print('<h3>Occurrences</h3>');
		print('</div>');
		
		$occurrences = [[
			'Date',
			'URL',
		]];
		
		for($i = 0; $i < $error_instances_count; $i++) {
			$error_instance = $error_instances[$i];
			
			$occurrences[] = [
				'<nobr>' . $escape($error_instance['OriginalCreationDate']) . '</nobr>',
				$escape($error_instance['URL']),
			];
		}
		
		$occurrence_list_display_args = [
			'options'=>[
				'tableheaders'=>0,
				'tableclass'=>'width-70percent horizontal-center border-2px background-color-gray13 margin-top-14px',
				'rowclass'=>'border-1px horizontal-left',
				'cellclass'=>[
					'border-1px vertical-top',
					'border-1px width-100percent vertical-top',
				],
			],
			'list'=>$occurrences,
		];
		$generic_list->Display($occurrence_list_display_args);
	}
	
	
	if($this->error_reports ?? []) {
		print('<section class="warroom-reader-reports" style="max-width:70rem;margin:1.5rem auto;padding:0 1rem">');
		print('<h2>Reader reports</h2>');
		foreach($this->error_reports as $report) {
			print('<article style="border:1px solid #8886;border-radius:.75rem;padding:1rem;margin:.75rem 0;overflow-wrap:anywhere">');
			print('<p>' . $escape($report['OriginalCreationDate']) . ' · ' . $escape($report['URL']) . '</p>');
			print('<p style="white-space:pre-wrap">' . $escape($report['UserReport']) . '</p></article>');
		}
		print('</section>');
	}

?>