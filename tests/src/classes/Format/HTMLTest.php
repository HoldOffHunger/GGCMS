<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class HTMLTest_ViewGlobals {
		public $parent_image;

		public function EntryPage_ParentImage() {
			return $this->parent_image;
		}
	}

	class HTMLTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Format/Base/AbstractBaseFormat.php']);
			$this->requireEngine(['file'=>'classes/Format/HTML.php']);
		}

		public function subject($args) {
			$html = $this->newWithoutConstructor(['class'=>'HTML']);
			$html->script = (object) [
				'entry'=>$args['entry'],
				'parent'=>$args['parent'],
			];

			$script_globals = NULL;

			if(array_key_exists('parentimage', $args)) {
				$script_globals = new HTMLTest_ViewGlobals();
				$script_globals->parent_image = $args['parentimage'];
			}

			$html->handler = (object) ['abstractglobals'=>(object) ['script'=>$script_globals]];

			return $html;
		}

			/*
				J-259: a chapter with no picture of its own shows its book's,
				where the site asks for it, and nothing otherwise, as before.
			*/

		public function testStartHTML_Head_FaviconInformation_OpenGraphImage() {
			$own = ['id'=>2, 'FileDirectory'=>'abcd', 'IconFileName'=>'own-icon.jpg'];
			$book = ['id'=>1, 'FileDirectory'=>'wxyz', 'IconFileName'=>'cover-icon.jpg'];
			$chapter = ['Title'=>'Chapter 18', 'image'=>[]];
			$parent = ['Title'=>'The Book', 'image'=>[$book]];

			$html = $this->subject(['entry'=>['Title'=>'Chapter 5', 'image'=>[$own]], 'parent'=>$parent, 'parentimage'=>TRUE]);
			$this->assertSame($own, $html->StartHTML_Head_FaviconInformation_OpenGraphImage());

			$html = $this->subject(['entry'=>$chapter, 'parent'=>$parent, 'parentimage'=>TRUE]);
			$this->assertSame($book, $html->StartHTML_Head_FaviconInformation_OpenGraphImage());

			$html = $this->subject(['entry'=>$chapter, 'parent'=>$parent, 'parentimage'=>FALSE]);
			$this->assertNull($html->StartHTML_Head_FaviconInformation_OpenGraphImage());

				// A site whose view globals predate the switch: as before.

			$html = $this->subject(['entry'=>$chapter, 'parent'=>$parent]);
			$this->assertNull($html->StartHTML_Head_FaviconInformation_OpenGraphImage());

				// A parent with no picture either, and a page that is no entry.

			$html = $this->subject(['entry'=>$chapter, 'parent'=>['image'=>[]], 'parentimage'=>TRUE]);
			$this->assertNull($html->StartHTML_Head_FaviconInformation_OpenGraphImage());

			$html = $this->subject(['entry'=>NULL, 'parent'=>NULL, 'parentimage'=>TRUE]);
			$this->assertNull($html->StartHTML_Head_FaviconInformation_OpenGraphImage());
		}
	}

?>
