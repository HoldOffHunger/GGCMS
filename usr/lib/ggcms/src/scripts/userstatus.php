<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('scripts/view.php');
	ggreq('traits/scripts/DBAdminFunctions.php');

	class userstatus extends view {
				// Security
		
		use DBAdminFunctions;
		
		public $comments;
		public $suggestions;
		public $primary_host_options;
		public $submission;
		public $host_name;
		public $date_range;
		public $page_statistics;
		public $stats_retrieved;
		public $pages;
		public $primary_hosts;
		public $constructor_args;
		public $tag_suggestions = [];
		public $tag_suggestions_total = 0;
		public $tag_suggestions_list = 'waiting';
		public $tag_suggestions_token = '';
		public $tag_suggestions_messages = [];
		public $tag_suggestions_enabled = FALSE;
		
			// Kept for the importer, which builds the scripts of its belt from a copy of them (J-313)
		public function __construct($args) {
			$this->constructor_args = $args;
			
			parent::__construct($args);
		}
		
		public function IsSecure() {
			return TRUE;
		}
		
		public function RequiresLogin() {
			return TRUE;
		}
		
		public function AdminOnly() {
			return TRUE;
		}
		
						// The List Of This Script's Pages
						// ---------------------------------------------
		
			// display()
			// Tests: UserStatusTest::testDisplayListsThePagesThatExist()
			// Test file: tests/src/scripts/UserStatusTest.php
			/*
				userstatus.php with no action.  It had no page of its own and
				came out blank.  The links are the control panel's, less any
				whose action this script does not have.
			*/
		
		public function display() {
			$this->pages = [];
			
			foreach(require(GGCMS_DIR . 'modules/html/data/master-c-users.php') as $group) {
				foreach($group as $key => $page) {
					if(!is_int($key)) {
						continue;
					}
					
					parse_str((string)parse_url($page['link'], PHP_URL_QUERY), $query);
					
					if(method_exists($this, $query['action'] ?? '')) {
						$this->pages[$group['text']][] = $page;
					}
				}
			}
			
			return TRUE;
		}
		
						// Comments
						// ---------------------------------------------
						// ---------------------------------------------
						// ---------------------------------------------
	
					// Review Pending Comments
					// ---------------------------------------------
		
		public function ReviewComments() {
			$this->SetOrmBasics();
			$this->SetDBAdmin();
			$this->SetComments();
			$this->SaveCommentChanges();
			
			return TRUE;
		}
		
		public function SetComments() {
			$comments = $this->SetComments_GetRecords();
			$comments = $this->SetRecordUsers(['records'=>$comments]);
			$comments = $this->SetRecordEntries(['records'=>$comments]);
			
			return $this->comments = $comments;
		}
		
		public function SetComments_GetRecords() {
			$comment_get_args = [
				'type'=>'Comment',
				'definition'=>[
					'Rejected'=>0,
					'Approved'=>0,
				],
			];
			
			$unapproved_comment_records = $this->handler->db_access->GetRecords($comment_get_args);
			
			return $unapproved_comment_records;
		}
		
		public function SaveCommentChanges() {
			$comments = $this->comments;
			
			foreach($comments as $comment_key => $comment) {
				$query_comment_key = 'accept_reject_comment_' . $comment['id'];
				$decision = $this->Param($query_comment_key);
				
				if($decision) {
					$new_accept = 0;
					$new_reject = 0;
					if($decision == 'Accept') {
						$new_accept = 1;
					} elseif($decision == 'Reject') {
						$new_reject = 1;
					}
					
					if($new_accept != $comment['Approved'] || $new_reject != $comment['Rejected']) {
						$comment['Approved'] = $new_accept;
						$comment['Rejected'] = $new_reject;
					
						$comment_update_args = [
							'type'=>'Comment',
							'update'=>[
								'Approved'=>$comment['Approved'],
								'Rejected'=>$comment['Rejected'],
							],
							'where'=>[
								'id'=>$comment['id'],
							],
						];
						
						$new_comment = $this->handler->db_access->UpdateRecord($comment_update_args);
						
						unset($this->comments[$comment_key]);
					}
				}
			}
			
			return TRUE;
		}
	
					// Review Rejected Comments
					// ---------------------------------------------
		
		public function ReviewRejectedComments() {
			$this->SetOrmBasics();
			$this->SetDBAdmin();
			$this->SetRejectedComments();
			$this->SaveCommentChanges();
			
			return TRUE;
		}
		
		public function SetRejectedComments() {
			$comments = $this->SetRejectedComments_GetRecords();
			$comments = $this->SetRecordUsers(['records'=>$comments]);
			$comments = $this->SetRecordEntries(['records'=>$comments]);
			
			return $this->comments = $comments;
		}
		
		public function SetRejectedComments_GetRecords() {
			$comment_get_args = [
				'type'=>'Comment',
				'definition'=>[
					'Rejected'=>1,
					'Approved'=>0,
				],
			];
			
			$rejected_comment_records = $this->handler->db_access->GetRecords($comment_get_args);
			
			return $rejected_comment_records;
		}
	
					// Review Accepted Comments
					// ---------------------------------------------
		
		public function ReviewAcceptedComments() {
			$this->SetOrmBasics();
			$this->SetDBAdmin();
			$this->SetAcceptedComments();
			$this->SaveCommentChanges();
			
			return TRUE;
		}
		
		public function SetAcceptedComments() {
			$comments = $this->SetAcceptedComments_GetRecords();
			$comments = $this->SetRecordUsers(['records'=>$comments]);
			$comments = $this->SetRecordEntries(['records'=>$comments]);
			
			return $this->comments = $comments;
		}
		
		public function SetAcceptedComments_GetRecords() {
			$comment_get_args = [
				'type'=>'Comment',
				'definition'=>[
					'Rejected'=>0,
					'Approved'=>1,
				],
			];
			
			$accepted_comment_records = $this->db_access_object->GetRecords($comment_get_args);
			
			return $accepted_comment_records;
		}
		
						// Suggestions
						// ---------------------------------------------
						// ---------------------------------------------
						// ---------------------------------------------
	
					// Review Pending Suggestions
					// ---------------------------------------------
		
		public function ReviewSuggestions() {
			$this->SetOrmBasics();
			$this->SetDBAdmin();
			$this->SetSuggestions();
			$this->SaveSuggestionChanges();
			
			return TRUE;
		}
		
		public function SetSuggestions() {
			$suggestions = $this->SetSuggestions_GetRecords();
			$suggestions = $this->SetRecordUsers(['records'=>$suggestions]);
			$suggestions = $this->SetRecordEntries(['records'=>$suggestions]);
			
			return $this->suggestions = $suggestions;
		}
		
		public function SetSuggestions_GetRecords() {
			$suggestion_get_args = [
				'type'=>'Suggestion',
				'definition'=>[
					'Rejected'=>0,
					'Approved'=>0,
				],
			];
			
			$unapproved_suggestion_records = $this->db_access_object->GetRecords($suggestion_get_args);
			
			return $this->WithoutTagSuggestions(['records'=>$unapproved_suggestion_records]);
		}
		
		public function SaveSuggestionChanges() {
			$suggestions = $this->suggestions;
			
			foreach($suggestions as $suggestion_key => $suggestion) {
				$query_suggestion_key = 'accept_reject_suggestion_' . $suggestion['id'];
				$decision = $this->Param($query_suggestion_key);
				
				if($decision) {
					$new_accept = 0;
					$new_reject = 0;
					if($decision == 'Accept') {
						$new_accept = 1;
					} elseif($decision == 'Reject') {
						$new_reject = 1;
					}
					
					if($new_accept != $suggestion['Approved'] || $new_reject != $suggestion['Rejected']) {
						$suggestion['Approved'] = $new_accept;
						$suggestion['Rejected'] = $new_reject;
					
						$suggestion_update_args = [
							'type'=>'Suggestion',
							'update'=>[
								'Approved'=>$suggestion['Approved'],
								'Rejected'=>$suggestion['Rejected'],
							],
							'where'=>[
								'id'=>$suggestion['id'],
							],
						];
						
						$new_suggestion = $this->db_access_object->UpdateRecord($suggestion_update_args);
						
						unset($this->suggestions[$suggestion_key]);
					}
				}
			}
			
			return TRUE;
		}
	
					// Review Rejected Suggestions
					// ---------------------------------------------
		
		public function ReviewRejectedSuggestions() {
			$this->SetOrmBasics();
			$this->SetDBAdmin();
			$this->SetRejectedSuggestions();
			$this->SaveSuggestionChanges();
			
			return TRUE;
		}
		
		public function SetRejectedSuggestions() {
			$suggestions = $this->SetRejectedSuggestions_GetRecords();
			$suggestions = $this->SetRecordUsers(['records'=>$suggestions]);
			$suggestions = $this->SetRecordEntries(['records'=>$suggestions]);
			
			return $this->suggestions = $suggestions;
		}
		
		public function SetRejectedSuggestions_GetRecords() {
			$suggestion_get_args = [
				'type'=>'Suggestion',
				'definition'=>[
					'Rejected'=>1,
					'Approved'=>0,
				],
			];
			
			$rejected_suggestion_records = $this->db_access_object->GetRecords($suggestion_get_args);
			
			return $this->WithoutTagSuggestions(['records'=>$rejected_suggestion_records]);
		}
	
					// Review Accepted Suggestions
					// ---------------------------------------------
		
		public function ReviewAcceptedSuggestions() {
			$this->SetOrmBasics();
			$this->SetDBAdmin();
			$this->SetAcceptedSuggestions();
			$this->SaveSuggestionChanges();
			
			return TRUE;
		}
		
		public function SetAcceptedSuggestions() {
			$suggestions = $this->SetAcceptedSuggestions_GetRecords();
			$suggestions = $this->SetRecordUsers(['records'=>$suggestions]);
			$suggestions = $this->SetRecordEntries(['records'=>$suggestions]);
			
			return $this->suggestions = $suggestions;
		}
		
		public function SetAcceptedSuggestions_GetRecords() {
			$suggestion_get_args = [
				'type'=>'Suggestion',
				'definition'=>[
					'Rejected'=>0,
					'Approved'=>1,
				],
			];
			
			$accepted_suggestion_records = $this->db_access_object->GetRecords($suggestion_get_args);
			
			return $this->WithoutTagSuggestions(['records'=>$accepted_suggestion_records]);
		}
		
						// Suggested Tags (J-313)
						// ---------------------------------------------
						// ---------------------------------------------
						// ---------------------------------------------
		
			/*
				Tags have a page of their own: approving one adds it to its
				text, where the lists above only mark a suggestion as seen.
			*/
		
			// WithoutTagSuggestions()
			// Tests: UserStatusTagSuggestionsTest::testTheOtherListsLeaveTagsAlone()
			// Test file: tests/src/scripts/UserStatusTagSuggestionsTest.php
		public function WithoutTagSuggestions($args) {
			$records = $args['records'];
			
			if(!is_array($records) || !empty($records['line'])) {
				return $records;
			}
			
			return array_values(array_filter($records, fn($record) => ($record['SuggestionType'] ?? '') !== 'Tag'));
		}
		
		public function TagSuggestionLists() {
			return [
				'waiting'=>['title'=>'Waiting', 'state'=>['Approved'=>0, 'Rejected'=>0]],
				'refused'=>['title'=>'Refused', 'state'=>['Approved'=>0, 'Rejected'=>1]],
				'added'=>['title'=>'Added', 'state'=>['Approved'=>1, 'Rejected'=>0]],
			];
		}
		
			// ReviewTagSuggestions()
			// Tests: UserStatusTagSuggestionsTest::testDecisionsNeedAPostAndItsToken()
			// Test file: tests/src/scripts/UserStatusTagSuggestionsTest.php
		public function ReviewTagSuggestions() {
			$this->SetOrmBasics();
			
			if(!class_exists('TagSuggestionApproval', FALSE)) {
				ggreq('classes/Database/TagSuggestionApproval.php');
			}
			
			$tags = new TagSuggestions(['handler'=>$this->handler]);
			$user_id = (int)($this->handler->authentication->user_session['User.id'] ?? 0);
			$this->tag_suggestions_enabled = $tags->Enabled();
			
			$list = $this->Param('list');
			$this->tag_suggestions_list = is_string($list) && isset($this->TagSuggestionLists()[$list]) ? $list : 'waiting';
			
			if(($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
				$this->SaveTagDecisions([
					'userid'=>$user_id,
						// What this browser was given last time, which is what the form it posts was made with
					'token'=>TagSuggestions::FormToken(['purpose'=>'review-tags', 'userid'=>$user_id, 'sessiontoken'=>$this->handler->cookie->GetCookie(['cookie'=>'AuthenticationToken'])]),
				]);
			}
			
			$this->SetTagSuggestions(['tags'=>$tags]);
			$this->tag_suggestions_token = TagSuggestions::FormToken(['purpose'=>'review-tags', 'userid'=>$user_id, 'sessiontoken'=>$this->handler->authentication->SessionToken()]);
			
			return TRUE;
		}
		
		public function SaveTagDecisions($args) {
			if(!TagSuggestions::TokenMatches(['token'=>$args['token'], 'sent'=>$_POST['review_token'] ?? NULL])) {
				http_response_code(403);
				$this->tag_suggestions_messages[] = 'Nothing was saved: this form had expired. Choose again and save.';
				
				return FALSE;
			}
			
			$approval = $this->TagSuggestionApproval();
			$decided = 0;
			
			foreach((array)($_POST['decision'] ?? []) as $suggestion_id => $decision) {
				if($decision === '') {		# left waiting
					continue;
				}
				
				if(!$approval->Decide(['suggestionid'=>$suggestion_id, 'decision'=>$decision])) {
					$this->tag_suggestions_messages[] = 'Suggestion ' . (int)$suggestion_id . ': ' . $approval->reason;
				} elseif($approval->changed) {
					$decided++;
				}
			}
			
			array_unshift($this->tag_suggestions_messages, $decided . ' decision' . ($decided === 1 ? '' : 's') . ' saved.');
			
			return TRUE;
		}
		
		public function TagSuggestionApproval() {
			return new TagSuggestionApproval([
				'handler'=>$this->handler,
				'orm'=>$this->orm,
				'importer'=>function() {
					if(!class_exists('importer', FALSE)) {
						ggreq('scripts/importer.php');
					}
					
					$importer = new importer($this->constructor_args);
					$importer->SetOrmBasics();
					
					return $importer;
				},
			]);
		}
		
		public function SetTagSuggestions($args) {
			$tags = $args['tags'];
			$state = $this->TagSuggestionLists()[$this->tag_suggestions_list]['state'];
			$where = 'WHERE Suggestion.SuggestionType = ? AND Suggestion.Approved = ? AND Suggestion.Rejected = ?';
			$where_values = [TagSuggestions::TYPE, $state['Approved'], $state['Rejected']];
			
			$this->tag_suggestions_total = (int)$tags->Rows(['sql'=>'SELECT COUNT(*) AS Total FROM Suggestion ' . $where, 'args'=>$where_values])[0]['Total'];
			
			$rows = $tags->Rows([
				'sql'=>'SELECT Suggestion.id, Suggestion.Entryid, Suggestion.Userid, Suggestion.Suggestion, Suggestion.IPAddress, Suggestion.OriginalCreationDate, User.Username, Entry.Title AS EntryTitle, Entry.Publish AS EntryPublish, '
					. '(SELECT MIN(Assignment.id) FROM Assignment WHERE Assignment.Childid = Entry.id) AS Permalinkid '
					. 'FROM Suggestion LEFT JOIN User ON User.id = Suggestion.Userid LEFT JOIN Entry ON Entry.id = Suggestion.Entryid '
					. $where . ' ORDER BY Suggestion.id' . ($this->tag_suggestions_list === 'waiting' ? '' : ' DESC') . ' LIMIT ' . TagSuggestions::LISTED,
				'args'=>$where_values,
			]);
			
			if($this->tag_suggestions_list !== 'added' && count($rows)) {		# what approving it would do
				$known = $tags->KnownTags(['all'=>TRUE]);
				
				foreach($rows as $index => $row) {
					$rows[$index]['known'] = $known[TagSuggestions::Key((string)$row['Suggestion'])] ?? NULL;
					$rows[$index]['similar'] = $rows[$index]['known'] ? [] : $tags->Similar(['tag'=>(string)$row['Suggestion']]);
				}
			}
			
			return $this->tag_suggestions = $rows;
		}
		
						// Statistics
						// ---------------------------------------------
						// ---------------------------------------------
						// ---------------------------------------------
	
					// Page Statistics
					// ---------------------------------------------
		
		const STATISTICS_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
		
			// A month of a busy site is some hundreds of thousands of addresses, past PHP's usual 128 MB
		
		public function PageStatistics() {
			ini_set('memory_limit', '400M');
			$this->SetDBAdmin();
			$this->SetPrimaryHostList();
			$this->primary_host_options = $this->GetPrimaryHostSelectList();
			
			if(!$this->Param('view-statistics')) {
				return TRUE;
			}
			
			$this->submission = TRUE;
			$this->host_name = $this->Param('hostname');
			$this->date_range = $this->Param('daterange');
			
				// Only a site on the list: the name goes into a file's path
			
			$hosts = $this->host_name === 'allhosts' ? $this->primary_hosts : array_intersect($this->primary_hosts, [$this->host_name]);
			$page_statistics = [];
			
			foreach($hosts as $host) {
				$rows = $this->StatisticsRows([
					'files'=>$this->StatisticsFiles(['host'=>$host, 'daterange'=>$this->date_range]),
					'within'=>$this->StatisticsWithin(['daterange'=>$this->date_range]),
				]);
				
				if($rows) {
					$page_statistics[$host] = array_merge([['Date', 'Hits', 'Uniques']], $rows);
				}
			}
			
			if($page_statistics) {
				$this->page_statistics = $this->host_name === 'allhosts' ? $page_statistics : reset($page_statistics);
				$this->stats_retrieved = TRUE;
			}
			
			return TRUE;
		}
		
			// StatisticsFiles()
			// Tests: UserStatusTest::testStatisticsFiles()
			// Test file: tests/src/scripts/UserStatusTest.php
			/*
				The site's request logs for the range, oldest first.  They are
				where UserTracking writes them, under GGCMS_LOG_DIR; this page
				looked in the engine's own folder, which has none (J-1011).

				A file's name is not proof of its year.  Until J-1010 the first
				days of some Januaries went into the last year's January, and
				the last days of some Decembers into the next year's December,
				so those two are read as well, and StatisticsRows() keeps the
				lines whose own time is in the range.
			*/
		
		public function StatisticsFiles($args) {
			$directory = GGCMS_LOG_DIR . $args['host'] . '/stats/';
			$year = date('Y', $this->time->time);
			
			switch($args['daterange']) {
				case 'lastmonth':
					$names = [date('Y-M', $this->time->time), ($year - 1) . '-Jan', ($year + 1) . '-Dec'];
					break;
					
				case 'lastyear':
					$names = array_merge($this->StatisticsMonthsOfYear(['year'=>$year]), [($year - 1) . '-Jan', ($year + 1) . '-Dec']);
					break;
					
				case 'alltime':
					$years = [];
					
					foreach(is_dir($directory) ? scandir($directory) : [] as $file) {
						if(preg_match('/^(\d{4})-[A-Z][a-z]{2}\.txt$/', $file, $matches)) {
							$years[$matches[1]] = $matches[1];
						}
					}
					
					ksort($years);
					$names = [];
					
					foreach($years as $year) {
						$names = array_merge($names, $this->StatisticsMonthsOfYear(['year'=>$year]));
					}
					
					break;
					
				default:
					return [];
			}
			
			$files = [];
			
			foreach($names as $name) {
				if(is_file($directory . $name . '.txt')) {
					$files[] = $directory . $name . '.txt';
				}
			}
			
			return $files;
		}
		
		public function StatisticsMonthsOfYear($args) {
			$months = [];
			
			foreach(self::STATISTICS_MONTHS as $month) {
				$months[] = $args['year'] . '-' . $month;
			}
			
			return $months;
		}
		
			// What a day's Y-m-d begins with to be in the range: nothing for all time
		
		public function StatisticsWithin($args) {
			$formats = ['lastmonth'=>'Y-m-', 'lastyear'=>'Y-'];
			
			return isset($formats[$args['daterange']]) ? date($formats[$args['daterange']], $this->time->time) : '';
		}
		
			// StatisticsRows()
			// Tests: UserStatusTest::testStatisticsRows(), UserStatusTest::testDaysComeFromTheTimeAndNotThePrintedDate()
			// Test file: tests/src/scripts/UserStatusTest.php
			/*
				Each day's hits and different addresses, oldest first.  The day
				is the line's Unix time, never its printed date: lines from
				before J-1010 can print the wrong year.

				Lines from before J-1013 hold the server's own address in the
				visitor's place, which counts nobody: a day with only those
				has a dash for its uniques, not a 1.

				Read a line at a time: a month can be 139 MB, and file() on one
				passes the memory limit.
			*/
		
		public function StatisticsRows($args) {
			$hits = [];
			$addresses = [];
			$ipv4_inside_ipv6 = str_repeat("\0", 10) . "\xff\xff";
			$own_addresses = [inet_pton('127.0.0.1'), inet_pton('::1')];
			
			foreach($args['files'] as $file) {
				$handle = fopen($file, 'r');
				
				if(!$handle) {
					continue;
				}
				
				while(($line = fgets($handle)) !== FALSE) {
						// 2016-Sep-05 17:57:00 [1473123420] 68.228.147.96 / (en:English)
					$pieces = explode(' ', $line, 5);
					
					if(count($pieces) < 5 || !preg_match('/^\[(\d+)\]$/', $pieces[2], $time)) {
						continue;
					}
					
					$day = date('Y-m-d', (int)$time[1]);
					
					if($args['within'] !== '' && strpos($day, $args['within']) !== 0) {
						continue;
					}
					
					$hits[$day] = ($hits[$day] ?? 0) + 1;
					
						// By its bytes, since an IPv6 address can be spelt several ways, and an IPv4 one inside it
					$address = filter_var($pieces[3], FILTER_VALIDATE_IP) ? inet_pton($pieces[3]) : $pieces[3];
					
					if(strlen($address) === 16 && str_starts_with($address, $ipv4_inside_ipv6)) {
						$address = substr($address, 12);
					}
					
					if(!in_array($address, $own_addresses, TRUE)) {
						$addresses[$day][$address] = TRUE;
					}
				}
				
				fclose($handle);
			}
			
			ksort($hits);
			$rows = [];
			
			foreach($hits as $day => $count) {
				$rows[] = [date('Y-M-d', strtotime($day)), $count, isset($addresses[$day]) ? count($addresses[$day]) : '-'];
			}
			
			return $rows;
		}
	}
	
?>