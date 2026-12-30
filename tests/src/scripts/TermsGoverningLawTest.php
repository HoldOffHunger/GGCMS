<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class TermsGoverningLawTest extends GGCMSTestCase {
			/*
				J-460: the terms' governing-law section shows GoverningLawPlace()
				from the abstract globals, in every language, instead of a place
				written into the code.  terms.php and the TermsOfService trait
				each carry the section, so both are checked.
			*/

		private function section($args) {
			$source = file_get_contents(GGCMS_DIR . $args['file']);
			$start = strpos($source, 'public function getGoverningLawPlace()');
			$end = strpos($source, 'public function getThirdPartyWebsitesSection(');
			$this->assertNotFalse($start, $args['file'] . ' has getGoverningLawPlace()');
			$this->assertNotFalse($end);
			$methods = substr($source, $start, $end - $start);
			$class = 'TermsGoverningLaw_' . md5($args['file'] . $args['language']);
			eval('class ' . $class . ' { public $handler; public $language_object; ' .
				'public function getImageMarkup($args) { return ""; } public function getSectionText($args) { return "1"; } ' .
				$methods . ' }');
			$terms = new $class;
			$language = new class($args['language']) {
				public function __construct(public string $code) {}
				public function getLanguageCode() { return $this->code; }
			};
			$terms->handler = (object)[
				'globals'=>new class { public function GoverningLawPlace() { return 'Pawtucket, RI'; } },
				'language'=>$language,
			];
			$terms->language_object = $language;
			return implode("\n", $terms->getGoverningLawSection(['headerindex'=>1, 'image'=>[]]));
		}

		public function testEveryLanguageShowsTheGoverningLawPlaceFromTheAbstractGlobals() {
			foreach(['scripts/terms.php', 'traits/scripts/TermsOfService.php'] as $file) {
				foreach(['en', 'de', 'es', 'fr', 'ja', 'it', 'nl', 'pl', 'pt', 'ru', 'tr', 'zh', 'xx'] as $language) {
					$section = $this->section(['file'=>$file, 'language'=>$language]);
					$this->assertStringContainsString('<blockquote>Pawtucket, RI</blockquote>', $section, $file . ' in ' . $language);
					$this->assertDoesNotMatchRegularExpression('/Francisco|Франциско|サンフランシスコ|旧金山/u', $section, $file . ' in ' . $language);
				}
			}
		}
	}

?>
