<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class TextBodyOutboundLinksTest extends GGCMSTestCase {
		public function testSetOutboundLinkAttributes() {
			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/entry-textbody.php']);
			$module = $this->newWithoutConstructor(['class'=>module_entrytextbody::class]);
			$text = '<p><a href="/local/">Local</a> <a href="https://www.example.test/path">Same site</a> '
				. '<a href="https://other.test/a?x=1&amp;y=2">External</a> '
				. '<a href="//other.test/b" target="notes" rel="nofollow">Other</a></p>'
				. '<!-- <a href="https://other.test/comment">Inside a comment</a> -->'
				. '<span title=' . "'" . '<a href="https://other.test/tip">Example</a>' . "'" . '>Tip</span>';
			$expected = str_replace(
				['2">External', 'rel="nofollow">Other'],
				['2" target="_blank" rel="noopener">External', 'rel="nofollow noopener">Other'],
				$text
			);
			$args = ['text'=>$text, 'host'=>'example.test'];
			$this->assertSame($expected, $module->SetOutboundLinkAttributes($args));
			$args['text'] = $expected;
			$this->assertSame($expected, $module->SetOutboundLinkAttributes($args));
		}
	}
