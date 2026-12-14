<?php

	ggreq('modules/spacing.php');

	ggreq('modules/html/entry-header.php');
	ggreq('modules/html/entry-index-header.php');

	$heading = 'Search';

	if($this->search_term) {
		$heading = 'Search: ' . $this->EscapeSearchText(['text'=>$this->search_term]);
	}

	$entryindexheader = new module_entryindexheader([
		'that'=>$this,
		'main_text'=>$heading,
		'sub_text'=>'',
		'sub2_text'=>'',
		'sub_title'=>'',
	]);
	$entryindexheader->Display();

	ggreq('modules/html/view-top-bar.php');
	$viewtopbar = new module_viewtopbar(['that'=>$this, 'subpage'=>'Search']);
	$viewtopbar->Display(['file'=>__FILE__]);

	print('<div class="block page-wide">');
	print('<form method="get" action="search.php">');
	print('<p>');
	print('<label for="search">Search</label> ');
	print('<input id="search" name="search" type="search" value="' . $this->EscapeSearchText(['text'=>(string)$this->search_term]) . '"> ');
	print('<label for="perpage">Per page</label> ');
	print('<select id="perpage" name="perpage">');

	foreach([10, 20, 50, 100] as $per_page) {
		print('<option value="' . $per_page . '"');

		if((int)$this->perpage === $per_page) {
			print(' selected');
		}

		print('>' . $per_page . '</option>');
	}

	print('</select> ');
	print('<button type="submit">Search</button>');
	print('</p>');
	print('</form>');

	if($this->search_term && $this->search_results_count) {
		if($this->search_relaxed) {
			print('<p>No page matched every word. These match some of them.</p>');
		}

		print('<p>');
		print('Viewing ' . (int)$this->search_record_start_index . ' to ' . (int)$this->search_record_end_index);
		print(' of ' . (int)$this->search_results_count . '.');
		print('</p>');

		print('<div class="entry-list">');

		foreach($this->entries as $entry) {
			$url = $this->SearchEntryURL(['entry'=>$entry]);
			$title = '';

			if(!empty($entry['Title'])) {
				$title = $entry['Title'];
			} elseif(!empty($entry['ListTitle'])) {
				$title = $entry['ListTitle'];
			}

			$description = '';

			if(!empty($entry['description'][0]['Description'])) {
				$description = trim(html_entity_decode(strip_tags($entry['description'][0]['Description']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
			}

			$href = $this->EscapeSearchText(['text'=>$url]);
			print('<article class="entry-card">');
			print('<div class="entry-card-body">');
			print('<h3 class="entry-card-title">');

			if($url) {
				print('<a href="' . $href . '"');

				if($description !== '') {
					print(' title="' . $this->EscapeSearchText(['text'=>$description]) . '"');
				}

				print('>' . $this->EscapeSearchText(['text'=>$title]) . '</a>');
			} else {
				print($this->EscapeSearchText(['text'=>$title]));
			}

			print('</h3>');

			if(!empty($entry['Subtitle'])) {
				print('<p class="entry-card-subtitle">' . $this->EscapeSearchText(['text'=>$entry['Subtitle']]) . '</p>');
			}

			if(!empty($entry['matchedtext'])) {
				print('<p class="entry-card-excerpt">' . $entry['matchedtext'] . '</p>');
			}

			print('</div>');
			print('</article>');
		}

		print('</div>');

		if($this->total_pages > 1) {
			print('<p class="entry-card-meta">');
			print('Page ' . (int)$this->page . ' of ' . (int)$this->total_pages . '. ');

			if($this->page > 1) {
				print('<a href="' . $this->SearchPageHref(['page'=>$this->page - 1]) . '">Previous</a> ');
			}

			if($this->page < $this->total_pages) {
				print('<a href="' . $this->SearchPageHref(['page'=>$this->page + 1]) . '">Next</a>');
			}

			print('</p>');
		}

		if($this->search_suggestions) {
			print('<h2 class="block-title">Closest titles</h2>');
			print('<div class="entry-list">');

			foreach($this->search_suggestions as $entry) {
				$url = $this->SearchEntryURL(['entry'=>$entry]);
				$title = !empty($entry['Title']) ? $entry['Title'] : '';
				print('<article class="entry-card"><div class="entry-card-body"><h3 class="entry-card-title">');

				if($url) {
					print('<a href="' . $this->EscapeSearchText(['text'=>$url]) . '">' . $this->EscapeSearchText(['text'=>$title]) . '</a>');
				} else {
					print($this->EscapeSearchText(['text'=>$title]));
				}

				print('</h3></div></article>');
			}

			print('</div>');
		}
	} elseif($this->search_term) {
		print('<p>Nothing matched.</p>');

		if($this->search_suggestions) {
			print('<h2 class="block-title">Closest titles</h2>');
			print('<div class="entry-list">');

			foreach($this->search_suggestions as $entry) {
				$url = $this->SearchEntryURL(['entry'=>$entry]);
				$title = !empty($entry['Title']) ? $entry['Title'] : '';
				print('<article class="entry-card"><div class="entry-card-body"><h3 class="entry-card-title">');

				if($url) {
					print('<a href="' . $this->EscapeSearchText(['text'=>$url]) . '">' . $this->EscapeSearchText(['text'=>$title]) . '</a>');
				} else {
					print($this->EscapeSearchText(['text'=>$title]));
				}

				print('</h3></div></article>');
			}

			print('</div>');
		}
	}

	if($this->search_term && !$this->search_results_count && $this->search_sections) {
		print('<h2 class="block-title">Sections</h2>');
		print('<ul>');

		foreach($this->search_sections as $section) {
			$section_title = isset($section['title']) ? $section['title'] : '';
			$section_url = isset($section['url']) ? $section['url'] : '';

			if($section_title === '' || $section_url === '') {
				continue;
			}

			print('<li><a href="' . $this->EscapeSearchText(['text'=>$section_url]) . '">' . $this->EscapeSearchText(['text'=>$section_title]) . '</a></li>');
		}

		print('</ul>');
	}

	print('</div>');

	ggreq('modules/html/navigation.php');
	$navigation = new module_navigation([
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'domainobject'=>$this->domain_object,
	]);
	$navigation->DisplayBottomNavigation(['thispage'=>'Search']);

?>
