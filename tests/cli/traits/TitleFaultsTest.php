<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Each title check against made-up entries, wrong ones and right ones
		that look wrong.
	*/

	class TitleFaultsTest extends GGCMSTestCase {
		public function newSubject() {
			$this->requireCLI(['file'=>'traits/TitleFaults.php']);

			return new class {
				use TitleFaults;
			};
		}

		public function entry($fields) {
			$fields += ['Title'=>'A Title'];

			return $fields + ['Subtitle'=>'', 'ListTitle'=>$fields['Title'], 'Code'=>'a-title'];
		}

		public function assertTitles($args) {
			$subject = $this->newSubject();
			$check = $args['check'];

			foreach($args['titles'] as $title=>$expected) {
				$reasons = $subject->$check(['entry'=>$this->entry(['Title'=>(string)$title])]);

				$this->assertSame($expected ? [$expected] : [], $reasons, (string)$title);
			}
		}

		public function testTrailingArticle() {
			$this->assertTitles(['check'=>'trailingArticle', 'titles'=>[
				'Conquest of Bread, The'=>'the title has its article after it: ", The"',
				'Small Key, A'=>'the title has its article after it: ", A"',
				'Action Network, The (ANA)'=>'the title has its article after it: ", The"',
				'Cook, The: Recipes for All'=>'the title has its article after it: ", The"',
				'Revolución, La'=>'the title has its article after it: ", La"',
				'A Guide to the...'=>'the title ends in "the"',
				'Vitamin A'=>'',
				'The'=>'',
				'Fight, or, Die'=>'',
				'Bathe'=>'',
				'Bread, the Staff of Life'=>'',
				'Hepatitis (A)'=>'',
			]]);
		}

		public function testSubtitleInTitle() {
			$this->assertTitles(['check'=>'subtitleInTitle', 'titles'=>[
				'Ethics: Origin and Development'=>'a colon splits it after "Ethics"',
				'Glory : The Five Wars'=>'a colon splits it after "Glory"',
				'Ethics:Origins'=>'a colon splits it after "Ethics"',
				'Chapter 4: Power'=>'a colon splits it after "Chapter 4"',
				'Sexual Attraction. Should We?'=>'a full stop splits it after "Sexual Attraction"',
				'Mr. Smith Went Home. Nobody Came.'=>'a full stop splits it after "Mr. Smith Went Home"',
				'XIV. THE FRIEND.'=>'a full stop splits it after "XIV"',
				'Élan Vital. Été'=>'a full stop splits it after "Élan Vital"',
				'The Train at 10:30'=>'',
				'A Colon at the End:'=>'',
				'Pascual (AKA: Gaziel)'=>'',
				'Ouida (AKA: Maria'=>'',
				'https://Example.com'=>'',
				'Letters, Vol. 2'=>'',
				'V. I. Lenin'=>'',
				'V. Lenin'=>'',
				'The U.S. Marines and Dr. Strange'=>'',
				'The CrimethInc. Convergence'=>'',
				'Redemption.'=>'',
				'Wait... What'=>'',
			]]);
		}

		public function testNumberedChapter() {
			$this->assertTitles(['check'=>'numberedChapter', 'titles'=>[
				'Chapter 01'=>'the title has "Chapter 01"',
				'The Life, part 007 of 9'=>'the title has "part 007"',
				'Chapter 10'=>'',
				'Chapter 0'=>'',
				'Part 0,5'=>'',
				'Agent 007'=>'',
			]]);

				// Padded on purpose, so that the list sorts.
			$this->assertSame([], $this->newSubject()->numberedChapter(['entry'=>$this->entry([
				'Title'=>'Chapter 1',
				'ListTitle'=>'Chapter 00001',
			])]));
		}

		public function testListTitles() {
			$subject = $this->newSubject();

			$this->assertSame(['the list title has “ ” ’'], $subject->curlyQuotes(['entry'=>$this->entry(['ListTitle'=>'“Harmony” and “Labor’s” End'])]));
			$this->assertSame([], $subject->curlyQuotes(['entry'=>$this->entry(['Title'=>'The “Scab”', 'ListTitle'=>'"Scab", The'])]));

			foreach(['', ' ', "\u{00A0}", '&nbsp;'] as $blank) {
				$this->assertSame(['no list title'], $subject->emptyListTitle(['entry'=>$this->entry(['ListTitle'=>$blank])]));
			}

			$this->assertSame([], $subject->emptyListTitle(['entry'=>$this->entry(['ListTitle'=>'0'])]));
		}

			// A title is HTML, so a quote can be stored as the character, by name or by number, and reads the same.
		public function testCurlyQuotesStoredAsEntities() {
			$cases = [
				'&ldquo;Harmony&rdquo;'=>'“ ”',
				'&#8220;Harmony&#8221;'=>'“ ”',
				'&#x201C;Harmony&#X201d;'=>'“ ”',
				'&#0147;Harmony&#x94;'=>'“ ”',
				'Labor&#146;s End'=>'’',
				'&#8220Harmony&#8221'=>'“ ”',
				'&ldquo;Harmony” and &#8220;Labor”'=>'“ ”',
				'&bdquo;Harmony&OpenCurlyQuote;'=>'„ ‘',
				'"Harmony" and Labor\'s End'=>'',
				'&quot;Harmony&quot; and Labor&#39;s &apos;End&#x27;'=>'',
				'Writing &amp;ldquo; and &#38;#8220; in HTML'=>'',
				'&ldquo without its semicolon, &nosuchquote; and &#99999999999;'=>'',
				'&laquo;Harmonie&raquo; &amp; Travail'=>'',
			];

			foreach($cases as $list_title=>$expected) {
				$this->assertSame(
					$expected ? ['the list title has ' . $expected] : [],
					$this->newSubject()->curlyQuotes(['entry'=>$this->entry(['ListTitle'=>$list_title])]),
					$list_title
				);
			}
		}

		public function testOtherChecksReadEntities() {
			$this->assertTitles(['check'=>'trailingArticle', 'titles'=>[
				'Conquest of Bread,&nbsp;The'=>'the title has its article after it: ", The"',
				'Conquest of Bread&#44; The'=>'the title has its article after it: ", The"',
				'Conquest of Bread&amp;#44; The'=>'the title ends in "The"',
			]]);

			$this->assertTitles(['check'=>'subtitleInTitle', 'titles'=>[
				'Ethics:&nbsp;Origin and Development'=>'a colon splits it after "Ethics"',
				'&Eacute;lan Vital. &Eacute;t&eacute;'=>'a full stop splits it after "Élan Vital"',
				'Bread &amp; Roses'=>'',
			]]);

			$this->assertTitles(['check'=>'numberedChapter', 'titles'=>[
				'Chapter&nbsp;01'=>'the title has "Chapter 01"',
				'Chapter&nbsp;10'=>'',
			]]);

			foreach(['&#160;', '&#xA0; &nbsp;'] as $blank) {
				$this->assertSame(['no list title'], $this->newSubject()->emptyListTitle(['entry'=>$this->entry(['ListTitle'=>$blank])]));
			}

			$this->assertSame(['names its author: Émile Henry'], $this->newSubject()->authorInTitle([
				'entry'=>$this->entry(['Title'=>'The Trial of &Eacute;mile Henry']),
				'authors'=>[['Title'=>'Émile Henry', 'ListTitle'=>'Henry, Émile']],
			]));

			$this->assertSame(['names its author by "Magón": Ricardo Flores Magón'], $this->newSubject()->authorInTitle([
				'entry'=>$this->entry(['Title'=>'Magón in Prison']),
				'authors'=>[['Title'=>'Ricardo Flores Mag&oacute;n', 'ListTitle'=>'Mag&oacute;n, Ricardo Flores']],
			]));

			foreach([
				['title'=>'&Eacute;migr&eacute;s&rsquo; Lives', 'opening'=>'<h1>Émigrés’ Lives</h1><p>Text</p>'],
				['title'=>'Leader', 'subtitle'=>'Of M&eacute;n', 'opening'=>'<b>Leader</b><br>of mén<p>Text</p>'],
				['title'=>'Labor’s End', 'opening'=>'<h1>Labor&#146;s End</h1><p>Text</p>'],
			] as $case) {
				$this->assertCount(1, $this->titleInBody($case), $case['title']);
			}

				// The text is decoded once too: this one shows "R&D" with its entity spelled out.
			$this->assertSame([], $this->titleInBody(['title'=>'Caf&eacute;', 'opening'=>'<h1>Caf&amp;eacute;</h1><p>Text</p>']));
		}

		public function testLostLettersReadsEntities() {
			$this->assertSame(['the title is cut short: the list title has "Magón"'], $this->lostLetters([
				'Title'=>'Ricardo Flores Mag', 'ListTitle'=>'Mag&oacute;n, Ricardo Flores', 'Code'=>'x',
			]));

			$this->assertSame(['a character lost in the title: "Le' . "\u{FFFD}" . 'n"'], $this->lostLetters([
				'Title'=>'Le&#65533;n Dario', 'ListTitle'=>'Other', 'Code'=>'x',
			]));

			$this->assertSame(['a character lost in the title: "Béné?"'], $this->lostLetters([
				'Title'=>'B&eacute;n&eacute;?', 'ListTitle'=>'Other', 'Code'=>'benet',
			]));

			foreach(['What&nbsp;Now?&nbsp;Notes'=>'what-now-notes', 'Qu&eacute;?'=>'que', '&iquest;Qu&eacute;?'=>'que'] as $title=>$code) {
				$this->assertSame([], $this->lostLetters(['Title'=>$title, 'Code'=>$code]), $title);
			}
		}

		public function testCodeLength() {
			$cases = [
				'bread-and-roses-1912'=>[],
				'0'=>[],
				'RevoltLib.com'=>[],
				str_repeat('a', 80)=>[],
				str_repeat('a', 81)=>['81 characters, over 80'],
				''=>['no code'],
				' '=>['no code'],
				'Bread_(roses)'=>['holds B _ ( )'],
				'two words'=>['holds a space'],
				'café'=>['holds é'],
				'-bread--roses-'=>['starts with a hyphen', 'ends with a hyphen', 'a doubled hyphen'],
				'bread-'=>['ends with a hyphen'],
				'-'=>['starts with a hyphen', 'ends with a hyphen'],
			];

			foreach($cases as $code=>$expected) {
				$this->assertSame($expected, $this->newSubject()->codeLength([
					'entry'=>$this->entry(['Code'=>(string)$code]),
					'maximum'=>80,
					'domain'=>'revoltlib.com',
				]), (string)$code);
			}
		}

		public function testAuthorInTitle() {
			$authors = [
				['Title'=>'Emma Goldman', 'ListTitle'=>'Goldman, Emma'],
				['Title'=>'Herbert Read', 'ListTitle'=>'Read, Herbert'],
				['Title'=>'Émile Henry', 'ListTitle'=>'Henry, Émile'],
				['Title'=>'A/B (Collective)', 'ListTitle'=>'A/B (Collective)'],
				['Title'=>'', 'ListTitle'=>', '],
			];

			$cases = [
				'Letter from Emma Goldman'=>['names its author: Emma Goldman'],
				'Goldman’s Last Letter'=>['names its author by "Goldman": Emma Goldman'],
				'Goldman and Read'=>['names its author by "Goldman": Emma Goldman', 'names its author by "Read": Herbert Read'],
				"The Trial of E\u{0301}mile Henry"=>['names its author: Émile Henry'],
				'A/B (Collective) Speaks'=>['names its author: A/B (Collective)'],
				'What We read in Prison'=>[],
				'The Goldmans of Kovno'=>[],
				'Readers and Writers'=>[],
			];

			foreach($cases as $title=>$expected) {
				$this->assertSame($expected, $this->newSubject()->authorInTitle([
					'entry'=>$this->entry(['Title'=>$title]),
					'authors'=>$authors,
				]), $title);
			}
		}

		public function titleInBody($args) {
			return $this->newSubject()->titleInBody([
				'entry'=>$this->entry(['Title'=>$args['title'], 'Subtitle'=>$args['subtitle'] ?? '']),
				'opening'=>$args['opening'],
			]);
		}

		public function testTitleInBody() {
			$begins = [
				['title'=>'God and the State', 'opening'=>"\n<h1>GOD AND THE STATE.</h1>\n<p>Who are right?</p>"],
				['title'=>'God and the State', 'opening'=>'<p>God<br>and<br>the State</p><p>Who are right?</p>'],
				['title'=>'God and the State', 'opening'=>'<h3>God and the State by Michael Bakunin</h3><p>Who?</p>'],
				['title'=>'Chapter 5', 'subtitle'=>'Émigrés’ Lives', 'opening'=>'<h3>Chapter 5: &Eacute;migr&eacute;s&rsquo; lives</h3>'],
				['title'=>'Leader', 'subtitle'=>'Of Men [-editor, 2026]', 'opening'=>'<b>Leader</b><br>of men<p>Text</p>'],
				['title'=>'大杉栄', 'opening'=>'<h1>大杉栄</h1><p>text</p>'],
				['title'=>'Plain', 'opening'=>"Plain\nText with no markup at all"],
			];

			foreach($begins as $case) {
				$this->assertCount(1, $this->titleInBody($case), $case['opening']);
			}

			$does_not = [
				['title'=>'Anarchism', 'opening'=>'<p>Anarchism is a body of thought.</p>'],
				['title'=>'Anarchism', 'opening'=>'<p><strong>Anarchism</strong>: a word from the Greek.</p>'],
				['title'=>'The Tragedy', 'opening'=>'<p>"The Tragedy," by A. Writer, translated by B. Other, 1922.</p>'],
				['title'=>'Anarchism', 'opening'=>'<p>First words</p><h2>Anarchism</h2>'],
				['title'=>'Anarchism', 'opening'=>''],
				['title'=>'???', 'opening'=>'<p>???</p>'],
				['title'=>'Style', 'opening'=>'<style>Style</style><!-- Style --><p>Words</p>'],
				['title'=>'Style', 'opening'=>'<!-- cut off by the reading limit, Style'],
			];

			foreach($does_not as $case) {
				$this->assertSame([], $this->titleInBody($case), $case['opening']);
			}
		}

		public function lostLetters($fields) {
			return $this->newSubject()->lostLetters(['entry'=>$this->entry($fields)]);
		}

		public function testLostLetters() {
			$lost = [
				'Le?n Darío'=>['le-n-dario', 'Le?n'],
				'?ngel the Printer'=>['angel-the-printer', '?ngel'],
				'(?ngel) the Printer'=>['angel-the-printer', '(?ngel)'],
				'Jos? Peirats'=>['jose-peirats', 'Jos?'],
				'Dositej Obradovi?'=>['dositej-obradovic', 'Obradovi?'],
				'The Union, 1936?1939'=>['the-union-1936-1939', '1936?1939'],
				'The Working Men?s Congress'=>['the-working-mens-congress', 'Men?s'],
				'Song | ??? Live'=>['song-live', '???'],
				"Le\u{FFFD}n Darío"=>['leon-dario', "Le\u{FFFD}n"],
			];

			foreach($lost as $title=>[$code, $word]) {
				$reasons = $this->lostLetters(['Title'=>$title, 'ListTitle'=>'Other', 'Code'=>$code]);
				$this->assertSame('a character lost in the title: "' . $word . '"', $reasons[0] ?? '', $title);
			}

			$this->assertSame(['a character lost in the subtitle: "Fran?ois"'], $this->lostLetters(['Subtitle'=>'Killer of Fran?ois I']));
		}

		public function testRealQuestionsKeepTheirMarks() {
			$questions = [
				'What is Property?'=>'what-is-property',
				'What Now? Notes on (What?) Next'=>'what-now-notes-on-what-next',
				'“Who Are You?” and Other Questions'=>'who-are-you-and-other-questions',
				'It’s Different (???)'=>'its-different',
				'They Dance Too?? First Reaction'=>'they-dance-too-first-reaction',
				'Quoi ??? La Suite'=>'quoi-la-suite',
				'Pourquoi ? Parce Que'=>'pourquoi-parce-que',
				'What?! No?...'=>'what-no',
				'Really?No'=>'reallyno',
				'example.com/page.php?id=3'=>'example',
				'How Much per Hour?'=>'how-much-in-hours',
				'Can You Work? She Worked There'=>'can-you-she-worke',
				'Why?'=>'',
				'?'=>'question-mark',
				'???'=>'question-marks',
			];

			foreach($questions as $title=>$code) {
				$this->assertSame([], $this->lostLetters(['Title'=>$title, 'Code'=>$code]), $title);
			}
		}

		public function testTitlesCutShort() {
			$this->assertSame(['the title is cut short: the list title has "Magón"'], $this->lostLetters([
				'Title'=>'Ricardo Flores Mag', 'ListTitle'=>'Magón, Ricardo Flores', 'Code'=>'ricardo-flores-magon',
			]));

				// The accent stored apart from its letter is the same accent.
			$this->assertSame(['the title is cut short: the list title has "Magón"'], $this->lostLetters([
				'Title'=>'Ricardo Flores Mag', 'ListTitle'=>"Mago\u{0301}n, Ricardo Flores", 'Code'=>'x',
			]));

			$this->assertSame(['the list title is cut short: the title has "André"'], $this->lostLetters([
				'Title'=>'André Breton', 'ListTitle'=>'Breton, Andr', 'Code'=>'andre-breton',
			]));

			$this->assertSame(['the title is cut short: the code has "herve"'], $this->lostLetters([
				'Title'=>'Gustave Herv', 'ListTitle'=>'Somebody', 'Code'=>'gustave-herve-1871',
			]));

			$this->assertSame(['the title is cut short: its bracket never closes: "(AKA: Maria Ram"'], $this->lostLetters([
				'Title'=>'Ouida (AKA: Maria Ram', 'ListTitle'=>'Ouida', 'Code'=>'ouida',
			]));
		}

		public function testWholeTitlesAreNotCutShort() {
			$whole = [
				['Title'=>'Ricardo Flores Magón', 'ListTitle'=>'Magón, Ricardo Flores', 'Code'=>'ricardo-flores-magon'],
				['Title'=>'What is Property', 'ListTitle'=>'What is Property?', 'Code'=>'what-is-property'],
				['Title'=>'Revolution in Rojava', 'Code'=>'revolution-in-rojavaem-author'],
				['Title'=>'Storm the Heavens Again', 'Subtitle'=>'Against Amnesty', 'Code'=>'storm-the-heavens-against'],
				['Title'=>'Chapter 3, Section A', 'Code'=>'chapter-3-section-anarchism'],
				['Title'=>'Veganweight-Loss.com', 'Code'=>'veganweight-losscom'],
				['Title'=>'Jos', 'ListTitle'=>'', 'Code'=>''],
				['Title'=>'', 'ListTitle'=>'', 'Code'=>''],
			];

			foreach($whole as $fields) {
				$this->assertSame([], $this->lostLetters($fields), $fields['Title']);
			}
		}

			// Bytes that aren't UTF-8 must not blank a title, or stop the run.
		public function testBrokenBytes() {
			$this->assertCount(1, $this->lostLetters(['Title'=>"Le\xF3n Dario", 'ListTitle'=>'x', 'Code'=>'x']));
		}

			// A browser reads HTML's oldest entities without their semicolon, and only those
		public function testEntitiesWithoutASemicolon() {
			foreach(['&nbsp', '&nbsp&nbsp;', '&nbsp &#160', '&NBSP;'] as $blank) {
				$this->assertSame($blank === '&NBSP;' ? [] : ['no list title'], $this->newSubject()->emptyListTitle(['entry'=>$this->entry(['ListTitle'=>$blank])]), $blank);
			}

			foreach([
				'Caf&eacute'=>'Café',
				'L&eacuteon'=>'Léon',
				'Labor &amp Capital'=>'Labor & Capital',
				'&frac12 &sup1 &sup'=>'½ ¹ &sup',
				'&copy &COPY &lt &LT'=>'© © < <',
				'&notit; &notin;'=>'¬it; ∉',
				'&ampnbsp;'=>'&nbsp;',
				'&ldquo &hearts &euro AT&T'=>'&ldquo &hearts &euro AT&T',
			] as $text=>$shown) {
				$this->assertSame($shown, $this->newSubject()->decodedText(['text'=>$text]), $text);
			}
		}
	}

?>
