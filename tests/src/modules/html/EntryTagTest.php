<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class EntryTagTest extends GGCMSTestCase {
		private function shown($args = []) {
			if(!class_exists('module_spacing', FALSE)) {
				ggreq('modules/spacing.php');
			}

			if(!class_exists('module_entrytag', FALSE)) {
				ggreq('modules/html/entry-tag.php');
			}

			$tags = $args['tags'] ?? [];
			$module = new module_entrytag(['that'=>(object)[
				'entry'=>['id'=>20, 'Publish'=>$args['publish'] ?? 1, 'tag'=>array_map(fn($tag) => ['Tag'=>$tag], $tags)],
				'counts'=>['tag'=>count($tags)],
				'tag_counts'=>array_fill_keys($tags, 1),
				'object_list'=>$args['path'] ?? ['people', 'a-text'],
				'handler'=>(object)['globals'=>new class($args['enabled'] ?? FALSE) {
					public function __construct(public $enabled) {}
					public function UserTagsEnabled() { return $this->enabled; }
				}],
			]]);

			ob_start();
			$module->Display([]);

			return ob_get_clean();
		}

		public function testTheLinkIsOnlyWhereTheSiteTakesTags() {
			$this->assertSame('', $this->shown(), 'off, with no tags: nothing, as before');
			$this->assertStringNotContainsString('user-tags.php', $this->shown(['tags'=>['anarchism']]));

			foreach([[], ['anarchism']] as $tags) {
				$this->assertSame(1, substr_count($this->shown(['tags'=>$tags, 'enabled'=>TRUE]), 'href="user-tags.php"'));
				$this->assertStringNotContainsString('user-tags.php', $this->shown(['tags'=>$tags, 'enabled'=>TRUE, 'publish'=>0]), 'not for one that is not published');
				$this->assertStringNotContainsString('user-tags.php', $this->shown(['tags'=>$tags, 'enabled'=>TRUE, 'path'=>[]]), 'nor the front page');
			}
		}

		public function testATagIsPrintedAsText() {
			$shown = $this->shown(['tags'=>['<b>bold</b>', 'R&B', 'ginn &amp; company']]);

			$this->assertStringNotContainsString('<b>', $shown);
			$this->assertStringContainsString('&lt;b&gt;bold&lt;/b&gt;', $shown);
			$this->assertStringContainsString('>R&amp;B<', $shown);
			$this->assertStringContainsString('>ginn &amp; company<', $shown, 'not escaped twice');
		}
	}

?>
