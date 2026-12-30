<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class Image extends AbstractBaseFormat {
		public $handler;
		
		public function __construct($args) {
			$this->handler = $args['handler'];
		}
		
		public function HTMLEntities() {
			return FALSE;
		}
		
			// Display Image
			// -----------------------------------------------
		
		public function Display() {
			#return false;
		#die('huh' . $this->handler->domain->primary_domain_lowercased);
				#if($this->handler->domain->primary_domain_lowercased == 'wordweight.com') {
				#	die('soy!');
				#}
		#	$this->SetFileNameDisplay();
		#	$this->HandleHTTPHeaders();
			
		#	$source_file_location = $this->SetSourceFileLocation();
		#	$pdf_file_location = $this->SetOutputFileLocation();
			
		#	print("BT: Source????" . $source_file_location . "|");
			
			$image = $this->ImageRequest(['requesturi'=>$_SERVER['REQUEST_URI']]);
			
			if(!$image) {
				return FALSE;
			}
			
			if(isset($image['redirect'])) {
				header('Location: ' . $image['redirect'], TRUE, 301);
				return TRUE;
			}
			
			header($_SERVER['SERVER_PROTOCOL'] . ' 200 OK');
			header('Content-Disposition: inline; filename="' . ggattr(addcslashes($image['filename'], '"\\')) . '"');
			header('Content-Type: ' . $image['mimetype']);
			header('X-Content-Type-Options: nosniff');
			
			return readfile($image['location']);
		}
			
			// ImageRequest()
			// Tests: ImageTest::testImageRequest()
			// Test file: tests/src/classes/Format/ImageTest.php
			/*
				Which file a request under /image/ names, and what it is served
				as -- or FALSE, when the request ends in the image 404.
				
				It read the extension from the whole REQUEST_URI, so photo.jpg?x
				was "jpg?x" and came back an empty 200.  It served whatever the
				MIME table knew, which is text/html for .html and .php and
				image/svg+xml for .svg: an upload named that became a page, or a
				script, on the site's own domain.  And the table had never heard
				of .webp or .jfif, so the 410 of those on the sites on 27
				September 2026 all came back empty.  Only the path is read now,
				and only an image type on ServableImageTypes() is served.
			
				The name is read as written first, so a + in it is a +:
				urldecode() alone made 7194-02+(843).jfif a space, and the file
				could never be found (1,045 hits on revoltlib in December, J-696).
				Then as a form writes it, + for a space, which links to files with
				spaces in their names still use.
			
				And a name the image's row has since outgrown is redirected, not
				404'd.  On 7 September ImageFilenameRepairer gave 51 revoltlib rows
				the "<Entryid>-" prefix their files had always carried, but copies
				of the pages from before then still ask for the bare names --
				42,714 times on revoltlib in December.  Only when the folder holds
				exactly one file that is that name with a number and a dash in
				front, which is the repairer's rename and nothing else.
			*/
		
		public function ImageRequest($args) {
			$path = (string)parse_url((string)$args['requesturi'], PHP_URL_PATH);
			$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
			
			$servable = $this->ServableImageTypes();
			
			if(!isset($servable[$extension])) {
				return FALSE;
			}
			
			$site_directory = GGCMS_DATA_DIR . $this->handler->domain->primary_domain_lowercased . '/www';
			
			foreach([rawurldecode($path), urldecode($path)] as $decoded) {
				if(is_file($site_directory . $decoded)) {
					return [
						'location'=>$site_directory . $decoded,
						'mimetype'=>$servable[$extension],
						'filename'=>basename($decoded),
					];
				}
			}
			
			return $this->RenamedImageRedirect(['sitedirectory'=>$site_directory, 'path'=>rawurldecode($path)]);
		}
			
			// RenamedImageRedirect()
			// Tests: ImageTest::testABareNameRedirectsToItsPrefixedFile()
			// Test file: tests/src/classes/Format/ImageTest.php
			
		public function RenamedImageRedirect($args) {
			$folder = dirname($args['path']);
			$name = basename($args['path']);
			
			if(strpos($folder, '/image/') !== 0 || strpos($folder, '..') !== FALSE || !is_dir($args['sitedirectory'] . $folder)) {
				return FALSE;
			}
			
			$renamed = [];
			
			foreach(scandir($args['sitedirectory'] . $folder) as $file) {
				if(preg_match('/^[0-9]+-/', $file) && substr($file, strlen(strtok($file, '-')) + 1) === $name) {
					$renamed[] = $file;
				}
			}
			
			if(count($renamed) !== 1) {
				return FALSE;
			}
			
			return [
				'redirect'=>implode('/', array_map('rawurlencode', explode('/', $folder))) . '/' . rawurlencode($renamed[0]),
			];
		}
			
			/*
				Raster images and nothing that can carry a script.  Not SVG:
				it is XML, and can.  Every SVG on the sites is a top-level icon,
				served by HandlerFiles::handleSrvLocalFiles(), not an upload.
			*/
		
		public function ServableImageTypes() {
			return [
				'apng'=>'image/apng',
				'avif'=>'image/avif',
				'bmp'=>'image/bmp',
				'cur'=>'image/x-icon',
				'gif'=>'image/gif',
				'ico'=>'image/vnd.microsoft.icon',
				'jfif'=>'image/jpeg',
				'jpe'=>'image/jpeg',
				'jpeg'=>'image/jpeg',
				'jpg'=>'image/jpeg',
				'pjp'=>'image/jpeg',
				'pjpeg'=>'image/jpeg',
				'png'=>'image/png',
				'tif'=>'image/tiff',
				'tiff'=>'image/tiff',
				'webp'=>'image/webp',
			];
		}
		
		public function Construct_Requires() {
			return TRUE;
		}
	}
	
?>