<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	if(!trait_exists('ChangeRecordsPageCache', FALSE)) {
		ggreq('traits/scripts/ChangeRecords/ChangeRecordsPageCache.php');
	}

	if(!class_exists('TagSuggestions', FALSE)) {
		ggreq('classes/Database/TagSuggestions.php');
	}

	/*
		An administrator's decision on a tag a reader suggested (J-313).

		Approving adds the tag through the importer, which is modify.php's own
		belt: it is checked and saved as an editor's would be, in the site's
		own spelling of it, and nothing else of the entry's is.  Only then is the
		suggestion marked, so one whose tag could not be added still waits,
		and one approved twice finds the tag there and adds nothing.

		Of two administrators at once, or two readers' suggestions of one tag
		for one entry, the second waits for the first and sees what it did.

		The pages cleared are the entry's own and the sections above it, as
		modify.php's "Entry and Parents" (J-937).
	*/

	class TagSuggestionApproval {
		use ChangeRecordsPageCache;

		public $handler;
		public $orm;
		public $master_record;
		public $tag_suggestions;
		public $importer;		# a function that makes a scripts/importer.php for this request
		public $changed = FALSE;		# whether the last Decide() changed anything
		public $reason = '';		# why it could not

		const DECISIONS = [
			'Accept'=>['Approved'=>1, 'Rejected'=>0],
			'Reject'=>['Approved'=>0, 'Rejected'=>1],
			'Clear'=>['Approved'=>0, 'Rejected'=>0],
		];

		public function __construct($args) {
			$this->handler = $args['handler'];
			$this->orm = $args['orm'] ?? new ORM(['handler'=>$this->handler]);
			$this->importer = $args['importer'];
			$this->tag_suggestions = new TagSuggestions(['handler'=>$this->handler]);
		}

			// Decide()
			// Tests: TagSuggestionApprovalTest::testApprovingAddsTheTagAndThenMarksIt()
			// Test file: tests/src/classes/Database/TagSuggestionApprovalTest.php
			// TRUE when the suggestion now stands as decided, whether or not it already did.

		public function Decide($args) {
			$this->changed = FALSE;
			$this->reason = '';

			$decision = is_string($args['decision']) ? (self::DECISIONS[$args['decision']] ?? NULL) : NULL;

			if($decision === NULL) {
				return $this->Refuse('There is no such decision.');
			}

			$suggestion = $this->Suggestion(['id'=>$args['suggestionid']]);

			if($suggestion === NULL) {
				return $this->Refuse('There is no such tag suggestion.');
			}

			$lock = 'tag-approve-' . (int)$suggestion['Entryid'];

			if(!$this->tag_suggestions->Lock(['lock'=>$lock])) {
				return $this->Refuse('Another decision on this text is still being saved. Try again in a moment.');
			}

			try {
				return $this->Decide_Locked(['id'=>$suggestion['id'], 'decision'=>$decision]);
			} finally {
				$this->tag_suggestions->Unlock(['lock'=>$lock]);
			}
		}

		private function Decide_Locked($args) {
			$decision = $args['decision'];
			$suggestion = $this->Suggestion(['id'=>$args['id']]);

			if($suggestion === NULL) {
				return $this->Refuse('There is no such tag suggestion.');
			}

			$before = ['Approved'=>(int)$suggestion['Approved'], 'Rejected'=>(int)$suggestion['Rejected']];

			if($before === $decision) {
				return TRUE;
			}

			if($before['Approved']) {
				return $this->Refuse('This tag was added already. Take it off in the text\'s own edit form.');
			}

			if($decision === self::DECISIONS['Accept'] && !$this->AddTag(['suggestion'=>$suggestion])) {
				return FALSE;
			}

			$updated = $this->handler->db_access->UpdateRecord([
				'type'=>'Suggestion',
				'update'=>$decision,
				'where'=>['id'=>(int)$suggestion['id'], 'Entryid'=>(int)$suggestion['Entryid']] + $before,
			]);

			if(!is_array($updated) || !empty($updated['line']) || empty($updated[0]['id'])) {
				return $this->Refuse('The decision could not be saved.');
			}

			return $this->changed = TRUE;
		}

		private function Refuse($reason) {
			$this->reason = $reason;

			return FALSE;
		}

		public function Suggestion($args) {
			$rows = $this->tag_suggestions->Rows([
				'sql'=>'SELECT id, Entryid, Userid, Suggestion, SuggestionType, Approved, Rejected FROM Suggestion WHERE id = ?',
				'args'=>[(int)$args['id']],
			]);

			return ($rows[0]['SuggestionType'] ?? '') === TagSuggestions::TYPE ? $rows[0] : NULL;
		}

			// AddTag()
			// Tests: TagSuggestionApprovalTest::testATagThatCannotBeAddedStillWaits()
			// Test file: tests/src/classes/Database/TagSuggestionApprovalTest.php
			/*
				TRUE when the entry has the tag afterwards, which is asked of
				the Tag table and not of the report.
			*/

		public function AddTag($args) {
			$suggestion = $args['suggestion'];
			$entry_id = (int)$suggestion['Entryid'];
			$tag = TagSuggestions::Clean((string)$suggestion['Suggestion']);
			$key = TagSuggestions::Key($tag);

			if($key === '') {
				return $this->Refuse('The suggestion holds no tag.');
			}

			if(in_array($key, $this->tag_suggestions->EntryTagKeys(['entryid'=>$entry_id]), TRUE)) {
				return TRUE;
			}

			$tag = $this->tag_suggestions->Canonical(['tag'=>$tag, 'all'=>TRUE]) ?? $tag;

			$entry = $this->tag_suggestions->Rows([
				'sql'=>'SELECT Entry.id, (SELECT Tag.Language FROM Tag WHERE Tag.Entryid = Entry.id ORDER BY Tag.id LIMIT 1) AS TagLanguage FROM Entry WHERE Entry.id = ?',
				'args'=>[$entry_id],
			])[0] ?? NULL;

			if($entry === NULL) {
				return $this->Refuse('The text it was suggested for is gone.');
			}

			$this->PlanPages(['entry'=>$entry]);

			$record = [
				'Entry_id'=>(string)$entry_id,
				'Tag_Tag'=>$tag,
				'Tag_Language'=>(string)$entry['TagLanguage'] ?: (string)($this->handler->language->default_language_code ?? ''),		# as the entry's other tags, or the site
			];

				/*
					The importer would clear the whole site after it wrote.  Told
					to keep the cache, it leaves a switch on that would keep the
					plan above from being carried out, so that is put back.
				*/

			$keep_page_cache = DBAccess::$keep_page_cache;

			try {
				$report = ($this->importer)()->RunImport([
					'content'=>json_encode([$record], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
					'name'=>'tag-suggestion.json',
					'table'=>'Entry',
					'apply'=>TRUE,
					'keepcache'=>TRUE,
				]);
			} finally {
				DBAccess::$keep_page_cache = $keep_page_cache;
			}

			if(!in_array($key, $this->tag_suggestions->EntryTagKeys(['entryid'=>$entry_id]), TRUE)) {
				$details = array_merge($report['fileerrors'] ?? [], $report['rows'][0]['details'] ?? []);

				return $this->Refuse('The tag could not be added. ' . strip_tags(implode(' ', array_map('strval', $details))));
			}

			$this->tag_suggestions->known_tags = [];		# the next suggestion of the same new tag should find it

			return TRUE;
		}

			// PlanPages()
			// Tests: TagSuggestionApprovalTest::testThePlanIsTheEntryAndEverySectionAboveIt()
			// Test file: tests/src/classes/Database/TagSuggestionApprovalTest.php
			// Added to any plan already made: one form decides many suggestions.

		public function PlanPages($args) {
			$master = $this->tag_suggestions->Rows(['sql'=>'SELECT Parentid AS id FROM Assignment WHERE Childid = 0 ORDER BY id LIMIT 1', 'args'=>[]]);
			$this->master_record = ['id'=>(int)($master[0]['id'] ?? 0)];

			$plan = $this->RewarmPlan([
				'choice'=>'parents',
				'paths'=>$this->RewarmEntryPaths(['entry'=>$args['entry']]),
				'below'=>[],
			]);

			$steps = [];

			foreach(array_merge((array)DBAccess::$page_cache_plan, $plan) as $step) {
				$steps[$step['path'] . ' ' . $step['reach']] = $step;
			}

			DBAccess::$page_cache_plan = array_values($steps);

			return TRUE;
		}
	}

?>
