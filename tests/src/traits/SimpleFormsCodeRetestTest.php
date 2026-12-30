<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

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

			// The fix's edges: what's read, what's still dropped, and nothing lost whole without the reader
		public function testTheLatinLetterIsPartOfTheTextRead() {
			$reader = ['Tシャツを買いたい'=>'tiishatsu o kaitai', 'CD を聞く'=>'shiidii o kiku', 'OK です'=>'ok desu'];

			$this->assertSame('tiishatsu-o-kaitai', $this->japaneseCode($reader, 'Tシャツを買いたい'));
			$this->assertSame('shiidii-o-kiku', $this->japaneseCode($reader, 'CD を聞く'), 'a word of kana and Han beside a Latin one is Japanese text, not a name');
		}

		public function testAHanNameBesideItsLatinFormIsStillDropped() {
			$subject = new SimpleFormsCodeTestSubject();
			$subject->japanese = FALSE;

			$this->assertSame('osugi-sakae', $subject->GenerateURLCodeFromValues(['values'=>['Ōsugi Sakae 大杉 栄']]));
			$this->assertSame('osugi-sakae', $subject->GenerateURLCodeFromValues(['values'=>['Ōsugi Sakae (大杉栄)']]));
			$this->assertSame('osugi-sakae', $subject->GenerateURLCodeFromValues(['values'=>['大杉栄 (Ōsugi Sakae)']]));

			$subject->japanese = ['アナーキー・イン・ニッポン (anarchy in nippon)'=>'anaakii in nippon anarchy in nippon'];
			$subject->record_list = [['Code'=>'japanese']];
			$this->assertSame('anarchy-in-nippon', $subject->GenerateURLCodeFromValues(['values'=>['アナーキー・イン・ニッポン (Anarchy in Nippon)']]),
				'RevoltLink 8581: a Latin form in brackets beats the kana, even where the kana would be read');
			$this->assertSame('osugi-sakae', $subject->GenerateURLCodeFromValues(['values'=>['Ōsugi Sakae', 'Tシャツを買いたい']]), 'beside an earlier value\'s Latin pieces, every kana or Han word goes, as before');
		}

			// Lola's try-to-break pass (20 Dec 2026): with no space before the bracket, 東京(Tokyo) was one word to the drop, so the
			// Latin form went with the Han it stands for, and the code came out empty
		public function testALatinFormInBracketsWithNoSpaceSurvives() {
			$subject = new SimpleFormsCodeTestSubject();
			$subject->japanese = FALSE;

			$this->assertSame('tokyo', $subject->GenerateURLCodeFromValues(['values'=>['東京(Tokyo)']]));
			$this->assertSame('tokyo', $subject->GenerateURLCodeFromValues(['values'=>['Tokyo(東京)']]));
			$this->assertSame('tokyo', $subject->GenerateURLCodeFromValues(['values'=>['東京 (Tokyo)']]));
			$this->assertSame('osugi-sakae', $subject->GenerateURLCodeFromValues(['values'=>['大杉栄(Ōsugi Sakae)']]));
		}

		public function testWithoutTheReaderTheWordIsNotLostWhole() {
			$code = $this->japaneseCode(FALSE, 'Tシャツを買いたい');

			$this->assertNotSame('', $code);
			$this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $code);
		}

		public function testTheRealReaderReadsAJapanesePhraseWithALatinLetter() {
			if(!getenv('GGCMS_LATINIZE_SITE')) {
				$this->markTestSkipped('needs GGCMS_LATINIZE_SITE, as SimpleFormsCodeTest\'s real-reader test does');
			}

			$this->assertNotSame('', $this->japaneseCode(NULL, 'Tシャツを買いたい'));
		}
	}
