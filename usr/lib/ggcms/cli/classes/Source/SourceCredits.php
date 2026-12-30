<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The open-source code GGCMS ships, with versions and licences, for a
		credits page (J-295).  Ben's old notes: "List Open Source Tech:
		Package Versions" and "Open Source Techs ... on BCE Credits Page".

		Four sources, each read the way it states itself:

		  composer   every composer.lock's packages, with their declared
		             licences.  The repository root's lock is the test
		             tooling ("dev"); dep/composer.lock ships.
		  bundled    each folder under dep/ that isn't composer's, from the
		             banner comment of its PHP files ("Version: 1.81",
		             "License: LGPL", FPDF_VERSION)
		  script     JavaScript under the document root whose opening
		             comment names a copyright, a licence or a version.
		             Our own scripts carry none of these.
		  font       each OFL-*.txt beside the web fonts

		A version or licence the code doesn't state is left blank rather
		than guessed.  Read only.
	*/

	class SourceCredits {
		public const BANNER_BYTES = 1500;

		public function credits($args) {
			$root = rtrim($args['root'], '/');
			$credits = array_merge(
				$this->composerPackages(['root'=>$root]),
				$this->bundledLibraries(['dep'=>$root . '/usr/lib/ggcms/dep']),
				$this->scripts(['folder'=>$root . '/var/www/html/javascript', 'root'=>$root]),
				$this->fonts(['folder'=>$root . '/var/www/html/fonts', 'root'=>$root])
			);

			usort($credits, fn($a, $b) => [$a['kind'], strtolower($a['name'])] <=> [$b['kind'], strtolower($b['name'])]);

			return $credits;
		}

			// composer
			// -----------------------------------------------

		public function composerPackages($args) {
			$credits = [];

			foreach(['composer.lock'=>'dev', 'usr/lib/ggcms/dep/composer.lock'=>'ships'] as $lock => $use) {
				$path = $args['root'] . '/' . $lock;
				$data = is_file($path) ? json_decode(file_get_contents($path), TRUE) : NULL;
				if(!is_array($data)) {
					continue;
				}

				foreach(['packages'=>$use, 'packages-dev'=>'dev'] as $key => $packageUse) {
					foreach($data[$key] ?? [] as $package) {
						$credits[] = [
							'kind'=>'composer',
							'name'=>$package['name'],
							'version'=>ltrim((string)($package['version'] ?? ''), 'v'),
							'licence'=>implode(', ', (array)($package['license'] ?? [])),
							'use'=>$packageUse,
							'where'=>$lock,
						];
					}
				}
			}

			return $credits;
		}

			// dep/ folders that composer doesn't manage
			// -----------------------------------------------

		public function bundledLibraries($args) {
			$credits = [];
			if(!is_dir($args['dep'])) {
				return $credits;
			}

			foreach(scandir($args['dep']) as $folder) {
				$path = $args['dep'] . '/' . $folder;
				if($folder[0] === '.' || $folder === 'vendor' || !is_dir($path)) {
					continue;
				}

				$found = ['version'=>'', 'licence'=>'', 'copyright'=>''];
				foreach(glob($path . '/*.{php,txt}', GLOB_BRACE) as $file) {
					$banner = $this->bannerFacts(['text'=>(string)file_get_contents($file, FALSE, NULL, 0, self::BANNER_BYTES)]);
					foreach($found as $key => $value) {
						if($value === '' && $banner[$key] !== '') {
							$found[$key] = $banner[$key];
						}
					}
				}

				$credits[] = [
					'kind'=>'bundled',
					'name'=>$folder,
					'version'=>$found['version'],
					'licence'=>$found['licence'],
					'use'=>'ships',
					'where'=>'usr/lib/ggcms/dep/' . $folder,
				];
			}

			return $credits;
		}

			// JavaScript with a banner
			// -----------------------------------------------

		public function scripts($args) {
			$credits = [];
			if(!is_dir($args['folder'])) {
				return $credits;
			}

			$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($args['folder'], FilesystemIterator::SKIP_DOTS));
			foreach($files as $file) {
				if(!$file->isFile() || strtolower($file->getExtension()) !== 'js') {
					continue;
				}

				$head = (string)file_get_contents($file->getPathname(), FALSE, NULL, 0, self::BANNER_BYTES);
					// The comments before the first line of code: /* */ blocks and // lines (jQueryRotate opens with "// VERSION: 2.3")
				if(!preg_match('#^\s*((?://[^\n]*\n\s*|/\*.*?\*/\s*)+)#s', $head, $comment)) {
					continue;		# no opening comment: one of ours
				}

				$facts = $this->bannerFacts(['text'=>$comment[1]]);
				if($facts['version'] === '' && $facts['licence'] === '' && $facts['copyright'] === '') {
					continue;
				}

				$credits[] = [
					'kind'=>'script',
					'name'=>$this->bannerName(['comment'=>$comment[1], 'fallback'=>$file->getFilename()]),
					'version'=>$facts['version'],
					'licence'=>$facts['licence'],
					'use'=>'ships',
					'where'=>substr(str_replace('\\', '/', $file->getPathname()), strlen($args['root']) + 1),
				];
			}

			return $credits;
		}

			// Web fonts
			// -----------------------------------------------

		public function fonts($args) {
			$credits = [];

			foreach(glob($args['folder'] . '/OFL-*.txt') ?: [] as $file) {
				$credits[] = [
					'kind'=>'font',
					'name'=>substr(basename($file, '.txt'), 4),
					'version'=>'',
					'licence'=>'OFL-1.1',
					'use'=>'ships',
					'where'=>substr($file, strlen($args['root']) + 1),
				];
			}

			return $credits;
		}

			// Reading a banner
			// -----------------------------------------------

		public function bannerFacts($args) {
			$text = $args['text'];
			$facts = ['version'=>'', 'licence'=>'', 'copyright'=>''];

			if(preg_match('/define\(\s*[\'"][A-Z_]*VERSION[\'"]\s*,\s*[\'"]v?(\d+(?:\.\d+)+)[\'"]/', $text, $match)
				|| preg_match('/\bVersion:?\s*v?(\d+(?:\.\d+)+)\b/i', $text, $match)
				|| preg_match('/(?:^|[\s!*])v(\d+(?:\.\d+)+)\b/', $text, $match)
				|| preg_match('/@version\s+v?(\d+(?:\.\d+)+)/i', $text, $match)) {
				$facts['version'] = $match[1];
			}

			if(stripos($text, 'jquery.org/license') !== FALSE) {
				$facts['licence'] = 'MIT';		# jQuery's banners link their licence rather than name it
			} else if(preg_match('/\b(MIT|LGPL(?:[ -]?v?\d(?:\.\d)?)?|GPL(?:[ -]?v?\d(?:\.\d)?)?|BSD(?:-\d-Clause)?|Apache(?: License)?,? (?:Version )?2\.0|ISC|OFL|public domain)\b/i', $text, $match)) {
				$facts['licence'] = $match[1];
			}

			if(preg_match('/(?:Copyright|\(c\)|©)\s*(?:\(c\)\s*)?([^\n*|]{3,80})/i', $text, $match)) {
				$facts['copyright'] = trim($match[1]);
			}

			return $facts;
		}

		public function bannerName($args) {
			foreach(preg_split('/\R/', $args['comment']) as $line) {
				$line = trim(preg_replace('/^[\s*!\/]+/', '', $line));
				if($line === '' || preg_match('/^(copyright|\(c\)|https?:|@|licen[cs]ed|released|version|made by|website)/i', $line)) {
					continue;
				}
				$line = preg_replace('/\s*[|(].*$/', '', $line);		# "jQuery v2.1.4 | (c) ..." keeps "jQuery v2.1.4"
				$line = preg_replace('/\s+v?\d+(?:\.\d+)+.*$/', '', $line);
				$line = rtrim($line, " -:\t");
				if($line !== '') {
					return mb_substr($line, 0, 60);
				}
			}

			return $args['fallback'];
		}
	}

?>
