<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		view.php's browse pages (J-257): the per-page choice remembered in a
		cookie, the orders a site may offer, the cards' counts, and a tag's
		related tags -- each behind a switch in the script's abstract
		globals, with a site file older than the switch getting today's
		behaviour.
	*/

		# Its own process, as ViewVotesTest: view.php loads the scripts' DBFunctions trait with require
	#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
		# the view is a stand-in with Param() answered, not a mock with expectations
	#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
	class ViewBrowseTest extends GGCMSTestCase {
		private function View($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/view.php']);

			$params = $args['params'] ?? [];

			$view = $this->getMockBuilder('view')
				->disableOriginalConstructor()
				->onlyMethods(['Param', 'isUserAdmin'])
				->getMock();
			$view->method('Param')->willReturnCallback(function($name) use ($params) {
				return (string) ($params[$name] ?? '');
			});
			$view->method('isUserAdmin')->willReturn(FALSE);

			$view->desired_action = $args['action'] ?? 'browse';
			$view->entry_count = $args['entry_count'] ?? 480;
			$view->handler = (object)[
				'abstractglobals'=>(object)['script'=>$args['globals'] ?? new ViewBrowseSiteGlobals],
				'cookie'=>$args['cookie'] ?? new ViewBrowseFixtureCookie,
				'db_access'=>$args['db'] ?? new ViewBrowseFixtureDB,
			];

			return $view;
		}

		public function testBrowseSetting() {
			$view = $this->View(['globals'=>new ViewBrowseOldSiteGlobals]);

			$this->assertSame(['title'], $view->BrowseSetting(['name'=>'Browse_sorts', 'default'=>['title']]), 'a site file older than the switch keeps today\'s');

			$view = $this->View([]);
			$this->assertSame(['title', 'newest', 'likes', 'nonsense'], $view->BrowseSetting(['name'=>'Browse_sorts', 'default'=>['title']]));
		}

		public function testRememberedPerPage() {
			$view = $this->View(['cookie'=>new ViewBrowseFixtureCookie(['perpage'=>'50'])]);
			$this->assertSame(50, $view->RememberedPerPage());

			$view = $this->View(['cookie'=>new ViewBrowseFixtureCookie(['perpage'=>'abc'])]);
			$this->assertSame('', $view->RememberedPerPage(), 'not a number is not a size');

			$globals = new ViewBrowseSiteGlobals;
			$globals->remembers = FALSE;
			$view = $this->View(['cookie'=>new ViewBrowseFixtureCookie(['perpage'=>'50']), 'globals'=>$globals]);
			$this->assertSame('', $view->RememberedPerPage(), 'a site that turned it off ignores the cookie');
		}

		public function testRememberPerPage() {
			$cookie = new ViewBrowseFixtureCookie(['perpage'=>'50']);
			$view = $this->View(['cookie'=>$cookie]);

			$this->assertFalse($view->RememberPerPage(['perpage'=>50]), 'the same size is not set again');
			$this->assertSame([], $cookie->set);

			$view->RememberPerPage(['perpage'=>20]);
			$this->assertSame([['key'=>'perpage', 'value'=>20, 'permanent'=>TRUE]], $cookie->set);
		}

		public function testSetBrowseParameters_PageAndPerPage() {
				// asked for nothing: the remembered size, and no cookie set
			$cookie = new ViewBrowseFixtureCookie(['perpage'=>'50']);
			$view = $this->View(['cookie'=>$cookie]);
			$view->SetBrowseParameters_PageAndPerPage();
			$this->assertSame(50, $view->perpage);
			$this->assertSame(1, $view->child_record_start_index);
			$this->assertSame(50, $view->child_record_end_index);
			$this->assertSame([], $cookie->set);

				// asked for a size: that size, remembered
			$cookie = new ViewBrowseFixtureCookie(['perpage'=>'50']);
			$view = $this->View(['cookie'=>$cookie, 'params'=>['perpage'=>'20', 'page'=>'3']]);
			$view->SetBrowseParameters_PageAndPerPage();
			$this->assertSame(20, $view->perpage);
			$this->assertSame(41, $view->child_record_start_index);
			$this->assertSame([['key'=>'perpage', 'value'=>20, 'permanent'=>TRUE]], $cookie->set);

				// a remembered size past the most allowed is cut to it, as an asked one is
			$view = $this->View(['cookie'=>new ViewBrowseFixtureCookie(['perpage'=>'999999'])]);
			$view->SetBrowseParameters_PageAndPerPage();
			$this->assertSame(200, $view->perpage);

				// no cookie: today's default
			$view = $this->View([]);
			$view->SetBrowseParameters_PageAndPerPage();
			$this->assertSame(30, $view->perpage);
		}

			// A page number past the end sends the visitor to page 1, at the
			// size they asked for or had remembered (Lola's finding, R-257.1).
		public function testSetBrowseParameters_StalePage() {
			$cases = [
				'asked for, past the end'=>[['perpage'=>'20', 'page'=>'6'], 81, 20, 20, [20]],
				'asked for, nothing listed'=>[['perpage'=>'20'], 0, 20, 0, [20]],
				'a custom size, past the end'=>[['perpage'=>'custom', 'CustomPerPage'=>'25', 'page'=>'9'], 81, 25, 25, [25]],
				'remembered, past the end'=>[['page'=>'6'], 81, 50, 50, []],
				'the last page is not past the end'=>[['perpage'=>'20', 'page'=>'5'], 81, 20, 81, [20]],
			];

			foreach($cases as $name => $case) {
				[$params, $entry_count, $perpage, $end_index, $remembered] = $case;

				$cookie = new ViewBrowseFixtureCookie(['perpage'=>'50']);
				$view = $this->View(['cookie'=>$cookie, 'entry_count'=>$entry_count, 'params'=>$params]);
				$view->SetBrowseParameters_PageAndPerPage();

				$this->assertSame($perpage, $view->perpage, $name);
				$this->assertSame($end_index === 81 ? 5 : 1, $view->page, $name);
				$this->assertSame($end_index === 81 ? 81 : 1, $view->child_record_start_index, $name);
				$this->assertSame($end_index, $view->child_record_end_index, $name);
				$this->assertSame($remembered, array_column($cookie->set, 'value'), $name);
			}
		}

			// A size that isn't one is no choice: it neither replaces the
			// remembered size nor is remembered itself.
		public function testSetBrowseParameters_NotASize() {
			foreach(['abc', '0', '-5', '20books', '20 books', '2.5', '1e2', '0x20', '+20', ' '] as $not_a_size) {
				foreach([['perpage'=>$not_a_size], ['perpage'=>'custom', 'CustomPerPage'=>$not_a_size]] as $params) {
					$cookie = new ViewBrowseFixtureCookie(['perpage'=>'50']);
					$view = $this->View(['cookie'=>$cookie, 'params'=>$params]);
					$view->SetBrowseParameters_PageAndPerPage();
					$this->assertSame(50, $view->perpage, $not_a_size);
					$this->assertSame([], $cookie->set, $not_a_size);

					$view = $this->View(['params'=>$params]);
					$view->SetBrowseParameters_PageAndPerPage();
					$this->assertSame(30, $view->perpage, $not_a_size . ', nothing remembered');
				}
			}
		}

			// The switches as shipped: every one off, so a site that says
			// nothing keeps today's browse pages and sets no cookie.
		public function testClonefromSwitchesAreOff() {
			require_once dirname(__DIR__, 3) . '/etc/ggcms/clonefrom/scripts/view.php';

			$globals = (new ReflectionClass('AbstractGlobals_view'))->newInstanceWithoutConstructor();

			$this->assertFalse($globals->Browse_remembersPerPage([]));
			$this->assertSame(['title'], $globals->Browse_sorts([]));
			$this->assertFalse($globals->Browse_cardCounts([]));
			$this->assertFalse($globals->Browse_relatedTags([]));

			$cookie = new ViewBrowseFixtureCookie(['perpage'=>'50']);
			$view = $this->View(['cookie'=>$cookie, 'globals'=>$globals, 'params'=>['perpage'=>'20']]);
			$view->SetBrowseParameters_PageAndPerPage();
			$this->assertSame(20, $view->perpage);
			$this->assertSame([], $cookie->set);

			$view = $this->View(['cookie'=>$cookie, 'globals'=>$globals]);
			$view->SetBrowseParameters_PageAndPerPage();
			$this->assertSame(30, $view->perpage);
		}

		public function testSetBrowseSort() {
				// the site's list, less what the engine doesn't know
			$view = $this->View(['params'=>['sort'=>'likes']]);
			$view->SetBrowseSort();
			$this->assertSame(['title', 'newest', 'likes'], $view->browse_sorts);
			$this->assertSame('likes', $view->browse_sort);
			$this->assertStringContainsString('LikeDislike.LikeOrDislike = 1 AND LikeDislike.Active = 1', $view->browse_order_by);

				// an order the site doesn't offer falls back to its first
			$view = $this->View(['params'=>['sort'=>'comments']]);
			$view->SetBrowseSort();
			$this->assertSame('title', $view->browse_sort);
			$this->assertNull($view->browse_order_by, 'title is today\'s order, built as before');

				// today's: title alone
			$view = $this->View(['globals'=>new ViewBrowseOldSiteGlobals, 'params'=>['sort'=>'newest']]);
			$view->SetBrowseSort();
			$this->assertSame(['title'], $view->browse_sorts);
			$this->assertSame('title', $view->browse_sort);
		}

		public function testBrowseSortOrders() {
			$view = $this->View([]);
			$orders = $view->BrowseSortOrders();

			$this->assertSame(['title', 'newest', 'oldest', 'likes', 'comments'], array_keys($orders));
			$this->assertSame('Entry1.OriginalCreationDate DESC, Entry1.id DESC', $orders['newest'], 'newest by when it was added (Ben\'s note 88)');
			$this->assertStringContainsString('Comment.Approved = 1 AND Comment.Rejected = 0', $orders['comments']);
		}

		public function testSetBrowseCardCounts() {
			$db = new ViewBrowseFixtureDB;
			$db->rows = [
				['id'=>'7', 'ChildRecordCount'=>'19', 'AssociatedRecordCount'=>NULL],
				['id'=>'8', 'ChildRecordCount'=>NULL, 'AssociatedRecordCount'=>'372'],
				['id'=>'9', 'ChildRecordCount'=>'0', 'AssociatedRecordCount'=>'0'],
			];

			$view = $this->View(['db'=>$db]);
			$view->children = [['id'=>7], ['entry'=>['id'=>8]], ['id'=>9]];
			$view->SetBrowseCardCounts();

			$this->assertSame([7=>['children'=>19, 'associated'=>0], 8=>['children'=>0, 'associated'=>372]], $view->card_counts);
			$this->assertStringContainsString('WHERE Entry.id IN(7, 8, 9)', $db->queries[0]['sql']);

			$globals = new ViewBrowseSiteGlobals;
			$globals->counts = FALSE;
			$db = new ViewBrowseFixtureDB;
			$view = $this->View(['db'=>$db, 'globals'=>$globals]);
			$view->children = [['id'=>7]];
			$view->SetBrowseCardCounts();
			$this->assertSame([], $view->card_counts);
			$this->assertSame([], $db->queries, 'switched off, it asks nothing');
		}

		public function testSetRelatedTags() {
			$db = new ViewBrowseFixtureDB;
			$db->rows = [['Tag'=>'revolution', 'Shared'=>'20']];

			$view = $this->View(['db'=>$db, 'action'=>'browseByTag']);
			$view->tag = 'revolutionary movement';
			$view->SetRelatedTags();

			$this->assertCount(2, $db->queries);
			$this->assertSame(['revolutionary movement'], $db->queries[0]['args'], 'the tag is bound, never written into the SQL');
			$this->assertStringNotContainsString('revolutionary movement', $db->queries[0]['sql']);
			$this->assertStringContainsString('LIMIT 12', $db->queries[0]['sql']);
			$this->assertStringContainsString('ORDER BY RAND() LIMIT 3', $db->queries[1]['sql']);
			$this->assertSame([['Tag'=>'revolution', 'Shared'=>'20']], $view->related_tags);

			$globals = new ViewBrowseSiteGlobals;
			$globals->related = FALSE;
			$db = new ViewBrowseFixtureDB;
			$view = $this->View(['db'=>$db, 'globals'=>$globals, 'action'=>'browseByTag']);
			$view->tag = 'people';
			$view->SetRelatedTags();
			$this->assertSame([], $db->queries);
			$this->assertSame([], $view->related_tags);
		}
	}

		# a site that turned every browse switch on, offering one order the engine doesn't know
	class ViewBrowseSiteGlobals {
		public $remembers = TRUE;
		public $counts = TRUE;
		public $related = TRUE;

		public function Browse_remembersPerPage($args) { return $this->remembers; }
		public function Browse_sorts($args) { return ['title', 'newest', 'likes', 'nonsense']; }
		public function Browse_cardCounts($args) { return $this->counts; }
		public function Browse_relatedTags($args) { return $this->related; }
	}

		# a site file written before the switches
	class ViewBrowseOldSiteGlobals {
	}

	class ViewBrowseFixtureCookie {
		public $cookies;
		public $set = [];

		public function __construct($cookies = []) {
			$this->cookies = $cookies;
		}

		public function GetCookie($args) {
			return $this->cookies[$args['cookie']] ?? NULL;
		}

		public function SetCookie($args) {
			$this->set[] = $args;

			return TRUE;
		}
	}

	class ViewBrowseFixtureDB {
		public $rows = [];
		public $queries = [];

		public function RunQuery($args) {
			$this->queries[] = $args;

			return $this->rows;
		}
	}

?>
