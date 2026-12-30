<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			Which GGCMS this is: int, the development copy on Fumiko, or
			production, the live host (Docs/Environments.md).  J-419.

			The answer comes from the machine, never from a database or a
			site's globals: int's databases are fresh copies of production's
			every morning, so anything kept there would say "production" on
			int by breakfast.  GGCMS_ENVIRONMENT, if set, wins; otherwise the
			file /etc/ggcms-environment, which bin/local_sync.sh writes on int
			and nothing writes on production.  It sits beside /etc/ggcms, not
			in it, because /etc/ggcms is laid out from the repositories and so
			could carry a stray copy to production.

			Anything but "int" is production: a script that must only run on
			int then refuses everywhere it isn't sure.  That includes a file
			longer than the marker could ever need: read only in part, "int"
			then sixty spaces and "production" passed for int (J-419's retest).
		*/

	class Environment {
		public const FILE = '/etc/ggcms-environment';
		public const VARIABLE = 'GGCMS_ENVIRONMENT';
		public const LONGEST = 64;

			// Name(): 'int' or 'production'
			// Tests: EnvironmentTest
			// Test file: tests/src/classes/System/EnvironmentTest.php
		public static function Name($args = []) {
			$variable = array_key_exists('variable', $args) ? $args['variable'] : getenv(self::VARIABLE);
			$file = $args['file'] ?? self::FILE;

			if($variable === FALSE || $variable === NULL || trim($variable) === '') {
				$variable = is_readable($file) ? (string)@file_get_contents($file, FALSE, NULL, 0, self::LONGEST + 1) : '';

				if(strlen($variable) > self::LONGEST) {
					$variable = '';
				}
			}

			return strtolower(trim($variable)) === 'int' ? 'int' : 'production';
		}

		public static function IsInt($args = []) {
			return self::Name($args) === 'int';
		}

		public static function IsProduction($args = []) {
			return self::Name($args) === 'production';
		}
	}

?>
