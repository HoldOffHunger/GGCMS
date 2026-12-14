<?php

	class SearchTest extends GGCMSTestCase {
		public function search() {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/search.php']);

			return $this->newWithoutConstructor(['class'=>'search']);
		}

		public function testHighlightExcerpt() {
			$search = $this->search();

			$script = $search->HighlightExcerpt([
				'text'=>'before &lt;script&gt;alert(1)&lt;/script&gt; after',
				'words'=>['script'],
			]);
			$this->assertStringContainsString('<mark>script</mark>', $script);
			$this->assertStringNotContainsString('<script', $script);
			$this->assertStringContainsString('&lt;', $script);

			$literal = $search->HighlightExcerpt([
				'text'=>'a value a( inside the sentence',
				'words'=>['a('],
			]);
			$this->assertStringContainsString('<mark>a(</mark>', $literal);

			$star = $search->HighlightExcerpt([
				'text'=>'abc',
				'words'=>['.*'],
			]);
			$this->assertSame('abc', $star);

			$cyrillic = $search->HighlightExcerpt([
				'text'=>'The name is Бакунин here.',
				'words'=>['Бакунин'],
			]);
			$this->assertStringContainsString('<mark>Бакунин</mark>', $cyrillic);

			$this->assertSame('', $search->HighlightExcerpt(['text'=>'', 'words'=>['bakunin']]));
			$this->assertSame('', $search->HighlightExcerpt(['text'=>'<p></p>', 'words'=>['bakunin']]));
		}

		public function testSetSingleEntrySearchText() {
			$search = $this->search();
			$search->search_term = 'mutual aid';

			$excerpt = $search->SetSingleEntrySearchText(['text'=>'<p>They practised mutual aid.</p>']);

			$this->assertStringContainsString('<mark>mutual</mark>', $excerpt);
			$this->assertStringContainsString('<mark>aid</mark>', $excerpt);
			$this->assertStringNotContainsString('<p>', $excerpt);
		}

		public function testSearchWords() {
			$search = $this->search();

			$this->assertSame(['mutual', 'aid'], $search->SearchWords(['term'=>' mutual   aid ']));
			$this->assertSame([], $search->SearchWords(['term'=>'   ']));
		}

		public function testCapSearchPage() {
			$search = $this->search();

			$this->assertSame(1000, $search->CapSearchPage(['page'=>2000, 'totalpages'=>5000, 'maxpages'=>1000]));
			$this->assertSame(40, $search->CapSearchPage(['page'=>2000, 'totalpages'=>40, 'maxpages'=>1000]));
			$this->assertSame(1, $search->CapSearchPage(['page'=>0, 'totalpages'=>0, 'maxpages'=>1000]));
		}

		public function testSearch_MaxPages() {
			$search = $this->search();
			$search->handler = (object)[
				'globals'=>new class {
					public function Search_MaxPages() {
						return 25;
					}
				},
			];
			$this->assertSame(25, $search->Search_MaxPages());

			$search->handler = (object)['globals'=>new class {}];
			$this->assertSame(1000, $search->Search_MaxPages());
		}

		public function testOffersClosestTitles() {
			$search = $this->search();

			$this->assertTrue($search->OffersClosestTitles([
				'count'=>4,
				'words'=>['Kroptkin'],
				'titles'=>['A letter', 'Another text', 'A third', 'A fourth'],
			]));
			$this->assertFalse($search->OffersClosestTitles([
				'count'=>4,
				'words'=>['Kroptkin'],
				'titles'=>['A letter', 'The Kroptkin papers'],
			]));
			$this->assertFalse($search->OffersClosestTitles([
				'count'=>10,
				'words'=>['Kroptkin'],
				'titles'=>['A letter'],
			]));
			$this->assertFalse($search->TitleHasSearchWord(['title'=>'Peter Kropotkin', 'words'=>['Kroptkin']]));
			$this->assertTrue($search->TitleHasSearchWord(['title'=>'The Kroptkin papers', 'words'=>['Kroptkin']]));
		}

		public function testGetHTMLFormatData_Robots() {
			$search = $this->search();

			$this->assertSame('noindex, follow', $search->GetHTMLFormatData_Robots());
		}
	}

?>
