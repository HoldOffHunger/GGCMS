<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Image serves what is under a site's /image/.  The site is pointed at
		this test's scratch directory, where the files are made.
	*/

	class ImageTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'classes/Format/Base/AbstractBaseFormat.php']);
			$this->requireEngine(['file'=>'classes/Format/Image.php']);
		}

			/*
				On 27 September 2026 every .webp and .jfif on the sites -- 410
				of them -- came back an empty 200: the MIME table had never
				heard of either.  A query string made any image do the same.
				And .html, .svg and .php under /image/ were served as what they
				are, so an upload with such a name was a page on the domain.
			*/

		public function testImageRequest() {
			$directory = $this->emptyScratchDirectory() . '/www/image/j/6/';
			mkdir($directory, 0755, TRUE);
			foreach(['photo.webp', 'photo.jfif', 'photo.jpg', 'Burn Shit_ Image.jpg', 'page.html', 'icon.svg', 'master-c.php'] as $file) {
				file_put_contents($directory . $file, 'x');
			}

			$image = new Image(['handler'=>(object)['domain'=>(object)['primary_domain_lowercased'=>'tests/ImageTest']]]);

			$this->assertSame('image/webp', $image->ImageRequest(['requesturi'=>'/image/j/6/photo.webp'])['mimetype']);
			$this->assertSame('image/jpeg', $image->ImageRequest(['requesturi'=>'/image/j/6/photo.jfif'])['mimetype']);
			$this->assertSame('image/jpeg', $image->ImageRequest(['requesturi'=>'/image/j/6/photo.jpg?stopredirect=1'])['mimetype'], 'a query string is not part of the name');
			$this->assertSame($directory . 'photo.jpg', $image->ImageRequest(['requesturi'=>'/image/j/6/photo.jpg'])['location']);

			foreach(['/image/j/6/Burn%20Shit_%20Image.jpg', '/image/j/6/Burn+Shit_+Image.jpg'] as $spaced) {
				$this->assertSame('Burn Shit_ Image.jpg', $image->ImageRequest(['requesturi'=>$spaced])['filename'], 'spaces, as either encoding writes them: ' . $spaced);
			}

			foreach(['page.html', 'icon.svg', 'master-c.php', 'missing.jpg'] as $refused) {
				$this->assertFalse($image->ImageRequest(['requesturi'=>'/image/j/6/' . $refused]), $refused . ' ends in the image 404');
			}
		}

			/*
				J-696: 7194-02+(843).jfif could never be served, because the +
				in its name was read as a space.
			*/

		public function testAPlusInANameIsAPlus() {
			$directory = $this->emptyScratchDirectory() . '/www/image/r/n/';
			mkdir($directory, 0755, TRUE);
			file_put_contents($directory . '7194-02+(843)-icon.jfif', 'x');
			$image = new Image(['handler'=>(object)['domain'=>(object)['primary_domain_lowercased'=>'tests/ImageTest']]]);

			foreach(['/image/r/n/7194-02+(843)-icon.jfif', '/image/r/n/7194-02%2B(843)-icon.jfif', '/image/r/n/7194-02%2B%28843%29-icon.jfif'] as $plus) {
				$this->assertSame($directory . '7194-02+(843)-icon.jfif', $image->ImageRequest(['requesturi'=>$plus])['location'], $plus);
			}
		}

			/*
				J-696: on 7 September ImageFilenameRepairer gave 51 revoltlib
				rows the "<Entryid>-" prefix their files carried, and old copies
				of the pages still ask for the bare names, 42,714 times in
				December.  Those redirect, but only to the one file that is the
				same name with a number and a dash in front.
			*/

		public function testABareNameRedirectsToItsPrefixedFile() {
			$directory = $this->emptyScratchDirectory() . '/www/image/m/n/';
			mkdir($directory, 0755, TRUE);
			foreach(['465-11115353283_o-icon.jpg', '7104--Camus.jpg', '7-a b+c.jpg', '1-twice.jpg', '2-twice.jpg', 'x-lettered.jpg'] as $file) {
				file_put_contents($directory . $file, 'x');
			}
			$image = new Image(['handler'=>(object)['domain'=>(object)['primary_domain_lowercased'=>'tests/ImageTest']]]);

			$this->assertSame(['redirect'=>'/image/m/n/465-11115353283_o-icon.jpg'], $image->ImageRequest(['requesturi'=>'/image/m/n/11115353283_o-icon.jpg']));
			$this->assertSame(['redirect'=>'/image/m/n/7104--Camus.jpg'], $image->ImageRequest(['requesturi'=>'/image/m/n/-Camus.jpg']), 'the prefix is the number and one dash');
			$this->assertSame(['redirect'=>'/image/m/n/7-a%20b%2Bc.jpg'], $image->ImageRequest(['requesturi'=>'/image/m/n/a%20b%2Bc.jpg']), 'the new address is encoded');
			$this->assertSame($directory . '465-11115353283_o-icon.jpg', $image->ImageRequest(['requesturi'=>'/image/m/n/465-11115353283_o-icon.jpg'])['location'], 'the real name is served');

			foreach(['twice.jpg'=>'two candidates', 'lettered.jpg'=>'not a number in front', 'Camus.jpg'=>'not the whole name after the dash', 'nothing.jpg'=>'nothing like it'] as $name=>$why) {
				$this->assertFalse($image->ImageRequest(['requesturi'=>'/image/m/n/' . $name]), $name . ': ' . $why);
			}
			$this->assertFalse($image->ImageRequest(['requesturi'=>'/image/m/n/../n/11115353283_o-icon.jpg']), 'no way out of the folder');
		}
	}

?>
