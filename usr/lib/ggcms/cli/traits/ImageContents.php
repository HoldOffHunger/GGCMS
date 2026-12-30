<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		What a file holds, whatever its name says.

		Every image format opens with a signature, so the kind is read from the
		first few kilobytes and never from the extension.  Where a format also
		says where it ends, the ending is checked too, by walking from block to
		block and seeking over what lies between: a picture cut short by an
		interrupted upload has a perfect opening and no end.  An opening and an
		ending with no picture between them isn't whole either, so each walk
		also asks for the format's header and for picture data of some length.

		Nothing here decodes a pixel, and nothing here writes.  A file whose
		structure is whole and whose pixels are scrambled passes; for that, ask
		identify, through `scan_images.php --check=dimensions`.

		There is no database here, so the tests can load it (see ImageRows for
		why that split matters).
	*/

	trait ImageContents {
			// Kinds
			// -----------------------------------------------

			/*
				The extensions each kind may properly carry.  An APNG is a PNG
				by its contents.
			*/

		public function extensionsByKind() {
			return [
				'jpeg'=>['jpg', 'jpeg', 'jfif', 'jpe', 'pjp', 'pjpeg'],
				'png'=>['png', 'apng'],
				'gif'=>['gif'],
				'webp'=>['webp'],
				'svg'=>['svg'],
				'bmp'=>['bmp'],
				'tiff'=>['tif', 'tiff'],
				'ico'=>['ico', 'cur'],
				'avif'=>['avif'],
				'heic'=>['heic', 'heif'],
			];
		}

			// imageKind()
			// Tests: ImageContentsTest::testImageKind()
			// Test file: tests/cli/traits/ImageContentsTest.php
			/*
				The kind of image these opening bytes belong to, or an empty
				string.  BMP and ICO have short signatures that ordinary text
				or data could carry, so each needs a second field to agree.
			*/

		public function imageKind($args) {
			$head = $args['head'];

			if(str_starts_with($head, "\xFF\xD8\xFF")) {
				return 'jpeg';
			}

			if(str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
				return 'png';
			}

			if(str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a')) {
				return 'gif';
			}

			if(str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') {
				return 'webp';
			}

			if(str_starts_with($head, "II*\0") || str_starts_with($head, "MM\0*")) {
				return 'tiff';
			}

			if(str_starts_with($head, 'BM') && strlen($head) >= 18) {
				if(in_array(unpack('V', $head, 14)[1], [12, 40, 52, 56, 64, 108, 124], TRUE)) {
					return 'bmp';
				}
			}

			if((str_starts_with($head, "\0\0\1\0") || str_starts_with($head, "\0\0\2\0")) && strlen($head) >= 22) {
				if(unpack('v', $head, 4)[1] > 0 && $head[9] === "\0") {
					return 'ico';
				}
			}

			if(substr($head, 4, 4) === 'ftyp') {
				$brands = str_split(substr($head, 8, max(0, unpack('N', $head)[1] - 8)), 4);

				if(array_intersect(['avif', 'avis'], $brands)) {
					return 'avif';
				}

				if(array_intersect(['heic', 'heix', 'heim', 'heis', 'mif1'], $brands)) {
					return 'heic';
				}
			}

				/*
					SVG only where svg is the root element.  A saved web page
					with a drawing somewhere inside it is a web page.
				*/

			$prologue = '(?:\s+|<\?.*?\?>|<!--.*?-->|<!DOCTYPE\s+svg\b[^\[>]*(?:\[.*?\]\s*)?>)*+';

			if(preg_match('/^(?:\xEF\xBB\xBF)?' . $prologue . '<(?:[a-z0-9_-]+:)?svg[\s>\/]/is', $head)) {
				return 'svg';
			}

			return '';
		}

			// inspectImageFile()
			// Tests: ImageContentsTest::testInspectImageFile(), ImageContentsTest::testInspectImageFileWantsAPicture()
			// Test file: tests/cli/traits/ImageContentsTest.php
			/*
				One file's kind, whether its picture and its ending are there,
				and for a GIF its frames.  whole is NULL where the format's ending isn't checked.
				Returns FALSE for a file that can't be read, which is a
				different thing from a file that isn't an image.

				With 'ending'=>FALSE only the opening is read, except that a
				GIF is always walked: its frames can't be counted any other way.
			*/

		public function inspectImageFile($args) {
			$path = $args['path'];
			$size = $args['size'];

			$handle = @fopen($path, 'rb');

			if(!$handle) {
				return FALSE;
			}

			$head = fread($handle, 4096);

			if($head === FALSE) {
				fclose($handle);

				return FALSE;
			}

				// An SVG may carry a long comment or DTD before its root element.
			if($size > 4096 && preg_match('/^(?:\xEF\xBB\xBF)?\s*</', $head)) {
				$head .= (string)stream_get_contents($handle, 61440);
			}

			$kind = $this->imageKind(['head'=>$head]);

			$inspected = ['kind'=>$kind, 'whole'=>NULL, 'frames'=>0, 'alike'=>FALSE];

			if($kind === 'gif') {
				$inspected = array_merge($inspected, $this->walkGIF(['handle'=>$handle]));
			} else if($args['ending'] && $kind === 'jpeg') {
				$inspected['whole'] = $this->isWholeJPEG(['handle'=>$handle, 'size'=>$size]);
			} else if($args['ending'] && $kind === 'png') {
				$inspected['whole'] = $this->isWholePNG(['handle'=>$handle, 'size'=>$size]);
			} else if($args['ending'] && $kind === 'webp') {
				$inspected['whole'] = $this->isWholeWebP(['handle'=>$handle, 'size'=>$size]);
			}

			fclose($handle);

			return $inspected;
		}

			// Endings
			// -----------------------------------------------

			/*
				A JPEG's headers are length-prefixed, so they are stepped over
				until the picture data begins.  The end marker is only looked
				for after that point, because a camera's embedded thumbnail is
				a whole JPEG with an end marker of its own.  A frame header,
				which gives the picture its size, has to come before the data.

				It is nearly always in the last few bytes.  Phones append video
				and maps after it, though, so a file without one in its last
				64 KB is read from the start of its picture data.
			*/

		public function isWholeJPEG($args) {
			$handle = $args['handle'];
			$size = $args['size'];

			$offset = 2;
			$framed = FALSE;

			while(TRUE) {
				fseek($handle, $offset);
				$marker = (string)fread($handle, 4);

				if(strlen($marker) < 4) {
					return FALSE;
				}

				$code = ord($marker[1]);

				if($marker[0] !== "\xFF" || $code === 0x00) {
						// Stray bytes between headers; decoders skip them.
					$offset = $this->nextJPEGMarker(['handle'=>$handle, 'offset'=>$offset + 1]);

					if($offset === FALSE) {
						return FALSE;
					}

					continue;
				}

				if($code === 0xFF) {
					$offset++;

					continue;
				}

				if($code === 0xD9) {
					return FALSE;
				}

				if($code === 0x01 || ($code >= 0xD0 && $code <= 0xD8)) {
					$offset += 2;

					continue;
				}

				if($code >= 0xC0 && $code <= 0xCF && !in_array($code, [0xC4, 0xC8, 0xCC], TRUE)) {
						// Precision, height, width, components.  A height of 0 is allowed: it may be given after the scan.
					$frame = (string)fread($handle, 6);
					$framed = strlen($frame) === 6 && unpack('n', $frame, 3)[1] > 0 && $frame[5] !== "\0";
				}

				$offset += 2 + unpack('n', $marker, 2)[1];

				if($code === 0xDA) {
					break;
				}
			}

			fseek($handle, $offset);

			if(!$framed || fread($handle, 2) === "\xFF\xD9") {
				return FALSE;
			}

			$tail = max($offset, $size - 65536);

			fseek($handle, $tail);

			if(str_contains((string)stream_get_contents($handle), "\xFF\xD9")) {
				return TRUE;
			}

			fseek($handle, $offset);
			$carried = '';

			while($offset < $tail && !feof($handle)) {
				$chunk = (string)fread($handle, 1048576);

				if(str_contains($carried . $chunk, "\xFF\xD9")) {
					return TRUE;
				}

				$carried = substr($chunk, -1);
				$offset += strlen($chunk);
			}

			return FALSE;
		}

			// The offset of the next 0xFF, or FALSE when there are none left.
		public function nextJPEGMarker($args) {
			$handle = $args['handle'];
			$offset = $args['offset'];

			fseek($handle, $offset);

			while(($bytes = (string)fread($handle, 65536)) !== '') {
				$found = strpos($bytes, "\xFF");

				if($found !== FALSE) {
					return $offset + $found;
				}

				$offset += strlen($bytes);
			}

			return FALSE;
		}

			/*
				A PNG is a chain of length-prefixed chunks: IHDR first, IDAT
				holding the picture, and IEND, which is empty and so always the
				same twelve bytes.  Bytes after IEND are let be, as decoders do
				and as a JPEG's are above.
			*/

		public function isWholePNG($args) {
			$handle = $args['handle'];
			$size = $args['size'];

			fseek($handle, 8);
			$header = (string)fread($handle, 16);

			if(strlen($header) < 16 || !str_starts_with($header, "\0\0\0\x0DIHDR")) {
				return FALSE;
			}

			$dimensions = unpack('Nwidth/Nheight', $header, 8);

			if(!$dimensions['width'] || !$dimensions['height']) {
				return FALSE;
			}

			$offset = 8 + 12 + 13;
			$pictured = FALSE;

			while($offset + 12 <= $size) {
				fseek($handle, $offset);
				$chunk = (string)fread($handle, 12);

				if(strlen($chunk) < 12) {
					return FALSE;
				}

				$type = substr($chunk, 4, 4);
				$length = unpack('N', $chunk)[1];

				if($type === 'IEND') {
					return $pictured && $chunk === "\0\0\0\0IEND\xAE\x42\x60\x82";
				}

				if(!ctype_alpha($type)) {
						// Not a chunk: an upload that reserved the space and never filled it.
					return FALSE;
				}

				if($type === 'IDAT' && $length > 0) {
					$pictured = TRUE;
				}

				$offset += 12 + $length;
			}

			return FALSE;
		}

			/*
				A WebP says how long it is, then holds a chain of chunks padded
				to an even length.  One must be a picture that is longer than its
				own header and lies inside the length the file gives.  An
				animation keeps its pictures inside its frames, each a chain of
				chunks again.
			*/

		public function isWholeWebP($args) {
			$handle = $args['handle'];
			$size = $args['size'];

			fseek($handle, 4);
			$end = 8 + unpack('V', (string)fread($handle, 4))[1];

			if($end > $size) {
				return FALSE;
			}

			return $this->webPHoldsPicture(['handle'=>$handle, 'offset'=>12, 'end'=>$end, 'framed'=>FALSE]);
		}

			// Whether the chunks between two offsets hold a picture.  FALSE for a chain that breaks before it reaches one.
		public function webPHoldsPicture($args) {
			$handle = $args['handle'];
			$offset = $args['offset'];
			$end = $args['end'];

			$header_bytes = ['VP8 '=>10, 'VP8L'=>5];

			while($offset + 8 <= $end) {
				fseek($handle, $offset);
				$chunk = (string)fread($handle, 8);

				if(strlen($chunk) < 8) {
					return FALSE;
				}

				$type = substr($chunk, 0, 4);
				$length = unpack('V', $chunk, 4)[1];

				if($offset + 8 + $length > $end) {
					return FALSE;
				}

				if($length > ($header_bytes[$type] ?? INF)) {
					return TRUE;
				}

				if($type === 'ANMF' && !$args['framed'] && $length > 16) {
						// The frame's own sixteen bytes give its place, size and time.
					if($this->webPHoldsPicture(['handle'=>$handle, 'offset'=>$offset + 8 + 16, 'end'=>$offset + 8 + $length, 'framed'=>TRUE])) {
						return TRUE;
					}
				}

				$offset += 8 + $length + $length % 2;
			}

			return FALSE;
		}

			// walkGIF()
			// Tests: ImageContentsTest::testWalkGIF()
			// Test file: tests/cli/traits/ImageContentsTest.php
			/*
				Counts a GIF's frames by walking its blocks.  A loop extension
				is not the evidence: plenty of still GIFs carry one, and two
				frames without one still play once.

				alike means every frame is the same, byte for byte, so the file
				is animated by its structure and still to look at.

				Some encoders leave off the final semicolon and every browser
				forgives it, so a file that stops cleanly between blocks is
				whole.  One that stops inside a block, or trails off into bytes
				that aren't blocks, is not.  Nor is one whose every frame is
				empty.
			*/

		public function walkGIF($args) {
			$handle = $args['handle'];

			$frames = 0;
			$read = 0;
			$pictured = FALSE;
			$pictures = [];

			$result = function($whole) use(&$frames, &$read, &$pictures) {
				return [
					'whole'=>$whole,
					'frames'=>$frames,
					'alike'=>$read > 1 && $read === $frames && count($pictures) === 1,
				];
			};

			fseek($handle, 6);
			$screen = (string)fread($handle, 7);

			if(strlen($screen) < 7) {
				return $result(FALSE);
			}

			fseek($handle, $this->gifColourTableBytes(['packed'=>ord($screen[4])]), SEEK_CUR);

			$stray = FALSE;

			while(TRUE) {
				$introducer = (string)fread($handle, 1);

				if($introducer === '') {
					return $result($pictured && !$stray);
				}

				if($introducer === ';') {
					return $result($pictured);
				}

				if($introducer === "\0") {
						// A stray terminator, harmless if a real block follows.
					$stray = TRUE;

					continue;
				}

				$stray = FALSE;

				if($introducer === '!') {
					fread($handle, 1);

					if($this->readGIFSubBlocks(['handle'=>$handle]) === FALSE) {
						return $result(FALSE);
					}

					continue;
				}

				if($introducer !== ',') {
					return $result(FALSE);
				}

				$frames++;
				$descriptor = (string)fread($handle, 9);

				if(strlen($descriptor) < 9) {
					return $result(FALSE);
				}

				$table_bytes = $this->gifColourTableBytes(['packed'=>ord($descriptor[8])]);
				$opening = (string)fread($handle, $table_bytes + 1);
				$picture = $this->readGIFSubBlocks(['handle'=>$handle]);

				if($picture === FALSE) {
					return $result(FALSE);
				}

				$read++;
				$pictured = $pictured || $picture !== md5('');
				$pictures[md5($descriptor . $opening . $picture)] = TRUE;
			}
		}

		public function gifColourTableBytes($args) {
			$packed = $args['packed'];

			return ($packed & 0x80) ? 3 * (2 << ($packed & 0x07)) : 0;
		}

			// A digest of a run of sub-blocks, or FALSE when the file ends inside it.
		public function readGIFSubBlocks($args) {
			$handle = $args['handle'];
			$digest = hash_init('md5');

			while(TRUE) {
				$length = (string)fread($handle, 1);

				if($length === '') {
					return FALSE;
				}

				if($length === "\0") {
					return hash_final($digest);
				}

				$block = (string)fread($handle, ord($length));

				if(strlen($block) < ord($length)) {
					return FALSE;
				}

				hash_update($digest, $block);
			}
		}

			// Every file
			// -----------------------------------------------

			// walkEveryFile()
			// Tests: ImageContentsTest::testWalkEveryFile()
			// Test file: tests/cli/traits/ImageContentsTest.php
			/*
				Every file under a directory, not only those named like images:
				ImageFiles::walkImageFiles() picks by extension, and a file
				with the wrong name or none is the kind this looks for.

				A folder that can't be opened is returned rather than skipped,
				so a report never calls a tree clean that it didn't see.  Links
				to folders aren't followed; one could lead back up the tree.
			*/

		public function walkEveryFile($args) {
			$waiting = [rtrim($args['directory'], '/')];
			$files = [];
			$unreadable = [];

			while($waiting) {
				$directory = array_pop($waiting);
				$names = @scandir($directory);

				if($names === FALSE) {
					$unreadable[] = $directory;

					continue;
				}

				foreach($names as $name) {
					if($name === '.' || $name === '..') {
						continue;
					}

					$path = $directory . '/' . $name;

					if(is_file($path)) {
						$files[] = ['path'=>$path, 'size'=>filesize($path)];
					} else if(is_dir($path) && !is_link($path)) {
						$waiting[] = $path;
					}
				}
			}

			usort($files, function($first, $second) {
				return strcmp($first['path'], $second['path']);
			});

			return ['files'=>$files, 'unreadable'=>$unreadable];
		}

			// pictureName()
			// Tests: ImageContentsTest::testPictureName()
			// Test file: tests/cli/traits/ImageContentsTest.php
			/*
				The picture a file belongs to: its folder and name without the
				extension or the -icon or -standard its variants carry.  A GIF
				original with a JPEG thumbnail has a JPEG beside it.
			*/

		public function pictureName($args) {
			$path = $args['path'];
			$name = basename($path);
			$dot = strrpos($name, '.');

			if($dot) {
				$name = substr($name, 0, $dot);
			}

			return dirname($path) . '/' . preg_replace('/-(?:icon|standard)$/D', '', $name);
		}
	}

?>
