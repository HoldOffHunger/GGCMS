<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		ShellScriptTestCase
		-------------------

		Runs one of bin/'s shell scripts in a sandbox, so its tests can say
		what it would do on a host without it doing any of it.

		The scripts run as root and write to /usr/lib, /etc and /var/www, and
		the machine the tests run on is Fumiko, whose WSL copy of production
		is laid out at exactly those paths.  So the script gets a PATH that
		holds nothing but this sandbox's stubs: a command with no stub is
		"not found" and fails, rather than reaching the real one.  Each stub
		appends its name and arguments, one line a call, to the sandbox's
		log, and does nothing else unless a test gives it something to do.

		git, awk and the other read-only tools the scripts need for their
		own logic are linked in from the host by name; none of them is run
		on a path outside the sandbox.
	*/

	abstract class ShellScriptTestCase extends GGCMSTestCase {
		public $sandbox;

		protected function setUp(): void {
			parent::setUp();

			$this->sandbox = $this->emptyScratchDirectory();
			mkdir($this->sandbox . '/stubs');
			file_put_contents($this->sandbox . '/calls.log', '');

			foreach(['git', 'awk', 'sort', 'uniq', 'head', 'grep', 'cat', 'printf', 'date', 'mktemp', 'mv', 'tr'] as $tool) {
				$real = trim((string)shell_exec('command -v ' . escapeshellarg($tool)));

				if($real !== '') {
					symlink($real, $this->sandbox . '/stubs/' . $tool);
				}
			}
		}

			// stub()
			/*
				Makes a command that logs its call and then runs $body, a few
				lines of sh, or nothing.
			*/

		public function stub($args) {
			$name = $args['name'];
			$body = $args['body'] ?? '';

			$log = escapeshellarg($this->sandbox . '/calls.log');

			$script = "#!/bin/sh\n" . 'echo "' . $name . ' $*" >> ' . $log . "\n" . $body . "\n";

			$path = $this->sandbox . '/stubs/' . $name;

				// A tool linked in from the host is a symlink: writing
				// through it would overwrite the host's own binary.

			if(is_link($path)) {
				unlink($path);
			}

			file_put_contents($path, $script);
			chmod($path, 0755);
		}

			// runScript()
			/*
				Runs the script under sh with the sandbox's PATH and the
				environment given, and returns its exit status, its output and
				the calls its commands made.
			*/

		public function runScript($args) {
			$script = dirname(__DIR__, 2) . '/bin/' . $args['script'];

			$environment = ($args['environment'] ?? []) + ['PATH' => $this->sandbox . '/stubs', 'HOME' => $this->sandbox, 'LC_ALL' => 'C'];

			$process = proc_open(['/bin/sh', $script], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $args['directory'] ?? $this->sandbox, $environment);
			fclose($pipes[0]);
			$output = stream_get_contents($pipes[1]);
			$errors = stream_get_contents($pipes[2]);
			fclose($pipes[1]);
			fclose($pipes[2]);
			$status = proc_close($process);

			$calls = array_values(array_filter(explode("\n", file_get_contents($this->sandbox . '/calls.log'))));

			return ['status' => $status, 'output' => $output, 'errors' => $errors, 'calls' => $calls];
		}

			// callIndex()
			/*
				Where in the calls the first one starting with $prefix came, or
				-1.
			*/

		public function callIndex($args) {
			foreach($args['calls'] as $index => $call) {
				if(str_starts_with($call, $args['prefix'])) {
					return $index;
				}
			}

			return -1;
		}
	}

?>
