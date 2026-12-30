<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			Every historical citation an entry has (J-952): the site bar and
			breadcrumbs as the reading page has them, a heading that links
			back to the entry, and then each citation in order of priority.
		*/

	require_once(GGCMS_DIR . 'modules/spacing.php');
	require_once(GGCMS_DIR . 'modules/html/divider.php');
	require_once(GGCMS_DIR . 'modules/html/entry-date.php');
	require_once(GGCMS_DIR . 'modules/html/entry-header.php');
	require_once(GGCMS_DIR . 'modules/html/breadcrumbs.php');
	require_once(GGCMS_DIR . 'modules/html/navigation.php');

	$entrydate = new module_entrydate(['that'=>$this]);
	$time_data = $entrydate->getSimpleData();

	$entryheader = new module_entryheader(['that'=>$this, 'time_frame'=>$time_data['text']]);
	$entryheader->DisplaySiteBar();

	print('<div class="page-tools">');
	$breadcrumbs = new module_breadcrumbs(['that'=>$this, 'subpage'=>'What others have said']);
	$breadcrumbs->Display();
	print('</div>');

	$historical_citations = $this->HistoricalCitations();
	$count = count($historical_citations->Citations());
	$title = htmlspecialchars((string)$this->entry['Title'], ENT_QUOTES, 'UTF-8');

	print('<article class="sheet citations-sheet"><div class="sheet-inner">');
	print('<h1 class="page-title">What others said of <a href="./">' . $title . '</a></h1>');
	print('<p class="page-subtitle">' . $count . ($count === 1 ? ' writer' : ' writers') . ', each in their own words</p>');

	$historical_citations->DisplayAll([]);

	print('<p class="historical-citations-all"><a href="./">Back to ' . $title . '</a></p>');
	print('</div></article>');

	$footer = new module_navigation([
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'domainobject'=>$this->domain_object,
	]);
	$footer->DisplayBottomNavigation(['thispage'=>'']);

?>