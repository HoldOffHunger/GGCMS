<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Everything here runs against a scratch cache root under
		GGCMS_WORK_DIR, set through GGCMS_PAGE_CACHE_ROOT -- the same override
		the warmer uses -- so nothing is ever written to the real volume.
	*/

	class PageCacheTest extends GGCMSTestCase {
		private $cache_root;
		private $saved_cache_root;

		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Cache/PageCache.php']);
			$this->emptyScratchDirectory();

			$this->saved_cache_root = getenv('GGCMS_PAGE_CACHE_ROOT');
			$this->cache_root = $this->scratchDirectory() . '/pages';

			putenv('GGCMS_PAGE_CACHE_ROOT=' . $this->cache_root);

			$_SERVER['HTTP_HOST'] = 'example.com';
			$_SERVER['REQUEST_URI'] = '/some/entry/';
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$_SERVER['QUERY_STRING'] = '';
			$_COOKIE = [];
		}

		protected function tearDown(): void {
			putenv('GGCMS_PAGE_CACHE_ROOT' . ($this->saved_cache_root === FALSE ? '' : '=' . $this->saved_cache_root));

			parent::tearDown();
		}

		public function newPageCache($args) {
			$handler = new stdClass();
			$handler->script_format = $args['format'] ?? 'HTML';
			$handler->script_name = $args['script'] ?? 'view.php';
			$handler->error_404 = NULL;
			$handler->script = NULL;

			return new PageCache(['handler'=>$handler]);
		}

		public function htmlPage() {
			return '<html><body>' . str_repeat('A page worth caching. ', 200) . '</body></html>';
		}

		public function testCacheRootLocation() {
			$this->assertSame($this->cache_root, $this->newPageCache([])->CacheRootLocation(), 'the CLI override is honoured');

			putenv('GGCMS_PAGE_CACHE_ROOT=' . $this->cache_root . '/');

			$this->assertSame($this->cache_root, $this->newPageCache([])->CacheRootLocation(), 'a trailing slash is dropped');
		}

		public function testDomainCacheLocation() {
			$this->assertSame($this->cache_root . '/example.com', $this->newPageCache([])->DomainCacheLocation());

			$_SERVER['HTTP_HOST'] = '../etc';

			$this->assertFalse($this->newPageCache([])->DomainCacheLocation());
		}

		public function testSafeHost() {
			$cases = [
				'example.com'=>'example.com',
				'Example.COM:8080'=>'example.com',
				'www.revolt.example.co.uk'=>'www.revolt.example.co.uk',
				''=>FALSE,
				'..'=>FALSE,
				'a..b.com'=>FALSE,
				'-example.com'=>FALSE,
				'example.com.'=>FALSE,
				'exa mple.com'=>FALSE,
				'example.com/../x'=>FALSE,
				str_repeat('a', 254)=>FALSE,
			];

			foreach($cases as $host => $expected) {
				$_SERVER['HTTP_HOST'] = (string)$host;

				$this->assertSame($expected, $this->newPageCache([])->SafeHost(), 'host ' . var_export((string)$host, TRUE));
			}
		}

		public function testSafePath() {
			$cases = [
				'/'=>'/',
				'/some/entry/'=>'/some/entry/',
				'/some/entry/view.php?page=2'=>'/some/entry/view.php',
				'/css/view/display.css'=>'/css/view/display.css',
				'/a_b-c.d,e~f/'=>'/a_b-c.d,e~f/',
				'/groups/action-against-poisoning-(aap)/'=>'/groups/action-against-poisoning-(aap)/',
				'/groups/action-against-poisoning-%28aap%29/'=>'/groups/action-against-poisoning-(aap)/',
				''=>FALSE,
				'relative/path'=>FALSE,
				'/../etc/passwd'=>FALSE,
				'/a/%2e%2e/b'=>FALSE,
				'/a//b'=>FALSE,
				"/a\0b"=>FALSE,
				'/a b'=>FALSE,
				'/caf' . "\xc3\xa9"=>'/caf' . "\xc3\xa9",

					// J-553: decoded once, then checked; nginx's $uri spells it decoded
				"/german/phrases/phrases-approval-part-2/i-don't-like-it/"=>"/german/phrases/phrases-approval-part-2/i-don't-like-it/",
				'/german/phrases/phrases-approval-part-2/i-don%27t-like-it/'=>"/german/phrases/phrases-approval-part-2/i-don't-like-it/",
				'/japanese/phrases/phrases-approval-part-3/terrific!/'=>'/japanese/phrases/phrases-approval-part-3/terrific!/',
				'/people/mariel-cristina-st' . "\xc3\xb8" . 'en/'=>'/people/mariel-cristina-st' . "\xc3\xb8" . 'en/',
				'/people/mariel-cristina-st%C3%B8en/'=>'/people/mariel-cristina-st' . "\xc3\xb8" . 'en/',
				'/people/' . "\xce\x9c\xce\xb9\xcf\x87\xce\xb1\xce\xae\xce\xbb" . '/'=>'/people/' . "\xce\x9c\xce\xb9\xcf\x87\xce\xb1\xce\xae\xce\xbb" . '/',
				'/people/' . "\xd0\x9a\xd1\x80\xd0\xbe\xd0\xbf\xd0\xbe\xd1\x82\xd0\xba\xd0\xb8\xd0\xbd" . '/'=>'/people/' . "\xd0\x9a\xd1\x80\xd0\xbe\xd0\xbf\xd0\xbe\xd1\x82\xd0\xba\xd0\xb8\xd0\xbd" . '/',
				'/a/%2e%2e%2fb'=>FALSE,
				'/a/%252e%252e/b'=>FALSE,
				'/a%00b'=>FALSE,
				'/a%C3%28b/'=>FALSE,
				'/' . str_repeat('a', 201) . '/'=>FALSE,
				'/' . str_repeat('a', 200) . '/'=>'/' . str_repeat('a', 200) . '/',
				'/' . str_repeat("\xc3\xb8", 101) . '/'=>FALSE,
				'/a%20b/'=>FALSE,
				'/a"b/'=>FALSE,
				'/a\\b/'=>FALSE,
				'/a<b/'=>FALSE,
				'/a;b/'=>FALSE,
				'/a%2Fb/../c'=>FALSE,
				'/' . str_repeat('a', 512)=>FALSE,
				str_repeat('/a', 25)=>FALSE,
				str_repeat('/a', 24)=>str_repeat('/a', 24),
			];

			foreach($cases as $uri => $expected) {
				$_SERVER['REQUEST_URI'] = (string)$uri;

				$this->assertSame($expected, $this->newPageCache([])->SafePath(), 'path ' . var_export((string)$uri, TRUE));
			}
		}

		public function testMaxPathLength() {
			$this->assertSame(512, $this->newPageCache([])->MaxPathLength());
		}

		public function testMaxPathDepth() {
			$this->assertSame(24, $this->newPageCache([])->MaxPathDepth());
		}

		public function testCacheLocation() {
			$domain = $this->cache_root . '/example.com';

			$_SERVER['REQUEST_URI'] = '/some/entry/';
			$this->assertSame($domain . '/some/entry/index.html', $this->newPageCache([])->CacheLocation());

			$_SERVER['REQUEST_URI'] = '/some/entry/view.php';
			$this->assertSame($domain . '/some/entry/view.php.html', $this->newPageCache([])->CacheLocation());

			$_SERVER['REQUEST_URI'] = '/css/view/display.css';
			$this->assertSame($domain . '/css/view/display.css.css', $this->newPageCache(['format'=>'CSS', 'script'=>'display.css'])->CacheLocation(), 'the suffix mirrors the format');

			$_SERVER['REQUEST_URI'] = '/../x';
			$this->assertFalse($this->newPageCache([])->CacheLocation());

			$_SERVER['REQUEST_URI'] = '/spanish/verbs/lesson/view.php?quizmode=1&previousquizzes=3';
			$_SERVER['QUERY_STRING'] = 'quizmode=1&previousquizzes=3';
			$this->assertSame($domain . '/spanish/verbs/lesson/view.php__quizmode=1&previousquizzes=3.html', $this->newPageCache([])->CacheLocation(), 'a quiz caches beside its lesson');

			$_SERVER['REQUEST_URI'] = '/some/entry/view.php?action=like';
			$_SERVER['QUERY_STRING'] = 'action=like';
			$this->assertSame($domain . '/some/entry/view.php.html', $this->newPageCache([])->CacheLocation(), 'any other query string still names the plain page, which FlushPage relies on');
		}

		public function testCacheableQueryString() {
			$cache = function($uri) {
				$_SERVER['REQUEST_URI'] = $uri;
				$_SERVER['QUERY_STRING'] = (string)parse_url($uri, PHP_URL_QUERY);

				return $this->newPageCache([])->CacheableQueryString();
			};

			$this->assertSame('', $cache('/a/lesson/view.php'));
			$this->assertSame('quizmode=1', $cache('/a/lesson/view.php?quizmode=1'));
			$this->assertSame('quizmode=1&previousquizzes=10', $cache('/a/lesson/view.php?quizmode=1&previousquizzes=10'));
			$this->assertSame('quizmode=1&previousquizzes=10&futurequizzes=10', $cache('/a/lesson/view.php?quizmode=1&previousquizzes=10&futurequizzes=10'));
			$this->assertSame('quizmode=1&futurequizzes=1', $cache('/a/lesson/view.php?quizmode=1&futurequizzes=1'));

			$this->assertFalse($cache('/a/lesson/?quizmode=1'), 'a slash address would be answered with the plain lesson');
			$this->assertFalse($cache('/a/lesson/view.php?previousquizzes=3&quizmode=1'), 'reordered: a second file for the same quiz');
			$this->assertFalse($cache('/a/lesson/view.php?quizmode=1&previousquizzes=11'));
			$this->assertFalse($cache('/a/lesson/view.php?quizmode=1&previousquizzes=0'));
			$this->assertFalse($cache('/a/lesson/view.php?quizmode=2'));
			$this->assertFalse($cache('/a/lesson/view.php?quizmode=1&x=1'));
			$this->assertFalse($cache('/a/lesson/view.php?page=2'));
		}

		public function testIsCacheable() {
			$this->assertTrue($this->newPageCache([])->IsCacheable(['output'=>$this->htmlPage()]));

			$_SERVER['REQUEST_METHOD'] = 'POST';

			$this->assertFalse($this->newPageCache([])->IsCacheable(['output'=>$this->htmlPage()]), 'any one failing condition refuses');

			$_SERVER['REQUEST_METHOD'] = 'GET';
			$_SERVER['REQUEST_URI'] = '/some/entry/view.php?page=2';
			$_SERVER['QUERY_STRING'] = 'page=2';

			$this->assertFalse($this->newPageCache([])->IsCacheable(['output'=>$this->htmlPage()]), 'a query string that is not a quiz refuses');

			$_SERVER['REQUEST_URI'] = '/some/entry/view.php?quizmode=1';
			$_SERVER['QUERY_STRING'] = 'quizmode=1';

			$this->assertTrue($this->newPageCache([])->IsCacheable(['output'=>$this->htmlPage()]), 'a quiz is cached');
		}

		public function testIsCacheable_Method() {
			$this->assertTrue($this->newPageCache([])->IsCacheable_Method());

			foreach(['POST', 'HEAD', 'PUT'] as $method) {
				$_SERVER['REQUEST_METHOD'] = $method;

				$this->assertFalse($this->newPageCache([])->IsCacheable_Method(), $method);
			}
		}

		public function testIsCacheable_NoQueryString() {
			$this->assertTrue($this->newPageCache([])->IsCacheable_NoQueryString());

			$_SERVER['QUERY_STRING'] = 'page=2';

			$this->assertFalse($this->newPageCache([])->IsCacheable_NoQueryString());
		}

		public function testIsCacheable_Anonymous() {
			$this->assertTrue($this->newPageCache([])->IsCacheable_Anonymous());

			foreach(['loggedin', 'AuthenticationToken', 'TrustedDeviceAuthenticationToken', 'language'] as $cookie) {
				$_COOKIE = [$cookie=>''];

				$this->assertFalse($this->newPageCache([])->IsCacheable_Anonymous(), 'even an empty ' . $cookie . ' cookie refuses');
			}
		}

		public function testOnlyTheRootOnlineCoursesDirectoryMayBeCached() {
			$directory = $this->newPageCache(['script'=>'online-courses.php']);
			$_SERVER['REQUEST_URI'] = '/online-courses.php';
			$this->assertTrue($directory->IsCacheable(['output'=>$this->htmlPage()]));
			$_SERVER['QUERY_STRING'] = 'language=fr';
			$this->assertFalse($directory->IsCacheable(['output'=>$this->htmlPage()]));
			$_SERVER['QUERY_STRING'] = '';
			$_COOKIE['language'] = 'fr';
			$this->assertFalse($directory->IsCacheable(['output'=>$this->htmlPage()]));
			$_COOKIE = [];
			$_SERVER['REQUEST_URI'] = '/some/entry/online-courses.php';
			$this->assertFalse($directory->IsCacheable(['output'=>$this->htmlPage()]));
		}

		public function testOnlyTheRootCareersPageMayBeCached() {
			$careers = $this->newPageCache(['script'=>'careers.php']);
			$_SERVER['REQUEST_URI'] = '/careers.php';
			$this->assertTrue($careers->IsCacheable(['output'=>$this->htmlPage()]));
			$_SERVER['REQUEST_URI'] = '/some/entry/careers.php';
			$this->assertFalse($careers->IsCacheable(['output'=>$this->htmlPage()]));
		}

		public function testOnlyTheRootCompanyPageMayBeCached() {
			$company = $this->newPageCache(['script'=>'company.php']);
			$_SERVER['REQUEST_URI'] = '/company.php';
			$this->assertTrue($company->IsCacheable(['output'=>$this->htmlPage()]));
			$_SERVER['REQUEST_URI'] = '/some/entry/company.php';
			$this->assertFalse($company->IsCacheable(['output'=>$this->htmlPage()]));
		}

		public function testCacheableScripts() {
			$this->assertSame(['view.php', 'online-courses.php', 'careers.php', 'company.php'], $this->newPageCache([])->CacheableScripts());
		}

		public function testCacheableFormats() {
			$this->assertSame(['HTML'=>'html', 'CSS'=>'css', 'BRF'=>'brf', 'EPub'=>'epub'], $this->newPageCache([])->CacheableFormats());
			$this->assertTrue($this->newPageCache(['format'=>'EPub'])->IsCacheable_Script(), 'a book is cached (J-558)');
			$this->assertSame('epub', $this->newPageCache(['format'=>'EPub'])->CacheSuffix());
		}

		public function testBrowserCacheHeader() {
			$this->assertSame('Cache-Control: public, max-age=14400', $this->newPageCache([])->BrowserCacheHeader());
		}

		public function testCacheSuffix() {
			$this->assertSame('brf', $this->newPageCache(['format'=>'BRF'])->CacheSuffix());
		}

		public function testIsCacheable_Script() {
			$this->assertTrue($this->newPageCache([])->IsCacheable_Script());
			$this->assertFalse($this->newPageCache(['script'=>'modify.php'])->IsCacheable_Script(), 'edit forms are outside the HTML allowlist');
			$this->assertTrue($this->newPageCache(['format'=>'CSS', 'script'=>'display.css'])->IsCacheable_Script(), 'a stylesheet is never judged by its script name');
			$this->assertFalse($this->newPageCache(['format'=>'PDF'])->IsCacheable_Script(), 'an unlisted format');

			$page_cache = $this->newPageCache([]);
			$page_cache->handler->error_404 = TRUE;

			$this->assertFalse($page_cache->IsCacheable_Script(), 'a 404');

			$page_cache = $this->newPageCache([]);
			$page_cache->handler->script = new stdClass();
			$page_cache->handler->script->script = new class { public function isSecure() { return TRUE; } };

			$this->assertFalse($page_cache->IsCacheable_Script(), 'a secure script never touches the disk');
		}

		public function testIsCacheable_Response() {
			$this->assertTrue($this->newPageCache([])->IsCacheable_Response(), 'under the CLI an untouched response code counts as 200');
		}

		public function testMinimumCacheableLength() {
			$this->assertSame(2048, $this->newPageCache([])->MinimumCacheableLength());
			$this->assertSame(64, $this->newPageCache(['format'=>'CSS'])->MinimumCacheableLength());
		}

		public function testIsCacheable_Output() {
			$this->assertTrue($this->newPageCache([])->IsCacheable_Output(['output'=>$this->htmlPage()]));
			$this->assertFalse($this->newPageCache([])->IsCacheable_Output(['output'=>'<html></html>']), 'too short to be a real page');
			$this->assertFalse($this->newPageCache([])->IsCacheable_Output(['output'=>str_repeat('x', 4096)]), 'HTML that never closes');

			$css = str_repeat('body { color: black; } ', 10);

			$this->assertTrue($this->newPageCache(['format'=>'CSS'])->IsCacheable_Output(['output'=>$css]));
			$this->assertFalse($this->newPageCache(['format'=>'CSS'])->IsCacheable_Output(['output'=>"\n<br />\n<b>Warning</b>: " . $css]), 'a stylesheet that starts with a PHP error');

			$epub = "PK\x03\x04" . str_repeat("\x00book", 40);

			$this->assertTrue($this->newPageCache(['format'=>'EPub'])->IsCacheable_Output(['output'=>$epub]), 'a zip starts PK, not <');
			$this->assertFalse($this->newPageCache(['format'=>'EPub'])->IsCacheable_Output(['output'=>'<b>Fatal error</b>: ' . str_repeat('x', 80)]), 'an error page is not a book');
		}

		public function testWriteCache() {
			$page_cache = $this->newPageCache([]);

			$this->assertTrue($page_cache->WriteCache(['output'=>$this->htmlPage()]));

			$location = $page_cache->CacheLocation();

			$this->assertSame($this->htmlPage(), file_get_contents($location));
			$this->assertSame($this->htmlPage(), gzdecode(file_get_contents($location . '.gz')), 'the compressed twin holds the same page');
			$this->assertSame([], glob(dirname($location) . '/*.tmp'), 'no temporary file is left behind');
			$this->assertFalse($page_cache->WriteCache(['output'=>'short']), 'an uncacheable page is not written');
		}

		public function testServeCachedPage() {
			$page_cache = $this->newPageCache([]);

			$this->assertFalse($page_cache->ServeCachedPage(), 'nothing cached yet');

			$page_cache->WriteCache(['output'=>$this->htmlPage()]);

			ob_start();
			$served = $page_cache->ServeCachedPage();
			$printed = ob_get_clean();

			$this->assertTrue($served);
			$this->assertSame($this->htmlPage(), $printed);
			$this->assertTrue($page_cache->handler->served_from_page_cache);
			$this->assertFalse($page_cache->WriteCache(['output'=>$printed]), 'a page served from its file is not written back over it');

			$refusals = [
				'a query string left'=>function() { $_SERVER['QUERY_STRING'] = 'page=2'; },
				'a signed-in visitor'=>function() { $_COOKIE = ['loggedin'=>'1']; },
				'a POST'=>function() { $_SERVER['REQUEST_METHOD'] = 'POST'; },
			];

			foreach($refusals as $why => $arrange) {
				$_SERVER['QUERY_STRING'] = '';
				$_SERVER['REQUEST_METHOD'] = 'GET';
				$_COOKIE = [];

				$arrange();

				ob_start();
				$this->assertFalse($this->newPageCache([])->ServeCachedPage(), $why);
				$this->assertSame('', ob_get_clean(), $why . ' prints nothing');
			}

			$_SERVER['QUERY_STRING'] = '';
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$_COOKIE = [];

			$this->assertFalse($this->newPageCache(['script'=>'modify.php'])->ServeCachedPage(), 'only a cacheable script');
			$this->assertFalse($this->newPageCache(['format'=>'CSS'])->ServeCachedPage(), 'only HTML');
		}

		public function testCompressedLocation() {
			$this->assertSame('/x/index.html.gz', $this->newPageCache([])->CompressedLocation(['location'=>'/x/index.html']));
		}

		public function testWriteCompressed() {
			$location = $this->scratchDirectory() . '/compressed.html';

			$this->assertTrue($this->newPageCache([])->WriteCompressed(['location'=>$location, 'output'=>'hello']));
			$this->assertSame('hello', gzdecode(file_get_contents($location . '.gz')));

			$book = $this->scratchDirectory() . '/view.epub.epub';

			$this->assertFalse($this->newPageCache(['format'=>'EPub'])->WriteCompressed(['location'=>$book, 'output'=>'PK']), 'a zip is not gzipped again');
			$this->assertFileDoesNotExist($book . '.gz');
		}

		public function testFlushPage() {
			$page_cache = $this->newPageCache([]);
			$page_cache->WriteCache(['output'=>$this->htmlPage()]);
			$location = $page_cache->CacheLocation();

			$_SERVER['QUERY_STRING'] = 'action=like';
			$_SERVER['REQUEST_URI'] = '/some/entry/?action=like';

			$this->assertTrue($page_cache->FlushPage([]), 'a like on the page flushes the page itself');
			$this->assertFileDoesNotExist($location);
			$this->assertFileDoesNotExist($location . '.gz', 'the .gz never outlives its page');
			$this->assertTrue($page_cache->FlushPage([]), 'flushing what is not cached is success');
		}

		public function testFlushDomain() {
			$page_cache = $this->newPageCache([]);
			$page_cache->WriteCache(['output'=>$this->htmlPage()]);

			$this->assertTrue($page_cache->FlushDomain([]));
			$this->assertDirectoryDoesNotExist($this->cache_root . '/example.com');
			$this->assertCount(2, $page_cache->RemovedFiles(), 'the page and its .gz');
			$this->assertFalse($page_cache->FlushDomain(['domain'=>'..']), 'never above the cache root');
			$this->assertFalse($page_cache->FlushDomain(['domain'=>'']), 'never the cache root itself');
		}

		public function testFlushAll() {
			foreach(['one.example', 'two.example'] as $host) {
				$_SERVER['HTTP_HOST'] = $host;
				$this->newPageCache([])->WriteCache(['output'=>$this->htmlPage()]);
			}

			$this->assertTrue($this->newPageCache([])->FlushAll());
			$this->assertSame(['.', '..'], scandir($this->cache_root), 'the root survives, empty');
		}

		public function testRemovedFiles() {
			$this->assertSame([], $this->newPageCache([])->RemovedFiles());
		}

		public function testRemoveDirectory() {
			$outside = $this->scratchDirectory() . '/outside';
			@mkdir($outside);
			touch($outside . '/keep.txt');

			$this->assertFalse($this->newPageCache([])->RemoveDirectory(['location'=>$outside]), 'refuses anything outside the cache root');
			$this->assertFileExists($outside . '/keep.txt');

			@mkdir($this->cache_root . '/linked', 0755, TRUE);
			@symlink($outside, $this->cache_root . '/linked/escape');

			$this->assertTrue($this->newPageCache([])->RemoveDirectory(['location'=>$this->cache_root . '/linked']));
			$this->assertFileExists($outside . '/keep.txt', 'a symlink inside the tree is unlinked, never followed');
		}

			// A small site, cached: each page in more than one form
		public function cachedSite() {
			foreach(['example.com', 'www.example.com'] as $domain) {
				foreach(['/', '/a/', '/a/b/', '/a/b/c/', '/a/b/c/d/', '/a/b/e/', '/a/f/', '/g/'] as $path) {
					$directory = $this->cache_root . '/' . $domain . $path;
					@mkdir($directory, 0777, TRUE);

					foreach(['index.html', 'index.html.gz', 'view.php.html', 'view.epub.epub'] as $file) {
						file_put_contents($directory . $file, 'x');
					}
				}
			}
		}

			// The pages of example.com that are still cached, by address
		public function stillCached($domain = 'example.com') {
			$left = [];

			foreach(['/', '/a/', '/a/b/', '/a/b/c/', '/a/b/c/d/', '/a/b/e/', '/a/f/', '/g/'] as $path) {
				$files = array_filter((array)glob($this->cache_root . '/' . $domain . $path . '*'), 'is_file');

				if(count($files)) {
					$this->assertCount(4, $files, 'a page goes in every form or in none: ' . $path);
					$left[] = $path;
				}
			}

			return $left;
		}

		public function testFlushPlan() {
			$domains = ['example.com', 'www.example.com'];
			$cases = [
				[[], ['/', '/a/', '/a/b/', '/a/b/c/', '/a/b/c/d/', '/a/b/e/', '/a/f/', '/g/']],
				[[['path'=>'/a/b/c/', 'reach'=>'page']], ['/', '/a/', '/a/b/', '/a/b/c/d/', '/a/b/e/', '/a/f/', '/g/']],
				[[['path'=>'/a/b/', 'reach'=>'children']], ['/', '/a/', '/a/b/', '/a/b/c/d/', '/a/f/', '/g/']],
				[[['path'=>'/a/b/', 'reach'=>'section']], ['/', '/a/', '/a/f/', '/g/']],
				[[['path'=>'/', 'reach'=>'section']], ['/a/', '/a/b/', '/a/b/c/', '/a/b/c/d/', '/a/b/e/', '/a/f/', '/g/']],
			];

			foreach($cases as $case) {
				$this->cachedSite();
				$paths = $this->newPageCache([])->FlushPlan(['domains'=>$domains, 'plan'=>$case[0]]);

				$this->assertSame($case[1], $this->stillCached());
				$this->assertSame($case[1], $this->stillCached('www.example.com'));
				$this->assertSame(count(array_unique($paths)), count($paths), 'an address is named once, however many files it had');
			}

			$this->cachedSite();
			$paths = $this->newPageCache([])->FlushPlan(['domains'=>$domains, 'plan'=>[['path'=>'/g/', 'reach'=>'page']]]);
			sort($paths);
			$this->assertSame(['/g/', '/g/view.epub', '/g/view.php'], $paths);
		}

		public function testFlushPlan_StaysInsideTheSite() {
			$this->cachedSite();
			@mkdir($this->cache_root . '/other.com/a/', 0777, TRUE);
			file_put_contents($this->cache_root . '/other.com/a/index.html', 'x');
			file_put_contents($this->scratchDirectory() . '/outside.html', 'x');

			$plan = [];

			foreach(['/../other.com/a/', '/../', '/../../', 'a/', '', "/a/\0/", '/nowhere/'] as $path) {
				foreach(['page', 'children', 'section'] as $reach) {
					$plan[] = ['path'=>$path, 'reach'=>$reach];
				}
			}

			$this->assertSame([], $this->newPageCache([])->FlushPlan(['domains'=>['example.com'], 'plan'=>$plan]));
			$this->assertCount(8, $this->stillCached());
			$this->assertFileExists($this->cache_root . '/other.com/a/index.html');
			$this->assertFileExists($this->scratchDirectory() . '/outside.html');
		}

		public function testPathOfFile() {
			$this->cachedSite();
			$root = realpath($this->cache_root) . '/example.com';
			$cases = [
				'/index.html'=>'/',
				'/a/b/index.html.gz'=>'/a/b/',
				'/a/b/view.php.html'=>'/a/b/view.php',
				'/a/b/view.epub.epub'=>'/a/b/view.epub',
				'/a/b/view.php__quizmode=1.html'=>'/a/b/view.php?quizmode=1',
			];

			foreach($cases as $file => $path) {
				$this->assertSame($path, $this->newPageCache([])->PathOfFile(['file'=>$root . $file]));
			}

			$this->assertFalse($this->newPageCache([])->PathOfFile(['file'=>'/etc/passwd']));
		}
	}

?>
