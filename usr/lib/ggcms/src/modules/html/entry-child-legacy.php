<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		THE LEGACY MARKUP of module_entrychild, kept whole for the proofs.

		entry-child.php extends this and prints the redesign's markup; the
		logic and the switches below are shared.  The conversion tools in the
		configuration repository's Development/entrychild/ set
		module_entrychild::$legacy_markup, so every conversion is still
		proven byte for byte against the loop it replaced.  When the last loop
		is converted, fold what is still used into entry-child.php and delete
		this file.

		One child entry in a listing: its thumbnail, its linked title in a
		header box, the publication year and length, the description, up to
		three quotes or else the start of its text, and up to ten tags.

		This block was pasted into some fifty child and grandchild loops
		across the site templates, about three hundred lines a time, and the
		copies drifted.  The differences that survived are real choices, so
		they are switches here rather than copies there:

			'thumbnail'       'square' (default) half-size icon in a 100px box,
			                  or 'banner', a fixed 200 by 50
			'linked'          FALSE shows the title and image without links
			'imagedirectory'  TRUE puts the image's FileDirectory in its path
			'fallbackimage'   '' (default), 'association' for the page's
			                  first associated entry's image, or 'master' for
			                  the master record's
			'excerpt'         'plain' (default), the first 750 characters with
			                  tags stripped, or 'formatted', through the
			                  cleanser's FormatListOutput()
			'rootlinks'       TRUE starts tag links with /
			'titlestyle'      'subtitle' (default) appends ": subtitle" to the
			                  title; 'author' links the first associated
			                  entry instead, ", by ..."; 'plain' is the
			                  title alone, cut at 50; 'full' the title uncut
			'linksuffix'      appended to the child's links, as '?action=index'
			'rootchildlinks'  TRUE starts the child's own links with /
			'linkprefix'      put before the child's code in its own links,
			                  as 'writings/' for a grandchild listed on
			                  the page of its grandparent
'publicationyear' FALSE leaves out the year of the child's
			                  Publication event, as the people pages do
			'lifespan'        TRUE shows the years of the child's birth and
			                  death, "(1869 &ndash; 1940)", in place of the
			                  Publication year, as a front page lists people
			'detailline'      'length' (default) opens the details with the
			                  word and character count; 'subtitle' with the
			                  subtitle in bold; 'linkedsubtitle' with the
			                  subtitle linked to the child and its author
			                  linked after it, both in bold
