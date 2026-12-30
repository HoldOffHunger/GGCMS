<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		After the belt: the page cache, for every page the change touched.

		One stage of the belt described in ChangeRecords.php.
	*/

	trait ChangeRecordsPageCache {
						// Rewarm (J-937)
						// ---------------------------------------------

			/*
				Which cached pages a save through modify.php clears, as the
				editor chose on the form.  A cleared page is drawn again by its
				next visitor; nothing is drawn here.  NULL is every other
				script on the belt, which clears the whole site as before.
			*/

		public $rewarm;
		public $rewarm_old_paths = [];

		public function RewarmChoices() {
			return [
				'everything'=>'Everything',
				'siblings'=>'Entry, Parents and Siblings',
				'parents'=>'Entry and Parents',
				'entry'=>'Entry',
				'nothing'=>'Nothing',
			];
		}

		public function RewarmDefault() {
			return 'parents';
		}

			/*
				Everything is offered only where the site turns it on: clearing
				every page sends every crawler to the database at once.  Asked
				with method_exists() because a site's identity class may be
				older than the switch.
			*/

		public function RewarmEverythingAllowed() {
			$site = $this->handler->abstractglobals->site ?? NULL;

			return is_object($site) && method_exists($site, 'RewarmEverything') && $site->RewarmEverything() === TRUE;
		}

			//  The form's answer, or the default for one it could not have given.  Only an administrator is asked.

		public function RewarmChoice() {
			$choice = $this->Param('Rewarm');

			if(!is_string($choice) || !array_key_exists($choice, $this->RewarmChoices()) || !$this->isUserAdmin()) {
				return $this->RewarmDefault();
			}

			if($choice === 'everything' && !$this->RewarmEverythingAllowed()) {
				return $this->RewarmDefault();
			}

			return $choice;
		}

			/*
				Before anything is written, so that a save which dies halfway
				still clears the page it was made from and not the whole site.
			*/

		public function StartRewarm() {
			$this->rewarm = $this->RewarmChoice();

			if($this->rewarm === 'everything') {
				$this->rewarm = NULL;

				return TRUE;
			}

			$request_path = rawurldecode(explode('?', (string)($_SERVER['REQUEST_URI'] ?? ''))[0]);
			$request_path = substr($request_path, 0, (int)strrpos($request_path, '/') + 1);

			$this->rewarm_old_paths = [];
			$this->SetRewarmPlan(['paths'=>strlen($request_path) ? [$request_path] : [], 'below'=>[]]);

			return TRUE;
		}

			//  Where the entry was, asked by the belt while it is still there.

		public function RememberRewarmPaths() {
			if($this->rewarm !== NULL) {
				$this->rewarm_old_paths = $this->RewarmEntryPaths(['entry'=>$this->entry]);
			}

			return TRUE;
		}

		public function RewarmEntryPaths($args) {
			if(empty($args['entry']['id'])) {
				return [];
			}

			$paths = [];

			foreach($this->orm->GetEntryCodePaths(['entryid'=>$args['entry']['id'], 'masterid'=>$this->master_record['id']]) as $codes) {
				$paths[] = count($codes) ? '/' . implode('/', $codes) . '/' : '/';
			}

			return $paths;
		}

			/*
				'paths' => every address of the entry, before and after.
				'below' => the ones whose pages underneath are out of date too.
			*/

		public function SetRewarmPlan($args) {
			DBAccess::$page_cache_plan = $this->RewarmPlan($args + ['choice'=>$this->rewarm]);

			return TRUE;
		}

		public function RewarmPlan($args) {
			$plan = [];

			if($args['choice'] === 'nothing') {
				return $plan;
			}

			foreach($args['paths'] as $path) {
				$plan[$path . ' page'] = ['path'=>$path, 'reach'=>'page'];

				if($args['choice'] === 'entry' || $path === '/') {
					continue;
				}

				$codes = explode('/', trim($path, '/'));

				for($depth = count($codes) - 1; $depth >= 0; $depth--) {
					$parent = $depth ? '/' . implode('/', array_slice($codes, 0, $depth)) . '/' : '/';
					$plan[$parent . ' page'] = ['path'=>$parent, 'reach'=>'page'];

					if($args['choice'] === 'siblings' && $depth === count($codes) - 1) {
						$plan[$parent . ' children'] = ['path'=>$parent, 'reach'=>'children'];
					}
				}
			}

			foreach($args['below'] as $path) {
				if($path !== '/') {
					$plan[$path . ' section'] = ['path'=>$path, 'reach'=>'section'];
				}
			}

			return array_values($plan);
		}

			/*
				The addresses whose lower pages are wrong now.  One the entry
				has left -- renamed, deleted or unpublished -- leads nowhere, so
				everything under it goes, whatever was chosen.  A new title is
				printed in the breadcrumbs of every page below, so those go too
				unless the editor asked for the entry alone.
			*/

		public function RewarmPathsBelow($args) {
			$old = (array)$args['oldentry'];
			$new = (array)$args['newentry'];

			if(!empty($old['Publish']) && empty($new['Publish'])) {
				return $args['oldpaths'];
			}

			$below = array_values(array_diff($args['oldpaths'], $args['newpaths']));

			if($args['choice'] !== 'entry') {
				foreach(['Title', 'ListTitle'] as $field) {
					if((string)($old[$field] ?? '') !== (string)($new[$field] ?? '')) {
						return array_values(array_unique(array_merge($below, $args['newpaths'])));
					}
				}
			}

			return $below;
		}

		public function RewarmAndReport() {
			$old_paths = $this->rewarm_old_paths;
			$new_paths = $this->delete_in_progress ? [] : $this->RewarmEntryPaths(['entry'=>$this->entry]);
			$below = [];

			if(count($old_paths)) {		# a new entry has nothing under it
				$below = $this->RewarmPathsBelow([
					'choice'=>$this->rewarm,
					'oldentry'=>$this->delete_in_progress ? $this->entry : $this->entry_unset,
					'newentry'=>$this->delete_in_progress ? [] : $this->entry,
					'oldpaths'=>$old_paths,
					'newpaths'=>$new_paths,
				]);
			}

			$this->SetRewarmPlan(['paths'=>array_values(array_unique(array_merge($old_paths, $new_paths))), 'below'=>$below]);

			$report = '<br>&bull; Rewarm: ' . $this->RewarmChoices()[$this->rewarm] . '.  ';

			if(!count(DBAccess::$page_cache_plan)) {
				return $report . 'No cached page was cleared, so the site shows what it showed before.';
			}

			$page_cache = new PageCache(['handler'=>$this->handler]);

			$paths = $page_cache->FlushPlan([
				'domains'=>$this->handler->db_access->PageCacheHostsToFlush(),
				'plan'=>DBAccess::$page_cache_plan,
			]);

			DBAccess::$page_cache_plan_paths = $paths;

			$pages = [];		# an entry's epub is not a page of its own

			foreach($paths as $path) {
				$pages[substr($path, 0, (int)strrpos($path, '/') + 1)] = TRUE;
			}

			$pages = array_keys($pages);
			$count = count($pages);

			if($count === 0) {
				return $report . 'None of those pages was cached.';
			}

			$report .= 'Cleared ' . $count . ' page' . ($count === 1 ? '' : 's') . ', in every format; the rest of the site stays cached.';

			foreach(array_slice($pages, 0, 10) as $path) {
				$report .= '<br>&nbsp;&nbsp;&nbsp;&nbsp;' . htmlspecialchars($path);
			}

			if($count > 10) {
				$report .= '<br>&nbsp;&nbsp;&nbsp;&nbsp;... and ' . ($count - 10) . ' more';
			}

			return $report;
		}

						// The whole site
						// ---------------------------------------------

			/*
				Clear the page cache here, and say what went.

				DBAccess already registers a flush for every content write, but
				it runs as a shutdown function -- after this script has finished
				speaking. Whatever it clears cannot be reported, so an editor was
				told the save worked and left to wonder why the page had not
				changed.

				Doing it here instead puts the answer next to the entry links,
				where the rest of the outcome already is. The shutdown flush
				still runs and finds nothing left, which costs a scandir.

				Both hostnames, because the cache is keyed on HTTP_HOST verbatim
				and every page is stored twice.
			*/

		public function FlushPageCacheAndReport() {
			if(!class_exists('PageCache')) {
				ggreq('classes/Cache/PageCache.php');
			}

			if($this->rewarm !== NULL) {
				return $this->RewarmAndReport();
			}

			$page_cache = new PageCache(['handler'=>$this->handler]);

			$domain = $this->handler->domain->primary_domain_lowercased;

			$hosts = (substr($domain, 0, 4) === 'www.')
				? [$domain, substr($domain, 4)]
				: [$domain, 'www.' . $domain];

			foreach($hosts as $host) {
				$page_cache->FlushDomain(['domain'=>$host]);
			}

			$removed = $page_cache->RemovedFiles();
			$count = count($removed);

			if($count === 0) {
				return '<br>&bull; Page cache: nothing was cached to clear.';
			}

				/*
					A section edit on revoltlib clears tens of thousands of
					pages. The count is the useful number; a handful of names
					shows which corner of the tree it reached.
				*/

			$report = '<br>&bull; Page cache: cleared ' . $count . ' file';
			$report .= ($count === 1) ? '' : 's';

			$shown = array_slice($removed, 0, 10);

			foreach($shown as $file) {
				$report .= '<br>&nbsp;&nbsp;&nbsp;&nbsp;' . htmlspecialchars($file);
			}

			if($count > count($shown)) {
				$report .= '<br>&nbsp;&nbsp;&nbsp;&nbsp;... and ' . ($count - count($shown)) . ' more';
			}

			return $report;
		}
	}

?>
