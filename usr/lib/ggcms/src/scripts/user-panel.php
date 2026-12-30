<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('scripts/view.php');

	class userpanel extends view {
		public $unpublished_submissions;
		public $submission_counts;
		public $my_data;
		
						// Security Data
						// ---------------------------------------------
		
		public function IsSecure() {
			return TRUE;
		}
		
		public function RequiresLogin() {
			return TRUE;
		}
		
						// View Functionality
						// ---------------------------------------------
		
		public function display() {
			$this->SetORMBasics();
			$this->SetRecordTree();
			
			if(!$this->ValidateOrm()) {
				return FALSE;	# 404
			}
			
			$this->setEntrySubmissionCounts();
			$this->setUnpublishedEntrySubmissions();
			$this->setPrimaryChildren();
			
			return TRUE;	# not done; FIXME
		}
		
		public function mydata() {
			$user_id = (int)($this->handler->authentication->user_account['id'] ?? 0);
			header('Cache-Control: private, no-store');
			if($user_id <= 0 || !in_array($this->script_format_lower, ['html', 'json', 'csv'], TRUE)) {
				return FALSE;
			}

			$this->SetORMBasics();
			$this->SetRecordTree();
			if(!$this->ValidateOrm()) {
				return FALSE;
			}

			$this->my_data = $this->MyDataForUser(['userid'=>$user_id]);

			return $this->my_data !== FALSE;
		}

		protected function MyDataForUser($args) {
			$user_id = $args['userid'];
			$db = $this->handler->db_access;
			$account = $db->RunQuery([
				'sql'=>'SELECT id, Username, EmailAddress, OriginalCreationDate, LastModificationDate FROM User WHERE id = ?',
				'args'=>[$user_id],
			])[0] ?? [];
			if((int)($account['id'] ?? 0) !== $user_id) {
				return FALSE;
			}

			$data = [
				'id'=>$user_id,
				'Username'=>$account['Username'],
				'EmailAddress'=>$account['EmailAddress'],
				'OriginalCreationDate'=>$account['OriginalCreationDate'],
				'LastModificationDate'=>$account['LastModificationDate'],
			];
			$entry_fields = ', Entry.Title AS EntryTitle, (SELECT MIN(Assignment.id) FROM Assignment WHERE Assignment.Childid = Entry.id) AS Permalinkid ';
			$queries = [
				'Comments'=>'SELECT Comment.id, Comment.Userid, Comment.Entryid, Comment.Comment, Comment.Language, Comment.Approved, Comment.Rejected, Comment.OriginalCreationDate, Comment.LastModificationDate' . $entry_fields .
					'FROM Comment LEFT JOIN Entry ON Entry.id = Comment.Entryid AND Entry.Publish = 1 WHERE Comment.Userid = ? ORDER BY Comment.id',
				'Reactions'=>'SELECT LikeDislike.id, LikeDislike.Userid, LikeDislike.Entryid, LikeDislike.LikeOrDislike, LikeDislike.OriginalCreationDate' . $entry_fields .
					'FROM LikeDislike LEFT JOIN Entry ON Entry.id = LikeDislike.Entryid AND Entry.Publish = 1 WHERE LikeDislike.Userid = ? AND LikeDislike.Active = 1 ORDER BY LikeDislike.id',
				'HiddenHouseAds'=>'SELECT id, Userid, AdCode, OriginalCreationDate, LastModificationDate FROM UserHiddenHouseAd WHERE Userid = ? ORDER BY id',
			];

			foreach($queries as $key => $sql) {
				$rows = $db->RunQuery(['sql'=>$sql, 'args'=>[$user_id]]);
				if(!is_array($rows) || isset($rows['line'])) {
					throw new RuntimeException('Unable to prepare the personal data export.');
				}
				$data[$key] = [];
				foreach($rows as $row) {
					if((int)($row['Userid'] ?? 0) === $user_id) {
						$data[$key][] = $this->MyDataRecord(['kind'=>$key, 'row'=>$row]);
					}
				}
			}

			return $data;
		}

		protected function MyDataRecord($args) {
			$kind = $args['kind'];
			$row = $args['row'];
			$record = ['id'=>(int)$row['id'], 'OriginalCreationDate'=>$row['OriginalCreationDate']];
			if($kind === 'HiddenHouseAds') {
				return $record + ['AdCode'=>$row['AdCode'], 'LastModificationDate'=>$row['LastModificationDate']];
			}

			$record += [
				'Entryid'=>(int)$row['Entryid'],
				'EntryTitle'=>$row['EntryTitle'] ?? '',
				'EntryAddress'=>!empty($row['Permalinkid']) ? '/?id=' . (int)$row['Permalinkid'] : '',
			];
			if($kind === 'Comments') {
				return $record + [
					'State'=>!empty($row['Rejected']) ? 'refused' : (!empty($row['Approved']) ? 'approved' : 'waiting'),
					'Comment'=>$row['Comment'],
					'Language'=>$row['Language'],
					'LastModificationDate'=>$row['LastModificationDate'],
				];
			}

			return $record + ['Reaction'=>(int)$row['LikeOrDislike'] === 1 ? 'like' : 'dislike'];
		}

		public function setUnpublishedEntrySubmissions() {
			if($this->submission_counts['Unpublished_Count'] === 0) {
				return $this->unpublished_submissions = [];
			}
			
			$sql = '';
			
			$sql .= 'SELECT Entry.*, Assignment.id AS PermaLinkid ';
			$sql .= 'FROM Entry ';
			$sql .= 'JOIN EntryPermission ON EntryPermission.Entryid = Entry.id AND EntryPermission.Userid = ? ';
			$sql .= 'JOIN Assignment ON Assignment.Childid = Entry.id ';
			$sql .= 'WHERE Entry.Publish = 0;';
			
			$user_id = $this->handler->authentication->user_account['id'];
			
			$sql_args = [
				$user_id,
			];
			
			$unpublished_submissions = $this->handler->db_access->RunQuery([
				'sql'=>$sql,
				'args'=>$sql_args,
			]);
			
			
		#	print("<PRE>");
		#	print_r($unpublished_submissions);
		#	print("</PRE>");
			
			return $this->unpublished_submissions = $unpublished_submissions;
		}
		
		public function setEntrySubmissionCounts() {
			$sql = '';
			$sql .= '(SELECT ';
			$sql .= 'COUNT(DISTINCT EntryPublished.id) as Published_Count,  ';
			$sql .= '"-" AS Unpublished_Count ';
			$sql .= 'FROM  ';
			$sql .= 'User  ';
			$sql .= 'LEFT JOIN EntryPermission AS EntryPermissionPublished ON EntryPermissionPublished.Userid = User.id '; 
			$sql .= 'LEFT JOIN Entry AS EntryPublished ON EntryPublished.id = EntryPermissionPublished.Entryid AND EntryPublished.Publish = 1  ';
			$sql .= 'WHERE User.id = ? ';
			$sql .= 'GROUP BY User.id ';
			$sql .= ')UNION( ';
			$sql .= 'SELECT  ';
			$sql .= '"-" AS Published_Count, ';
			$sql .= 'COUNT(DISTINCT EntryUnpublished.id) as Unpublished_Count  ';
			$sql .= 'FROM  ';
			$sql .= 'User  ';
			$sql .= 'LEFT JOIN EntryPermission AS EntryPermissionUnpublished ON EntryPermissionUnpublished.Userid = User.id  ';
			$sql .= 'LEFT JOIN Entry AS EntryUnpublished ON EntryUnpublished.id = EntryPermissionUnpublished.Entryid AND EntryUnpublished.Publish = 0  ';
			$sql .= 'WHERE User.id = ? ';
			$sql .= 'GROUP BY User.id) ';
			
			$user_id = $this->handler->authentication->user_account['id'];
			
			$sql_args = [
				$user_id,
				$user_id,
			];
			
			$submission_count_records = $this->handler->db_access->RunQuery([
				'sql'=>$sql,
				'args'=>$sql_args,
			]);
			
			$submission_counts = [];
			
			for($i = 0; $i < count($submission_count_records); $i++) {
				$submission_count_record = $submission_count_records[$i];
				
				if($submission_count_record['Published_Count'] !== '-') {
					$submission_counts['Published_Count'] = $submission_count_record['Published_Count'];
				}
				
				if($submission_count_record['Unpublished_Count'] !== '-') {
					$submission_counts['Unpublished_Count'] = $submission_count_record['Unpublished_Count'];
				}
			}
			
			$this->submission_counts = $submission_counts;
			
		#	print("<PRE>");
		#	print_r($this->submission_counts);
		#	print("</PRE>");
			
			return TRUE;
		}
	}

?>