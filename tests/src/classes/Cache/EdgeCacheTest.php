<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Only the pure parts.  Nothing here talks to Cloudflare: with no token
		set, every method that would must return FALSE without trying.
	*/

	class EdgeCacheTest extends GGCMSTestCase {
		private $saved_token;

		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Cache/EdgeCache.php']);

			$this->saved_token = getenv('GGCMS_CLOUDFLARE_TOKEN');
			putenv('GGCMS_CLOUDFLARE_TOKEN');
		}

		protected function tearDown(): void {
			putenv('GGCMS_CLOUDFLARE_TOKEN' . ($this->saved_token === FALSE ? '' : '=' . $this->saved_token));

			parent::tearDown();
		}

		public function testToken() {
			$edge_cache = new EdgeCache([]);

			if(get_cfg_var('ggcms.cloudflare_token') === FALSE) {
				$this->assertFalse($edge_cache->Token());

				putenv('GGCMS_CLOUDFLARE_TOKEN=not a token');
				$this->assertFalse($edge_cache->Token());
			}

			putenv('GGCMS_CLOUDFLARE_TOKEN=abcdefghijklmnopqrstuvwxyz_0123456789-AB');
			$this->assertSame('abcdefghijklmnopqrstuvwxyz_0123456789-AB', $edge_cache->Token());
		}

		public function testZoneName() {
			$edge_cache = new EdgeCache([]);

			$this->assertSame('revoltlib.com', $edge_cache->ZoneName(['domain'=>'revoltlib.com']));
			$this->assertSame('revoltlib.com', $edge_cache->ZoneName(['domain'=>'www.revoltlib.com']));
			$this->assertSame('revoltlib.com', $edge_cache->ZoneName(['domain'=>' WWW.RevoltLib.com ']));

			$this->assertFalse($edge_cache->ZoneName(['domain'=>'']));
			$this->assertFalse($edge_cache->ZoneName(['domain'=>'localhost']));
			$this->assertFalse($edge_cache->ZoneName(['domain'=>'revoltlib.com/../x']));
			$this->assertFalse($edge_cache->ZoneName(['domain'=>FALSE]));
		}

		public function testPageURLs() {
			$edge_cache = new EdgeCache([]);

			$this->assertSame(
				['https://revoltlib.com/people/', 'https://www.revoltlib.com/people/'],
				$edge_cache->PageURLs(['domain'=>'www.revoltlib.com', 'path'=>'/people/'])
			);

			$this->assertSame(
				['https://revoltlib.com/people/mariel-cristina-st%C3%B8en/', 'https://www.revoltlib.com/people/mariel-cristina-st%C3%B8en/'],
				$edge_cache->PageURLs(['domain'=>'revoltlib.com', 'path'=>'/people/mariel-cristina-st' . "\xc3\xb8" . 'en/']),
				'a decoded letter outside ASCII is purged as browsers send it'
			);
			$this->assertSame(
				"https://earthfluent.com/i-don't-like-it/",
				$edge_cache->PageURLs(['domain'=>'earthfluent.com', 'path'=>"/i-don't-like-it/"])[0]
			);

			$this->assertFalse($edge_cache->PageURLs(['domain'=>'revoltlib.com', 'path'=>FALSE]));
			$this->assertFalse($edge_cache->PageURLs(['domain'=>'revoltlib.com', 'path'=>'people/']));
			$this->assertFalse($edge_cache->PageURLs(['domain'=>'nope', 'path'=>'/people/']));
		}

		public function testNoTokenMeansNoRequest() {
			if(get_cfg_var('ggcms.cloudflare_token') !== FALSE) {
				$this->markTestSkipped('php.ini names a Cloudflare token here.');
			}

			$edge_cache = new EdgeCache([]);

			$this->assertFalse($edge_cache->PurgeDomain(['domain'=>'revoltlib.com']));
			$this->assertFalse($edge_cache->PurgePage(['domain'=>'revoltlib.com', 'path'=>'/people/']));
			$this->assertFalse($edge_cache->ZoneNames());
		}

		public function testPurgePages() {
			$edge_cache = new class([]) extends EdgeCache {
				public $sent = [];

				public function Purge($args) {
					$this->sent[] = $args['body'];

					return TRUE;
				}
			};

			$this->assertTrue($edge_cache->PurgePages(['domain'=>'revoltlib.com', 'paths'=>[]]));
			$this->assertSame([], $edge_cache->sent, 'nothing to purge sends nothing');

			$paths = [];

			for($i = 0; $i < 20; $i++) {
				$paths[] = '/people/' . $i . '/';
			}

			$edge_cache->PurgePages(['domain'=>'revoltlib.com', 'paths'=>array_merge($paths, $paths)]);
			$this->assertSame([30, 10], array_map(function($body) { return count($body['files']); }, $edge_cache->sent));

			$edge_cache->sent = [];
			$edge_cache->PurgePages(['domain'=>'revoltlib.com', 'paths'=>array_map('strval', array_map(function($i) { return '/' . $i . '/'; }, range(1, 61)))]);
			$this->assertSame([['purge_everything'=>TRUE]], $edge_cache->sent, 'too many to name');
		}
	}

?>
