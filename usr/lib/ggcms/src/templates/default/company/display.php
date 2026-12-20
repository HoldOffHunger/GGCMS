<?php

		// J-460: the company page.  Every fact here is either the business's
		// name, CompanyName() in the abstract globals, or already stated by the
		// terms (the place whose law governs them).  A site may give its own words
		// through CompanyIntro().

	$escape = static function($text) {
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	};

	$site = $this->handler->abstractglobals->site ?? NULL;
	$company_name = $this->CompanyName();
	$intro = is_callable([$site, 'CompanyIntro']) ? $site->CompanyIntro() : [
		'heading'=>'Company',
		'paragraphs'=>[
			'These sites are run by ' . $company_name . '.',
			'They are a one-person project: language courses, a library of books, and software, free to read and use.',
			'Its terms of service are governed by the law of San Francisco, California, USA.',
		],
	];

	print('<div class="company">');
	print('<h1>' . $escape($intro['heading']) . '</h1>');

	foreach($intro['paragraphs'] as $paragraph) {
		print('<p>' . $escape($paragraph) . '</p>');
	}

	print('<p>To reach ' . $escape($company_name) . ', use the <a href="/contact.php">contact page</a>.</p>');

	if(is_callable([$site, 'FooterLinksToCareers']) && $site->FooterLinksToCareers()) {
		print('<p>There are no open positions; the <a href="/careers.php">careers page</a> says how to volunteer.</p>');
	}

	print('</div>');

?>
