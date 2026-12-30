<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// J-459: the careers page.  A site may give its own words through
		// CareersIntro(); the default below says honestly that nothing is open.

	$escape = static function($text) {
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	};

	$site = $this->handler->abstractglobals->site ?? NULL;
	$intro = is_callable([$site, 'CareersIntro']) ? $site->CareersIntro() : [
		'heading'=>'Careers',
		'paragraphs'=>[
			'There are no open positions right now.',
			'These sites are a one-person project: language courses, a library of books, and software, all written, built and looked after by one person.',
		],
	];

	print('<div class="careers">');
	print('<h1>' . $escape($intro['heading']) . '</h1>');

	foreach($intro['paragraphs'] as $paragraph) {
		print('<p>' . $escape($paragraph) . '</p>');
	}

	print('<p>If you would like to volunteer, or to hear if that ever changes, get in touch through the <a href="/contact.php">contact page</a>.</p>');

	if(is_callable([$site, 'FooterLinksToCompany']) && $site->FooterLinksToCompany()) {
		print('<p>More about who runs these sites is on the <a href="/company.php">company page</a>.</p>');
	}

	print('</div>');

?>
