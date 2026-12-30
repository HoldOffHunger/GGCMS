<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// EntryCodeUnblockingTest loads it too, and ggreq is a plain require
	if(!trait_exists('SimpleForms', FALSE)) {
		ggreq('traits/scripts/SimpleForms.php');
	}

		// The code generator on its own: no author, no dates, an administrator saving
	class SimpleFormsCodeTestSubject {
		use SimpleForms;

		public $entry_unset = ['id'=>1, 'association'=>[]];
		public $master_record = ['id'=>1];
		public $eventdate = [];
		public $record_list = [];
		public $japanese = [];		// a stand-in for the reader: a table, FALSE for not installed, NULL for the real one

		public function GenerateURLCodeFromValue_ReadJapanese($args) {
			if($this->japanese === NULL) {
				return SimpleFormsCodeTestReader::read($this, $args);
			}

			if($this->japanese === FALSE) {
				return FALSE;
			}

				# the generator lowercases a value before the reader sees it, so the table's keys may be written as titles are
			foreach($this->japanese as $text=>$reading) {
				if(mb_strtolower($text, 'UTF-8') === trim($args['value'])) {
					return $reading;
				}
			}

			return FALSE;
		}

		public function isUserAdmin() {
			return TRUE;
		}

		public function isWordCommon($args) {
			return in_array($args['word'], ['a', 'an', 'and', 'by', 'in', 'is', 'of', 'or', 'the', 'to'], TRUE);
		}
	}

		// The trait's own reader, reached past the subject's stand-in
	class SimpleFormsCodeTestReader {
		use SimpleForms;

		public static function read($subject, $args) {
			return (new self())->GenerateURLCodeFromValue_ReadJapanese($args);
		}
	}

		// J-554: every entry code is plain ASCII, latinized from the title, and a Han reading never goes into a name that has a Latin form
	class SimpleFormsCodeTest extends GGCMSTestCase {
		public function code(...$values) {
			return (new SimpleFormsCodeTestSubject())->GenerateURLCodeFromValues(['values'=>$values]);
		}

		public function assertPlain($code) {
			$this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $code, $code);
		}

		public function testOsugiSakaeIsLatinizedWithoutAChineseReading() {
			$this->assertSame('osugi-sakae', $this->code('Ōsugi Sakae'));
			$with_japanese = $this->code('Ōsugi Sakae', 'Ōsugi Sakae (大杉 栄) was a radical');
			$this->assertPlain($with_japanese);
			$this->assertStringNotContainsString('da-shan', $with_japanese);
			$this->assertSame('osugi-sakae-osugi-sakae-was-a-radical', $with_japanese);
		}

		public function testAJapaneseSubtitleAddsNothingToALatinTitle() {
			$this->assertSame('osugi-sakae', $this->code('Ōsugi Sakae', '大杉 栄'));
		}

		public function testLettersWithNoDecompositionAreFolded() {
			$this->assertSame('mariel-cristina-stoen', $this->code('Mariel Cristina Støen'));
			$this->assertSame('strasse-lodz-aesop', $this->code('Straße Łódź Æsop'));
			$this->assertSame('is-there-an-internet-cafe-nearby', $this->code('Is there an internet café nearby?'));
		}

		public function testOtherScriptsAreLatinized() {
			foreach([
				['Κομμουνιστική Νεολαία', 'kommounistike-neolaia'],
				['Владимир Ленин', 'vladimir-lenin'],
				['Политическая партия', 'politicheskaya-partiya'],
				['T³ Software', 't3-software'],
				['כל שקרים', 'kl-sqrym'],
				['덤불 같은', 'deombul-gat-eun'],		# ICU's hyphen keeps the syllables apart
			] as [$title, $expected]) {
				$this->assertSame($expected, $this->code($title), $title);
			}
		}

		public function testAnAllHanTitleStillGetsAPlainCode() {
			$this->assertPlain($this->code('二千四百四十四'));
		}

		public function testHanIsReadAsJapaneseOnlyInAJapaneseSection() {
			$subject = new SimpleFormsCodeTestSubject();
			$subject->japanese = ['二千四百四十四'=>'nisen yonhyaku yonjuu yon'];
			$this->assertSame('er-qian-si-bai-si-shi-si', $subject->GenerateURLCodeFromValues(['values'=>['二千四百四十四']]), 'Chinese outside one');

			$subject->record_list = [['Code'=>'earthfluent'], ['Code'=>'japanese'], ['Code'=>'numbers-part-3']];
			$this->assertSame('nisen-yonhyaku-yonjuu-yon', $subject->GenerateURLCodeFromValues(['values'=>['二千四百四十四']]));
		}

		public function testKanaMakesItJapaneseAnywhere() {
			$subject = new SimpleFormsCodeTestSubject();
			$subject->japanese = ['管野スガ'=>'kanno suga'];
			$this->assertSame('kanno-suga', $subject->GenerateURLCodeFromValues(['values'=>['管野スガ']]));
		}

		public function testWithoutTheReaderKanjiAreLeftOutNotMisread() {
			$subject = new SimpleFormsCodeTestSubject();
			$subject->japanese = FALSE;
			$subject->record_list = [['Code'=>'japanese']];
			$this->assertSame('suga', $subject->GenerateURLCodeFromValues(['values'=>['管野 スガ']]));
		}

		public function testTheRealReaderWhenItIsInstalled() {
			if(!getenv('GGCMS_LATINIZE_SITE')) {
				$this->markTestSkipped('GGCMS_LATINIZE_SITE names no reader');
			}

			$subject = new SimpleFormsCodeTestSubject();
			$subject->japanese = NULL;
			$subject->record_list = [['Code'=>'japanese']];
			$this->assertSame('osugi-sakae', $subject->GenerateURLCodeFromValues(['values'=>['大杉栄']]), 'the names table first');
			$this->assertSame('nisen-yonhyaku-yonjuu-yon', $subject->GenerateURLCodeFromValues(['values'=>['二千四百四十四']]));
		}

		public function testPunctuationLeavesNoTrace() {
			$this->assertSame('i-dont-like-it', $this->code("I don't like it"));
			$this->assertSame('i-dont-like-it', $this->code('I don’t like it'));
			$this->assertSame('terrific', $this->code('Terrific!'));
			$this->assertSame('salt-and-pepper-at-home', $this->code('Salt & Pepper @ Home'));
		}
	}

?>
