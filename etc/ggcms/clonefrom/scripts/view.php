<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class AbstractGlobals_view {

			/*
				The dictionary is a second database and a second connection, so it
				is loaded for the pages that read it rather than for every request.

				browseByTag shows a keyword and the entries carrying it, and a
				keyword may have a definition in alldictionaries.  No other action
				here does.

				A domain that is a dictionary in its own right overrides this --
				see com.wordweight/scripts/view.php.
			*/

		public function Dictionary_enabled($args) {
			return in_array($args['action'], $this->Dictionary_actions());
		}

		public function Dictionary_actions() {
			return [
				'browseByTag',
			];
		}

			/*
				A view.php path is a walk through the entry graph: every segment
				names an entry, and Handler::EntryPathResolves answers 404 before
				loading anything when one does not.

				A domain whose paths name something else overrides this -- see
				com.wordweight/scripts/view.php.
			*/

		public function EntryPath_required($args) {
			return TRUE;
		}

				// The entry page (J-259)
				// -----------------------------------------------

			/*
				What the reading page (modules/html/reading-page.php) adds for
				a reader.  Every default is the page as it was; a site turns one
				on in its own scripts/view.php, in localAbstractGlobals_view.

				The page is cached once for everyone, so nothing here is
				decided per reader on the server.  A reader's collapsed
				sections are kept in their own browser, by entry-sections.js.
			*/

			/*
				A "Back to top" link at the end of the text, before the
				discussion.
			*/

		public function EntryPage_BackToTop() {
			return FALSE;
		}

			/*
				A button on each section's title that folds the section away.
				Which sections a reader has folded is remembered in their
				browser, by the section's kind (the Chronology, the Images), so
				a section folded on one entry stays folded on the next.
			*/

		public function EntryPage_CollapsibleSections() {
			return FALSE;
		}

			/*
				How many quotes, dates, links and pictures a section shows
				before a "Show all" button; 0 shows them all, as before.
			*/

		public function EntryPage_ShortLists() {
			return 0;
		}

			/*
				The picture a link to the page shows -- og:image -- taken from
				the entry's parent when the entry has none of its own: a
				chapter shows its book's cover rather than nothing.
			*/

		public function EntryPage_ParentImage() {
			return FALSE;
		}

			/*
				The browse pages (browse, browseByTag, browseAssociated).

				A visitor's own per-page choice is kept in a cookie and used
				on every browse page of the site until they choose again.  Off
				until a site turns it on.
			*/

		public function Browse_remembersPerPage($args) {
			return FALSE;
		}

			/*
				The orders a browse page offers, the first being the one it
				opens in.  Today's is title alone, and with one order there
				is no menu.  A site that wants the others lists them, from:
				title, newest, oldest (added first: "a blast from the past"),
				likes and comments.
			*/

		public function Browse_sorts($args) {
			return ['title'];
		}

			/*
				A card's counts: how many children it has (a book's chapters,
				in its ChildNounPlural) and how many entries are associated
				with it (a person's works).  Off until a site turns it on.
			*/

		public function Browse_cardCounts($args) {
			return FALSE;
		}

			/*
				On a tag's page, the tags most often found with it, and three
				others at random to wander to.  Off until a site turns it on.
			*/

		public function Browse_relatedTags($args) {
			return FALSE;
		}
	}

?>
