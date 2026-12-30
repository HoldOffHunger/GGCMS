<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
	class ChapterCandidateTest extends GGCMSTestCase {
		private function inspect($args) {
			$this->requireCLI(['file'=>'scripts/internal/entries/find_chapter_candidates.php']);
			$finder = new ChapterCandidateFinder();
			return $finder->inspectText(['text'=>$args['text']]);
		}

		public function testShortAndMarkupOnly() {
			$this->assertNull($this->inspect(['text'=>str_repeat('<p></p>', 7000) . 'Chapter IV']));
		}

		public function testStructureScoresHigherAndDeduplicates() {
			$body = str_repeat('Text ', 10000);
			$plain = $this->inspect(['text'=>$body]);
			$marked = $this->inspect(['text'=>'<h2>Table of Contents</h2><p>CHAPTER IV</p><p>Part Two</p><p>XI</p><p>mix</p><h3>A &amp; B</h3><p>Chapter IV</p>' . $body]);
			$this->assertTrue($marked['contents']);
			$this->assertSame(['CHAPTER IV', 'Part Two', 'XI', 'A & B'], $marked['headings']);
			$this->assertGreaterThan($plain['score'], $marked['score']);
		}

		public function testPageReferencesAreSeparateFromHeadings() {
			$body = '<p>Alpha&nbsp;I</p><p>Bravo 12</p><p>Charlie 25</p><p>Delta 36</p><p>Echo 44</p>';
			$result = $this->inspect(['text'=>$body . str_repeat('Text ', 10000)]);
			$this->assertSame(['Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo'], $result['outline']);
			$this->assertSame([], $result['headings']);
		}
	}
