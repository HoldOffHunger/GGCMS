<?php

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
		
		public function PageStatistics() {
			$this->SetDBAdmin();
			ini_set('memory_limit','400M');
			
			$this->SetPrimaryHostList();
			$this->primary_host_options = $this->GetPrimaryHostSelectList();
			
			$submission = $this->Param('view-statistics');
			
			if($submission) {
				$this->submission = $submission;
				$host_name = $this->Param('hostname');
				$date_range = $this->Param('daterange');
				
				if($host_name && $date_range) {
					$this->host_name = $host_name;
					$this->date_range = $date_range;
					
					$statistics_logs = [];
					
					if($host_name == 'allhosts') {
						$statistics_location = GGCMS_DIR . 'stats/';
						switch($this->date_range) {
							case 'lastmonth':
								$time_formatted = date('o-M', $this->time->time);
								
								foreach($this->primary_hosts as $primary_host) {
									$folder_location = $statistics_location . $primary_host;
									if(is_dir($folder_location)) {
										$file_location = $folder_location . '/' . $time_formatted . '.txt';
										$statistics_logs[$primary_host] = file($file_location);
									}
								}
								
								break;
								
							case 'lastyear':
								$time_formatted = date('o', $this->time->time);
								
								foreach($this->primary_hosts as $primary_host) {
									$statistics_logs[$primary_host] = [];
									foreach(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] as $month) {
										$file_location = $statistics_location . $primary_host . '/' . $time_formatted . '-' . $month . '.txt';
										if(is_file($file_location)) {
											$statistics_logs[$primary_host] = array_merge($statistics_logs[$primary_host], file($file_location));
										}
									}
								}
								
								break;
								
							case 'alltime':
								foreach($this->primary_hosts as $primary_host) {
									$statistics_logs[$primary_host] = [];
									
									$primary_host_statistics_location = $statistics_location . $primary_host . '/';
									
									if(is_dir($primary_host_statistics_location)) {
										$files = scandir($primary_host_statistics_location);
										$checked_years = [];
										
										foreach($files as $file) {
											if($file != '.' && $file != '..') {
												$file_pieces = explode('-', $file);
												$file_year = $file_pieces[0];
												
												if(!$checked_years[$file_year]) {
													foreach(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] as $month) {
														$file_location = $primary_host_statistics_location . $file_year . '-' . $month . '.txt';											
														if(is_file($file_location)) {
															$statistics_logs[$primary_host] = array_merge($statistics_logs[$primary_host], file($file_location));
														}
													}
													$checked_years[$file_year] = TRUE;
												}
											}
										}
									}
								}
								
								break;
						}
					} else {
						$statistics_location = GGCMS_DIR . 'stats/' . $this->host_name . '/';
						
						switch($this->date_range) {
							case 'lastmonth':
								$time_formatted = date('o-M', $this->time->time);
								$file_location = $statistics_location . $time_formatted . '.txt';
								$statistics_logs = file($file_location);
								
								break;
								
							case 'lastyear':
								$time_formatted = date('o', $this->time->time);
								
								foreach(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] as $month) {
									$file_location = $statistics_location . $time_formatted . '-' . $month . '.txt';
									if(is_file($file_location)) {
										$statistics_logs = array_merge($statistics_logs, file($file_location));
									}
								}
								
								break;
								
							case 'alltime':
								$files = scandir($statistics_location);
								$checked_years = [];
								
								foreach($files as $file) {
									if($file != '.' && $file != '..') {
										$file_pieces = explode('-', $file);
										$file_year = $file_pieces[0];
										
										if(!$checked_years[$file_year]) {
											foreach(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] as $month) {
												$file_location = $statistics_location . $file_year . '-' . $month . '.txt';											
												if(is_file($file_location)) {
													$statistics_logs = array_merge($statistics_logs, file($file_location));
												}
											}
											$checked_years[$file_year] = TRUE;
										}
									}
								}
								
								break;
						}
					}
					
					if($statistics_logs && count($statistics_logs)) {
						$page_statistics = [];
						
						if($host_name == 'allhosts') {
							foreach($this->primary_hosts as $primary_host) {
								if($statistics_logs[$primary_host]) {
									$page_statistics[$primary_host] = [];
									
									$date_hits = [];
									$date_uniques = [];
									
									foreach($statistics_logs[$primary_host] as $statistics_log) {
										#  2016-Sep-05 17:57:00 [1473123420] 68.228.147.96 / (en:English)
										$statistics_log_pieces = explode(' ', $statistics_log);
										
										$statistics_log_date = $statistics_log_pieces[0];
										$statistics_log_time = $statistics_log_pieces[1];
										$statistics_log_epoch = $statistics_log_pieces[2];
										$statistics_log_ip = $statistics_log_pieces[3];
										$statistics_log_location = $statistics_log_pieces[4];
										$statistics_log_language = $statistics_log_pieces[5];
										
										if($date_hits[$statistics_log_date]) {
											$date_hits[$statistics_log_date]++;
										} else {
											$date_hits[$statistics_log_date] = 1;
										}
										
										if($date_uniques[$statistics_log_date][$statistics_log_ip]) {
											$date_uniques[$statistics_log_date][$statistics_log_ip]++;
										} else {
											if(!$date_uniques[$statistics_log_date]) {
												$date_uniques[$statistics_log_date] = [];
											}
											$date_uniques[$statistics_log_date][$statistics_log_ip] = 1;
										}
									}
									
									if(count($date_hits)) {
										$page_statistics[$primary_host][] = [
											'Date',
											'Hits',
											'Uniques',
										];
									}
									
									foreach($date_hits as $date_hit_day => $date_hit_count) {
										$unique_count = count($date_uniques[$date_hit_day]);
										$page_statistics[$primary_host][] = [
											$date_hit_day,
											$date_hit_count,
											$unique_count,
										];
									}
								}
							}
						} else {
							$page_statistics[] = [
								'Date',
								'Hits',
								'Uniques',
							];
							
							$date_hits = [];
							$date_uniques = [];
							
							foreach($statistics_logs as $statistics_log) {
								#  2016-Sep-05 17:57:00 [1473123420] 68.228.147.96 / (en:English)
								$statistics_log_pieces = explode(' ', $statistics_log);
								
								$statistics_log_date = $statistics_log_pieces[0];
								$statistics_log_time = $statistics_log_pieces[1];
								$statistics_log_epoch = $statistics_log_pieces[2];
								$statistics_log_ip = $statistics_log_pieces[3];
								$statistics_log_location = $statistics_log_pieces[4];
								$statistics_log_language = $statistics_log_pieces[5];
								
								if($date_hits[$statistics_log_date]) {
									$date_hits[$statistics_log_date]++;
								} else {
									$date_hits[$statistics_log_date] = 1;
								}
								
								if($date_uniques[$statistics_log_date][$statistics_log_ip]) {
									$date_uniques[$statistics_log_date][$statistics_log_ip]++;
								} else {
									if(!$date_uniques[$statistics_log_date]) {
										$date_uniques[$statistics_log_date] = [];
									}
									$date_uniques[$statistics_log_date][$statistics_log_ip] = 1;
								}
							}
							
							foreach($date_hits as $date_hit_day => $date_hit_count) {
								$unique_count = count($date_uniques[$date_hit_day]);
								$page_statistics[] = [
									$date_hit_day,
									$date_hit_count,
									$unique_count,
								];
							}
						}
						
						$this->page_statistics = $page_statistics;
						
						$this->stats_retrieved = TRUE;
					}
				}
			}
			
			return TRUE;
		}
	}
	
?>