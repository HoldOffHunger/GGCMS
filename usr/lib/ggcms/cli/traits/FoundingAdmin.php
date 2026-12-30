<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			A new site's founding admin: its first User, with a UserAdmin row.

			The account used to come from sql/clonefrom.sql, so every site
			installed from it began with the same admin.  The template carries
			no account now.  The installer asks for the name, and offers the
			default in install_defaults.php in the configuration directory:

				<?php

					return [
						'founding_admin_username'=>'your-name',
					];

				?>

			The public repository ignores that file, so the engine names
			nobody.  Without it the question has no default, and must be
			answered.

			The name follows the rules any user's does (Usernames).

			The password is typed unseen at a terminal, or read from the
			environment for a scripted install, and is never an argument,
			since every process on the host can read those.
		*/

	trait FoundingAdmin {
		public $install_defaults;

		public function installDefaultsLocation() {
			return GGCMS_CONFIG_DIR . 'install_defaults.php';
		}

			// installDefaults()
			// What install_defaults.php returns, or an empty array when there
			// is no such file or it can't be read as one.  A broken file is
			// said out loud and never stops an install.
			// Tests: FoundingAdminTest::testInstallDefaults()
		public function installDefaults() {
			if(is_array($this->install_defaults)) {
				return $this->install_defaults;
			}

			$this->install_defaults = [];
			$location = $this->installDefaultsLocation();

			if(!is_file($location)) {
				return $this->install_defaults;
			}

			try {
				$defaults = require($location);
			} catch(Throwable $error) {
				$defaults = NULL;
			}

			if(is_array($defaults)) {
				$this->install_defaults = $defaults;
			} else {
				print('`' . $location . '` does not return an array, so its defaults are not used.' . PHP_EOL . PHP_EOL);
			}

			return $this->install_defaults;
		}

			// foundingAdminDefault()
			// The configured name, or '' when there is none or it breaks the
			// username rules: a default nobody could accept isn't offered.
			// Tests: FoundingAdminTest::testFoundingAdminDefault()
		public function foundingAdminDefault() {
			$default = $this->installDefaults()['founding_admin_username'] ?? '';

			if(!is_string($default) || $default === '') {
				return '';
			}

			$problem = Usernames::Problem($default);

			if($problem) {
				print('The founding_admin_username in `' . $this->installDefaultsLocation() . '` is not used.  ' . Usernames::EnglishMessage($problem) . PHP_EOL . PHP_EOL);

				return '';
			}

			return Usernames::Clean($default);
		}

			// foundingAdminArgumentProblem()
			// What is wrong with the name given as an argument, in English, or
			// '' when it is fine, empty or not given.  Asked before anything is
			// built, since a scripted install can't be asked again.
			// Tests: FoundingAdminTest::testFoundingAdminArgumentProblem()
		public function foundingAdminArgumentProblem($args) {
			$username = $this->argv[$args['argv_index']] ?? '';

			if(trim($username) === '') {
				return '';
			}

			return Usernames::EnglishMessage(Usernames::Problem($username));
		}

			// askFoundingAdmin()
			// The name to use, or '' when none was given.  An empty answer
			// takes the default, unless a user already has that name: then it
			// isn't offered, and the question must be answered.  A name that
			// breaks the rules or is taken is asked for again, until an answer
			// is good or the input ends.
			// Tests: FoundingAdminTest::testAskFoundingAdmin()
			// Tests: FoundingAdminTest::testAskFoundingAdminNeverTakesATakenDefault()
		public function askFoundingAdmin($args) {
			$default = $this->foundingAdminDefault();
			$argument = trim($this->argv[$args['argv_index']] ?? '');

			if($default !== '' && $this->usernameIsTaken(['username'=>$default])) {
				print('The default founding admin\'s username, ' . $default . ', is not offered.  ' . Usernames::EnglishMessage('taken') . PHP_EOL . PHP_EOL);
				$default = '';
			}

			while(TRUE) {
				print('Founding admin\'s username' . ($default !== '' ? ' [' . $default . ']' : '') . ': ');

				if($argument !== '') {
					$answer = $argument;
					print($answer . PHP_EOL);
				} else {
					$answer = fgets($this->handle);
				}

				print(PHP_EOL);

				$ended = ($answer === FALSE);
				$answer = trim((string) $answer);

				if($answer === '' && $default !== '') {
					return $default;
				}

				if($ended) {
					print('The input ended before a username was given.' . PHP_EOL . PHP_EOL);

					return '';
				}

				$problem = Usernames::Problem($answer);

				if(!$problem && $this->usernameIsTaken(['username'=>Usernames::Clean($answer)])) {
					$problem = 'taken';
				}

				if(!$problem) {
					return Usernames::Clean($answer);
				}

				print(Usernames::EnglishMessage($problem) . PHP_EOL . PHP_EOL);

				if($argument !== '') {
					return '';
				}
			}
		}

			// buildFoundingAdmin()
			// Makes the account on the site's database, which db_link must
			// already have selected.  A site that has an admin keeps it as it
			// is, so the installer can be rerun.
			// Test: tests/cli/integration/founding_admin.php
		public function buildFoundingAdmin($args) {
			$existing = $this->db_link->query('SELECT User.id, User.Username FROM User JOIN UserAdmin ON UserAdmin.Userid = User.id ORDER BY UserAdmin.id LIMIT 1')->fetch_assoc();

			if($existing) {
				print('This site already has an admin, ' . $existing['Username'] . '; kept as it is.' . PHP_EOL . PHP_EOL);

				if($this->adminCannotSignIn(['id'=>$existing['id']])) {
					$this->setFoundingAdminPassword(['id'=>$existing['id'], 'username'=>$existing['Username']]);
				}

				return TRUE;
			}

			$username = $this->askFoundingAdmin($args);

			if($username === '') {
				print('No founding admin was made, so nobody can administer this site yet.  Run this again to make one.' . PHP_EOL . PHP_EOL);

				return FALSE;
			}

				# both rows or neither: a User without its UserAdmin would be a plain account holding the name
			$this->db_link->begin_transaction();

			$statement = $this->db_link->prepare('INSERT INTO User (Username, OriginalCreationDate, LastModificationDate) VALUES (?, NOW(), NOW())');
			$statement->bind_param('s', $username);
			$statement->execute();

			$user_id = (int) $this->db_link->insert_id;

			$statement = $this->db_link->prepare('INSERT INTO UserAdmin (Userid, OriginalCreationDate, LastModificationDate) VALUES (?, NOW(), NOW())');
			$statement->bind_param('i', $user_id);
			$statement->execute();

			$this->db_link->commit();

			print('Made the founding admin: ' . $username . ' (User ' . $user_id . ').' . PHP_EOL . PHP_EOL);

			$this->setFoundingAdminPassword(['id'=>$user_id, 'username'=>$username]);

			return TRUE;
		}

		public function usernameIsTaken($args) {
			$statement = $this->db_link->prepare('SELECT id FROM User WHERE Username = ? LIMIT 1');
			$statement->bind_param('s', $args['username']);
			$statement->execute();

			return (bool) $statement->get_result()->fetch_row();
		}

			// No password of either kind, and no address Google could sign in with
		public function adminCannotSignIn($args) {
			$statement = $this->db_link->prepare('SELECT id FROM User WHERE id = ? AND PasswordHash = \'\' AND Password = DEFAULT(Password) AND EmailAddress = \'\'');
			$statement->bind_param('i', $args['id']);
			$statement->execute();

			return (bool) $statement->get_result()->fetch_row();
		}

			// The password
			// -------------------------------------------------

		public function setFoundingAdminPassword($args) {
			$password = $this->askFoundingAdminPassword($args);

			if($password === '') {
				print($args['username'] . ' has no password, so cannot sign in yet.  Run this again at a terminal, or with ' . $this->passwordVariable() . ' set, to give it one.' . PHP_EOL . PHP_EOL);

				return FALSE;
			}

			$password_hash = password_hash($password, PASSWORD_DEFAULT);

			$statement = $this->db_link->prepare('UPDATE User SET PasswordHash = ?, LastModificationDate = NOW() WHERE id = ?');
			$statement->bind_param('si', $password_hash, $args['id']);
			$statement->execute();

			print('Set the password for ' . $args['username'] . '.' . PHP_EOL . PHP_EOL);

			return TRUE;
		}

		public function passwordVariable() {
			return 'GGCMS_FOUNDING_ADMIN_PASSWORD';
		}

			// askFoundingAdminPassword()
			// From the environment if it is there, else typed twice at a
			// terminal, else ''.  Never read from piped input, where the next
			// line is the answer to another question.
			// Tests: FoundingAdminTest::testAskFoundingAdminPassword()
		public function askFoundingAdminPassword($args) {
			$password = (string) getenv($this->passwordVariable());

			if($password !== '') {
				$problem = $this->passwordProblem(['password'=>$password]);

				if($problem) {
					print($this->passwordVariable() . ' is not used.  ' . $problem . PHP_EOL . PHP_EOL);

					return '';
				}

				return $password;
			}

			while($this->hasTerminal()) {
				$password = $this->readHidden(['message'=>'Password for ' . $args['username'] . ' (not shown; empty to leave it for later): ']);

				if($password === '') {
					return '';
				}

				$problem = $this->passwordProblem(['password'=>$password]);

				if(!$problem && $this->readHidden(['message'=>'The same password again: ']) !== $password) {
					$problem = 'The two did not match.';
				}

				if(!$problem) {
					return $password;
				}

				print($problem . PHP_EOL . PHP_EOL);
			}

			return '';
		}

			// passwordProblem()
			// bcrypt reads 72 bytes and stops at a NUL; the rest is the site's
			// own policy on passwords seen in data breaches.
			// Tests: FoundingAdminTest::testPasswordProblem()
		public function passwordProblem($args) {
			if(strlen($args['password']) > 72) {
				return 'A password can be at most 72 bytes.';
			}

			if(str_contains($args['password'], "\0")) {
				return 'A password can\'t contain a NUL.';
			}

			$screened = $this->breachedPasswords()->Screen(['password'=>$args['password']]);

			if($screened['result'] === 'warn') {
				print($screened['message'] . PHP_EOL . PHP_EOL);
			}

			return $screened['result'] === 'block' ? $screened['message'] : '';
		}

		public function breachedPasswords() {
			return new BreachedPasswords(['globals'=>$this->globals]);
		}

		public function hasTerminal() {
			return stream_isatty($this->handle);
		}

			/*
				bash's own silent read, rather than stty -echo around fgets():
				bash puts the terminal back if it is interrupted, where a
				killed PHP would leave the operator typing blind.
			*/

		public function readHidden($args) {
			print($args['message']);

			$answer = (string) shell_exec('bash -c \'IFS= read -rs answer; printf %s "$answer"\'');

			print(PHP_EOL);

			return $answer;
		}
	}

?>
