<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	$escape = static function($text) {
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	};

	$site = $this->handler->abstractglobals->site ?? NULL;
	$intro = is_callable([$site, 'OnlineCoursesIntro']) ? $site->OnlineCoursesIntro() : [
		'heading'=>'Online courses and resources',
		'description'=>'Choose a language course, explore a library, or find a tool for working with text.',
	];

	print('<div class="course-directory">');
	print('<h1>' . $escape($intro['heading']) . '</h1>');
	print('<p>' . $escape($intro['description']) . '</p>');

	foreach($this->course_directory as $group) {
		print('<section class="block">');
		print('<h2 class="block-title">' . $escape($group['title']) . '</h2>');
		print('<p>' . $escape($group['description']) . '</p>');
		print('<ul class="course-directory-links">');

		foreach($group['links'] as $link) {
			print('<li><a href="' . $escape($link['url']) . '">' . $escape($link['title']) . '</a>');
			if(isset($link['description'])) {
				print('<span>' . $escape($link['description']) . '</span>');
			}
			print('</li>');
		}

		print('</ul>');
		print('</section>');
	}

	print('</div>');

?>
