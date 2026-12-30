<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Tags readers suggest for an entry (J-313).

		A suggestion is a row of the Suggestion table with SuggestionType
		"Tag", beside the links suggest.php takes.  It waits there, seen by
		the reader who made it and by administrators, and nothing else in the
		engine reads it: the Tag table, which every page draws on, is only
		written when an administrator approves (TagSuggestionApproval.php).

		The site's own tags come first.  What a reader types is matched
		against them without regard to capitals, accents on Latin and Greek
		letters, hyphens or spacing, and a match is filed in the spelling the
		site already uses.  Only a tag with no match is new, and the reader is
		shown its nearest neighbours before it is suggested as one.
	*/

	class TagSuggestions {
		public $handler;
		public $known_tags = [];

		const TYPE = 'Tag';
		const MAX_LENGTH = 64;
		const SIMILAR = 8;
		const LISTED = 100;

		public function __construct($args) {
			$this->handler = $args['handler'];
		}

			// Enabled()
			// Tests: TagSuggestionsTest::testOffUnlessTheSiteSaysSo()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
		public function Enabled() {
			$globals = $this->handler->globals ?? NULL;

			if(!is_object($globals) || !method_exists($globals, 'UserTagsEnabled') || $globals->UserTagsEnabled() !== TRUE) {
				return FALSE;
			}

			$child_types = $this->handler->abstractglobals->child_types ?? NULL;

			return !is_object($child_types) || !method_exists($child_types, 'Tag_enabled') || (bool)$child_types->Tag_enabled();
		}

			// PerDay()
			// Tests: TagSuggestionsTest::testTheLimitIsTheSites()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
		public function PerDay() {
			$globals = $this->handler->globals ?? NULL;

			if(!is_object($globals) || !method_exists($globals, 'UserTagsPerDay')) {
				return 10;
			}

			return max(0, (int)$globals->UserTagsPerDay());
		}

						// The words
						// ---------------------------------------------

			// Clean()
			// Tests: TagSuggestionsTest::testClean()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			/*
				The tag as it would be kept: entities read, every kind of space
				made one ordinary space, invisible characters dropped (all but
				the joiners Persian and the Indic scripts are spelt with), and
				a hash sign or punctuation around it taken off.
			*/

		public static function Clean($tag) {
			if(!is_string($tag) || !mb_check_encoding($tag, 'UTF-8')) {
				return '';
			}

			$tag = html_entity_decode(substr($tag, 0, 4096), ENT_QUOTES | ENT_HTML5, 'UTF-8');
			$tag = mb_scrub($tag, 'UTF-8');		# the cut may have split a character

			if(class_exists('Normalizer', FALSE)) {
				$tag = Normalizer::normalize($tag, Normalizer::FORM_C) ?: $tag;
			}

			$tag = preg_replace('/(?![\x{200C}\x{200D}])\p{Cf}+/u', '', $tag);
			$tag = preg_replace('/[\s\p{Z}]+/u', ' ', $tag);

			return preg_replace('/^[\s#,;.]+|[\s,;]+$/u', '', $tag);
		}

			// Key()
			// Tests: TagSuggestionsTest::testTwinsShareAKey()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			/*
				What makes two spellings the same tag.  Marks are taken only
				from Latin and Greek letters: in Hindi or Russian they make a
				different word.
			*/

		public static function Key($tag) {
			$key = self::Clean($tag);

			if(class_exists('Normalizer', FALSE)) {
				$key = Normalizer::normalize($key, Normalizer::FORM_KD) ?: $key;
				$key = preg_replace('/(?<=[\p{Latin}\p{Greek}])\p{Mn}+/u', '', $key);
				$key = Normalizer::normalize($key, Normalizer::FORM_KC) ?: $key;
			}

			$key = mb_convert_case($key, MB_CASE_FOLD, 'UTF-8');
			$key = str_replace(["\u{2018}", "\u{2019}", "\u{02BC}", '`'], "'", $key);
			$key = preg_replace('/[\x{200C}\x{200D}]+/u', '', $key);

			return trim(preg_replace('/[\s\p{Z}\p{Pd}_]+/u', ' ', $key));
		}

			// Problem()
			// Tests: TagSuggestionsTest::testProblem()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			// '' for a tag that may be suggested as a new one.

		public function Problem($args) {
			$tag = self::Clean($args['tag']);

			if($tag === '') {
				return 'empty';
			}

			if(mb_strlen($tag, 'UTF-8') > self::MAX_LENGTH) {
				return 'too_long';
			}

			if(preg_match('/[,;]/u', $tag)) {
				return 'several';
			}

				// Some sites' tables keep three bytes a character, where an emoji would be saved as a question mark
			if(preg_match('/[<>{}\[\]"\\\\|\p{Cc}\x{10000}-\x{10FFFF}]/u', $tag) || !preg_match('/[\p{L}\p{N}]/u', $tag)) {
				return 'characters';
			}

			if(preg_match('~://|\bwww\.|@~iu', $tag)) {
				return 'link';
			}

			$blocked_domains = new BlockedDomains(['globals'=>$this->handler->globals ?? NULL]);

			return count($blocked_domains->FindBlockedDomains($tag)) ? 'link' : '';
		}

						// The site's own tags
						// ---------------------------------------------

			// KnownTags()
			// Tests: TagSuggestionsTest::testTheUsualSpellingIsTheOneKept()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			/*
				Every tag on the site by its key, each in its most used
				spelling.  A reader is told only of tags on published entries;
				'all' is for an administrator's approval.
			*/

		public function KnownTags($args = []) {
			$all = !empty($args['all']);

			if(isset($this->known_tags[(int)$all])) {
				return $this->known_tags[(int)$all];
			}

			$rows = $this->Rows([
				'sql'=>'SELECT Tag.Tag, COUNT(*) AS Uses FROM Tag' . ($all ? '' : ' JOIN Entry ON Entry.id = Tag.Entryid AND Entry.Publish = 1') . ' GROUP BY Tag.Tag, BINARY Tag.Tag ORDER BY Uses DESC, Tag.Tag',
				'args'=>[],
			]);

			$known = [];

			foreach($rows as $row) {
				$key = self::Key((string)$row['Tag']);

				if($key === '') {
					continue;
				}

				if(!isset($known[$key])) {
					$known[$key] = ['Tag'=>(string)$row['Tag'], 'Uses'=>0];
				}

				$known[$key]['Uses'] += (int)$row['Uses'];
			}

			return $this->known_tags[(int)$all] = $known;
		}

			// Canonical()
			// Tests: TagSuggestionsTest::testTheUsualSpellingIsTheOneKept()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			// The site's own spelling, or NULL for a tag it does not have.

		public function Canonical($args) {
			return $this->KnownTags(['all'=>!empty($args['all'])])[self::Key($args['tag'])]['Tag'] ?? NULL;
		}

			// Similar()
			// Tests: TagSuggestionsTest::testSimilar()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			/*
				The nearest of the site's tags: the same but for its spaces or
				a plural, then a letter or two apart, then sharing it as whole
				words.  Most used first within each.
			*/

		public function Similar($args) {
			$key = self::Key($args['tag']);
			$length = strlen($key);

			if($length < 3) {
				return [];
			}

			$joined = str_replace(' ', '', $key);
			$slack = $length >= 8 ? 2 : ($length >= 4 ? 1 : 0);
			$similar = [[], [], []];

			foreach($this->KnownTags() as $known_key => $known) {
				$known_key = (string)$known_key;		# "1936" comes back from an array as a number

				if($known_key === $key || strlen($known_key) < 3) {
					continue;
				}

				$known_joined = str_replace(' ', '', $known_key);

				if($known_joined === $joined || rtrim($known_joined, 's') === rtrim($joined, 's')) {
					$similar[0][] = $known['Tag'];
				} elseif($slack && abs(strlen($known_key) - $length) <= $slack && levenshtein($known_key, $key) <= $slack) {
					$similar[1][] = $known['Tag'];
				} elseif(str_contains(' ' . $known_key . ' ', ' ' . $key . ' ') || str_contains(' ' . $key . ' ', ' ' . $known_key . ' ')) {
					$similar[2][] = $known['Tag'];
				}
			}

			return array_slice(array_merge(...$similar), 0, self::SIMILAR);
		}

		public function EntryTagKeys($args) {
			$rows = $this->Rows(['sql'=>'SELECT Tag FROM Tag WHERE Entryid = ?', 'args'=>[(int)$args['entryid']]]);

			return array_map(fn($row) => self::Key((string)$row['Tag']), $rows);
		}

						// Suggesting
						// ---------------------------------------------

			// Suggest()
			// Tests: TagSuggestionsTest::testSuggest()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			/*
				['status'=>, 'tag'=>, 'problem'=>, 'similar'=>].  The statuses:

					suggested          it now waits for an administrator
					new                the site has no such tag; 'similar' has those nearest, and 'new' says it is meant
					on_entry           the entry has it already
					already_suggested  by this reader, for this entry
					limit              no more from this reader today
					refused            'problem' says why
					failed             nothing was kept
			*/

		public function Suggest($args) {
			$user_id = (int)$args['userid'];
			$entry_id = (int)$args['entryid'];

			if($user_id <= 0 || $entry_id <= 0 || !$this->Enabled()) {
				return ['status'=>'failed', 'tag'=>''];
			}

			$tag = self::Clean($args['tag']);
			$canonical = $tag === '' ? NULL : $this->Canonical(['tag'=>$tag]);

			if($canonical === NULL) {
				$problem = $this->Problem(['tag'=>$tag]);

				if($problem !== '') {
					return ['status'=>'refused', 'problem'=>$problem, 'tag'=>mb_substr($tag, 0, self::MAX_LENGTH, 'UTF-8')];
				}
			} else {
				$tag = $canonical;
			}

			if(in_array(self::Key($tag), $this->EntryTagKeys(['entryid'=>$entry_id]), TRUE)) {
				return ['status'=>'on_entry', 'tag'=>$tag];
			}

			if($canonical === NULL && empty($args['new'])) {
				return ['status'=>'new', 'tag'=>$tag, 'similar'=>$this->Similar(['tag'=>$tag])];
			}

				/*
					Counting and writing are one step for each reader, or many
					requests at once would each find room for one more.
				*/

			$lock = 'tag-suggest-' . $user_id;

			if(!$this->Lock(['lock'=>$lock])) {
				return ['status'=>'failed', 'tag'=>$tag];
			}

			try {
				return ['status'=>$this->Suggest_Write(['userid'=>$user_id, 'entryid'=>$entry_id, 'tag'=>$tag]), 'tag'=>$tag];
			} finally {
				$this->Unlock(['lock'=>$lock]);
			}
		}

		private function Suggest_Write($args) {
			$mine = $this->Rows([
				'sql'=>'SELECT Suggestion FROM Suggestion WHERE Userid = ? AND Entryid = ? AND SuggestionType = ?',
				'args'=>[$args['userid'], $args['entryid'], self::TYPE],
			]);

			foreach($mine as $row) {
				if(self::Key((string)$row['Suggestion']) === self::Key($args['tag'])) {
					return 'already_suggested';
				}
			}

			if($this->LeftToday(['userid'=>$args['userid']]) <= 0) {
				return 'limit';
			}

			$created = $this->handler->db_access->CreateRecord([
				'type'=>'Suggestion',
				'definition'=>[
					'Userid'=>$args['userid'],
					'Entryid'=>$args['entryid'],
					'Suggestion'=>$args['tag'],
					'SuggestionType'=>self::TYPE,
					'IPAddress'=>$this->handler->authentication->LoginAttempt_ClientAddress(),
				],
			]);

			return (is_array($created) && empty($created['line']) && !empty($created['id'])) ? 'suggested' : 'failed';
		}

			// LeftToday()
			// Tests: TagSuggestionsTest::testTheLimitIsTheSites()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			// Out of the last twenty-four hours, by the database's clock.  A refused suggestion was still one.

		public function LeftToday($args) {
			$rows = $this->Rows([
				'sql'=>'SELECT COUNT(*) AS Suggested FROM Suggestion WHERE Userid = ? AND SuggestionType = ? AND OriginalCreationDate > NOW() - INTERVAL 1 DAY',
				'args'=>[(int)$args['userid'], self::TYPE],
			]);

			return max(0, $this->PerDay() - (int)$rows[0]['Suggested']);
		}

			// Mine()
			// Tests: TagSuggestionsTest::testMineAreOnlyMine()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			// A reader's own, newest first, for one entry or all.

		public function Mine($args) {
			$user_id = (int)$args['userid'];
			$entry_id = (int)($args['entryid'] ?? 0);

			if($user_id <= 0) {
				return [];
			}

			$rows = $this->Rows([
				'sql'=>'SELECT Suggestion.id, Suggestion.Userid, Suggestion.Suggestion, Suggestion.Approved, Suggestion.Rejected, Suggestion.OriginalCreationDate, Entry.Title AS EntryTitle, '
					. '(SELECT MIN(Assignment.id) FROM Assignment WHERE Assignment.Childid = Entry.id) AS Permalinkid '
					. 'FROM Suggestion LEFT JOIN Entry ON Entry.id = Suggestion.Entryid AND Entry.Publish = 1 '
					. 'WHERE Suggestion.Userid = ? AND Suggestion.SuggestionType = ?' . ($entry_id ? ' AND Suggestion.Entryid = ?' : '')
					. ' ORDER BY Suggestion.id DESC LIMIT ' . self::LISTED,
				'args'=>array_merge([$user_id, self::TYPE], $entry_id ? [$entry_id] : []),
			]);

			return array_values(array_filter($rows, fn($row) => (int)$row['Userid'] === $user_id));
		}

						// The database
						// ---------------------------------------------

		public function Rows($args) {
			$rows = $this->handler->db_access->RunQuery($args);

			if(!is_array($rows) || !empty($rows['line'])) {
				throw new RuntimeException('Unable to read the tag suggestions.');
			}

			return $rows;
		}

		public function Lock($args) {
			$held = $this->Rows(['sql'=>'SELECT GET_LOCK(CONCAT(DATABASE(), \'-\', ?), 10) AS Held', 'args'=>[$args['lock']]]);

			return (int)($held[0]['Held'] ?? 0) === 1;
		}

		public function Unlock($args) {
			$this->Rows(['sql'=>'SELECT RELEASE_LOCK(CONCAT(DATABASE(), \'-\', ?)) AS Released', 'args'=>[$args['lock']]]);

			return TRUE;
		}

						// The form
						// ---------------------------------------------

			// FormToken()
			// Tests: TagSuggestionsTest::testFormToken()
			// Test file: tests/src/classes/Database/TagSuggestionsTest.php
			// Tied to the session, as user-preferences.php ties its own.  '' matches nothing.

		public static function FormToken($args) {
			$session_token = $args['sessiontoken'];

			if(!$args['userid'] || !is_string($session_token) || $session_token === '') {
				return '';
			}

			return hash_hmac('sha256', $args['purpose'] . ':' . (int)$args['userid'], $session_token);
		}

		public static function TokenMatches($args) {
			return $args['token'] !== '' && is_string($args['sent']) && hash_equals($args['token'], $args['sent']);
		}
	}

?>
