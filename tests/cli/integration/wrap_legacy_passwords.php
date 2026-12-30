<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
if(count($argv) !== 2 || !preg_match('/^[a-z0-9_]+$/D', $argv[1])) {
    fwrite(STDERR, "Supply one local MySQL schema for the temporary-table fixture.\n");
    exit(2);
}
require dirname(__DIR__, 3) . '/usr/lib/ggcms/cli/system/RepoDirectories.php';
require GGCMS_DIR . 'classes/System/GlobalFunctions.php';
require GGCMS_DIR . 'classes/Security/Authentication.php';
require GGCMS_CLI_DIR . 'classes/Security/LegacyPasswordWrapper.php';
$db = ggcms_mysqli($argv[1]);
$db->query("CREATE TEMPORARY TABLE User (id int PRIMARY KEY, Password binary(32) NOT NULL DEFAULT 0x3000000000000000000000000000000000000000000000000000000000000000, PasswordHash varchar(255) NOT NULL DEFAULT '')");
$password = 'synthetic test password';
$hash = hash('sha256', $password);
$insert = $db->prepare("INSERT INTO User (id, Password) VALUES (1, UNHEX(?)), (2, DEFAULT)");
$insert->bind_param('s', $hash);
$insert->execute();
$wrapper = new LegacyPasswordWrapper;
$expect = static function($condition) {
    if(!$condition) { throw new LogicException('Migration fixture assertion failed'); }
};
$expect($wrapper->Wrap(['db'=>$db,'apply'=>FALSE]) === ['eligible'=>1,'wrapped'=>0,'changed'=>0]);
$expect($wrapper->Wrap(['db'=>$db,'apply'=>TRUE]) === ['eligible'=>1,'wrapped'=>1,'changed'=>0]);
$account = $db->query('SELECT id, HEX(Password) AS Password, PasswordHash FROM User WHERE id=1')->fetch_assoc();
$auth = new Authentication(['handler'=>NULL]);
$expect($auth->Login_VerifyPassword(['useraccount'=>$account,'password'=>$password]));
$expect(!$auth->Login_VerifyPassword(['useraccount'=>$account,'password'=>'wrong synthetic password']));
$expect($wrapper->Wrap(['db'=>$db,'apply'=>TRUE]) === ['eligible'=>0,'wrapped'=>0,'changed'=>0]);
$expect((int)$db->query("SELECT COUNT(*) FROM User WHERE Password = DEFAULT(Password)")->fetch_row()[0] === 2);
print("Synthetic migration: preview, wrap, verified login, wrong-password refusal and repeat apply passed.\n");
