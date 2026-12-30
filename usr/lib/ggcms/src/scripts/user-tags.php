<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// Guarded as user-preferences.php does, so a test can load this script beside others
	if(!trait_exists('DBFunctions', FALSE)) {
		ggreq('traits/scripts/DBFunctions.php');
	}

	if(!trait_exists('SimpleORM', FALSE)) {
		ggreq('traits/scripts/SimpleORM.php');
	}

	/*
		Where a reader suggests a tag (J-313).

		/a/text/user-tags.php takes a tag for that text and lists what this
		reader has suggested for it.  /user-tags.php lists everything they
		have suggested, with what became of each.  A reader sees nobody's but
		their own.  Off, both are a 404: UserTagsEnabled() in the site's
		globals.  The rules are in classes/Database/TagSuggestions.php.
	*/

	class usertags extends basicscript {
		use DBFunctions;
		use SimpleORM;

		public $signed_in = FALSE;
		public $has_entry = FALSE;
		public $entry_tags = [];
		public $common_tags = [];
		public $my_suggestions = [];
		public $left_today = 0;
		public $per_day = 0;
		public $form_token = '';
		public $result = [];
		public $tag_attempt = '';
		public $header_title_text;

		const COMMON_TAGS = 300;

		public function IsSecure() {
			return TRUE;
		}

		public function display() {
			header('Cache-Control: private, no-store, max-age=0');
			header('X-Robots-Tag: noindex');

			if($this->script_format_lower !== 'html') {
				return FALSE;
			}

			if(!class_exists('TagSuggestions', FALSE)) {
				ggreq('classes/Database/TagSuggestions.php');
			}

			$tags = new TagSuggestions(['handler'=>$this->handler]);

			if(!$tags->Enabled()) {
				return FALSE;	# 404
			}

			$this->SetORMBasics();

			if(!$this->ValidateOrm() || !$this->EntryIsOpen()) {
				return FALSE;	# 404
			}

			$this->has_entry = count($this->object_list) > 0;
			$user_id = (int)($this->handler->authentication->user_session['User.id'] ?? 0);
			$this->signed_in = $user_id > 0;

			if(!$this->signed_in) {
				return TRUE;
			}

			$this->per_day = $tags->PerDay();

			if($this->has_entry && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
				$this->TakeSuggestion([
					'tags'=>$tags,
					'userid'=>$user_id,
						// What this browser was given last time, which is what the form it posts was made with
					'token'=>TagSuggestions::FormToken(['purpose'=>'suggest-tag', 'userid'=>$user_id, 'sessiontoken'=>$this->handler->cookie->GetCookie(['cookie'=>'AuthenticationToken'])]),
				]);
			}

			$this->form_token = TagSuggestions::FormToken(['purpose'=>'suggest-tag', 'userid'=>$user_id, 'sessiontoken'=>$this->handler->authentication->SessionToken()]);
			$this->my_suggestions = $tags->Mine(['userid'=>$user_id, 'entryid'=>$this->has_entry ? $this->entry['id'] : 0]);

			if($this->has_entry) {
				$this->left_today = $tags->LeftToday(['userid'=>$user_id]);
				$this->entry_tags = array_column((array)($this->entry['tag'] ?? []), 'Tag');
				$this->common_tags = array_slice(array_column($tags->KnownTags(), 'Tag'), 0, self::COMMON_TAGS);
			}

			return TRUE;
		}

			// EntryIsOpen()
			// Tests: UserTagsTest::testAnEntryNobodyCanReadTakesNoTags()
			// Test file: tests/src/scripts/UserTagsTest.php
			// Published, and so is everything on the way to it.  The front page names no entry.

		public function EntryIsOpen() {
			foreach((array)$this->record_list as $record) {
				if(empty($record['Publish'])) {
					return FALSE;
				}
			}

			return TRUE;
		}

			// TakeSuggestion()
			// Tests: UserTagsTest::testASuggestionNeedsItsToken(), UserTagsTest::testWhichButtonWasPressed()
			// Test file: tests/src/scripts/UserTagsTest.php
			/*
				Read from the body of the POST alone, so no address can carry
				one.  The buttons under "is it one of these?" send the tag they
				name; the one that means "none of them" sends it as new.
			*/

		public function TakeSuggestion($args) {
			$new = $_POST['new_tag'] ?? NULL;
			$tag = $_POST['picked_tag'] ?? $new ?? $_POST['tag'] ?? '';
			$tag = is_string($tag) ? $tag : '';

			if(!TagSuggestions::TokenMatches(['token'=>$args['token'], 'sent'=>$_POST['tags_token'] ?? NULL])) {
				http_response_code(403);
				$this->result = ['status'=>'expired', 'tag'=>''];
			} else {
				$this->result = $args['tags']->Suggest([
					'userid'=>$args['userid'],
					'entryid'=>$this->entry['id'],
					'tag'=>$tag,
					'new'=>is_string($new) && !isset($_POST['picked_tag']),
				]);
			}

				// What they typed is still in the box unless it was kept
			if(!in_array($this->result['status'], ['suggested', 'on_entry', 'already_suggested'], TRUE)) {
				$this->tag_attempt = mb_substr(mb_scrub($tag, 'UTF-8'), 0, 200, 'UTF-8');
			}

			return $this->result;
		}

			// ResultMessage()
			// Tests: UserTagsTest::testEveryAnswerHasItsWords()
			// Test file: tests/src/scripts/UserTagsTest.php

		public function ResultMessage() {
			$status = $this->result['status'] ?? '';
			$tag = '“' . ($this->result['tag'] ?? '') . '”';

			$problems = [
				'empty'=>'Type a tag first.',
				'too_long'=>'A tag can be at most ' . TagSuggestions::MAX_LENGTH . ' characters.',
				'several'=>'One tag at a time, please: suggest each on its own.',
				'characters'=>'A tag needs a letter or a number, and can’t hold brackets, double quotes or emoji.',
				'link'=>'A tag can’t be a link or an email address.',
			];

			$messages = [
				'suggested'=>'Thank you. ' . $tag . ' is waiting to be looked at. Only you can see it until then.',
				'new'=>$tag . ' isn’t a tag here yet.',
				'on_entry'=>'This text already has ' . $tag . '.',
				'already_suggested'=>'You have already suggested ' . $tag . ' for this text.',
				'limit'=>'You have suggested ' . $this->per_day . ' tag' . ($this->per_day === 1 ? '' : 's') . ' in the last day, which is as many as we take. Come back tomorrow.',
				'expired'=>'This page had expired, so nothing was sent. Try once more.',
				'refused'=>$problems[$this->result['problem'] ?? ''] ?? '',
				'failed'=>'That could not be saved. Try again in a moment.',
			];

			return $messages[$status] ?? '';
		}

		public function SuggestionState($args) {
			$suggestion = $args['suggestion'];

			return !empty($suggestion['Approved']) ? 'Added' : (!empty($suggestion['Rejected']) ? 'Not used' : 'Waiting');
		}

		public function GetHTMLFormatData_Title() {
			return $this->has_entry ? 'Suggest a Tag for ' . $this->entry['Title'] : 'Tags You Suggested';
		}

		public function OffersAlternateFormats() {
			return FALSE;
		}
	}

?>
