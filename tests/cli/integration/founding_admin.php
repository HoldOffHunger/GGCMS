<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The installer making a new site's founding admin (J-369), against
		MySQL.  Run it on int, by hand:

			GGCMS_CONFIG_REPO=/path/to/GGCMS_Unhireable \
			GGCMS_WORK_DIR=/path/to/scratch \
			php tests/cli/integration/founding_admin.php

		It installs a site named ggcms_j369_test, reruns the installer on it
		with the accounts emptied, and drops that one database.  It stops if the database is there already,
		or if this isn't int.  Everything the installer does outside MySQL
		(folders, DNS, certificates, Apache, nginx) is replaced with nothing,
		and no breach service is asked about the made-up passwords.
	*/

	require(dirname(__DIR__, 3) . '/usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	ggreq('classes/System/Environment.php');
	ggreq('classes/Security/Authentication.php');
	clireq('classes/Domain/DomainInstaller.php');

	if(!Environment::IsInt()) {
		fwrite(STDERR, 'This makes and drops a database, so it only runs on int.' . PHP_EOL);
		exit(2);
	}

	class FoundingAdminInstaller extends DomainInstaller {
		public $input = '';

		public function setHandle() {
			$this->handle = fopen('php://memory', 'r+');
			fwrite($this->handle, $this->input);
			rewind($this->handle);

			return TRUE;
		}

		public function installDefaultsLocation() { return GGCMS_DATA_DIR . 'founding_admin_defaults.php'; }
		public function cancelAction($args) { throw new RuntimeException($args['message']); }
		public function breachedPasswords() { return new BreachedPasswords(['policy'=>'off']); }
		public function cloneFromDatabase() { return 'ggcms_j369_test'; }

			// Loaded once: a second require of clonefrom.php is a fatal redeclaration
		public function setGlobals() {
			static $globals = NULL;

			if($globals === NULL) {
				$globals = parent::setGlobals();
			}

			return $this->globals = $globals;
		}

			// Never the tracked clonefrom.sql
		public function userConfirmSource() { return FALSE; }

		public function runMySQLTest($args) { return TRUE; }
		public function buildDirectories() { return TRUE; }
		public function buildGGCMSConfig() { return TRUE; }
		public function buildDNSRecords() { return TRUE; }
		public function waitForDNS() { return FALSE; }
		public function buildApacheConf() { return TRUE; }
		public function enableApacheConf() { return TRUE; }
		public function reloadApache() { return TRUE; }
		public function reloadNginx() { return TRUE; }
		public function recommendDNSRecords() { return TRUE; }
		public function flushPageCache() { return TRUE; }
	}

	$db = ggcms_mysqli();
	$checks = 0;

	$exists = static function() use ($db) {
		return (bool) $db->query("SELECT 1 FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = 'ggcms_j369_test'")->fetch_row();
	};

	if($exists()) {
		fwrite(STDERR, 'ggcms_j369_test exists already.  Drop it by hand if it is a stopped run\'s.' . PHP_EOL);
		exit(2);
	}

	$expect = static function($condition, $what) use (&$checks) {
		if(!$condition) {
			throw new LogicException('FAILED: ' . $what);
		}

		$checks++;
	};

	$drop = static function() use ($db) {
		$db->query('DROP DATABASE IF EXISTS ggcms_j369_test');
	};

		// Back to a site with no accounts, without importing it all again
	$empty = static function() use ($db) {
		$db->query('DELETE FROM ggcms_j369_test.UserAdmin');
		$db->query('DELETE FROM ggcms_j369_test.User');
	};

		// 'argv' after the domain, 'input' typed, 'default' configured (NULL for no file)
	$install = static function($args) {
		$location = GGCMS_DATA_DIR . 'founding_admin_defaults.php';

		if(($args['default'] ?? NULL) === NULL) {
			if(is_file($location)) {
				unlink($location);
			}
		} else {
			file_put_contents($location, '<?php return [\'founding_admin_username\'=>' . var_export($args['default'], TRUE) . ']; ?>');
		}

		$installer = new FoundingAdminInstaller([
			'argv'=>array_merge(['install_domain.php', 'ggcms_j369_test.test'], $args['argv']),
		]);
		$installer->input = $args['input'] ?? '';

		ob_start();

		try {
			$installer->installDomain();
		} catch(RuntimeException $cancelled) {
			print($cancelled->getMessage());
		}

		return ob_get_clean();
	};

	$admins = static function() use ($db) {
		return $db->query('SELECT User.*, HEX(User.Password) AS PasswordHex FROM ggcms_j369_test.User JOIN ggcms_j369_test.UserAdmin ON UserAdmin.Userid = User.id')->fetch_all(MYSQLI_ASSOC);
	};

	$users = static function() use ($db) {
		return (int) $db->query('SELECT COUNT(*) FROM ggcms_j369_test.User')->fetch_row()[0];
	};

	$scripted = ['y', 'y', 'A Scratch Site', 'Made and dropped', 'Scratch.test'];
	$password = bin2hex(random_bytes(16));

	try {
			// Scripted, everything given
		putenv('GGCMS_FOUNDING_ADMIN_PASSWORD=' . $password);
		$printed = $install(['argv'=>array_merge($scripted, ['lucy parsons']), 'default'=>'emma']);
		$rows = $admins();
		$expect(count($rows) === 1 && $users() === 1, 'one account, and it is the admin');
		$expect($rows[0]['Username'] === 'lucy parsons' && (int) $rows[0]['id'] === 1 && $rows[0]['EmailAddress'] === '', 'the name given, the first user, no address');
		$expect(strpos($printed, $password) === FALSE, 'the password is never printed');

		$auth = new Authentication(['handler'=>NULL]);
		$account = ['Password'=>$rows[0]['PasswordHex'], 'PasswordHash'=>$rows[0]['PasswordHash']];
		$expect($auth->Login_VerifyPassword(['useraccount'=>$account, 'password'=>$password]), 'the engine accepts the password');
		$expect(!$auth->Login_VerifyPassword(['useraccount'=>$account, 'password'=>$password . 'x']), 'and refuses another');

			// The template regenerated from a database holding an account
		$dumper = new FoundingAdminInstaller(['argv'=>[]]);
		$dumper->source_filename = str_repeat('../', substr_count(trim(GGCMS_CLI_DIR, '/'), '/') + 1) . ltrim(GGCMS_DATA_DIR, '/') . 'founding_admin_dump.sql';
		ob_start();
		$dumper->rebuildCloneFromSource();
		ob_end_clean();
		$dump = file_get_contents(GGCMS_DATA_DIR . 'founding_admin_dump.sql');
		$tables = (int) $db->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'ggcms_j369_test'")->fetch_row()[0];
		$expect(preg_match_all('/^CREATE TABLE /m', $dump) === $tables, 'every table is in the regenerated template, once');
		$expect(strpos($dump, 'lucy parsons') === FALSE && !preg_match('/^INSERT INTO `User/m', $dump), 'and no account');
		$expect(strpos($dump, 'A Scratch Site') !== FALSE, 'and the other tables keep their rows');

			// Run again on the finished site
		$printed = $install(['argv'=>array_merge($scripted, ['someone else'])]);
		$expect(count($admins()) === 1 && $users() === 1 && $admins()[0] === $rows[0], 'a rerun keeps the admin as it is');
		$empty();
		putenv('GGCMS_FOUNDING_ADMIN_PASSWORD');

			// Scripted, no name given, nothing to read: the default
		$printed = $install(['argv'=>$scripted, 'default'=>'emma']);
		$expect($admins()[0]['Username'] === 'emma', 'the configured default');
		$expect(strpos($printed, '[emma]') !== FALSE && strpos($printed, 'has no password') !== FALSE, 'offered, and said to have no password');

			// and a password given to it later
		putenv('GGCMS_FOUNDING_ADMIN_PASSWORD=' . $password);
		$install(['argv'=>$scripted]);
		$expect(password_verify($password, $admins()[0]['PasswordHash']) && $users() === 1, 'a rerun gives a passwordless admin its password');
		putenv('GGCMS_FOUNDING_ADMIN_PASSWORD');
		$empty();

			// Typed: a bad name, then an empty answer
		$install(['argv'=>$scripted, 'input'=>"<script>\n\n", 'default'=>'emma']);
		$expect($admins()[0]['Username'] === 'emma', 'a bad name is asked for again, and Enter takes the default');
		$empty();

			// No config file: a name outside ASCII, typed
		$install(['argv'=>$scripted, 'input'=>"\nЭмма 🐾\n"]);
		$expect($admins()[0]['Username'] === 'Эмма 🐾', 'no default, so an empty answer is asked again; the name keeps its characters');
		$empty();

			// No config file, no name, no input
		$printed = $install(['argv'=>$scripted]);
		$expect($users() === 0 && strpos($printed, 'No founding admin was made') !== FALSE, 'nobody is made, and it says so');

			// whose name a plain user already has
		$db->query("INSERT INTO ggcms_j369_test.User (Username) VALUES ('lucy')");
		$printed = $install(['argv'=>array_merge($scripted, ['Lucy'])]);
		$expect(count($admins()) === 0 && $users() === 1 && strpos($printed, 'already taken') !== FALSE, 'a user is never made an admin by name');

			// nor by the default, taken or typed; MySQL's comparison ignores case
		$printed = $install(['argv'=>$scripted, 'default'=>'Lucy']);
		$expect(count($admins()) === 0 && $users() === 1 && strpos($printed, 'already taken') !== FALSE && strpos($printed, 'No founding admin was made') !== FALSE, 'a taken default with no input makes nobody, and says why');
		$install(['argv'=>$scripted, 'input'=>"\nemma\n", 'default'=>'Lucy']);
		$expect(count($admins()) === 1 && $admins()[0]['Username'] === 'emma' && $users() === 2, 'Enter on a taken default is asked again');
		$drop();

			// A bad name as an argument stops it before anything is made
		$printed = $install(['argv'=>array_merge($scripted, ['lucy "the" parsons'])]);
		$expect(!$exists() && strpos($printed, 'Nothing was changed') !== FALSE, 'nothing is built');
	} finally {
		$drop();
	}

	$expect(!$exists(), 'the scratch database is gone');

	print('Founding admin: ' . $checks . ' checks passed.' . PHP_EOL);

?>
