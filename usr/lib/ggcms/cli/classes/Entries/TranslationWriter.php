<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	clireq('traits/CLIAccess.php');
	clireq('traits/DBAccess.php');
	clireq('traits/DomainValidation.php');
	clireq('traits/ErrorCLI.php');
	clireq('classes/Entries/TranslationReviewStore.php');

	/*
		Applies the corrections in Development/TranslationReview/<lang>.txt to
		EntryTranslation, and marks them shipped in the store as it goes.

		Dry by default.  It prints what it would do and changes nothing unless
		--apply is passed, because this writes to a live site and the operator
		should see the list before it happens rather than afterwards.

		Two things it refuses to do:

		  A record whose `current` no longer matches the live row is skipped,
		  never overwritten.  That row has been edited since it was reviewed,
		  and the edit is more recent evidence than the review is.

		  A record already marked shipped is skipped, so running the tool twice
		  is not an error and does not re-apply anything.
	*/

	class TranslationWriter {
		use CLIAccess;
		use DBAccess;
		use DomainValidation;
		use ErrorCLI;
		
		public $records;
		public $language;
		public $limit;
		public $apply;
		public $store_location;
		public $applied;
		public $skipped;

		public function bannerMessageText() {
			return 'Apply Translation Review';
		}

		public function confirmDomainText() {
			return 'Applying translation corrections to: ';
		}

			// Entry point
			// -----------------------------------------------

		public function applyTranslationReview() {
			$this->bannerMessage();
			$this->setHandle();

			if(!$this->setDomain()) {
				return $this->cancelAction(['message'=>'Invalid domain.  Please submit a FQDN in the form of `example.com`.']);
			}

			$this->setOptions();

			if(!$this->setStoreLocation()) {
				return $this->cancelAction(['message'=>'No review file at ' . $this->store_location . '.  Pass --store= to point at one.']);
			}

			$this->records = $this->readStore();

			if(!count($this->records)) {
				return $this->cancelAction(['message'=>'No records with status: proposed in ' . $this->store_location . '.']);
			}

			$this->setMySQLArgs();

			if(!$this->db_link || $this->db_link->connect_errno) {
				return $this->cancelAction(['message'=>'Could not connect to the ' . $this->host . ' database.']);
			}

			$this->applyRecords();
			$this->reportResults();

			if($this->apply) {
				$this->markShipped();
				$this->flushPageCache();
			}

			return TRUE;
		}

			// Options
			// -----------------------------------------------

			/*
				Narrowest useful scope by default: one language, twenty records,
				and no writing.  Everything wider is asked for explicitly.
			*/

		public function setOptions() {
			$this->language = $this->option(['name'=>'lang', 'default'=>'es']);
			$this->limit = (int)$this->option(['name'=>'limit', 'default'=>'20']);
			$this->apply = $this->flag(['name'=>'apply']);

			if($this->limit < 1) {
				$this->limit = 1;
			}

			print('Language : ' . $this->language . PHP_EOL);
			print('Limit    : ' . $this->limit . PHP_EOL);
			print('Mode     : ' . ($this->apply ? 'APPLY -- writes to the database' : 'dry run -- nothing is written') . PHP_EOL);
			print(PHP_EOL);

			return TRUE;
		}

		public function option($args) {
			$name = $args['name'];
			$default = $args['default'];

			foreach($this->argv as $argument) {
				if(strpos($argument, '--' . $name . '=') === 0) {
					return substr($argument, strlen($name) + 3);
				}
			}

			return $default;
		}

		public function flag($args) {
			return in_array('--' . $args['name'], $this->argv);
		}

			// The store
			// -----------------------------------------------

			/*
				Taken as an argument rather than derived.  The review store
				lives in Development/, which is in the repository and not in
				the deployed tree -- deployment copies usr/, etc/ and var/ to
				/, and Development/ is documentation that never travels.

				So the operator says where it is.  Default assumes a checkout
				in the working directory.
			*/

		public function setStoreLocation() {
			$this->store_location = $this->option([
				'name'=>'store',
				'default'=>'Development/TranslationReview/' . $this->language . '.txt',
			]);

			print('Store    : ' . $this->store_location . PHP_EOL . PHP_EOL);

			return is_file($this->store_location);
		}

			// the store itself is read and narrowed by TranslationReviewStore

		public function readStore() {
			$store = new TranslationReviewStore([
				'location'=>$this->store_location,
				'language'=>$this->language,
				'limit'=>$this->limit,
			]);

			return $store->Read();
		}

			// Applying
			// -----------------------------------------------

		public function applyRecords() {
			$this->applied = [];
			$this->skipped = [];

			foreach($this->records as $record) {
				$live = $this->liveTitle(['id'=>$record['id']]);

				if($live === NULL) {
					$record['skip_reason'] = 'no row with that id';
					$this->skipped[] = $record;
					continue;
				}

					/*
						The review is old evidence and the row is new evidence.
						Where they disagree the row wins, and the record goes
						back for another look rather than over the top of
						whatever somebody did in the meantime.
					*/

				if($live !== $record['current']) {
					$record['skip_reason'] = 'row now reads "' . $live . '"';
					$this->skipped[] = $record;
					continue;
				}

				if($this->apply) {
					$this->writeTitle([
						'id'=>$record['id'],
						'title'=>$record['proposed'],
					]);
				}

				$this->applied[] = $record;
			}

			return TRUE;
		}

		public function liveTitle($args) {
			$statement = $this->db_link->prepare('SELECT Title FROM EntryTranslation WHERE id = ?');
			$statement->bind_param('i', $args['id']);
			$statement->execute();

			$result = $statement->get_result();

			if(!$result) {
				return NULL;
			}

			$row = $result->fetch_assoc();

			if(!$row) {
				return NULL;
			}

			return $row['Title'];
		}

		public function writeTitle($args) {
			$statement = $this->db_link->prepare('UPDATE EntryTranslation SET Title = ?, LastModificationDate = NOW() WHERE id = ?');
			$statement->bind_param('si', $args['title'], $args['id']);

			return $statement->execute();
		}

			// Reporting
			// -----------------------------------------------

		public function reportResults() {
			foreach($this->applied as $record) {
				printf("%-8s %-22s %-22s -> %s" . PHP_EOL,
					$record['permalink'],
					$record['english'],
					$record['current'],
					$record['proposed']
				);
			}

			if(count($this->skipped)) {
				print(PHP_EOL . 'Skipped:' . PHP_EOL);

				foreach($this->skipped as $record) {
					printf("%-8s %-22s %s" . PHP_EOL,
						$record['permalink'],
						$record['english'],
						$record['skip_reason']
					);
				}
			}

			print(PHP_EOL);
			print(count($this->applied) . ($this->apply ? ' applied' : ' would be applied') . ', ');
			print(count($this->skipped) . ' skipped.' . PHP_EOL . PHP_EOL);

			return TRUE;
		}

			// Marking the store
			// -----------------------------------------------

			/*
				Rewritten in place, one line changed per applied record: the
				`status: proposed` that follows its `id:`.  The file keeps its
				comments, its spacing and its order, so the diff is exactly the
				records that shipped.
			*/

		public function markShipped() {
			$shipped_ids = [];

			foreach($this->applied as $record) {
				$shipped_ids[$record['id']] = TRUE;
			}

			$lines = file($this->store_location);
			$output = [];
			$current_id = '';

			foreach($lines as $line) {
				$trimmed = rtrim($line, "\r\n");

				if(strpos($trimmed, 'id: ') === 0) {
					$current_id = trim(substr($trimmed, 4));
				}

				if($trimmed === 'status: proposed' && isset($shipped_ids[$current_id])) {
					$output[] = 'status: shipped ' . date('Y-m-d') . substr($line, strlen($trimmed));
					continue;
				}

				$output[] = $line;
			}

			file_put_contents($this->store_location, implode('', $output));

			print('Marked ' . count($shipped_ids) . ' records shipped in ' . $this->store_location . '.' . PHP_EOL);

			return TRUE;
		}

			// The page cache
			// -----------------------------------------------

			/*
				The web engine flushes this for itself: every write in DBAccess
				calls MarkPageCacheDirty(), which registers a shutdown function
				that calls FlushDomain([]) -- and FlushDomain with no domain
				falls through to SafeHost(), which reads $_SERVER['HTTP_HOST'].

				There is no HTTP_HOST in a shell.  SafeHost() would return FALSE,
				FlushDomain would return FALSE, and every page corrected here
				would go on serving the old word until something else happened
				to flush it.  Silently, because FlushPageCacheNow swallows its
				own exceptions.

				So the domain is passed explicitly.  FlushDomain already accepts
				one; nothing needed changing but the calling.
			*/

			/*
				Both hostnames, because the cache is keyed on HTTP_HOST verbatim
				and both reach the site.  Every page is therefore stored twice,
				under example.com and under www.example.com, and the cache tree
				on this host has thirty-four directories for seventeen sites.

				The engine's own flush clears one of them -- whichever hostname
				the request that triggered it arrived on -- and leaves the other
				serving whatever it held before the write.  Silently, and until
				something else happens to clear it.
			*/

		public function flushPageCache() {
			if(!class_exists('PageCache')) {
				ggreq('classes/Cache/PageCache.php');
			}

			$page_cache = new PageCache(['handler'=>NULL]);

			$hosts = [
				$this->domain,
				'www.' . $this->domain,
			];

			$flushed_any = FALSE;

			foreach($hosts as $host) {
				if($page_cache->FlushDomain(['domain'=>$host])) {
					print('Flushed the page cache for ' . $host . '.' . PHP_EOL);
					$flushed_any = TRUE;
				}
			}

			if(!$flushed_any) {
				print('NOTE: nothing was flushed for either hostname.  If pages still show the old word, clear the cache by hand -- see Docs/PageCache.md.' . PHP_EOL);
			}

			if(!class_exists('EdgeCache')) {
				ggreq('classes/Cache/EdgeCache.php');
			}

			$edge_cache = new EdgeCache([]);

			if($edge_cache->Token() !== FALSE) {
				if($edge_cache->PurgeDomain(['domain'=>$this->domain])) {
					print('Purged Cloudflare\'s cache for ' . $this->domain . '.' . PHP_EOL);
				} else {
					print('NOTE: Cloudflare\'s cache for ' . $this->domain . ' was not purged; readers on the edge may see the old word for up to four hours.' . PHP_EOL);
				}
			}

			print(PHP_EOL);

			return $flushed_any;
		}
	}

?>
