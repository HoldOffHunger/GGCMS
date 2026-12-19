<?php

	/*
		What on a host differs from git (J-295).  Ben's old note: "Compare
		Code --> Offline versus Online Files".

		bin/deploy.sh pulls /opt/ggcms and /opt/ggcms-config and copies each
		onto the host in that order: the configuration repository's files
		land over the engine's.  So the files the host should hold under
		/usr/lib/ggcms, /etc/ggcms and /var/www/html are the two checkouts'
		tracked files laid over each other, and this compares the host with
		that, by git's own blob hash, so nothing in the checkouts is read.

		Reported, in four groups:

		  changed   on the host and in git, with different content
		  missing   in git, not on the host
		  extra     on the host, in neither repository, and not something
		            the host makes for itself (the page cache, stylesheet
		            builds, secrets: extraAllowed())
		  local     uncommitted changes inside a checkout itself, which a
		            git pull --ff-only would refuse to go past

		Read only: it reports, and never changes or deletes a file.
	*/

	class SourceDrift {
		public const TARGETS = ['usr/lib/ggcms', 'etc/ggcms', 'var/www/html'];
		public const GROUPS = ['changed', 'missing', 'extra', 'local'];

			// The host makes these itself, or keeps them out of git on purpose
		public function extraAllowed() {
			return [
				['pattern'=>'#^var/www/html/_cache/#', 'reason'=>'the page cache (PageCache.md)'],
				['pattern'=>'#^var/www/html/css/build/#', 'reason'=>'stylesheet builds, made on the host (Styling.md)'],
				['pattern'=>'#^usr/lib/ggcms/src/data(/|$)#', 'reason'=>'a link to the data volume (Operations.md)'],
				['pattern'=>'#^etc/ggcms/(.+/)?secrets/#', 'reason'=>'secrets, never in git'],
				['pattern'=>'#(^|/)php\.ini$#', 'reason'=>'holds the database credentials'],
			];
		}

			// Entry Point
			// -----------------------------------------------

		public function report($args) {
			$root = rtrim($args['root'], '/');
			$expected = $this->expectedFiles(['checkouts'=>$args['checkouts']]);
			$groups = array_fill_keys(self::GROUPS, []);

			foreach($expected as $path => $blob) {
				$deployed = $root . '/' . $path;
				if(is_link($deployed) || !is_file($deployed)) {
					if(!is_link($deployed)) {
						$groups['missing'][] = $path;
					}
					continue;
				}
				if($this->blobHash(['file'=>$deployed]) !== $blob) {
					$groups['changed'][] = $path;
				}
			}

			foreach(self::TARGETS as $target) {
				foreach($this->deployedFiles(['root'=>$root, 'target'=>$target]) as $path) {
					if(!isset($expected[$path]) && !$this->isAllowedExtra(['path'=>$path])) {
						$groups['extra'][] = $path;
					}
				}
			}

			foreach($args['checkouts'] as $checkout) {
				foreach($this->localChanges(['repo'=>$checkout]) as $line) {
					$groups['local'][] = $checkout . ': ' . $line;
				}
			}

			foreach($groups as $group => $paths) {
				sort($groups[$group]);
			}

			return $groups;
		}

			// What git holds
			// -----------------------------------------------

		public function expectedFiles($args) {
			$expected = [];

			foreach($args['checkouts'] as $repo) {
				if(!is_dir($repo . '/.git')) {
					throw new RuntimeException('Not a git checkout: ' . $repo);
				}

				$command = 'git -C ' . escapeshellarg($repo) . ' -c safe.directory=* ls-tree -r -z HEAD -- ' . implode(' ', array_map('escapeshellarg', self::TARGETS));
				$output = shell_exec($command);

				foreach(explode("\0", (string)$output) as $entry) {
					if(!preg_match('/^(\d{6}) blob ([0-9a-f]{40})\t(.+)$/s', $entry, $match)) {
						continue;
					}
					if($match[1] === '120000') {
						continue;		# a symlink: rsync -a copies the link, not a file to hash
					}
					$expected[$match[3]] = $match[2];		# a later checkout lands over an earlier one, as in deploy.sh
				}
			}

			return $expected;
		}

		public function localChanges($args) {
			$output = shell_exec('git -C ' . escapeshellarg($args['repo']) . ' -c safe.directory=* status --porcelain --untracked-files=normal');

			return array_values(array_filter(array_map('rtrim', explode("\n", (string)$output)), 'strlen'));
		}

			// What the host holds
			// -----------------------------------------------

		public function blobHash($args) {
			$context = hash_init('sha1');
			hash_update($context, 'blob ' . filesize($args['file']) . "\0");
			hash_update_file($context, $args['file']);

			return hash_final($context);
		}

		public function deployedFiles($args) {
			$base = $args['root'] . '/' . $args['target'];
			if(!is_dir($base)) {
				return [];
			}

			$files = [];
			$directories = new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS);
			$filter = new RecursiveCallbackFilterIterator($directories, function($file) use ($args) {
				$path = $this->relativePath(['root'=>$args['root'], 'file'=>$file->getPathname()]);
				if($file->isDir() && !$file->isLink()) {
					return !$this->isAllowedExtra(['path'=>$path . '/']);		# don't walk the page cache's thousands of files
				}
				return TRUE;
			});

			foreach(new RecursiveIteratorIterator($filter) as $file) {
				if($file->isLink() && $file->isDir()) {
					continue;
				}
				$files[] = $this->relativePath(['root'=>$args['root'], 'file'=>$file->getPathname()]);
			}

			return $files;
		}

		public function relativePath($args) {
			$file = str_replace('\\', '/', $args['file']);
			$root = rtrim(str_replace('\\', '/', $args['root']), '/') . '/';

			return str_starts_with($file, $root) ? substr($file, strlen($root)) : ltrim($file, '/');
		}

		public function isAllowedExtra($args) {
			foreach($this->extraAllowed() as $allowed) {
				if(preg_match($allowed['pattern'], $args['path'])) {
					return TRUE;
				}
			}

			return FALSE;
		}
	}

?>
