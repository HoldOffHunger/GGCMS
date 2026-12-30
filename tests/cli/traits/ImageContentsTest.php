<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		What a file holds, read from files made here a byte at a time, so each
		odd case is exactly the case it claims to be.
	*/

	class ImageContentsTest extends GGCMSTestCase {
		public function newSubject() {
			$this->requireCLI(['file'=>'traits/ImageContents.php']);

			return new class {
				use ImageContents;
			};
		}

		public function inspect($args) {
			$path = $this->emptyScratchDirectory() . '/' . ($args['name'] ?? 'file');
			file_put_contents($path, $args['bytes']);

			return $this->newSubject()->inspectImageFile([
				'path'=>$path,
				'size'=>strlen($args['bytes']),
				'ending'=>$args['ending'] ?? TRUE,
			]);
		}

			// A JPEG whose header carries a whole thumbnail, end marker and all.
		public function jpeg() {
			$thumbnail = "\xFF\xD8\xFF\xDAthumb\xFF\xD9";

			return "\xFF\xD8\xFF\xE1" . pack('n', strlen($thumbnail) + 2) . $thumbnail
				. $this->jpegFrame()
				. "\xFF\xDA" . pack('n', 8) . '123456' . str_repeat("pixels\xFF\x00", 40) . "\xFF\xD9";
		}

			// A frame header: eight bits, one pixel each way, one component.
		public function jpegFrame() {
			return "\xFF\xC0" . pack('n', 11) . "\x08\0\1\0\1\1\1\x11\0";
		}

		public function pngChunk($args) {
			return pack('N', strlen($args['data'])) . $args['type'] . $args['data'] . pack('N', crc32($args['type'] . $args['data']));
		}

		public function webp($args) {
			$body = 'WEBP';

			foreach($args['chunks'] as $chunk) {
				$body .= $chunk[0] . pack('V', strlen($chunk[1])) . $chunk[1] . (strlen($chunk[1]) % 2 ? "\0" : '');
			}

			return 'RIFF' . pack('V', strlen($body)) . $body;
		}

		public function png() {
			return "\x89PNG\r\n\x1A\n" . $this->pngChunk(['type'=>'IHDR', 'data'=>str_repeat('h', 13)])
				. $this->pngChunk(['type'=>'IDAT', 'data'=>str_repeat('d', 500)])
				. $this->pngChunk(['type'=>'IEND', 'data'=>'']);
		}

		public function gif($args) {
				// A two-colour global table, then a loop extension on every one, still or not.
			$gif = "GIF89a\1\0\1\0\x80\0\0" . 'rgbRGB' . "!\xFF\x0BNETSCAPE2.0\3\1\0\0\0";

			foreach($args['frames'] as $data) {
				$gif .= "!\xF9\4\0\5\0\0\0" . ',' . "\0\0\0\0\1\0\1\0\0" . "\2" . chr(strlen($data)) . $data . "\0";
			}

			return $gif . ($args['ending'] ?? ';');
		}

		public function testImageKind() {
			$subject = $this->newSubject();

			$kinds = [
				'jpeg'=>["\xFF\xD8\xFF\xE0\0\x10JFIF"],
				'png'=>["\x89PNG\r\n\x1A\n\0\0\0\rIHDR"],
				'gif'=>['GIF87a.......', 'GIF89a.......'],
				'webp'=>["RIFF\x24\0\0\0WEBPVP8 "],
				'tiff'=>["II*\0....", "MM\0*...."],
				'bmp'=>['BM' . str_repeat("\0", 12) . pack('V', 40)],
				'ico'=>["\0\0\1\0\1\0\x10\x10\0\0" . str_repeat("\1", 12)],
				'avif'=>[pack('N', 24) . 'ftypmif1' . "\0\0\0\0" . 'avifmiaf'],
				'heic'=>[pack('N', 24) . 'ftypheic' . "\0\0\0\0" . 'mif1heic'],
				'svg'=>[
					'<svg xmlns="http://www.w3.org/2000/svg"/>',
					"\xEF\xBB\xBF<?xml version=\"1.0\"?>\n<!-- a > b -->\n<!DOCTYPE svg PUBLIC \"-//W3C//DTD SVG 1.1//EN\" \"x.dtd\" [\n<!ENTITY a \"b\">\n]>\n<svg:svg>",
				],
				''=>[
					'',
					'plain text saved as a picture',
					'BM is how this sentence begins, and it is not a bitmap',
					'<!DOCTYPE html><html><body><svg></svg></body></html>',
					'<!-- <svg> --><p>not one</p>',
					"RIFF\x24\0\0\0WAVEfmt ",
					"\x89PNG",
					"\0\0\1\0",
					pack('N', 24) . 'ftypisom' . "\0\0\0\0" . 'isommp42',
					"\xFF\xD8",
				],
			];

			foreach($kinds as $kind=>$heads) {
				foreach($heads as $head) {
					$this->assertSame($kind, $subject->imageKind(['head'=>$head]), $head);
				}
			}
		}

		public function testInspectImageFile() {
			$this->assertSame(['kind'=>'jpeg', 'whole'=>TRUE, 'frames'=>0, 'alike'=>FALSE], $this->inspect(['bytes'=>$this->jpeg()]));

				// Cut anywhere, whether in the headers, the picture or the last byte.
			foreach(['jpeg'=>$this->jpeg(), 'png'=>$this->png()] as $kind=>$bytes) {
				$this->assertTrue($this->inspect(['bytes'=>$bytes])['whole'], $kind);

				$last = $kind === 'png' ? strlen($bytes) - 12 : strlen($bytes) - 1;

				foreach([10, 40, 200, $last] as $length) {
					$cut = $this->inspect(['bytes'=>substr($bytes, 0, $length)]);

					$this->assertSame($kind, $cut['kind'], $kind . ' ' . $length);
					$this->assertFalse($cut['whole'], $kind . ' ' . $length);
				}
			}

				// An upload that reserved the space and never filled it.
			$jpeg = $this->jpeg();
			$this->assertFalse($this->inspect(['bytes'=>substr($jpeg, 0, 100) . str_repeat("\0", 300000)])['whole']);

				// A phone's video after the picture, and an end marker lying across two reads.
			$this->assertTrue($this->inspect(['bytes'=>$jpeg . str_repeat('v', 200000)])['whole']);

			$picture_start = strpos($jpeg, "\xFF\xDA" . pack('n', 8)) + 10;
			$across = substr($jpeg, 0, $picture_start) . str_repeat('p', 1048575) . "\xFF\xD9" . str_repeat('v', 200000);
			$this->assertTrue($this->inspect(['bytes'=>$across])['whole']);

			$webp = $this->webp(['chunks'=>[['VP8 ', str_repeat('w', 20)]]]);
			$this->assertTrue($this->inspect(['bytes'=>$webp])['whole']);
			$this->assertFalse($this->inspect(['bytes'=>substr($webp, 0, -1)])['whole']);

				// The ending isn't read unless it's asked for, nor claimed for a format it isn't checked in.
			$this->assertNull($this->inspect(['bytes'=>substr($jpeg, 0, 40), 'ending'=>FALSE])['whole']);
			$this->assertNull($this->inspect(['bytes'=>'<svg/>'])['whole']);

				// The root element past the first read.
			$this->assertSame('svg', $this->inspect(['bytes'=>'<!--' . str_repeat('c', 9000) . '--><svg></svg>'])['kind']);

				// Names carry no weight.
			foreach(["Gor\u{2019}kii \u{041C}.JPG", 'no-extension', "caf\xE9.gif", 'a[1] $(x).jpg'] as $name) {
				if(DIRECTORY_SEPARATOR === '\\' && !mb_check_encoding($name, 'UTF-8')) {
					continue;
				}

				$this->assertSame('jpeg', $this->inspect(['bytes'=>$jpeg, 'name'=>$name])['kind']);
			}

			$this->assertFalse($this->newSubject()->inspectImageFile([
				'path'=>$this->emptyScratchDirectory() . '/absent.jpg', 'size'=>5, 'ending'=>TRUE,
			]));
		}

			// An opening and an ending with no picture between them, or a chain that isn't one.
		public function testInspectImageFileWantsAPicture() {
			$signature = "\x89PNG\r\n\x1A\n";
			$header = $this->pngChunk(['type'=>'IHDR', 'data'=>pack('NN', 1, 1) . "\x08\0\0\0\0"]);
			$text = $this->pngChunk(['type'=>'tEXt', 'data'=>'Title']);
			$data = $this->pngChunk(['type'=>'IDAT', 'data'=>'pixels']);
			$no_data = $this->pngChunk(['type'=>'IDAT', 'data'=>'']);
			$end = $this->pngChunk(['type'=>'IEND', 'data'=>'']);

			$scan = "\xFF\xDA" . pack('n', 8) . '123456';
			$frame = $this->jpegFrame();
			$tables = "\xFF\xC4" . pack('n', 5) . 'abc';

			$vp8 = ['VP8 ', str_repeat('w', 20)];
			$extended = ['VP8X', str_repeat('x', 10)];
			$animated = ['ANMF', str_repeat('a', 16) . 'VP8 ' . pack('V', 12) . str_repeat('w', 12)];

			$cases = [
				'png, a signature and an end'=>["\x89PNG\r\n\x1A\n" . hex2bin('0000000049454e44ae426082'), FALSE],
				'png, no picture data'=>[$signature . $header . $text . $end, FALSE],
				'png, empty picture data'=>[$signature . $header . $no_data . $end, FALSE],
				'png, no header'=>[$signature . $data . $end, FALSE],
				'png, header not first'=>[$signature . $text . $header . $data . $end, FALSE],
				'png, header of another length'=>[$signature . $this->pngChunk(['type'=>'IHDR', 'data'=>pack('NN', 1, 1)]) . $data . $end, FALSE],
				'png, no width'=>[$signature . $this->pngChunk(['type'=>'IHDR', 'data'=>pack('NN', 0, 1) . "\x08\0\0\0\0"]) . $data . $end, FALSE],
				'png, an end with something in it'=>[$signature . $header . $data . $this->pngChunk(['type'=>'IEND', 'data'=>'more']), FALSE],
				'png, an end with the wrong checksum'=>[$signature . $header . $data . substr($end, 0, -4) . '....', FALSE],
				'png, an end cut in its checksum'=>[$signature . $header . $data . substr($end, 0, -1), FALSE],
				'png, padded with zeros'=>[$signature . $header . $data . str_repeat("\0", 5000) . $end, FALSE],
				'png, whole'=>[$signature . $header . $text . $no_data . $data . $data . $end, TRUE],
				'png, whole, bytes after it'=>[$signature . $header . $data . $end . 'saved by a camera', TRUE],

				'jpeg, a signature and an end'=>["\xFF\xD8\xFF\xD9", FALSE],
				'jpeg, no scan'=>["\xFF\xD8" . $frame . "\xFF\xD9", FALSE],
				'jpeg, no frame'=>["\xFF\xD8" . $scan . "pixels\xFF\xD9", FALSE],
				'jpeg, tables and no frame'=>["\xFF\xD8" . $tables . $scan . "pixels\xFF\xD9", FALSE],
				'jpeg, a frame of no width'=>["\xFF\xD8" . substr_replace($frame, "\0\0", 7, 2) . $scan . "pixels\xFF\xD9", FALSE],
				'jpeg, an empty scan'=>["\xFF\xD8" . $frame . $scan . "\xFF\xD9", FALSE],
				'jpeg, stray bytes and an end'=>["\xFF\xD8\xFF\xE0\0\2stray\xFF\xD9", FALSE],
				'jpeg, zeros and an end'=>["\xFF\xD8\xFF\xE0\0\2" . str_repeat("\0", 300000) . "\xFF\xD9", FALSE],
				'jpeg, whole'=>["\xFF\xD8" . $frame . $scan . "pixels\xFF\xD9", TRUE],
				'jpeg, whole, progressive'=>["\xFF\xD8" . substr_replace($frame, "\xC2", 1, 1) . $scan . 'pixels' . $tables . $scan . "pixels\xFF\xD9", TRUE],
				'jpeg, whole, stray bytes between headers'=>["\xFF\xD8\xFF\xE0\0\2" . str_repeat('s', 9000) . "\xFF\0" . $frame . $scan . "pixels\xFF\xD9", TRUE],

				'gif, a frame with nothing in it'=>["GIF89a\1\0\1\0\0\0\0,\0\0\0\0\1\0\1\0\0\2\0;", FALSE],
				'gif, an empty frame and a real one'=>["GIF89a\1\0\1\0\0\0\0,\0\0\0\0\1\0\1\0\0\2\0,\0\0\0\0\1\0\1\0\0\2\2aa\0;", TRUE],

				'webp, a header alone'=>[$this->webp(['chunks'=>[]]), FALSE],
				'webp, an empty picture'=>[$this->webp(['chunks'=>[['VP8 ', '']]]), FALSE],
				'webp, a picture\'s own header alone'=>[$this->webp(['chunks'=>[['VP8L', '/1234']]]), FALSE],
				'webp, extended, no picture'=>[$this->webp(['chunks'=>[$extended, ['EXIF', 'camera']]]), FALSE],
				'webp, a picture longer than the file says'=>['RIFF' . pack('V', 32) . 'WEBPVP8 ' . pack('V', 900) . str_repeat('w', 20), FALSE],
				'webp, a picture after the end the file gives'=>[$this->webp(['chunks'=>[]]) . 'VP8 ' . pack('V', 20) . str_repeat('w', 20), FALSE],
				'webp, whole, lossy'=>[$this->webp(['chunks'=>[$vp8]]), TRUE],
				'webp, whole, lossless'=>[$this->webp(['chunks'=>[['VP8L', '/12345']]]), TRUE],
				'webp, whole, after an odd-length profile'=>[$this->webp(['chunks'=>[$extended, ['ICCP', 'odd'], $vp8]]), TRUE],
				'webp, animated, a frame of metadata'=>[$this->webp(['chunks'=>[$extended, ['ANIM', 'loops!'], ['ANMF', str_repeat('a', 16) . 'EXIF' . pack('V', 20) . str_repeat('c', 20)]]]), FALSE],
				'webp, animated, a frame of transparency alone'=>[$this->webp(['chunks'=>[$extended, ['ANMF', str_repeat('a', 16) . 'ALPH' . pack('V', 20) . str_repeat('t', 20)]]]), FALSE],
				'webp, animated, a frame with an empty picture'=>[$this->webp(['chunks'=>[$extended, ['ANMF', str_repeat('a', 16) . 'VP8 ' . pack('V', 0) . 'EXIF' . pack('V', 20) . str_repeat('c', 20)]]]), FALSE],
				'webp, animated, a picture longer than its frame'=>[$this->webp(['chunks'=>[$extended, ['ANMF', str_repeat('a', 16) . 'VP8 ' . pack('V', 40) . str_repeat('w', 12)], ['EXIF', str_repeat('c', 60)]]]), FALSE],
				'webp, a picture chunk outside any frame it names'=>[$this->webp(['chunks'=>[$extended, ['EXIF', 'VP8 ' . pack('V', 20) . str_repeat('w', 20)]]]), FALSE],
				'webp, whole, animated, transparency first'=>[$this->webp(['chunks'=>[$extended, ['ANMF', str_repeat('a', 16) . 'ALPH' . pack('V', 3) . "ttt\0" . 'VP8 ' . pack('V', 12) . str_repeat('w', 12)]]]), TRUE],
				'webp, whole, animated'=>[$this->webp(['chunks'=>[$extended, ['ANIM', 'loops!'], $animated]]), TRUE],
			];

			$whole = [];

			foreach($cases as $name=>$case) {
				$inspected = $this->inspect(['bytes'=>$case[0]]);

				$this->assertSame(strtok($name, ','), $inspected['kind'], $name);
				$whole[$name] = $inspected['whole'];
			}

			$this->assertSame(array_map(function($case) { return $case[1]; }, $cases), $whole);
		}

		public function testWalkGIF() {
			$cases = [
				'still, with a loop extension'=>[$this->gif(['frames'=>['aa']]), 1, FALSE, TRUE],
				'two frames'=>[$this->gif(['frames'=>['aa', 'bb']]), 2, FALSE, TRUE],
				'one frame repeated'=>[$this->gif(['frames'=>['aa', 'aa', 'aa']]), 3, TRUE, TRUE],
				'repeated, then one more'=>[$this->gif(['frames'=>['aa', 'aa', 'bb']]), 3, FALSE, TRUE],
				'commas and semicolons in the data'=>[$this->gif(['frames'=>[',;,;!,']]), 1, FALSE, TRUE],
				'no final semicolon'=>[$this->gif(['frames'=>['aa'], 'ending'=>'']), 1, FALSE, TRUE],
				'a stray terminator'=>[$this->gif(['frames'=>['aa'], 'ending'=>"\0;"]), 1, FALSE, TRUE],
				'cut inside a frame'=>[substr($this->gif(['frames'=>['aa', 'bbbb']]), 0, -4), 2, FALSE, FALSE],
				'padded with zeros'=>[substr($this->gif(['frames'=>['aa', 'bbbb']]), 0, -4) . str_repeat("\0", 500), 2, FALSE, FALSE],
				'no frames'=>[$this->gif(['frames'=>[]]), 0, FALSE, FALSE],
				'a signature and nothing more'=>['GIF89a', 0, FALSE, FALSE],
			];

			foreach($cases as $name=>$case) {
				$inspected = $this->inspect(['bytes'=>$case[0], 'ending'=>FALSE]);

				$this->assertSame([$case[1], $case[2], $case[3]], [$inspected['frames'], $inspected['alike'], $inspected['whole']], $name);
			}
		}

		public function testWalkEveryFile() {
			$directory = $this->emptyScratchDirectory();
			mkdir($directory . '/a/b', 0755, TRUE);

			foreach(['/a/b/one.jpg'=>'1', '/a/NO-EXTENSION'=>'', '/.hidden'=>'', '/z.TXT'=>'text'] as $name=>$bytes) {
				file_put_contents($directory . $name, $bytes);
			}

			$walked = $this->newSubject()->walkEveryFile(['directory'=>$directory . '/']);

			$this->assertSame([
				['path'=>$directory . '/.hidden', 'size'=>0],
				['path'=>$directory . '/a/NO-EXTENSION', 'size'=>0],
				['path'=>$directory . '/a/b/one.jpg', 'size'=>1],
				['path'=>$directory . '/z.TXT', 'size'=>4],
			], $walked['files']);
			$this->assertSame([], $walked['unreadable']);

			$this->assertSame([$directory . '/absent'], $this->newSubject()->walkEveryFile(['directory'=>$directory . '/absent'])['unreadable']);
		}

		public function testPictureName() {
			$subject = $this->newSubject();

			foreach(['/i/7-a.gif', '/i/7-a-icon.gif', '/i/7-a-standard.JPG', '/i/7-a'] as $path) {
				$this->assertSame('/i/7-a', $subject->pictureName(['path'=>$path]));
			}

			$this->assertSame('/i/7810--APC.GIF', $subject->pictureName(['path'=>'/i/7810--APC.GIF-icon.gif']));
			$this->assertSame('/i/my-icon-set', $subject->pictureName(['path'=>'/i/my-icon-set.gif']));
			$this->assertNotSame($subject->pictureName(['path'=>'/i/a.gif']), $subject->pictureName(['path'=>'/j/a.jpg']));
		}
	}

?>
