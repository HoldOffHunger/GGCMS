<?php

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

		public function isUserAdmin() {
			return TRUE;
		}

		public function isWordCommon($args) {
			return in_array($args['word'], ['a', 'an', 'and', 'by', 'in', 'is', 'of', 'or', 'the', 'to'], TRUE);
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

		public function testPunctuationLeavesNoTrace() {
			$this->assertSame('i-dont-like-it', $this->code("I don't like it"));
			$this->assertSame('i-dont-like-it', $this->code('I don’t like it'));
			$this->assertSame('terrific', $this->code('Terrific!'));
			$this->assertSame('salt-and-pepper-at-home', $this->code('Salt & Pepper @ Home'));
		}
	}

?>
