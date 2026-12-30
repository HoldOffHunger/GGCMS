<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			A tag's page's related tags (J-257): the tags found with it and
			three to wander to, each tag escaped and linked by its own name.
		*/

	class TagHeaderRelatedTagsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/tag-header.php']);
		}

		private function header($args) {
			$header = $this->newWithoutConstructor(['class'=>'module_tagheader']);
			$header->that = (object) $args;

			ob_start();
			$header->DisplayRelatedTags();
			return ob_get_clean();
		}

		public function testDisplayRelatedTags() {
			$html = $this->header([
				'related_tags'=>[['Tag'=>'revolution', 'Shared'=>'20'], ['Tag'=>'labor versus capital', 'Shared'=>'1']],
				'wander_tags'=>[['Tag'=>'<b>bold</b>'], ['Tag'=>'mutual aid']],
			]);

			$this->assertStringContainsString('<a href="/view.php?action=browseByTag&amp;tag=revolution">revolution <span class="chip-count" title="entries with both">20</span></a>', $html);
			$this->assertStringContainsString('tag=labor+versus+capital">labor versus capital', $html);
			$this->assertStringContainsString('&lt;b&gt;bold&lt;/b&gt;</a>', $html);
			$this->assertStringNotContainsString('<b>bold', $html);
			$this->assertStringContainsString('Or wander to ', $html);

				// switched off, or nothing found: nothing at all
			$this->assertSame('', $this->header(['related_tags'=>[], 'wander_tags'=>[]]));
			$this->assertSame('', $this->header(['related_tags'=>NULL, 'wander_tags'=>NULL]));
		}
	}

?>
