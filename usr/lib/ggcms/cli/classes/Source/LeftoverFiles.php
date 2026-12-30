<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Test, experiment and scratch files left where they'd be served or
		loaded (J-295).  Ben's old note: "Debugging Engine: Hunt Down Files
		w/ the word "Test" in them ("Experiment", "Beta", etc.)".

		A file is named when a word in its name is one of WORDS (test.php,
		old-header.php, scratch_2.js), its extension says it's a copy
		(.bak, .orig), or its first lines say so ("experimental", "scratch",
		"do not deploy").  Words are whole words, split at punctuation and
		at camelCase and after an acronym (XMLTest), so "holdoffhunger" isn't
		"old" and "latest" isn't "test".  tests/, vendor/ and the generated trees (src/data, css/build,
		the page cache) aren't searched;
		knownFiles() names the real files whose names only sound like it.

		Read only: it names files, and never moves or deletes one.
	*/

	class LeftoverFiles {
			// Not 'backup', 'copy' or 'temp': GGCMS has real backup tools, a copy-paste check and a temp-dir status page
		public const WORDS = ['test', 'tests', 'testing', 'experiment', 'experiments', 'experimental', 'beta', 'scratch', 'old', 'bak', 'tmp', 'draft', 'sandbox', 'junk', 'unused', 'deprecated'];
		public const CODE_EXTENSIONS = ['php', 'js', 'css', 'html', 'htm', 'sh', 'py', 'conf', 'ini', 'json', 'sql'];
		public const EXTENSIONS = ['bak', 'old', 'orig', 'tmp', 'temp', 'swp', 'save'];
		public const SKIP_DIRECTORIES = ['.git', 'tests', 'vendor', 'node_modules', '_cache'];
			// The generated trees, by where they are: a folder named data or build elsewhere
			// can hold loaded code (src/modules/html/data/ does), so it's searched (J-295's retest)
		public const SKIP_PATHS = ['/src/data', '/css/build'];
		public const FIRST_LINES = 6;

			// Real files whose names only sound like leftovers, each with why
		public function knownFiles() {
			return [
				['pattern'=>'#/cli/classes/Source/LeftoverFiles\.php$#', 'reason'=>'this tool, whose comments name the words it looks for'],
				['pattern'=>'#/etc/nginx/sites-available/ggcms-test\.conf$#', 'reason'=>'the page-cache test server block on port 8090, kept on purpose'],
				['pattern'=>'#/cli/traits/DBTest\.php$#', 'reason'=>'the MySQL connection check, a trait the database scripts use'],
			];
		}

		public function findings($args) {
			$findings = [];

			foreach($args['roots'] as $root) {
				if(!is_dir($root)) {
					continue;
				}

				$directories = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
				$filter = new RecursiveCallbackFilterIterator($directories, function($file) {
					return !($file->isDir() && $this->isSkipped(['path'=>str_replace('\\', '/', $file->getPathname())]));
				});

				foreach(new RecursiveIteratorIterator($filter) as $file) {
					if(!$file->isFile() || $file->isLink()) {
						continue;
					}
					$path = str_replace('\\', '/', $file->getPathname());
					if($this->isKnown(['path'=>$path])) {
						continue;
					}
					$reason = $this->reason(['path'=>$path]);
					if($reason !== '') {
						$findings[] = ['path'=>$path, 'reason'=>$reason];
					}
				}
			}

			usort($findings, fn($a, $b) => strcmp($a['path'], $b['path']));

			return $findings;
		}

		public function reason($args) {
			$name = basename($args['path']);

			if(str_ends_with($name, '~')) {
				return 'an editor\'s backup copy';
			}

			$extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
			if(in_array($extension, self::EXTENSIONS, TRUE)) {
				return 'a .' . $extension . ' copy';
			}

				// Names are checked on code only: an image called "testing-the-technology" is content
			if(!in_array($extension, self::CODE_EXTENSIONS, TRUE)) {
				return '';
			}

			if(preg_match('/(^|[^a-z])(working copy|copy of)([^a-z]|$)|[ _-]copy( ?\(\d+\))?$/i', pathinfo($name, PATHINFO_FILENAME), $match)) {
				return 'its name says "' . strtolower(trim($match[2] !== '' ? $match[2] : 'copy')) . '"';
			}

			$word = $this->leftoverWord(['name'=>pathinfo($name, PATHINFO_FILENAME)]);
			if($word !== '') {
				return 'its name says "' . $word . '"';
			}

			$said = $this->firstLinesSay(['path'=>$args['path']]);
			if($said !== '') {
				return 'its first lines say "' . $said . '"';
			}

			return '';
		}

		public function leftoverWord($args) {
				// camelCase, then an acronym before a word: XMLTest is "XML Test" (Lola's retest)
			$spaced = preg_replace(['/([a-z0-9])([A-Z])/', '/([A-Z])([A-Z][a-z])/'], '$1 $2', $args['name']);
			foreach(preg_split('/[^A-Za-z]+/', strtolower($spaced), -1, PREG_SPLIT_NO_EMPTY) as $word) {
				if(in_array($word, self::WORDS, TRUE)) {
					return $word;
				}
			}

			return '';
		}

		public function firstLinesSay($args) {
			$handle = @fopen($args['path'], 'r');
			if(!$handle) {
				return '';
			}

			$head = '';
			for($line = 0; $line < self::FIRST_LINES && !feof($handle); $line++) {
				$head .= fgets($handle, 400);
			}
			fclose($handle);

			if(preg_match('/\b(experimental|experiment|scratch (file|pad|script|copy)|throwaway|test (file|page|script)(?!s?:)|do not deploy|delete me|temporary (file|page|script))\b/i', $head, $match)) {
				return strtolower($match[1]);
			}

			return '';
		}

		public function isSkipped($args) {
			if(in_array(basename($args['path']), self::SKIP_DIRECTORIES, TRUE)) {
				return TRUE;
			}

			foreach(self::SKIP_PATHS as $skipped) {
				if(str_ends_with($args['path'], $skipped)) {
					return TRUE;
				}
			}

			return FALSE;
		}

		public function isKnown($args) {
			foreach($this->knownFiles() as $known) {
				if(preg_match($known['pattern'], $args['path'])) {
					return TRUE;
				}
			}

			return FALSE;
		}
	}

?>
