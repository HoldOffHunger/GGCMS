<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			A text laid out for reading: the text on a paper sheet at a
			comfortable measure, and beside it on wide screens -- below it on
			narrow ones -- the catalogue record, the formats, where it sits
			among its neighbours, how to cite it, who wrote it, and its tags.

			Everything it prints comes from the ordinary modules; this only
			decides where each goes.  A template's HTML branch becomes

				ggreq('modules/html/reading-page.php');
				$reading_page = new module_readingpage(['that'=>$this, 'chapters'=>'Chapters']);
				$reading_page->Display(['file'=>__FILE__]);

			and every other format -- the printer-friendly and inverted-colour
			pages too, which are the plain document -- is module_entryformats's,
			in entry-formats.php.

			Switches:
			  chapters     the heading over the entry's children, or FALSE
			               where the entry has none to show -- a chapter
			  counted      what the count beside that heading counts; chapters
			               by default.  It counts everything below the entry,
			               so RevoltSource's six topics, with their themes and
			               quotes, are 174 entries rather than 174 chapters
			  authors      how many associations to show as author cards;
			               0 for all of them
			  pictures_first
			               TRUE for a site whose entries are pictures before
			               they are text -- MasereelGroup's woodcuts -- to
			               show the images under the title, in .lead-pictures,
			               rather than after everything else
			  directory    TRUE for an entry that is a link to another site --
			               RevoltLink's -- to lead with the way out to it, and
			               show each child's site on its card; 'archived' for
			               sites long gone, sent to the Wayback Machine
			  body         a text the template makes itself rather than reads
			               from the record -- AnarchistCode's code of conduct,
			               privacy policy and terms, written by the engine's
			               traits -- as HTML, set where the record's text goes
			  lead         HTML the template makes to stand under the title,
			               ahead of the description -- YallHearingThis's video
			               player, built from the show's YouTube link
			  associated   the heading over the entries that associate to this
			               one -- an artist's shows, a person's works -- or
			               FALSE, the default, to leave them out

			What a site adds for its readers -- "Back to top", sections that
			fold away, long lists shortened -- is the site's choice in its
			view globals rather than the template's: see entry-sections.php.
		*/

	class module_readingpage extends module_spacing {
		public $that;
		public $chapters;
		public $authors;
		public $pictures_first;
		public $counted;
		public $directory;
		public $body;
		public $lead;
		public $associated;

		public function __construct($args) {
			$this->that = $args['that'];
			$this->chapters = array_key_exists('chapters', $args) ? $args['chapters'] : 'Chapters';
			$this->authors = array_key_exists('authors', $args) ? (int) $args['authors'] : 0;
			$this->pictures_first = !empty($args['pictures_first']);
			$this->counted = !empty($args['counted']) ? $args['counted'] : 'chapters';
			$this->directory = !empty($args['directory']) ? $args['directory'] : FALSE;
			$this->body = $args['body'] ?? NULL;
			$this->lead = $args['lead'] ?? NULL;
			$this->associated = !empty($args['associated']) ? $args['associated'] : FALSE;

			foreach([
				'entry-association', 'entry-comments', 'entry-controls', 'entry-date', 'entry-description',
				'entry-header', 'entry-image', 'entry-likes', 'entry-link', 'entry-navigation', 'entry-quote',
				'entry-record', 'entry-share', 'entry-sort', 'entry-tag', 'entry-textbody', 'entry-children',
				'alternateformats', 'breadcrumbs', 'divider', 'navigation', 'entry-sections', 'entry-historical-citations',
			] as $module) {
				require_once(GGCMS_DIR . 'modules/html/' . $module . '.php');
			}
		}

		public function Display($args) {
			$that = $this->that;

				/*
					First, because it reaches into a chapter's parent for an
					author the chapter does not name itself, and the byline
					should see that author too.
				*/

			$association = new module_entryassociation(['that'=>$that, 'header'=>'']);

			$entrydate = new module_entrydate(['that'=>$that]);
			$time_data = $entrydate->getSimpleData();

			$entryheader = new module_entryheader(['that'=>$that, 'time_frame'=>$time_data['text']]);
			$formats = new module_alternateformats(['that'=>$that]);
			$share = new module_entryshare(['that'=>$that]);
			$comments = new module_entrycomments(['that'=>$that]);
			$record = new module_entryrecord(['that'=>$that]);
			$navigation = new module_entrynavigation(['that'=>$that]);

			$entryheader->DisplaySiteBar();

			$this->DisplayAdminControls($args);

			print('<div class="page-tools">');
			$breadcrumbs = new module_breadcrumbs(['that'=>$that]);
			$breadcrumbs->Display();
			print('</div>');

			print('<div class="read-grid">');

					// The sheet

				// -------------------------------------------------------------

			print('<article class="sheet"><div class="sheet-inner">');

			$entryheader->DisplayTitleBlock();

			print('<div class="actions">');

			if(($that->entry['textbody'] && $that->counts['textbody']) || $this->body !== NULL) {
				$formats->DisplayListen();
			}

			if($formats->OffersDownloads()) {
				print('<a class="action" href="#formats">Download<span class="action-count">' . count($formats->getFormats()) . ' formats</span></a>');
			}

			print('<a class="action" href="#cite">Cite</a>');
			$share->DisplayPermalink();

			print('<span class="actions-spacer"></span>');

			$likes = new module_entrylikes(['that'=>$that]);
			$likes->Display();

			$comments->DisplayLinkBox();

			print('</div>');

			$images = new module_entryimage(['that'=>$that]);

			if($this->pictures_first) {
				print('<div class="lead-pictures">');
				$images->DisplayLead();
				print('</div>');
			}

			if($this->lead !== NULL) {
				print('<div class="lead-media">' . $this->lead . '</div>');
			}

			$description = new module_entrydescription(['that'=>$that, 'header'=>'']);
			$description->Display();

			$links = new module_entrylink(['that'=>$that]);

			if($this->directory) {
				$links->DisplayLead(['archived'=>$this->directory === 'archived']);
			}

			$quotes = new module_entryquotes(['that'=>$that]);
			$quotes->Display(['max'=>1, 'header'=>'']);

			$textbody = new module_entrytextbody(['that'=>$that, 'noalts'=>TRUE]);
			$textbody->Display();

			if($this->body !== NULL) {
				print('<section class="block text document" id="textbody"><div class="prose text-to-play-as-audio">');
				print($this->body);
				print('</div></section>');
			}

				// The formats are in the sidebar already, so not again here.

			if($this->chapters && $that->children && $that->counts['children'] !== 0) {
				$children = new module_entrychildren(['that'=>$that, 'entrysort'=>new module_entrysort(['that'=>$that]), 'header'=>$this->chapters, 'counted'=>$this->counted]);
				$children->Display_Entries([
					'entries'=>$that->children,
					'count'=>$that->counts['children'],
					'alts'=>FALSE,
					'stats'=>TRUE,
					'outlinks'=>$this->directory,
				]);
			}

			if($this->associated) {
				require_once(GGCMS_DIR . 'modules/html/entry-list.php');
				require_once(GGCMS_DIR . 'modules/html/entry-associated.php');

				$associated = new module_entryassociated([
					'that'=>$that,
					'header'=>$this->associated,
					'entrysort'=>new module_entrysort(['that'=>$that]),
					'entrylist'=>new module_entrylist(['that'=>$that, 'entrydate'=>$entrydate]),
					'iframe'=>'',
				]);
				$associated->Display(['header'=>$this->associated, 'hide_stats'=>TRUE]);
			}

			$entrydate->DisplayEventDatesHistory();

			if(!$this->pictures_first) {
				$images->Display(['header'=>'Images']);
			}

			if(!$this->directory) {
				$links->Display([]);
			}

				// What other writers said of it (J-952); nothing where the site has it off or the entry has none
			$historical_citations = new module_entryhistoricalcitations(['that'=>$that]);
			$historical_citations->Display([]);

			$sections = new module_entrysections(['that'=>$that]);
			$sections->DisplayBackToTop();

			print('<div class="asterism" aria-hidden="true">&#x2042;</div>');

			require_once(GGCMS_DIR . 'modules/html/read-next.php');

			$read_next = new module_readnext(['that'=>$that, 'chapter'=>!$this->chapters]);
			$read_next->Display();

			$this->DisplayInvitation();

			if($that->counts['younger_sibling'] || $that->counts['older_sibling']) {
				print('<section class="block keep-reading" id="siblings">');
				print('<h2 class="block-title">Keep reading</h2>');
				$navigation->DisplayNextPrevious();
				print('</section>');
			}

			$comments->Display();

			print('</div></article>');

					// The sidebar

				// -------------------------------------------------------------

			print('<aside class="side" aria-label="About this text">');

			$record->DisplayRecord();

			print('<section class="panel" id="formats" aria-labelledby="formats-title">');
			print('<h2 class="panel-title" id="formats-title">' . ($formats->OffersDownloads() ? 'Download or listen' : 'Other editions') . '</h2>');
			$formats->DisplayFormats();
			print('</section>');

			if($that->counts['younger_sibling'] || $that->counts['older_sibling']) {
				print('<section class="panel" aria-labelledby="nearby-title">');
				print('<h2 class="panel-title" id="nearby-title">Nearby in ' . $that->parent['Title'] . '</h2>');
				$navigation->DisplayNearby();
				print('</section>');
			}

			$record->DisplayCitation();

			if($that->entry['association'] && $that->counts['association']) {
				print('<div class="panel">');
				$association->Display($this->authors ? ['max'=>$this->authors] : []);
				print('</div>');
			}

			$tags = new module_entrytag(['that'=>$that]);

			if(($that->entry['tag'] && $that->counts['tag']) || $tags->TakesSuggestions()) {
				print('<div class="panel">');
				$tags->Display([]);
				print('</div>');
			}

			print('<section class="panel" aria-labelledby="share-title">');
			print('<h2 class="panel-title" id="share-title">Share</h2>');
			$share->DisplaySmall();
			print('</section>');

			print('</aside>');
			print('</div>');

			$sections->DisplayScript();

			$footer = new module_navigation([
				'globals'=>$that->handler->globals,
				'languageobject'=>$that->language_object,
				'domainobject'=>$that->domain_object,
			]);
			$footer->DisplayBottomNavigation(['thispage'=>'']);

			return TRUE;
		}

		public function DisplayAdminControls($args) {
			$controls = new module_entrycontrols;

			if($this->that->authentication_object->user_session['UserAdmin.id']) {
				$controls->Display(['that'=>$this->that, 'file'=>$args['file']]);
			}

			$controls->showNotPublishedNote(['that'=>$this->that]);

			return TRUE;
		}

			/*
				For a reader who is not signed in -- the page the cache serves
				to everyone -- an invitation to join in.  A signed-in reader has
				the votes and the discussion right there already.
			*/

		public function DisplayInvitation() {
			if($this->that->handler->authentication->user_session) {
				return FALSE;
			}

			print('<div class="nudge">');
			print('<div>');
			print('<h3>Was this worth reading?</h3>');
			print('<p>Sign in to upvote it, so other readers can find it, and to join the discussion.</p>');
			print('</div>');
			print('<div class="nudge-actions">');
			print('<a class="btn btn-primary" href="/login.php" rel="nofollow">Sign in</a>');
			print('<a class="btn btn-line" href="#comments">Discussion</a>');
			print('</div>');
			print('</div>');

			return TRUE;
		}
	}

?>
