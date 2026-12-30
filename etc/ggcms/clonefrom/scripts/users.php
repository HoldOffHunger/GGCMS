<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class AbstractGlobals_users {

			/*
				The user page's switches (J-255).  Both are off by default, so a
				site's user page stays as it was until its own scripts/users.php
				says otherwise:

					class localAbstractGlobals_users extends AbstractGlobals_users {
						public function ActivitySection_enabled() {
							return TRUE;
						}
					}

				ActivitySection_enabled: an Activity panel under About, with the
				user's first and last dates and their comments and likes counted
				by section.

				EmptyPanels_hidden: a user with no comments, or no likes, gets no
				empty panel for them; the page ends instead with a line linking
				to each one ("No comments yet - view anyway").
			*/

		public function ActivitySection_enabled() {
			return FALSE;
		}

		public function EmptyPanels_hidden() {
			return FALSE;
		}
	}

?>