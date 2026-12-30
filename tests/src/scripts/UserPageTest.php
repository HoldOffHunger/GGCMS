<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-255: the user page (users.php) -- its titles, its per-site
		switches, the activity counted by section, the like-only list, and
		the tag counts that crashed on a like of an untagged entry.  The
		script runs without its constructor; the database and the ORM are
		stubs.
	*/

	class UserPageTestDatabase {
		public $queries = [];
		public $users = [];
		public $rows = [];

		public function GetRecords($args) {
			foreach($this->users as $user) {
				$matches = TRUE;
				foreach($args['definition'] as $field => $value) {
					if($user[$field] != $value) {
						$matches = FALSE;
					}
				}
				if($matches) {
					return [$user];
				}
			}

			return [];
		}

		public function RunQuery($args) {
			$this->queries[] = $args;

			return $this->rows;
		}
	}

	class UserPageTestORM {
		public $tag_counts_asked = NULL;
		public $parents = [];

		public function GetTagCounts($args) {
			$this->tag_counts_asked = array_values($args['tags']);

			return [];
		}

		public function GetEntriesParents($args) {
			$entries = [];
			foreach($args['entries'] as $entry) {
				$entry['parents'] = $this->parents[$entry['id']] ?? [];
				$entries[] = $entry;
			}

			return $entries;
		}
	}

	class UserPageTestScriptGlobals {
		public function ActivitySection_enabled() {
			return TRUE;
		}
	}

		# Its own process: view.php loads the scripts' DBFunctions trait with require, so a
		# second script in one PHP process dies redeclaring it (as ViewVotesTest says)
		# The script is a mock only so Param() can answer; nothing is expected of it
	#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
	class UserPageTest extends GGCMSTestCase {
		private function Users($args = []) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/users.php']);

			$users = $this->getMockBuilder('users')
				->disableOriginalConstructor()
				->onlyMethods(['Param'])
				->getMock();
			$params = $args['params'] ?? [];
			$users->method('Param')->willReturnCallback(function($name) use ($params) {
				return $params[$name] ?? '';
			});

			$users->handler = (object)[
				'db_access'=>$args['db'] ?? new UserPageTestDatabase,
				'abstractglobals'=>(object)['script'=>$args['script_globals'] ?? NULL],
			];
			$users->orm = $args['orm'] ?? new UserPageTestORM;
			$users->master_record = ['id'=>1, 'Title'=>'Example Library'];

			return $users;
		}

		public function testSetTagCounts() {
				// A like of an entry with no tags and no parents was a TypeError (count(null)), so the page answered 500
			$users = $this->Users();
			$users->user = ['id'=>59, 'Username'=>'User #59'];
			$users->likedislikes = [
				['Entryid'=>9744, 'entry'=>['id'=>9744, 'Title'=>'Untagged']],
			];
			$users->children = [
				['id'=>9744, 'Title'=>'Untagged'],
			];

			$this->assertSame([], $users->SetTagCounts());
		}

		public function testSetUser() {
			$db = new UserPageTestDatabase;
			$db->users = [
				['id'=>7, 'Username'=>'Wanderer'],
				['id'=>59, 'Username'=>''],
			];

				// A named user reached by id keeps their name: it was "User #7"
			$users = $this->Users(['db'=>$db, 'params'=>['userid'=>'7']]);
			$users->SetUser();
			$this->assertSame('Wanderer', $users->user['Username']);

			$users = $this->Users(['db'=>$db, 'params'=>['userid'=>'59']]);
			$users->SetUser();
			$this->assertSame('User #59', $users->user['Username']);

			$users = $this->Users(['db'=>$db, 'params'=>['userid'=>'8']]);
			$this->assertFalse($users->SetUser());
		}

		public function testSetUserLikesDislikes() {
			$db = new UserPageTestDatabase;
			$users = $this->Users(['db'=>$db]);
			$users->user = ['id'=>7, 'Username'=>'Wanderer'];

				// The user page lists likes only; the export still reads both
			$users->SetUserLikesDislikes(['limit'=>3, 'likesonly'=>TRUE]);
			$users->SetUserLikesDislikes([]);

			$this->assertStringContainsString('LikeDislike.LikeOrDislike = 1', $db->queries[0]['sql']);
			$this->assertStringNotContainsString('LikeOrDislike', $db->queries[1]['sql']);
		}

		public function testGetHTMLFormatData_Title() {
			$users = $this->Users();
			$users->user = ['id'=>1, 'Username'=>'reader'];

			$users->desired_action = 'viewuser';
			$this->assertSame('reader : User Page : Example Library', $users->GetHTMLFormatData_Title());

			$users->desired_action = 'browseComments';
			$this->assertSame('Comments by reader : Example Library', $users->GetHTMLFormatData_Title());

			$users->desired_action = 'browseLikes';
			$this->assertSame('Likes by reader : Example Library', $users->GetHTMLFormatData_Title());

				// Printed unescaped, so no angle bracket reaches it
			$users->user = ['id'=>2, 'Username'=>'a<b>c'];
			$users->desired_action = 'viewuser';
			$this->assertSame('abc : User Page : Example Library', $users->GetHTMLFormatData_Title());
		}

		public function testUserPageSetting() {
				// No users globals, or a method they lack: the page as before
			$this->assertFalse($this->Users()->UserPageSetting(['setting'=>'ActivitySection_enabled']));

			$users = $this->Users(['script_globals'=>new UserPageTestScriptGlobals]);
			$this->assertTrue($users->UserPageSetting(['setting'=>'ActivitySection_enabled']));
			$this->assertFalse($users->UserPageSetting(['setting'=>'EmptyPanels_hidden']));

				// The shipped defaults are off
			require_once(GGCMS_DIR . '../../../../etc/ggcms/clonefrom/scripts/users.php');
			$users = $this->Users(['script_globals'=>new AbstractGlobals_users]);
			$this->assertFalse($users->UserPageSetting(['setting'=>'ActivitySection_enabled']));
			$this->assertFalse($users->UserPageSetting(['setting'=>'EmptyPanels_hidden']));
		}

		public function testSummariseUserActivity() {
			$orm = new UserPageTestORM;
			$people = ['id'=>10, 'Title'=>'People', 'Code'=>'people'];
			$works = ['id'=>20, 'Title'=>'Anarchism', 'Code'=>'anarchism'];
			$orm->parents = [
				101=>[$people, ['id'=>101, 'Title'=>'Peter Kropotkin']],
				102=>[$people, ['id'=>102, 'Title'=>'Mikhail Bakunin']],
				201=>[$works, ['id'=>201, 'Title'=>'A Book']],
				999=>[],
			];
			$users = $this->Users(['orm'=>$orm]);

			$activity = $users->SummariseUserActivity(['rows'=>[
				['Entryid'=>101, 'IsComment'=>1, 'ActivityDate'=>'2017-01-15 15:59:15'],
				['Entryid'=>101, 'IsComment'=>0, 'ActivityDate'=>'2017-01-16 10:00:00'],
				['Entryid'=>102, 'IsComment'=>0, 'ActivityDate'=>'2021-12-26 09:00:00'],
				['Entryid'=>201, 'IsComment'=>1, 'ActivityDate'=>'2019-05-01 00:00:00'],
				['Entryid'=>999, 'IsComment'=>0, 'ActivityDate'=>'0000-00-00 00:00:00'],
			]]);

			$this->assertSame('2017-01-15 15:59:15', $activity['first']);
			$this->assertSame('2021-12-26 09:00:00', $activity['last']);
			$this->assertCount(2, $activity['sections'], 'an entry with no parents is counted in no section');
			$this->assertSame('People', $activity['sections'][0]['entry']['Title'], 'the busiest section first');
			$this->assertSame(1, $activity['sections'][0]['comments']);
			$this->assertSame(2, $activity['sections'][0]['likes']);
			$this->assertSame('Anarchism', $activity['sections'][1]['entry']['Title']);
			$this->assertSame(1, $activity['sections'][1]['comments']);
			$this->assertSame(0, $activity['sections'][1]['likes']);

			$nothing = $users->SummariseUserActivity(['rows'=>[]]);
			$this->assertSame(['sections'=>[], 'first'=>'', 'last'=>''], $nothing);
		}

		public function testSetUserActivity() {
			$db = new UserPageTestDatabase;
			$users = $this->Users(['db'=>$db]);
			$users->user = ['id'=>7, 'Username'=>'Wanderer'];

			$users->SetUserActivity();

				// Approved comments and active likes, never dislikes
			$sql = $db->queries[0]['sql'];
			$this->assertSame([7, 7], $db->queries[0]['args']);
			$this->assertStringContainsString('Comment.Approved = 1 AND Comment.Rejected = 0', $sql);
			$this->assertStringContainsString('LikeDislike.Active = 1 AND LikeDislike.LikeOrDislike = 1', $sql);
			$this->assertSame(['sections'=>[], 'first'=>'', 'last'=>''], $users->activity);
		}

		public function testUserPageImageText() {
			$users = $this->Users();
			$entry = [
				'Title'=>'Peter "Kropotkin"',
				'description'=>[['Description'=>'<b>A</b> ' . str_repeat('x', 200)]],
			];

				// Plain text: the templates escape it with ggattr() where they print it
			$this->assertSame('Peter "Kropotkin"', $users->UserPageImageText(['entry'=>$entry, 'alt'=>TRUE]));

			$title = $users->UserPageImageText(['entry'=>$entry]);
			$this->assertStringStartsWith('Peter "Kropotkin" : A xxx', $title);
			$this->assertStringEndsWith('...', $title);
			$this->assertStringNotContainsString('<b>', $title);

			$this->assertSame('Listed', $users->UserPageImageText(['entry'=>['Title'=>'', 'ListTitle'=>'Listed']]));
		}

		public function testUserPageLikeIcon() {
			$users = $this->Users();
			$users->user = ['id'=>1, 'Username'=>'a&b'];

			$icon = $users->UserPageLikeIcon();
			$this->assertStringContainsString('title="Liked by a&amp;b"', $icon);
			$this->assertStringContainsString('<svg', $icon);
		}

		public function testUserPageChildWithText() {
			$users = $this->Users();
			$no_text = ['Title'=>'Contents', 'textbody'=>[]];
			$empty_text = ['Title'=>'Blank', 'textbody'=>[['FirstThousandCharacters'=>'  ', 'Text'=>'']]];
			$chapter = ['Title'=>'Chapter 1', 'textbody'=>[['FirstThousandCharacters'=>'', 'Text'=>'Once upon a time']]];

				// The old loop took the first child whatever it held, and showed nothing
			$this->assertSame($chapter, $users->UserPageChildWithText(['entries'=>[$no_text, $empty_text, $chapter]]));
			$this->assertNull($users->UserPageChildWithText(['entries'=>[$no_text]]));
			$this->assertNull($users->UserPageChildWithText(['entries'=>[]]));
		}

			// A child whose text is only markup or blank space shows a visitor nothing, so the next one is taken
		public function testUserPageChildWithTextSkipsInvisibleText() {
			$users = $this->Users();
			$chapter = ['Title'=>'Chapter', 'textbody'=>[['Text'=>'Story']]];

			foreach(['<p><br></p>', '<p>&nbsp;</p>', '&#160;&#xA0;', "\u{00A0}\u{200B}", '<img src="cover.jpg">', "<p>\n\t</p>"] as $invisible) {
				foreach(['FirstThousandCharacters', 'Text'] as $field) {
					$empty = ['Title'=>'Empty', 'textbody'=>[[$field=>$invisible]]];

					$this->assertSame($chapter, $users->UserPageChildWithText(['entries'=>[$empty, $chapter]]), $field . ' : ' . $invisible);
					$this->assertNull($users->UserPageChildWithText(['entries'=>[$empty]]), $field . ' : ' . $invisible);
				}
			}
		}

		public function testUserPageExcerpt() {
			$users = $this->Users();

				// The opening is only markup: the full text is read instead, as when the opening is missing
			$this->assertSame('Story', $users->UserPageExcerpt(['textbody'=>['FirstThousandCharacters'=>'<p>&nbsp;</p>', 'Text'=>'<p>Story</p>']]));
			$this->assertSame('Opening', $users->UserPageExcerpt(['textbody'=>['FirstThousandCharacters'=>'<b>Opening</b>', 'Text'=>'Story']]));
			$this->assertSame('0', $users->UserPageExcerpt(['textbody'=>['Text'=>'<p>0</p>']]));

				// Entities stay as they were written, since the templates print the excerpt as HTML
			$this->assertSame('&lt;b&gt; &amp; so on', $users->UserPageExcerpt(['textbody'=>['Text'=>'<p>&nbsp; &lt;b&gt; &amp; so on</p>']]));

			$long = $users->UserPageExcerpt(['textbody'=>['Text'=>str_repeat('&nbsp;', 200) . str_repeat('x', 800)]]);
			$this->assertSame(str_repeat('x', 750) . '...', $long);

			$this->assertSame('', $users->UserPageExcerpt(['textbody'=>NULL]));
			$this->assertSame('', $users->UserPageExcerpt(['textbody'=>['FirstThousandCharacters'=>'<br>', 'Text'=>NULL]]));
		}

			// A blank written as an entity takes up none of the excerpt, however it is spelt
		public function testUserPageExcerptStripsEncodedBlanks() {
			$users = $this->Users();

			foreach(['&#32;', '&#032;', '&#x20;', '&#X20;', '&#9;', '&#10;', '&#13;', '&#160', '&nbsp', '&ensp;', '&emsp;', '&thinsp;', '&NewLine;', '&Tab;', '&shy;', '&ZeroWidthSpace;', '&ThickSpace;', '&ThickSpace;&nbsp', '&#x3164;', '&#xFE0F;', "\u{2800}", '&#8203;', '&#65279;', "\u{200B}&#32; "] as $blank) {
				$this->assertSame('Story', $users->UserPageExcerpt(['textbody'=>['Text'=>str_repeat($blank, 150) . 'Story']]), $blank);
				$this->assertSame('', $users->UserPageExcerpt(['textbody'=>['Text'=>'<p>' . str_repeat($blank, 150) . '</p>']]), $blank);
				$this->assertSame('Story', $users->UserPageExcerpt(['textbody'=>['FirstThousandCharacters'=>str_repeat($blank, 100), 'Text'=>'Story']]), $blank);
			}

				// An entity the limit falls inside is dropped whole, not left as "&eacu"
			foreach(['&eacute;', '&#233;'] as $last) {
				$this->assertSame(str_repeat('a', 747) . '...', $users->UserPageExcerpt(['textbody'=>['Text'=>str_repeat('a', 747) . $last . ' and more']]), $last);
			}

				// What shows is kept as it was written
			foreach(['&#320;', '&#48;', '&amp;nbsp;', '&eacute;tude', '&', '& more', '&nosuch;', '&#;'] as $shown) {
				$this->assertSame($shown, $users->UserPageExcerpt(['textbody'=>['Text'=>'&#32;' . $shown]]), $shown);
			}
		}
	}

?>
