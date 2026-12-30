<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class HTMLStructuredDataTest extends GGCMSTestCase {
		public function testGraph() {
			$this->requireEngine(['file'=>'classes/Format/HTML/StructuredData.php']);
			$builder = new HTML_StructuredData();
			$site_url = 'https://example.com';
			$master = ['id'=>1, 'Title'=>'Example &amp; Friends'];
			$section = ['id'=>2, 'Code'=>'library', 'Title'=>'Library'];
			$author = ['id'=>3, 'Title'=>'Example Author', 'Publish'=>1, 'eventdate'=>[['Title'=>'Birth']]];
			$book = ['id'=>4, 'Code'=>'book', 'Title'=>'The Book', 'association'=>[
				['Type'=>'Role', 'SubType'=>'Editor', 'entry'=>['id'=>5, 'Title'=>'The Editor']],
				['Type'=>'Role', 'SubType'=>'Author', 'entry'=>$author],
				['Type'=>'Role', 'SubType'=>'Author', 'entry'=>['id'=>6, 'Title'=>'Private', 'Publish'=>0]],
			]];
			$chapter = ['id'=>7, 'Code'=>'chapter-1', 'Title'=>'Chapter 1'];
			$graph = $builder->Graph([
				'master'=>$master, 'siteurl'=>$site_url, 'url'=>$site_url . '/library/book/chapter-1/',
				'trail'=>[$section, $book, $chapter], 'entry'=>$chapter, 'type'=>'Chapter',
				'contentpage'=>TRUE, 'pagetitle'=>'Chapter 1',
			]);

			$this->assertSame('BreadcrumbList', $graph[0]['@type']);
			$this->assertSame([1, 2, 3, 4], array_column($graph[0]['itemListElement'], 'position'));
			$this->assertSame('Example & Friends', $graph[0]['itemListElement'][0]['name']);
			$this->assertSame('Chapter', $graph[1]['@type']);
			$this->assertSame($site_url . '/library/book/#content', $graph[1]['isPartOf']['@id']);
			$this->assertSame([['name'=>'Example Author', '@type'=>'Person']], $graph[1]['author']);
		}

		public function testTermDefinition() {
			$this->requireEngine(['file'=>'classes/Format/HTML/StructuredData.php']);
			$builder = new HTML_StructuredData();
			$entry = ['id'=>2, 'Title'=>'Apple', 'Code'=>'apple', 'Publish'=>1, 'definition'=>[
				['Term'=>'Applesauce', 'Definition'=>'A different word.'],
				['Term'=>'apple', 'Definition'=>'<em>The fruit.</em>'],
			]];
			$definition = $builder->TermDefinition(['entry'=>$entry]);
			$this->assertSame('The fruit.', $definition);
			$args = [
				'master'=>['id'=>1, 'Title'=>'Example site'], 'siteurl'=>'https://example.com',
				'url'=>'https://example.com/apple/', 'trail'=>[$entry], 'entry'=>$entry, 'type'=>'DefinedTerm',
				'definition'=>$definition, 'contentpage'=>TRUE, 'pagetitle'=>'Apple',
			];
			$this->assertSame('The fruit.', $builder->Graph($args)[1]['description']);
			$args['trail'][0]['Publish'] = 0;
			$this->assertSame([], $builder->Graph($args));
		}

		public function testJSON() {
			$this->requireEngine(['file'=>'classes/Format/HTML/StructuredData.php']);
			$json = (new HTML_StructuredData())->JSON([
				'master'=>['id'=>1, 'Title'=>'Example site'], 'siteurl'=>'https://example.com',
				'url'=>'https://example.com/', 'trail'=>[], 'entry'=>[], 'type'=>'',
				'contentpage'=>FALSE, 'pagetitle'=>'Example site',
			]);
			$this->assertSame(['Organization', 'WebSite'], array_column(json_decode($json, TRUE)['@graph'], '@type'));

			$json = (new HTML_StructuredData())->JSON([
				'master'=>['id'=>1, 'Title'=>'Example site'], 'siteurl'=>'https://example.com',
				'url'=>'https://example.com/contact.php', 'trail'=>[], 'entry'=>[], 'type'=>'',
				'contentpage'=>FALSE, 'pagetitle'=>'&lt;/script&gt; Test',
			]);
			$this->assertStringNotContainsString('</script>', $json);
			$this->assertSame('</script> Test', json_decode($json, TRUE)['@graph'][0]['itemListElement'][1]['name']);
		}
	}

?>
