<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// J-460: the company page.  Its facts come from the abstract globals:
		// the business's name, CompanyName(), and the place whose law governs
		// the terms, GoverningLawPlace(), which the terms page shows too.  A
		// site may give its own words through CompanyIntro().

	$escape = static function($text) {
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	};

	$site = $this->handler->abstractglobals->site ?? NULL;
	$company_name = $this->CompanyName();
	$intro = is_callable([$site, 'CompanyIntro']) ? $site->CompanyIntro() : [
		'heading'=>'Company',
		'paragraphs'=>[
			'These sites are run by ' . $company_name . '.',
			'The sites are academic and educational: they offer language courses, a library of books, and software.',
			'The terms of service are governed by the law of ' . $this->GoverningLawPlace() . '.',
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