'headerlevel'     3 (default), or 2 for a larger title
			'plainfloat'      TRUE writes the clearing div as one line,
			                  as some copies did, instead of through the
			                  divider module
			'grandchildren'   TRUE takes the word count and the excerpt from
			                  the first grandchild when the child has no text
			'grandchildexcerpt'  how that excerpt is shown: 'formatted'
			                  (default), 'plain' with tags stripped, or FALSE
			                  for none, when only the word count is wanted
			'tagcounts'       TRUE shows how many entries carry each tag, from
			                  the page's tag counts; 'children' from the
			                  counts it keeps for its children
			'hoverprefix'     text the header box's hover starts with
			'grandchildhover' 'count' (default) hovers the first grandchild's
			                  length; 'titles' lists every grandchild's title

		Display() prints the whole entry.  A template that puts something of
		its own between the parts -- a quiz link, a listen button -- calls
		DisplayStart(), DisplayHeader(), DisplayDetails(), DisplayTags() and
		DisplayEnd() itself, with its own lines between them.  DisplayDetails()
		is itself DisplayDetailsOpen(), DisplayDetailsBody() and
		DisplayDetailsClose(), for a template that wraps the body.
	*/

	class module_entrychildlegacy extends module_spacing {
		public $that;
		public $child;
		public $thumbnail;
		public $linked;
		public $image_directory;
		public $fallback_image;
		public $excerpt;
		public $root_links;
		public $title_style;
		public $link_suffix;
		public $root_child_links;
		public $link_prefix;
		public $life_span;
		public $publication_year;
		public $detail_line;
		public $header_level;
		public $plain_float;
		public $grandchildren;
		public $tag_counts;
		public $grandchild_excerpt;
		public $hover_prefix;
		public $grandchild_hover;
		public $header;
		public $divider;
		public $entrysort;
		public $display_image;
		public $time_frame;
		
		public function __construct($args) {
			$this->that = $args['that'];
			$this->child = $args['child'];

			$this->thumbnail = $args['thumbnail'] ?? 'square';
			$this->linked = $args['linked'] ?? TRUE;
			$this->image_directory = $args['imagedirectory'] ?? FALSE;
			$this->fallback_image = $args['fallbackimage'] ?? '';
			$this->excerpt = $args['excerpt'] ?? 'plain';
			$this->root_links = $args['rootlinks'] ?? FALSE;
			$this->title_style = $args['titlestyle'] ?? 'subtitle';
			$this->link_suffix = $args['linksuffix'] ?? '';
			$this->root_child_links = $args['rootchildlinks'] ?? FALSE;
			$this->link_prefix = $args['linkprefix'] ?? '';
			$this->life_span = $args['lifespan'] ?? FALSE;
$this->publication_year = $args['publicationyear'] ?? TRUE;
			$this->detail_line = $args['detailline'] ?? 'length';
			$this->header_level = $args['headerlevel'] ?? 3;
			$this->plain_float = $args['plainfloat'] ?? FALSE;
			$this->grandchildren = $args['grandchildren'] ?? FALSE;
			$this->tag_counts = $args['tagcounts'] ?? FALSE;
			$this->grandchild_excerpt = $args['grandchildexcerpt'] ?? 'formatted';
			$this->hover_prefix = $args['hoverprefix'] ?? '';
			$this->grandchild_hover = $args['grandchildhover'] ?? 'count';

			if(!class_exists('module_header')) {
				ggreq('modules/html/header.php');
			}

			if(!class_exists('module_divider')) {
				ggreq('modules/html/divider.php');
			}

			if(!class_exists('module_entrysort')) {
				ggreq('modules/html/entry-sort.php');
			}

			$this->header = new module_header;
			$this->divider = new module_divider;
			$this->entrysort = new module_entrysort(['that'=>$this->that]);
		}

		public function Display() {
			$this->DisplayStart();
			$this->DisplayHeader();
			$this->DisplayDetails();
			$this->DisplayTags();
			$this->DisplayEnd();

			return TRUE;
		}

			// Start: the frame and the thumbnail
			// -------------------------------------------------------------

		public function DisplayStart() {
			print('<div class="horizontal-center width-100percent background-color-gray14 border-2px margin-top-5px">');

			$display_image = $this->DisplayImage();
			
				// Kept for a template that shows the same image again, as
				// revoltsource's grandchild tiles do.
			
			$this->display_image = $display_image;
			
			if(!empty($display_image)) {
				$this->DisplayThumbnail(['image'=>$display_image]);
			}

			return TRUE;
		}

		public function DisplayImage() {
			$child = $this->child;
			$display_image = NULL;

			if($child['image']) {
				$child_images = $child['image'];
				$child_image_count = count($child_images);

				if($child_image_count) {
					shuffle($child_images);
					$display_image = $child_images[0];
				}
			}

			if(!$display_image) {
				if($this->fallback_image === 'association') {
					$display_image = $this->that->entry['association'][0]['entry']['image'][0] ?? NULL;
				} elseif($this->fallback_image === 'master') {
					$display_image = $this->that->master_record['image'][0] ?? NULL;
				}
			}

			return $display_image;
		}

		public function DisplayThumbnail($args) {
			$display_image = $args['image'];
			$child = $this->child;

			print('<div class="border-2px background-color-gray15 margin-5px float-left">');
			print('<div class="border-2px background-color-gray15 margin-5px float-left">');

			if($this->thumbnail === 'banner') {
				print('<div class="background-color-gray0" style="width:200px;height:50px;">');
			} else {
				print('<div class="height-100px width-100px background-color-gray0">');
			}

			print('<div class="vertical-specialcenter">');

			if($this->linked) {
				print('<a href="' . $this->ChildURL() . '">');
			}

			print('<img width="');
			print($this->thumbnail === 'banner' ? 200 : ceil($display_image['IconPixelWidth'] / 2));
			print('" height="');
			print($this->thumbnail === 'banner' ? 50 : ceil($display_image['IconPixelHeight'] / 2));
			print('" src="');
			print($this->that->domain_object->GetPrimaryDomain(['lowercase'=>1, 'www'=>1]));
			print('/image/');

			if($this->image_directory) {
				print(implode('/', str_split($display_image['FileDirectory'])));
				print('/');
			}

			print($display_image['IconFileName']);
			print('">');

			if($this->linked) {
				print('</a>');
			}

			print('</div>');
			print('</div>');
			print('</div>');
			print('</div>');

			return TRUE;
		}

			// Header: the title, in a header box
			// -------------------------------------------------------------

		public function DisplayHeader() {
			$child = $this->child;

			$div_mouseover = $this->hover_prefix;

			if($child['textbody']) {
				$text_bodies = $child['textbody'];
				$text_body_count = count($text_bodies);

				if($text_body_count) {
					$first_textbody = $text_bodies[0];

					$div_mouseover .= number_format($first_textbody['WordCount']) . ' Words / ' . number_format($first_textbody['CharacterCount']) . ' Characters';
				}
			} elseif($this->grandchildren && $this->grandchild_hover === 'titles') {
				$grandchildren = $child['children'] ?? NULL;
				
				if($grandchildren && is_array($grandchildren) && count($grandchildren)) {
					$div_mouseover = implode(', ', array_column($grandchildren, 'Title')) . '...';
				}
			} elseif($this->grandchildren) {
				$first_grandchild = $this->FirstGrandchild();

				if($first_grandchild) {
					$grandchild = $first_grandchild['grandchild'];
					$grandchild_textbody = $first_grandchild['textbody'];

					$div_mouseover .= ($grandchild['Title'] ?? '') . ' : ' . number_format($grandchild_textbody['WordCount'] ?? 0) . ' Words / ' . number_format($grandchild_textbody['CharacterCount'] ?? 0) . ' Characters';
				}
			}

			$this->header->display([
				'title'=>$this->ChildTitle(),
				'divmouseover'=>$div_mouseover,
				'level'=>$this->header_level,
				'divclass'=>'border-2px background-color-gray15 margin-5px float-left',
				'textclass'=>'padding-0px margin-5px horizontal-left font-family-tahoma',
				'imagedivclass'=>'border-2px margin-5px background-color-gray10',
				'imageclass'=>'border-1px',
				'domainobject'=>$this->that->domain_object,
				'leftimageenable'=>0,
				'rightimageenable'=>0,
			]);

			return TRUE;
		}

			/*
				The first grandchild in sort order that has text.  Each copy
				walked the sorted list keeping the first textbody it met, so a
				grandchild without one was passed over.  'found' is FALSE when
				there are grandchildren but none has text; the copies then
				named the last grandchild with an empty count, and so does
				this, since it is what the pages show.
			*/

		public function FirstGrandchild() {
			$grandchildren = $this->child['children'] ?? NULL;

			if(!$grandchildren || !is_array($grandchildren) || !count($grandchildren)) {
				return NULL;
			}

			$sorted_grandchildren = $this->entrysort->Sort(['entries'=>$grandchildren]);

			foreach($sorted_grandchildren as $grandchild) {
				if(!empty($grandchild['textbody'][0])) {
					return [
						'found'=>TRUE,
						'grandchild'=>$grandchild,
						'textbody'=>$grandchild['textbody'][0],
					];
				}
			}

			return [
				'found'=>FALSE,
				'grandchild'=>end($sorted_grandchildren),
				'textbody'=>NULL,
			];
		}

		public function ChildTitle() {
			if($this->title_style === 'author' || $this->title_style === 'plain') {
				return $this->ChildTitle_Author();
			}

			if($this->title_style === 'full') {
				return '<a href="' . $this->ChildURL() . '">' . $this->child['Title'] . '</a>';
			}

			$child = $this->child;

			$title_max = 50;
			$title_popup = 0;

			if($child['Subtitle']) {
				$title_max = 30;
			}

			$full_child_title = $child['Title'];

			if(strlen($full_child_title) > $title_max) {
				$full_child_title = mb_strcut($full_child_title, 0, $title_max) . '...';
				$title_popup = 1;
			}

			if($child['Subtitle']) {
				$full_child_title .= ' : ';

				$full_child_subtitle = $child['Subtitle'];

				if(strlen($full_child_subtitle) > $title_max) {
					$full_child_subtitle = mb_strcut($full_child_subtitle, 0, $title_max) . '...';
				}

				$full_child_title .= $full_child_subtitle;
				$title_popup = 1;
			}

			$child_title = $this->linked ? '<a href="' . $this->ChildURL() . '"' : '<span';

			if($title_popup) {
				$popup_title = $child['Title'];

				if($child['Subtitle']) {
					$popup_title .= ' : ';
					$popup_title .= $child['Subtitle'];
				}

				$child_title .= ' title="' . ggattr($popup_title) . '"';
			}

			$child_title .= '>';
			$child_title .= $full_child_title;
			$child_title .= $this->linked ? '</a>' : '</span>';

			return $child_title;
		}

		public function ChildURL() {
			return ($this->root_child_links ? '/' : '') . $this->link_prefix . $this->child['Code'] . '/view.php' . $this->link_suffix;
		}

		public function ChildTitle_Author() {
			$child = $this->child;

			$has_author = $this->title_style === 'author' && $child['association'] && count($child['association']);

			$title_max = $has_author ? 30 : 50;

			$child_title_full = $child['Title'];
			$popup_title = 0;

			if(strlen($child_title_full) > $title_max) {
				$child_title_full = mb_strcut($child_title_full, 0, $title_max) . '...';
				$popup_title = 1;
			}

			$child_title = $this->linked ? '<a href="' . $this->ChildURL() . '"' : '<span';

			if($popup_title) {
				$child_title .= ' title="' . ggattr($child['Title']) . '"';
			}

			$child_title .= '>';
			$child_title .= $child_title_full;
			$child_title .= $this->linked ? '</a>' : '</span>';

			if($has_author) {
				$author = $child['association'][0]['entry'];

				$child_title .= ', by ';

				$author_title = $author['Title'];
				$author_popup = 0;

				if(strlen($author_title) > 20) {
					$author_title = mb_strcut($author_title, 0, 20) . '...';
					$author_popup = 1;
				}

				$child_title .= '<a href="' . $this->that->EntryAssociationURL(['section'=>$this->that->handler->globals->AssociationSectionCode(), 'code'=>$author['Code']]) . '"';

				if($author_popup) {
					$child_title .= ' title="' . ggattr($author['Title']) . '"';
				}

				$child_title .= '>';
				$child_title .= $author_title;
				$child_title .= '</a>';
			}

			return $child_title;
		}

			// Details: year and length, description, quotes or text
			// -------------------------------------------------------------

		public function DisplayDetails() {
			$this->DisplayDetailsOpen();
			$this->DisplayDetailsBody();
			$this->DisplayDetailsClose();
			
			return TRUE;
		}
		
		public function DisplayDetailsOpen() {
			print('<p class="horizontal-left margin-5px font-family-arial">');
			
			$this->time_frame = $this->TimeFrame();
			
			if($this->detail_line === 'subtitle') {
				$this->DisplayTimeFrameAndSubtitle(['timeframe'=>$this->time_frame]);
			} elseif($this->detail_line === 'linkedsubtitle') {
				$this->DisplayTimeFrameAndLinkedSubtitle(['timeframe'=>$this->time_frame]);
			} else {
				$this->DisplayTimeFrameAndLength(['timeframe'=>$this->time_frame]);
			}
			
			return TRUE;
		}
		
		public function DisplayDetailsBody() {
			$this->DisplayDescription(['timeframe'=>$this->time_frame]);
			
			if($this->child['quote']) {
				$this->DisplayQuotes();
			} else {
				$this->DisplayExcerpt();
			}
			
			return TRUE;
		}
		
		public function DisplayDetailsClose() {
			print('</p>');
			
			$this->DisplayClearFloat();
			
			return TRUE;
		}

		public function TimeFrame() {
			if($this->life_span) {
				return $this->LifeSpan();
			}

			$child = $this->child;
			$time_frame = '';
			$publication_event = NULL;

			if($this->publication_year && $child['eventdate']) {
				$child_event_count = count($child['eventdate']);

				for($i = 0; $i < $child_event_count; $i++) {
					$child_event = $child['eventdate'][$i];

					if($child_event['Title'] == 'Publication') {
						$publication_event = $child_event;
					}

					if($publication_event) {
						$i = $child_event_count;
					}
				}

				if($publication_event) {
					if($publication_event['EventDateTime'] != '0000-00-00 00:00:00') {
						$event_date_pieces = explode('-', $publication_event['EventDateTime']);
						$time_frame .= $event_date_pieces[0];
					} else {
						$time_frame .= '?';
					}
				}
			}

			return $time_frame;
		}

			/*
				The years of birth and death, as module_entryassociation's
				LifeYears() writes them on an author's card.  That module is
				not borrowed here: its constructor fills the page's own
				associations from its parent's.
			*/

		public function LifeSpan() {
			$birth_event = NULL;
			$death_event = NULL;

			foreach((array) $this->child['eventdate'] as $child_event) {
				if($child_event['Title'] === 'Birth Day') {
					$birth_event = $child_event;
				} elseif($child_event['Title'] === 'Death Day') {
					$death_event = $child_event;
				}
			}

			if(!$birth_event && !$death_event) {
				return '';
			}

			$years = [];

			foreach([$birth_event, $death_event] as $event) {
				if($event && $event['id'] && $event['EventDateTime'] != '0000-00-00 00:00:00') {
					$years[] = $this->LifeSpanYear(['event'=>$event]);
				} else {
					$years[] = '?';
				}
			}

			return '(' . implode(' &ndash; ', $years) . ')';
		}

		public function LifeSpanYear($args) {
			if(!class_exists('module_entrychildren')) {
				ggreq('modules/html/entry-children.php');
			}

			$entry_children = new module_entrychildren(['that'=>$this->that, 'header'=>'', 'entrysort'=>$this->entrysort]);

			return $entry_children->FormatDate(['date'=>explode('-', $args['event']['EventDateTime'])[0] . '-00-00']);
		}

		public function DisplayTimeFrameAndLength($args) {
			$time_frame = $args['timeframe'];
			$child = $this->child;

			print('<strong>');

			if($time_frame) {
				print($time_frame);
			}

			if($child['textbody'] && count($child['textbody'])) {
				if($time_frame) {
					print(' ~ ');
				}

				$first_textbody = $child['textbody'][0];

				print('(');
				print(number_format($first_textbody['WordCount']));
				print(' Words / ');
				print(number_format($first_textbody['CharacterCount']));
				print(' Characters');
				print(')');
			}

			print('</strong> ');

			return TRUE;
		}

		public function DisplayTimeFrameAndSubtitle($args) {
			$time_frame = $args['timeframe'];
			$child = $this->child;

			if($time_frame) {
				print($time_frame);
			}

			if($child['Subtitle']) {
				if($time_frame) {
					print(' ~ ');
				}

				print('<strong>');
				print($child['Subtitle']);
				print('</strong>');
			}

			return TRUE;
		}

		public function DisplayTimeFrameAndLinkedSubtitle($args) {
			$time_frame = $args['timeframe'];
			$child = $this->child;
			
			if($time_frame) {
				print($time_frame);
			}
			
			$author = $child['association'][0]['entry'] ?? NULL;
			
			if(!$child['Subtitle'] && empty($author['Title'])) {
				return FALSE;
			}
			
			if($time_frame) {
				print(' ~ ');
			}
			
			print('<strong>');
			print('<a href="' . $this->ChildURL() . '">');
			
			if($child['Title'] && $child['Subtitle']) {
				print(' : ');
			}
			
			if($child['Subtitle']) {
				print($child['Subtitle']);
			}
			
			print('</a>');
			
			if(!empty($author['Title'])) {
				print(', by ');
				print('<a href="' . $this->that->EntryAssociationURL(['section'=>$this->that->handler->globals->AssociationSectionCode(), 'code'=>$author['Code']]) . ggurl($this->link_suffix) . '">');
				print($author['Title']);
				print('</a>');
			}
			
			print('</strong>');
			
			return TRUE;
		}
		
		public function DisplayDescription($args) {
			$time_frame = $args['timeframe'];
			$child = $this->child;

			if(!$child['description']) {
				return FALSE;
			}

			$description = $child['description'][0];

			if(!$description || !$description['Description']) {
				return FALSE;
			}

			print('<em>');

			if($time_frame || $child['Subtitle']) {
				print(' : ');
			}

			print($description['Description']);
			print(' ');
			print('</em>');

			$this->DisplaySource(['source'=>$description['Source']]);

			return TRUE;
		}

		public function DisplayQuotes() {
			$child_quotes = $this->child['quote'];
			$max_limit = min(count($child_quotes), 3);

			shuffle($child_quotes);

			for($i = 0; $i < $max_limit; $i++) {
				$quote = $child_quotes[$i];

				if($quote && $quote['Quote']) {
					print(' <br>&bull; ');
					print('"');
					print(str_replace('"', '\'', $quote['Quote']));
					print('"');

					$this->DisplaySource(['source'=>$quote['Source']]);
				}
			}

			return TRUE;
		}

		public function DisplayExcerpt() {
			$child = $this->child;

			if(!$child['textbody'] || !count($child['textbody'])) {
				return $this->DisplayGrandchildExcerpt();
			}

			$first_textbody = $child['textbody'][0];

			if($this->excerpt === 'formatted') {
				$text_display = $this->that->cleanser_object->FormatListOutput([
					'text'=>$first_textbody['FirstThousandCharacters'],
				]);
			} else {
				$text_display = strip_tags($first_textbody['FirstThousandCharacters']);

				if(strlen($text_display) > 750) {
					$text_display = mb_strcut($text_display, 0, 750) . '...';
				}
			}

			if(!$text_display) {
				return $this->DisplayGrandchildExcerpt();
			}

			print('<br>');
			print($text_display);

			$this->DisplaySource(['source'=>$first_textbody['Source']]);

			return TRUE;
		}

		public function DisplayGrandchildExcerpt() {
			if(!$this->grandchildren || !$this->grandchild_excerpt) {
				return FALSE;
			}

			$first_grandchild = $this->FirstGrandchild();

			if(!$first_grandchild) {
				return FALSE;
			}

			if($this->grandchild_excerpt === 'plain') {
				$grandchild_text = $first_grandchild['textbody']['FirstThousandCharacters'] ?? '';

				print(strip_tags((string)$grandchild_text));

				if(strlen((string)$grandchild_text) == 1000) {
					print('...');
				}

				return TRUE;
			}

			$text_display = $this->that->cleanser_object->FormatListOutput([
				'text'=>$first_grandchild['textbody']['FirstThousandCharacters'] ?? NULL,
			]);

			print("<BR>");
			print($text_display);

			return TRUE;
		}

		public function DisplaySource($args) {
			$source = $args['source'];

			if(!$source) {
				return FALSE;
			}

			if(strlen($source) > 50) {
				$source = mb_strcut($source, 0, 50) . '...';
			}

			print(' (From : ' . $source . '.)');

			return TRUE;
		}

			// Tags, and the end of the frame
			// -------------------------------------------------------------

		public function DisplayTags() {
			$child = $this->child;

			if(!$child['tag'] || !count($child['tag'])) {
				return FALSE;
			}

			$tags = $child['tag'];
			$max_limit = min(count($tags), 10);

			shuffle($tags);

			for($i = 0; $i < $max_limit; $i++) {
				$tag = $tags[$i];

				print('<div class="border-2px background-color-gray15 margin-left-5px margin-bottom-5px float-left">');
				print('<span class="horizontal-left margin-5px font-family-arial">');
				print('<a href="' . ($this->root_links ? '/' : '') . 'view.php?action=browseByTag&tag=' . urlencode($tag['Tag']) . '">');
				print($tag['Tag']);

				if($this->tag_counts) {
					$tag_counts = $this->tag_counts === 'children' ? $this->that->tag_counts['children'] : $this->that->tag_counts;

					print(' (');
					print(number_format($tag_counts[$tag['Tag']] ?? 0));
					print(')');
				}

				print('</a>');
				print('</span>');
				print('</div>');
			}

			$this->DisplayClearFloat();

			return TRUE;
		}

		public function DisplayEnd() {
			print('</div>');

			return TRUE;
		}

		public function DisplayClearFloat() {
			if($this->plain_float) {
				print('<div class="clear-float"></div>');

				return TRUE;
			}

			$this->divider->displaystart([
				'class'=>'clear-float',
			]);

			$this->divider->displayend([
			]);

			return TRUE;
		}
	}

?>
