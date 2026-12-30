<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('scripts/view.php');

	class users extends view {
		public $redirect_script;
		public $likedislikes;
		public $user;
		public $comments;
		public $children;
		public $where;
		public $page;
		public $custom_per_page_selected;
		public $perpage;
		public $child_record_start_index;
		public $child_record_end_index;
		public $total_pages;
		public $total_children_viewed;
		public $total_children_left;
		public $activity;
		
						// Security Data
						// ---------------------------------------------
		
		public function IsSecure() {
			return FALSE;
		}
		
		public function RequiresLogin() {
			return FALSE;
		}
		
						// View Functionality
						// ---------------------------------------------
		
		public function display() {
			$this->SetORMBasics();
			$this->SetRecordTree();
			
			if(!$this->ValidateOrm()) {
				return FALSE;	# 404
			}
			
			$this->redirect_script = 'login';
			
			return FALSE;	# not done; FIXME
		}
		
						// View Functionality
						// ---------------------------------------------
		
		public function viewuser() {
			$this->SetORMBasics();
			$this->SetRecordTree();
			
			if(!$this->ValidateOrm() || !$this->SetUser()) {
				return FALSE;	# 404
			}
			
			$this->SetUserComments([
				'limit'=>3,
			]);
			$this->SetUserCommentsCount();
			
				// Likes only: dislikes are not public, and the list labels every row "Liked On" (J-255)
			$this->SetUserLikesDislikes([
				'limit'=>3,
				'likesonly'=>TRUE,
			]);
			$this->SetUserLikesDislikesCount();
			
			if($this->UserPageSetting(['setting'=>'ActivitySection_enabled'])) {
				$this->SetUserActivity();
			}
			
			$this->SetTagCounts();
			
			return TRUE;
		}
		
			/*
				The user pages' per-site switches (J-255), from the users script's
				AbstractGlobals (etc/ggcms/clonefrom/scripts/users.php, overridden
				per domain).  A site with no such file, or a method it lacks, keeps
				the page as it was before the switch existed.
			*/

		public function UserPageSetting($args) {
			$script_globals = $this->handler->abstractglobals->script ?? NULL;
			$setting = $args['setting'];

			if(!is_object($script_globals) || !method_exists($script_globals, $setting)) {
				return FALSE;
			}

			return (bool)$script_globals->$setting();
		}

			/*
				The activity section: what a user has done on the site, counted by
				section (the entry's top-level parent), with their first and last
				dates.  Comments count when approved, likes when active; dislikes
				are never counted here, because they are not public.
			*/

		public function SetUserActivity() {
			$sql = 'SELECT Comment.Entryid AS Entryid, 1 AS IsComment, Comment.OriginalCreationDate AS ActivityDate FROM Comment JOIN Entry ON Entry.id = Comment.Entryid AND Entry.Publish = 1 WHERE Comment.Userid = ? AND Comment.Approved = 1 AND Comment.Rejected = 0 ';
			$sql .= 'UNION ALL ';
			$sql .= 'SELECT LikeDislike.Entryid AS Entryid, 0 AS IsComment, LikeDislike.OriginalCreationDate AS ActivityDate FROM LikeDislike JOIN Entry ON Entry.id = LikeDislike.Entryid AND Entry.Publish = 1 WHERE LikeDislike.Userid = ? AND LikeDislike.Active = 1 AND LikeDislike.LikeOrDislike = 1';

			$rows = $this->handler->db_access->RunQuery([
				'sql'=>$sql,
				'args'=>[$this->user['id'], $this->user['id']],
			]);

			if(!empty($rows['line'])) {
				throw new RuntimeException('Unable to load user activity.');
			}

			return $this->activity = $this->SummariseUserActivity([
				'rows'=>$rows ?: [],
			]);
		}

		public function SummariseUserActivity($args) {
			$rows = $args['rows'];

			$entries = [];
			foreach($rows as $row) {
				$entries[(int)$row['Entryid']] = ['id'=>(int)$row['Entryid']];
			}

			$section_by_entry = [];
			foreach(array_chunk(array_values($entries), 500) as $entry_chunk) {
				foreach($this->GetEntriesParents(['entries'=>$entry_chunk]) as $entry) {
					$parents = $entry['parents'] ?? [];
					if(count($parents) && !empty($parents[0]['id'])) {
						$section_by_entry[(int)$entry['id']] = $parents[0];
					}
				}
			}

			$sections = [];
			$first_date = '';
			$last_date = '';

			foreach($rows as $row) {
				$date = (string)$row['ActivityDate'];
				if($date !== '' && strpos($date, '0000-00-00') !== 0) {
					if($first_date === '' || $date < $first_date) {
						$first_date = $date;
					}
					if($date > $last_date) {
						$last_date = $date;
					}
				}

				$section = $section_by_entry[(int)$row['Entryid']] ?? NULL;
				if(!$section) {
					continue;
				}

				$section_id = (int)$section['id'];
				if(!isset($sections[$section_id])) {
					$sections[$section_id] = [
						'entry'=>$section,
						'comments'=>0,
						'likes'=>0,
					];
				}

				if((int)$row['IsComment']) {
					$sections[$section_id]['comments']++;
				} else {
					$sections[$section_id]['likes']++;
				}
			}

			usort($sections, function($a, $b) {
				$by_total = ($b['comments'] + $b['likes']) <=> ($a['comments'] + $a['likes']);
				if($by_total) {
					return $by_total;
				}
				return strcmp((string)$a['entry']['Title'], (string)$b['entry']['Title']);
			});

			return [
				'sections'=>$sections,
				'first'=>$first_date,
				'last'=>$last_date,
			];
		}

			/*
				The page's <title>: the generic site title on every user page told
				a reader, a tab and a search engine nothing (J-255).  HTMLTitle()
				prints this unescaped, so angle brackets are dropped; usernames
				may not hold them (Usernames::Problem()) and none on any site does.
			*/

		public function GetHTMLFormatData_Title() {
			if(!$this->user || empty($this->user['id'])) {
				return parent::GetHTMLFormatData_Title();
			}

			$name = str_replace(['<', '>'], '', $this->user['Username']);
			$site = trim((string)($this->master_record['Title'] ?? ''));

			if($this->desired_action === 'browseComments') {
				$title = 'Comments by ' . $name;
			} elseif($this->desired_action === 'browseLikes') {
				$title = 'Likes by ' . $name;
			} else {
				$title = $name . ' : User Page';
			}

			if($site !== '') {
				$title .= ' : ' . $site;
			}

			return $title;
		}

			/*
				The pictures beside listed entries: alt text for readers who can't
				see them ('alt'=>TRUE: the entry's title alone), and a mouseover
				naming the entry, with its description where it has one.  Plain
				text: the template escapes it with ggattr() where it prints it.
			*/

		public function UserPageImageText($args) {
			$entry = $args['entry'] ?? [];

			$text = trim((string)($entry['Title'] ?: ($entry['ListTitle'] ?? '')));

			if(!empty($args['alt'])) {
				return $text;
			}
			
			$description = trim(strip_tags((string)($entry['description'][0]['Description'] ?? '')));
			if($description !== '') {
				if(mb_strlen($description) > 150) {
					$description = mb_substr($description, 0, 150) . '...';
				}
				$text .= ($text !== '' ? ' : ' : '') . $description;
			}

			return $text;
		}

			/*
				A small upvote mark beside a liked entry, the arrow the sign-in
				panel uses for upvotes (modules/html/auth.php), with a mouseover.
			*/

		public function UserPageLikeIcon() {
			$label = 'Liked by ' . $this->user['Username'];

			return '<span title="' . ggattr($label) . '"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" role="img" aria-label="' . ggattr($label) . '"><path d="M12 4l7 8h-4v8H9v-8H5z"/></svg></span> ';
		}

			/*
				A liked entry with no text of its own (a book whose text is in its
				chapters) shows an excerpt from one of its children instead.  The
				first child, in display order, that has text; the old loop took the
				first child whatever it held, so a child without text left the
				entry blank.  Returns the child entry with its text body, or NULL.
				Text that is only markup or blank space isn't text a visitor sees,
				so UserPageExcerpt() decides.
				The children are the five SetChildRecordsOfChildren() draws at random
				for each load, not the whole book, so this is the first of those.
			*/

		public function UserPageChildWithText($args) {
			foreach($args['entries'] ?? [] as $child) {
				if($this->UserPageExcerpt(['textbody'=>$child['textbody'][0] ?? NULL]) !== '') {
					return $child;
				}
			}

			return NULL;
		}

			/*
				What a visitor sees of a text body in the likes lists: its opening
				with the tags off, up to 750 bytes, or its full text's if the opening
				shows nothing.  '' when neither has anything but markup and blank
				space (an empty paragraph, a &nbsp;).  Its entities stay as they
				were written, since the templates print it as HTML.
			*/

		public function UserPageExcerpt($args) {
			$textbody = $args['textbody'];

			foreach(['FirstThousandCharacters', 'Text'] as $field) {
				$text = strip_tags((string)($textbody[$field] ?? ''));
				$text = substr($text, $this->LeadingBlankLength(['text'=>$text]));

				if($text === '') {
					continue;
				}

				if(strlen($text) <= 750) {
					return $text;
				}

					// The limit can fall inside an entity, whose start would show as "&eacu"
				return preg_replace('/&(?:#?[a-zA-Z0-9]*)$/D', '', mb_strcut($text, 0, 750)) . '...';
			}

			return '';
		}

			/*
				How many bytes at the start of a text show nothing: spaces and
				invisible characters, as themselves or as entities (&nbsp;,
				&#32;).  A browser reads a number, &nbsp and &shy without their
				semicolon too.  It draws &#128; to &#159; as Windows' quotes and
				dashes, so those aren't blank.
			*/

		public function LeadingBlankLength($args) {
				// Unicode calls the last few letters or marks, though they draw nothing: fillers, joiners, a blank braille cell
			$blank = '[\s\p{Z}\p{Cc}\p{Cf}\x{34F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{2800}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}]';
			$entity = '&(?:#[xX]([0-9a-fA-F]+)|#([0-9]+)|(nbsp|shy)|([a-zA-Z]+)(?=;));?';

			if(preg_match_all('/\G(?:' . $blank . '++|' . $entity . ')/u', $args['text'], $matches, PREG_SET_ORDER) === FALSE) {
				return strlen($args['text']) - strlen(ltrim($args['text']));	// not UTF-8
			}

			$length = 0;

			foreach($matches as $match) {
				if(isset($match[1])) {
					$name = ($match[3] ?? '') . ($match[4] ?? '');

					if($name !== '') {
						$character = html_entity_decode('&' . $name . ';', ENT_QUOTES | ENT_HTML5, 'UTF-8');
					} else {
						$number = $match[1] !== '' ? hexdec($match[1]) : (float)$match[2];
						$character = $number > 0 && $number <= 0x10FFFF && ($number < 128 || $number > 159) ? (string)mb_chr((int)$number, 'UTF-8') : '';
					}

					if(!preg_match('/^' . $blank . '+$/Du', $character)) {		# &ThickSpace; is two
						break;
					}
				}

				$length += strlen($match[0]);
			}

			return $length;
		}
		
						// Export User Functionality
						// ---------------------------------------------
		
		public function exportuser() {
			$this->SetORMBasics();
			$this->SetRecordTree();
			
			if(!$this->ValidateOrm() || !$this->SetUser()) {
				return FALSE;	# 404
			}
			
			$this->SetUserComments([]);
			$this->SetUserCommentsCount();
			
			$this->SetUserLikesDislikes([]);

			foreach($this->likedislikes as $likedislike_key => $likedislike) {
				if($likedislike['LikeOrDislike'] != 1) {
					unset($this->likedislikes[$likedislike_key]);
				}
			}

			$this->likedislikes = array_values($this->likedislikes);
			$this->SetUserLikesDislikesCount();
			
			return TRUE;
		}
		
		public function SetUser() {
			$username = trim($this->Param('user'));
			if($username) {
				$user_get_args = [
					'type'=>'User',
					'definition'=>[
						'Username'=>$username,
					],
				];
				
				$user = $this->handler->db_access->GetRecords($user_get_args)[0] ?? NULL;
				
				if($user && $user['id']) {
					return $this->user = $user;
				}
			}
			
			$userid = ((int)$this->Param('userid'));
			if($userid) {
				$user_get_args = [
					'type'=>'User',
					'definition'=>[
						'id'=>$userid,
					],
				];
				
				$user = $this->handler->db_access->GetRecords($user_get_args)[0] ?? NULL;
				
				if($user && $user['id']) {
						// The name if they have one: a named user reached by id was titled "User #7" (J-255)
					$user['Username'] = ggusername($user);
					return $this->user = $user;
				}
			}
			
			return FALSE;
		}
		
		public function SetUserComments($args) {
			$sql = 'SELECT Comment.* FROM Comment JOIN Entry ON Entry.id = Comment.Entryid AND Entry.Publish = 1 WHERE Userid = ? AND Approved = 1 AND Rejected = 0 ';
			
			if(isset($args['limit'])) {
				$sql .= 'LIMIT ' . (int)$args['limit'];	# cast: LIMIT won't take a bound string (J-420)
			}
			
			$comments = $this->handler->db_access->RunQuery([
				'sql'=>$sql,
				'args'=>[$this->user['id']],
			]);
			
			if(!empty($comments['line'])) {
				throw new RuntimeException('Unable to load user comments.');
			}
			
			if(isset($args['limit'])) {
				$this->comments = $this->SetRecordEntries(['records'=>$comments]);
			} else {
				$this->comments = $this->SetLimitedRecordEntries(['records'=>$comments]);
			}
			
			return TRUE;
		}
		
		public function SetUserLikesDislikes($args) {
			$sql = 'SELECT LikeDislike.* FROM LikeDislike JOIN Entry ON Entry.id = LikeDislike.Entryid AND Entry.Publish = 1 WHERE Userid = ? AND LikeDislike.Active = 1 ';

			if(!empty($args['likesonly'])) {
				$sql .= 'AND LikeDislike.LikeOrDislike = 1 ';
			}

			if(isset($args['limit'])) {
				$sql .= 'LIMIT ' . (int)$args['limit'];	# cast: LIMIT won't take a bound string (J-420)
			}
			
			$likedislikes = $this->handler->db_access->RunQuery([
				'sql'=>$sql,
				'args'=>[$this->user['id']],
			]);
			
			if(!empty($likedislikes['line'])) {
				throw new RuntimeException('Unable to load user likedislikes.');
			}
			
			if(isset($args['limit'])) {
				$this->likedislikes = $this->SetRecordEntries(['records'=>$likedislikes]);
			} else {
				$this->likedislikes = $this->SetLimitedRecordEntries(['records'=>$likedislikes]);
			}
			
			return TRUE;
		}
		
		public function SetUserCommentsCount() {
			return $this->GetCommentsCount(['user'=>$this->user]);
		}
		
		public function SetUserLikesDislikesCount() {
			return $this->GetLikesDislikesCount(['user'=>$this->user]);
		}
		
						// Browse Comments Functionality
						// ---------------------------------------------
		
		public function browseComments() {
			$this->SetORMBasics();
			$this->SetRecordTree();
			
			if(!$this->ValidateOrm() || !$this->SetUser()) {
				return FALSE;	# 404
			}
			
			$this->SetCommentParameters();
			$this->SetUserCommentsCount();
			$this->SetBrowseParameters();
			$this->SetChildRecords(['noassignment'=>1]);
			$this->SetChildParents();
			
			$this->SetTagCounts();
			
			return TRUE;
		}
		
						// Browse Likes Functionality
						// ---------------------------------------------
		
		public function browseLikes() {
			$this->SetORMBasics();
			$this->SetRecordTree();
			
			if(!$this->ValidateOrm() || !$this->SetUser()) {
				return FALSE;	# 404
			}
			
			$this->SetLikeParameters();
			$this->SetUserLikesDislikesCount();
			$this->SetBrowseParameters();
			$this->SetChildRecords(['noassignment'=>1]);
			$this->SetChildParents();
			$this->SetChildRecordsOfChildren();
			
			$this->SetTagCounts();
			
			return TRUE;
		}
		
						// Browse Helper Functionality
						// ---------------------------------------------
		
		public function SetChildParents() {
			foreach($this->children as $child_key => $child) {
				$this->children[$child_key]['parents'] = $this->GetEntryParents(['entry'=>$child])['parents'];
			}
			
			return $this->children;
		}
		
		public function SetCommentParameters() {
			$this->where = [
				'sql'=>'JOIN Comment ON Comment.Entryid = Entry1.id AND Comment.Approved = 1 AND Comment.Rejected = 0 AND Comment.Userid = ? ',
				'bind'=>'i',
				'value'=>[$this->user['id']],
				'extraselect'=>'Comment.Comment AS Comment, Comment.LastModificationDate AS CommentLastModificationDate, Comment.OriginalCreationDate AS CommentOriginalCreationDate',
			];
			
			return TRUE;
		}
		
		public function SetLikeParameters() {
			$this->where = [
				'sql'=>'JOIN LikeDislike ON LikeDislike.Entryid = Entry1.id AND LikeDislike.LikeOrDislike = 1 AND LikeDislike.Active = 1 AND LikeDislike.Userid = ? ',
				'bind'=>'i',
				'value'=>[$this->user['id']],
				'extraselect'=>'LikeDislike.LastModificationDate AS LikeDislikeModificationDate, LikeDislike.OriginalCreationDate AS LikeDislikeOriginalCreationDate',
			];
			
			return TRUE;
		}
		
		public function SetBrowseParameters() {
			$this->SetBrowseParameters_PageAndPerPage();
			$this->SetBrowseParameters_TotalPages();
			$this->SetBrowseParameters_RemainingPages();
			
			return TRUE;
		}
		
		public function SetBrowseParameters_PageAndPerPage() {
			$this->page = (int)$this->Param('page');
			$possible_per_page = $this->Param('perpage');
			if($possible_per_page === 'custom') {
				$this->custom_per_page_selected = TRUE;
				$possible_per_page = $this->Param('CustomPerPage');
			}
			$this->perpage = (int)$possible_per_page;
			
			$count = $this->comments_count;
			
			if($this->likes_count && !$count) {
				$count = $this->likes_count;
			}
			
			if($this->page < 1) {
				$this->page = 1;
			}
			
			if($this->perpage < 0) {
				$this->perpage = $this->browse_DefaultPerPage();
			}
			
			if($this->perpage < $this->browse_MinPerPage()) {
				$this->perpage = $this->browse_DefaultPerPage();
			} elseif($this->perpage > $this->browse_MaxPerPage()) {
				$this->perpage = $this->browse_MaxPerPage();
			}
			
			$child_record_start_index = ($this->page - 1) * $this->perpage + 1;
			if($child_record_start_index > $count) {
				$this->page = 1;
				$this->perpage = $this->browse_DefaultPerPage();
				$child_record_start_index = 1;
			}
			$child_record_end_index = $child_record_start_index + $this->perpage - 1;
			
			if($child_record_end_index > $count) {
				$child_record_end_index = $count;
			}
			
			$this->child_record_start_index = $child_record_start_index;
			$this->child_record_end_index = $child_record_end_index;
			
			return TRUE;
		}
		
		public function SetBrowseParameters_TotalPages() {
			$count = $this->comments_count;
			
			if($this->likes_count && !$count) {
				$count = $this->likes_count;
			}
			
			$this->total_pages = ceil($count / $this->perpage);
			
			return TRUE;
		}
		
		public function SetBrowseParameters_RemainingPages() {
			$count = $this->comments_count;
			if($this->likes_count && !$count) {
				$count = $this->likes_count;
			}
			$this->total_children_viewed = $this->perpage * ($this->page - 1);
			$this->total_children_left = $count - $this->total_children_viewed - ($this->child_record_end_index - $this->child_record_start_index + 1);
			
			return TRUE;
		}
		
		public function browse_DefaultPerPage() {
			return 10;
		}
		
		public function browse_MinPerPage() {
			return 1;
		}
		
		public function browse_MaxPerPage() {
			return 200;
		}
	}

?>