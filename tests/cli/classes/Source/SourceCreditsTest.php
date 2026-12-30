<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		J-295: the credits list reads each library the way it states itself,
		leaves what it doesn't state blank, and skips our own scripts.
	*/

	class SourceCreditsTest extends GGCMSTestCase {
		public function credits() {
			$this->requireCLI(['file'=>'classes/Source/SourceCredits.php']);

			return new SourceCredits();
		}

		public function put($root, $files) {
			foreach($files as $path => $content) {
				if(!is_dir(dirname($root . '/' . $path))) {
					mkdir(dirname($root . '/' . $path), 0777, TRUE);
				}
				file_put_contents($root . '/' . $path, $content);
			}
		}

		public function fixture() {
			$root = $this->emptyScratchDirectory();
			$this->put($root, [
				'composer.lock'=>json_encode(['packages'=>[], 'packages-dev'=>[['name'=>'phpunit/phpunit', 'version'=>'13.3.5', 'license'=>['BSD-3-Clause']]]]),
				'usr/lib/ggcms/dep/composer.lock'=>json_encode(['packages'=>[['name'=>'guzzle/guzzle', 'version'=>'v3.9.3', 'license'=>['MIT']]]]),
				'usr/lib/ggcms/dep/fpdf/fpdf.php'=>"<?php\n/* Version: 1.81 */\ndefine('FPDF_VERSION','1.81');\n",
				'usr/lib/ggcms/dep/tfpdf/tfpdf.php'=>"<?php\n/* Version:  1.24\n * License:  LGPL */\n",
				'usr/lib/ggcms/dep/mystery/thing.php'=>"<?php\n",
				'var/www/html/javascript/jquery.min.js'=>"/*! jQuery v2.1.4 | (c) 2005, 2015 jQuery Foundation, Inc. | jquery.org/license */\n!function(){}",
				'var/www/html/javascript/rotate.js'=>"// VERSION: 2.3 LAST UPDATE: 11.07.2013\n/* \n * Licensed under the MIT license\n */\n(function(){})",
				'var/www/html/javascript/house-ads.js'=>"\$(document).ready(function(){});\n",
				'var/www/html/javascript/ours.js'=>"/* Our own helper: hides the menu */\nx();\n",
				'var/www/html/fonts/OFL-Literata.txt'=>"SIL OPEN FONT LICENSE\n",
			]);

			return $root;
		}

		public function find($credits, $name) {
			foreach($credits as $credit) {
				if($credit['name'] === $name) {
					return $credit;
				}
			}

			return NULL;
		}

		public function testEachSourceIsRead() {
			$credits = $this->credits()->credits(['root'=>$this->fixture()]);

			$this->assertSame(['3.9.3', 'MIT', 'ships'], array_values(array_intersect_key($this->find($credits, 'guzzle/guzzle'), array_flip(['version', 'licence', 'use']))));
			$this->assertSame('dev', $this->find($credits, 'phpunit/phpunit')['use']);
			$this->assertSame('1.81', $this->find($credits, 'fpdf')['version']);
			$this->assertSame(['1.24', 'LGPL'], [$this->find($credits, 'tfpdf')['version'], $this->find($credits, 'tfpdf')['licence']]);
			$this->assertSame(['2.1.4', 'MIT'], [$this->find($credits, 'jQuery')['version'], $this->find($credits, 'jQuery')['licence']]);
			$this->assertSame(['2.3', 'MIT'], [$this->find($credits, 'rotate.js')['version'], $this->find($credits, 'rotate.js')['licence']]);
			$this->assertSame('OFL-1.1', $this->find($credits, 'Literata')['licence']);
		}

		public function testWhatIsntStatedStaysBlank() {
			$mystery = $this->find($this->credits()->credits(['root'=>$this->fixture()]), 'mystery');

			$this->assertSame(['', ''], [$mystery['version'], $mystery['licence']], 'listed, but nothing guessed');
		}

		public function testOurOwnScriptsAreLeftOut() {
			$wheres = array_column($this->credits()->credits(['root'=>$this->fixture()]), 'where');

			$this->assertNotContains('var/www/html/javascript/house-ads.js', $wheres);
			$this->assertNotContains('var/www/html/javascript/ours.js', $wheres, 'a comment with no copyright, licence or version');
		}
	}

?>
