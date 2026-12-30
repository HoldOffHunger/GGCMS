<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		TrustedDevices' SQL against a real MySQL (J-244).  Every table is a
		TEMPORARY one, made here and gone when the connection closes, so
		nothing in the schema named is read or written:

			php tests/cli/integration/trusted_devices.php j244_scratch

		UserTrustedDevice comes from cli/sql/clonefrom.sql, so this also shows
		that the schema file and the code agree.
	*/

	if(count($argv) !== 2 || !preg_match('/^[a-z0-9_]+$/D', $argv[1])) {
		fwrite(STDERR, 'Supply one local MySQL schema for the temporary tables.' . PHP_EOL);
		exit(2);
	}

	require(dirname(__DIR__, 3) . '/usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_DIR . 'classes/Security/TrustedDevices.php');

	$link = ggcms_mysqli($argv[1]);

	if(preg_match('/CREATE TABLE (`UserTrustedDevice` \(.*?;)/s', file_get_contents(GGCMS_CLI_DIR . 'sql/clonefrom.sql'), $schema) !== 1) {
		fwrite(STDERR, 'No UserTrustedDevice in cli/sql/clonefrom.sql.' . PHP_EOL);
		exit(1);
	}

	$link->query('SET SESSION sql_mode = \'\'');
	$link->query('CREATE TEMPORARY TABLE User (id int PRIMARY KEY, Password binary(32) NOT NULL DEFAULT \'0\', PasswordHash varchar(255) NOT NULL DEFAULT \'\')');
	$link->query('CREATE TEMPORARY TABLE UserSession (id int PRIMARY KEY, Userid int NOT NULL, CookieToken varchar(255) NOT NULL, LastAccess datetime NOT NULL, LastModificationDate datetime NULL)');
	$link->query('CREATE TEMPORARY TABLE ' . $schema[1]);
	$link->query('INSERT INTO User (id, PasswordHash) VALUES (1, \'first\'), (2, \'\'), (3, \'\')');
	$link->query('INSERT INTO UserSession VALUES (11, 1, \'eleven\', NOW(), NULL), (12, 1, \'twelve\', NOW(), NULL), (21, 2, \'twentyone\', NOW(), NULL)');

		// DBAccess::RunQuery()'s contract: every value bound as a string, [] from a write, 'line' in what a failure returns
	class TrustedDevicesIntegrationDatabase {
		public $link;

		public function RunQuery($args) {
			try {
				$statement = $this->link->prepare($args['sql']);
				$statement->bind_param(str_repeat('s', count($args['args'])), ...$args['args']);
				$statement->execute();
				$result = $statement->get_result();
			} catch(mysqli_sql_exception $exception) {
				return ['line'=>__LINE__, 'error'=>$exception->getMessage()];
			}

			return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
		}
	}

	$database = new TrustedDevicesIntegrationDatabase();
	$database->link = $link;
	$devices = new TrustedDevices(['handler'=>(object)['db_access'=>$database]]);

	$passed = 0;
	$expect = static function($what, $condition) use (&$passed) {
		if(!$condition) {
			fwrite(STDERR, 'FAILED: ' . $what . PHP_EOL);
			exit(1);
		}

		$passed++;
	};

	$selector = str_repeat('a1', 16);
	$first = $devices->NewValidator();
	$second = $devices->NewValidator();
	$hash = fn($validator) => $devices->HashValidator(['validator'=>$validator]);

	$devices->Store_Create(['userid'=>1, 'sessionid'=>11, 'selector'=>$selector, 'hash'=>$hash($first), 'label'=>'Firefox, Windows']);
	$device = $devices->Store_Find(['selector'=>$selector]);

	$expect('made, for its account and session', (int)$device['Userid'] === 1 && (int)$device['UserSessionid'] === 11 && $device['Label'] === 'Firefox, Windows');
	$expect('ninety days', abs($device['SecondsLeft'] - 90 * 86400) <= 2);
	$expect('stands', $devices->DeviceStands(['device'=>$device]));
	$expect('current validator', $devices->ValidatorMatch(['device'=>$device, 'validator'=>$first]) === 'current');
	$expect('an empty previous hash matches nothing', $devices->ValidatorMatch(['device'=>$device, 'validator'=>'']) === 'reused');
	$expect('found by session', $devices->Store_FindBySession(['sessionid'=>11])['id'] === $device['id']);
	$expect('found by session token', $devices->Store_FindBySessionToken(['cookietoken'=>'eleven'])['id'] === $device['id']);
	$expect('an empty session token finds nothing', $devices->Store_FindBySessionToken(['cookietoken'=>'']) === NULL);
	$expect('no such selector', $devices->Store_Find(['selector'=>str_repeat('b', 32)]) === NULL);

	$devices->Store_Create(['userid'=>99, 'sessionid'=>11, 'selector'=>str_repeat('c', 32), 'hash'=>$hash($first), 'label'=>'']);
	$expect('no row for an account that is not there', $devices->Store_Find(['selector'=>str_repeat('c', 32)]) === NULL);

	try {
		$devices->Store_Create(['userid'=>1, 'sessionid'=>11, 'selector'=>$selector, 'hash'=>$hash($second), 'label'=>'']);
		$expect('a second row with one selector is refused', FALSE);
	} catch(RuntimeException $exception) {
		$expect('a second row with one selector is refused', TRUE);
	}

	$rotate = ['deviceid'=>$device['id'], 'sessionid'=>12, 'oldhash'=>$hash($first), 'newhash'=>$hash($second)];
	$expect('the first replacement wins', $devices->Store_Rotate($rotate) === TRUE);
	$expect('the second, holding the same old validator, does not', $devices->Store_Rotate(['newhash'=>$hash('third'), 'sessionid'=>11] + $rotate) === FALSE);

	$device = $devices->Store_Find(['selector'=>$selector]);
	$expect('it moved to the winner\'s session', (int)$device['UserSessionid'] === 12);
	$expect('new validator is current', $devices->ValidatorMatch(['device'=>$device, 'validator'=>$second]) === 'current');
	$expect('the old one was just replaced', $devices->ValidatorMatch(['device'=>$device, 'validator'=>$first]) === 'justreplaced');
	$link->query('UPDATE UserTrustedDevice SET RotationDate = DATE_SUB(NOW(), INTERVAL ' . TrustedDevices::GRACE_SECONDS . ' SECOND)');
	$expect('and a minute later is reuse', $devices->ValidatorMatch(['device'=>$devices->Store_Find(['selector'=>$selector]), 'validator'=>$first]) === 'reused');

	$expect('the list is one account\'s', count($devices->Store_List(['userid'=>1])) === 1 && $devices->Store_List(['userid'=>2]) === []);
	$link->query('UPDATE UserSession SET LastAccess = DATE_ADD(NOW(), INTERVAL 1 DAY) WHERE id = 12');
	$expect('last seen is the session\'s when that is later', $devices->Store_List(['userid'=>1])[0]['LastSeen'] > date('Y-m-d H:i:s', time() + 60));

	$link->query('UPDATE User SET PasswordHash = \'second\' WHERE id = 1');
	$expect('a changed password', (int)$devices->Store_Find(['selector'=>$selector])['PasswordUnchanged'] === 0 && $devices->Store_List(['userid'=>1]) === []);

	$blank = $link->query('SELECT HEX(Password) AS Password FROM User WHERE id = 1')->fetch_assoc()['Password'];
	$devices->Store_FollowPasswordUpgrade(['userid'=>1, 'oldpasswordhash'=>'something else', 'oldpassword'=>$blank]);
	$expect('an upgrade from some other password is not followed', (int)$devices->Store_Find(['selector'=>$selector])['PasswordUnchanged'] === 0);
	$devices->Store_FollowPasswordUpgrade(['userid'=>1, 'oldpasswordhash'=>'first', 'oldpassword'=>$blank]);
	$expect('an upgrade of the same one is', (int)$devices->Store_Find(['selector'=>$selector])['PasswordUnchanged'] === 1);

	$devices->Store_Create(['userid'=>2, 'sessionid'=>21, 'selector'=>str_repeat('d', 32), 'hash'=>$hash($first), 'label'=>'']);
	$expect('an account with no password (Google) can be trusted', $devices->DeviceStands(['device'=>$devices->Store_Find(['selector'=>str_repeat('d', 32)])]));

	$link->query('DELETE FROM User WHERE id = 2');
	$expect('a deleted account', !$devices->DeviceStands(['device'=>$devices->Store_Find(['selector'=>str_repeat('d', 32)])]));

	$link->query('UPDATE UserTrustedDevice SET ExpirationDate = NOW() WHERE Userid = 1');
	$expect('expired', !$devices->DeviceStands(['device'=>$devices->Store_Find(['selector'=>$selector])]) && $devices->Store_List(['userid'=>1]) === []);
	$devices->Store_DeleteExpired(['userid'=>1]);
	$expect('and cleared away, nobody else\'s with it', $devices->Store_Find(['selector'=>$selector]) === NULL && $devices->Store_Find(['selector'=>str_repeat('d', 32)]) !== NULL);

	$devices->Store_Create(['userid'=>1, 'sessionid'=>11, 'selector'=>$selector, 'hash'=>$hash($first), 'label'=>'']);
	$device = $devices->Store_Find(['selector'=>$selector]);
	$devices->Store_Disarm(['deviceid'=>$device['id']]);
	$expect('a disarmed row cannot be replaced', $devices->Store_Rotate(['deviceid'=>$device['id'], 'sessionid'=>12, 'oldhash'=>$hash($first), 'newhash'=>$hash($second)]) === FALSE);
	$devices->Revoke(['device'=>$device]);
	$expect('revoked: the row goes and its session is emptied, not deleted', $devices->Store_Find(['selector'=>$selector]) === NULL && $devices->Store_SessionToken(['sessionid'=>11]) === '' && (int)$link->query('SELECT COUNT(*) FROM UserSession')->fetch_row()[0] === 3);
	$expect('and no other session', $devices->Store_SessionToken(['sessionid'=>12]) === 'twelve');

	$devices->Store_Create(['userid'=>3, 'sessionid'=>0, 'selector'=>str_repeat('e', 32), 'hash'=>$hash($first), 'label'=>'']);
	$devices->Store_DeleteAll(['userid'=>3]);
	$expect('all of one account\'s', $devices->Store_Find(['selector'=>str_repeat('e', 32)]) === NULL && $devices->Store_Find(['selector'=>str_repeat('d', 32)]) !== NULL);

	$link->query('DROP TEMPORARY TABLE UserTrustedDevice');
	$link->query('CREATE TEMPORARY TABLE UserTrustedDevice (id int)');
	try {
		$devices->Store_Find(['selector'=>$selector]);
		$expect('a database fault is thrown, never read as "no device"', FALSE);
	} catch(RuntimeException $exception) {
		$expect('a database fault is thrown, never read as "no device"', TRUE);
	}

	print('Trusted devices against MySQL: ' . $passed . ' checks passed.' . PHP_EOL);

?>
