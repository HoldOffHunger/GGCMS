<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	#[PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	class AdsTextTest extends GGCMSTestCase {
		private function AdsText($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/ads.php']);
			$script = $this->newWithoutConstructor(['class'=>'ads']);

			$script->handler = (object)[
				'domain'=>(object)['primary_domain_lowercased'=>'example.com'],
				'globals'=>new class($args['sellers']) {
					public $sellers;

					public function __construct($sellers) {
						$this->sellers = $sellers;
					}

					public function AdSellers() {
						return $this->sellers;
					}
				},
			];

			$script->SetAdSellers();

			return $script->SetAdsTXTFile();
		}

		public function testConfiguredSellerIsWrittenAsACompleteLine() {
			$text = $this->AdsText(['sellers'=>[
				['google.com', ' pub-0000000000000000 ', 'DIRECT', 'f08c47fec0942fa0'],
				['seller.example.com', '', 'RESELLER'],
			]]);

			$this->assertStringContainsString("google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0\n", $text);
			$this->assertStringNotContainsString('seller.example.com', $text);
			$this->assertStringNotContainsString('placeholder.example.com', $text);
		}

		public function testSiteWithoutSellersGetsThePlaceholderLine() {
			$text = $this->AdsText(['sellers'=>[]]);
			$this->assertStringEndsWith("placeholder.example.com, placeholder, DIRECT, placeholder\n", $text);
			$this->assertStringNotContainsString('google.com', $text);
		}
	}

?>
