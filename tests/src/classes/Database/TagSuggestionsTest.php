<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class TagSuggestionsTestDatabase {
			/*
				Just enough of the Tag, Suggestion and lock queries.  Rows are
				kept as they would be read back.
			*/

		public $tags = [];		# [Tag, Entryid, Publish]
		public $suggestions = [];
		public $lock_free = TRUE;
		public $locks = [];
		public $create_fails = FALSE;

		public function RunQuery($args) {
			$sql = $args['sql'];
			$values = $args['args'];

			if(str_contains($sql, 'GET_LOCK')) {
				$this->locks[] = 'held ' . $values[0];
				return [['Held'=>$this->lock_free ? 1 : 0]];
			}

			if(str_contains($sql, 'RELEASE_LOCK')) {
				$this->locks[] = 'freed ' . $values[0];
				return [['Released'=>1]];
			}

			if(str_contains($sql, 'COUNT(*) AS Uses')) {
				$uses = [];

				foreach($this->tags as [$tag, $entry_id, $publish]) {
					if($publish || !str_contains($sql, 'Publish = 1')) {
						$uses[$tag] = ($uses[$tag] ?? 0) + 1;
					}
				}

				arsort($uses);

				return array_map(fn($tag) => ['Tag'=>(string)$tag, 'Uses'=>$uses[$tag]], array_keys($uses));
			}

			if(str_starts_with($sql, 'SELECT Tag FROM Tag')) {
				return array_map(fn($row) => ['Tag'=>$row[0]], array_values(array_filter($this->tags, fn($row) => $row[1] === $values[0])));
			}

			$mine = array_values(array_filter($this->suggestions, fn($row) => $row['Userid'] === $values[0] && $row['SuggestionType'] === end($values) || $row['Userid'] === $values[0] && $row['SuggestionType'] === $values[1]));

			if(str_contains($sql, 'AS Suggested')) {
				return [['Suggested'=>count(array_filter($mine, fn($row) => $row['recent']))]];
			}

			if(str_starts_with($sql, 'SELECT Suggestion FROM')) {
				return array_values(array_filter($mine, fn($row) => $row['Entryid'] === $values[1]));
			}

			return $this->suggestions;		# Mine(): even were the database to answer with somebody else's
		}

		public function CreateRecord($args) {
			if($this->create_fails) {
				return ['line'=>1];
			}

			$this->suggestions[] = $args['definition'] + ['recent'=>TRUE];

			return ['id'=>count($this->suggestions)];
		}
	}

	class TagSuggestionsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Database/TagSuggestions.php']);
		}

		private function suggestions($per_day = 10, $enabled = TRUE, $tag_enabled = TRUE) {
			$db_access = new TagSuggestionsTestDatabase();
			$db_access->tags = [
				['anarchism', 1, 1], ['anarchism', 2, 1], ['anarchism', 3, 1], ['Anarchism', 4, 1], ['Émile Pouget', 1, 1], ['free love', 2, 1],
				['labor union', 2, 1], ['strikes', 3, 1], ['1936', 3, 1], ['secret', 9, 0],
			];

			return new TagSuggestions(['handler'=>(object)[
				'db_access'=>$db_access,
				'authentication'=>(new ReflectionClass('Authentication'))->newInstanceWithoutConstructor(),		# for the reader's address
				'globals'=>new class($per_day, $enabled) {
					public function __construct(public $per_day, public $enabled) {}
					public function UserTagsEnabled() { return $this->enabled; }
					public function UserTagsPerDay() { return $this->per_day; }
				},
				'abstractglobals'=>(object)['child_types'=>new class($tag_enabled) {
					public function __construct(public $tag_enabled) {}
					public function Tag_enabled() { return $this->tag_enabled; }
				}],
			]]);
		}

		public function testOffUnlessTheSiteSaysSo() {
			$this->assertTrue($this->suggestions()->Enabled());

			foreach([FALSE, 1, 'yes', NULL] as $enabled) {
				$this->assertFalse($this->suggestions(10, $enabled)->Enabled());
			}

			$this->assertFalse($this->suggestions(10, TRUE, FALSE)->Enabled(), 'a site without tags');
			$this->assertFalse((new TagSuggestions(['handler'=>(object)['globals'=>new stdClass()]]))->Enabled(), 'globals older than the switch');
			$this->assertSame('failed', $this->suggestions(10, FALSE)->Suggest(['userid'=>5, 'entryid'=>9, 'tag'=>'anarchism'])['status']);

			require_once(GGCMS_DIR . '../../../../etc/ggcms/clonefrom.php');
			$defaults = $this->newWithoutConstructor(['class'=>'defaultglobals']);
			$this->assertFalse($defaults->UserTagsEnabled());
			$this->assertSame(10, $defaults->UserTagsPerDay());
		}

		public function testClean() {
			foreach([
				'  anarchism '=>'anarchism',
				'#anarchism'=>'anarchism',
				"free\u{00A0}\u{2003} love\n"=>'free love',
				'free&nbsp;love'=>'free love',
				"\u{200B}anarchism\u{FEFF}"=>'anarchism',
				"\u{202E}msihcrana"=>'msihcrana',
				'strikes,'=>'strikes',
				"E\u{0301}mile"=>"\u{00C9}mile",
				"\u{0645}\u{06CC}\u{200C}\u{0631}\u{0648}\u{0645}"=>"\u{0645}\u{06CC}\u{200C}\u{0631}\u{0648}\u{0645}",
				'C#'=>'C#',
				'0'=>'0',
				' , '=>'',
			] as $typed => $kept) {
				$this->assertSame($kept, TagSuggestions::Clean((string)$typed), json_encode($typed));
			}

			foreach([NULL, ['anarchism'], 5, "\xFF\xFE"] as $nonsense) {
				$this->assertSame('', TagSuggestions::Clean($nonsense));
			}
		}

		public function testTwinsShareAKey() {
			foreach([
				['Anarchism', 'anarchism '], ['ANARCHISM', "an\u{00E1}rchism"], ['free-love', 'Free  Love'], ['free_love', "free\u{2013}love"],
				['Émile Pouget', 'emile pouget'], ["women\u{2019}s rights", "Women's Rights"], ["\u{FF21}narchism", 'anarchism'], ['Straße', 'STRASSE'], ["\u{0391}\u{03BD}\u{03B1}\u{03C1}\u{03C7}\u{03AF}\u{03B1}", "\u{03B1}\u{03BD}\u{03B1}\u{03C1}\u{03C7}\u{03B9}\u{03B1}"],
			] as [$one, $other]) {
				$this->assertSame(TagSuggestions::Key($one), TagSuggestions::Key($other), $one . ' / ' . $other);
			}

			foreach([['anarchism', 'anarchist'], ["\u{043C}\u{043E}\u{0439}", "\u{043C}\u{043E}\u{0438}"], ["\u{0915}\u{093F}", "\u{0915}\u{0941}"], ['C', 'C#'], ["\u{304B}", "\u{304C}"]] as [$one, $other]) {
				$this->assertNotSame(TagSuggestions::Key($one), TagSuggestions::Key($other), $one . ' / ' . $other);
			}

			$started = microtime(TRUE);
			TagSuggestions::Key(str_repeat(' -a', 350000));
			$this->assertLessThan(1, microtime(TRUE) - $started);
		}

		public function testProblem() {
			$suggestions = $this->suggestions();

			foreach([
				'anarchism'=>'', "women's rights"=>'', 'R&B'=>'', '1936'=>'', "\u{0423}\u{043A}\u{0440}\u{0430}\u{0457}\u{043D}\u{0430}"=>'', "\u{05E9}\u{05DC}\u{05D5}\u{05DD}"=>'', 'asp.net'=>'', 'work/life'=>'', 'rock (music)'=>'',
				''=>'empty', '&nbsp;'=>'empty', '...'=>'empty',
				str_repeat('a', 64)=>'', str_repeat('a', 65)=>'too_long', str_repeat("\u{00E9}", 64)=>'',
				'one, two'=>'several', 'one; two'=>'several',
				'<b>bold</b>'=>'characters', '&lt;script&gt;'=>'characters', "anarchism \u{1F525}"=>'characters', "\u{2665}"=>'characters', '!!!'=>'characters', "a\u{0007}b"=>'characters',
				'https://example.com/x'=>'link', 'www.example.com'=>'link', 'me@example.com'=>'link', 'cheap.xyz'=>'link',
			] as $tag => $problem) {
				$this->assertSame($problem, $suggestions->Problem(['tag'=>(string)$tag]), json_encode($tag));
			}
		}

		public function testTheUsualSpellingIsTheOneKept() {
			$suggestions = $this->suggestions();

			$this->assertSame('anarchism', $suggestions->Canonical(['tag'=>" \u{00C1}NARCHISM "]));
			$this->assertSame(['Tag'=>'anarchism', 'Uses'=>4], $suggestions->KnownTags()['anarchism']);
			$this->assertSame('Émile Pouget', $suggestions->Canonical(['tag'=>'emile-pouget']));
			$this->assertSame('1936', $suggestions->Canonical(['tag'=>'1936']));
			$this->assertNull($suggestions->Canonical(['tag'=>'ecology']));
			$this->assertNull($suggestions->Canonical(['tag'=>'Secret']), 'a tag only on an entry that is not published is not told to a reader');
			$this->assertSame('secret', $suggestions->Canonical(['tag'=>'Secret', 'all'=>TRUE]));
		}

		public function testSimilar() {
			$suggestions = $this->suggestions();

			$this->assertSame(['strikes'], $suggestions->Similar(['tag'=>'strike']));
			$this->assertSame(['anarchism'], $suggestions->Similar(['tag'=>'anarchsim']));
			$this->assertSame(['free love'], $suggestions->Similar(['tag'=>'freelove']));
			$this->assertSame(['labor union'], $suggestions->Similar(['tag'=>'union']));
			$this->assertSame(['1936'], $suggestions->Similar(['tag'=>'spain 1936']));
			$this->assertSame([], $suggestions->Similar(['tag'=>'secrets']), 'nor through its neighbours');
			$this->assertSame([], $suggestions->Similar(['tag'=>'zz']));
			$this->assertSame([], $suggestions->Similar(['tag'=>'anarchism']), 'not itself');
		}

		public function testSuggest() {
			$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
			$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.7, 203.0.113.9';		# the last is nginx's own, and the reader (J-1016)

			$suggestions = $this->suggestions();
			$database = $suggestions->handler->db_access;

			$this->assertSame(['status'=>'suggested', 'tag'=>'anarchism'], $suggestions->Suggest(['userid'=>5, 'entryid'=>20, 'tag'=>'Anarchism ']));
			$this->assertSame(['Userid'=>5, 'Entryid'=>20, 'Suggestion'=>'anarchism', 'SuggestionType'=>'Tag', 'IPAddress'=>'203.0.113.9', 'recent'=>TRUE], $database->suggestions[0]);
			unset($_SERVER['HTTP_X_FORWARDED_FOR']);
			$this->assertSame(['held tag-suggest-5', 'freed tag-suggest-5'], $database->locks, 'counted and written as one step');

			$this->assertSame('already_suggested', $suggestions->Suggest(['userid'=>5, 'entryid'=>20, 'tag'=>"\u{00C1}narchism"])['status']);
			$this->assertSame('suggested', $suggestions->Suggest(['userid'=>6, 'entryid'=>20, 'tag'=>'anarchism'])['status'], 'another reader is not told of it');
			$this->assertSame('on_entry', $suggestions->Suggest(['userid'=>5, 'entryid'=>1, 'tag'=>'EMILE POUGET'])['status']);

			$this->assertSame(['status'=>'new', 'tag'=>'strike', 'similar'=>['strikes']], $suggestions->Suggest(['userid'=>5, 'entryid'=>20, 'tag'=>'strike']));
			$this->assertSame(['status'=>'refused', 'problem'=>'link', 'tag'=>'www.example.com'], $suggestions->Suggest(['userid'=>5, 'entryid'=>20, 'tag'=>'www.example.com', 'new'=>TRUE]));
			$this->assertCount(2, $database->suggestions);

			$this->assertSame('suggested', $suggestions->Suggest(['userid'=>5, 'entryid'=>20, 'tag'=>'strike', 'new'=>TRUE])['status']);
			$this->assertSame('strikes', $this->suggestions()->Suggest(['userid'=>5, 'entryid'=>20, 'tag'=>'STRIKES', 'new'=>TRUE])['tag'], 'called new, but the site has it');

			foreach([[0, 20], [5, 0], [-1, 20]] as [$user_id, $entry_id]) {
				$this->assertSame('failed', $suggestions->Suggest(['userid'=>$user_id, 'entryid'=>$entry_id, 'tag'=>'anarchism'])['status']);
			}

			$database->create_fails = TRUE;
			$this->assertSame('failed', $suggestions->Suggest(['userid'=>5, 'entryid'=>21, 'tag'=>'anarchism'])['status']);
			$this->assertSame('freed tag-suggest-5', end($database->locks));

			$database->create_fails = FALSE;
			$database->lock_free = FALSE;
			$written = count($database->suggestions);
			$this->assertSame('failed', $suggestions->Suggest(['userid'=>5, 'entryid'=>21, 'tag'=>'anarchism'])['status']);
			$this->assertCount($written, $database->suggestions, 'without the lock there is no counting, so nothing is written');
		}

		public function testTheLimitIsTheSites() {
			$suggestions = $this->suggestions(2);
			$database = $suggestions->handler->db_access;
			$database->suggestions = [['Userid'=>5, 'Entryid'=>1, 'Suggestion'=>'x', 'SuggestionType'=>'URL', 'recent'=>TRUE], ['Userid'=>5, 'Entryid'=>1, 'Suggestion'=>'y', 'SuggestionType'=>'Tag', 'recent'=>FALSE]];

			$this->assertSame(2, $suggestions->LeftToday(['userid'=>5]), 'a link and yesterday do not count');

			foreach(['suggested', 'suggested', 'limit'] as $index => $status) {
				$this->assertSame($status, $suggestions->Suggest(['userid'=>5, 'entryid'=>30 + $index, 'tag'=>'anarchism'])['status']);
			}

			$this->assertSame(0, $suggestions->LeftToday(['userid'=>5]));
			$this->assertSame('suggested', $suggestions->Suggest(['userid'=>6, 'entryid'=>30, 'tag'=>'anarchism'])['status']);
			$this->assertSame('limit', $this->suggestions(0)->Suggest(['userid'=>5, 'entryid'=>30, 'tag'=>'anarchism'])['status']);
			$this->assertSame(0, $this->suggestions(-3)->PerDay());
			$this->assertSame(10, (new TagSuggestions(['handler'=>(object)['globals'=>new stdClass()]]))->PerDay());
		}

		public function testMineAreOnlyMine() {
			$suggestions = $this->suggestions();
			$suggestions->handler->db_access->suggestions = [['Userid'=>'5', 'Suggestion'=>'mine'], ['Userid'=>'6', 'Suggestion'=>'theirs']];

			$this->assertSame(['mine'], array_column($suggestions->Mine(['userid'=>5]), 'Suggestion'));
			$this->assertSame([], $suggestions->Mine(['userid'=>0]));
		}

		public function testFormToken() {
			$token = TagSuggestions::FormToken(['purpose'=>'suggest-tag', 'userid'=>5, 'sessiontoken'=>'made-up']);

			$this->assertTrue(TagSuggestions::TokenMatches(['token'=>$token, 'sent'=>$token]));

			foreach([['review-tags', 5, 'made-up'], ['suggest-tag', 6, 'made-up'], ['suggest-tag', 5, 'another']] as [$purpose, $user_id, $session]) {
				$this->assertNotSame($token, TagSuggestions::FormToken(['purpose'=>$purpose, 'userid'=>$user_id, 'sessiontoken'=>$session]));
			}

			foreach([NULL, '', [$token], 'x'] as $sent) {
				$this->assertFalse(TagSuggestions::TokenMatches(['token'=>$token, 'sent'=>$sent]));
			}

			$this->assertSame('', TagSuggestions::FormToken(['purpose'=>'suggest-tag', 'userid'=>0, 'sessiontoken'=>'made-up']));
			$this->assertSame('', TagSuggestions::FormToken(['purpose'=>'suggest-tag', 'userid'=>5, 'sessiontoken'=>NULL]));
			$this->assertFalse(TagSuggestions::TokenMatches(['token'=>'', 'sent'=>'']), 'nobody signed in');
		}
	}

?>
