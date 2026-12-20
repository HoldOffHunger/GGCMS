<?php

		// J-554's try-to-break pass (19 Dec 2026): a Japanese value with one Latin letter in it
	class SimpleFormsCodeRetestTest extends GGCMSTestCase {
		public function japaneseCode($reader, ...$values) {
			$subject = new SimpleFormsCodeTestSubject();
			$subject->japanese = $reader;
			$subject->record_list = [['Code'=>'japanese']];		# filed under EarthFluent's Japanese course

			return $subject->GenerateURLCodeFromValues(['values'=>$values]);
		}

			// "Tシャツを買いたい" (I want to buy a T-shirt) in the Japanese course, with the reader there to read it: the Latin T
			// sets drop_cjk, so the whole word goes before the reader is asked, and the code comes out empty ("NO CODE!" on save)
		public function testAJapanesePhraseWithALatinLetterIsReadNotDropped() {
			$reader = ['Tシャツを買いたい'=>'tiishatsu o kaitai', 'CDを聞く'=>'shiidii o kiku', 'OK です'=>'ok desu'];

			$this->assertNotSame('', $this->japaneseCode($reader, 'Tシャツを買いたい'));
			$this->assertNotSame('', $this->japaneseCode($reader, 'CDを聞く'));
			$this->assertSame('ok-desu', $this->japaneseCode($reader, 'OK です'));
		}

		public function testTheRealReaderReadsAJapanesePhraseWithALatinLetter() {
			if(!getenv('GGCMS_LATINIZE_SITE')) {
				$this->markTestSkipped('needs GGCMS_LATINIZE_SITE, as SimpleFormsCodeTest\'s real-reader test does');
			}

			$this->assertNotSame('', $this->japaneseCode(NULL, 'Tシャツを買いたい'));
		}
	}
