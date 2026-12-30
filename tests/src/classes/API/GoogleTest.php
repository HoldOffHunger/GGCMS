<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Google sign-in tokens, signed here with a key made for the test and
		checked against its certificate in place of Google's published ones.
		Nothing goes to the network.
	*/

	class GoogleTest extends GGCMSTestCase {
		public static $key;
		public static $certificate;

		public static function setUpBeforeClass(): void {
			self::$key = openssl_pkey_new(['private_key_bits'=>2048, 'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
			$request = openssl_csr_new(['commonName'=>'ggcms-test'], self::$key);
			openssl_x509_export(openssl_csr_sign($request, NULL, self::$key, 1), self::$certificate);
		}

		public function newGoogle() {
			$this->requireEngine(['file'=>'classes/API/Google.php']);

			$google = new class extends Google {
				public $certificates = [];

				public function __construct() {}

				public function GoogleCertificates() {
					return $this->certificates;
				}

				public function handleLoginCookie() {
				}
			};

			$google->client_id = 'fixture-client.apps.googleusercontent.com';
			$google->certificates = ['fixture-kid'=>self::$certificate];

			return $google;
		}

		public function token($args) {
			$encode = function($data) { return rtrim(strtr(base64_encode($data), '+/', '-_'), '='); };

			$header = $encode(json_encode(($args['header'] ?? []) + ['alg'=>'RS256', 'kid'=>'fixture-kid', 'typ'=>'JWT']));
			$claims = $encode(json_encode(($args['claims'] ?? []) + [
				'iss'=>'https://accounts.google.com',
				'aud'=>'fixture-client.apps.googleusercontent.com',
				'exp'=>time() + 3600,
				'iat'=>time(),
				'email'=>'reader@example.test',
				'email_verified'=>TRUE,
			]));

			openssl_sign($header . '.' . $claims, $signature, $args['key'] ?? self::$key, OPENSSL_ALGO_SHA256);

			return $header . '.' . $claims . '.' . $encode($signature);
		}

			/*
				Two sign-ins for one new address, arriving together: both look
				the address up and find nothing, the first inserts, and the
				second's insert is refused by User's unique key on EmailAddress.
				The second signs in as the account the first made, so there is
				one account, not two.
			*/

		public function testTwoSignInsTogetherMakeOneAccount() {
			$db = new GoogleTestFixtureDB;
			$first = $this->signingInGoogle(['db'=>$db]);
			$second = $this->signingInGoogle(['db'=>$db]);
			$token = $this->token([]);

				// Both have looked and found nothing before either inserts
			$db->hide_accounts = TRUE;
			$first_results = $first->AuthenticateOrDisauthenticateWithGoogle(['token'=>$token, 'logout'=>NULL]);
			$second_results = $second->AuthenticateOrDisauthenticateWithGoogle(['token'=>$token, 'logout'=>NULL]);

			$this->assertCount(1, $db->accounts);
			$this->assertSame(1, $first_results['newuser']);
			$this->assertSame(0, $second_results['newuser']);
			$this->assertSame(1, $first->handler->authentication->signed_in_as);
			$this->assertSame(1, $second->handler->authentication->signed_in_as);
		}

			// J-244: the sign-in page's box is in the form the Google button posts
		public function testTheTrustThisDeviceBoxReachesAGoogleSignIn() {
			$db = new GoogleTestFixtureDB;

			foreach([[TRUE, TRUE], [FALSE, FALSE], [NULL, FALSE], [TRUE, TRUE]] as [$ticked, $trusts]) {
				$google = $this->signingInGoogle(['db'=>$db]);
				$google->AuthenticateOrDisauthenticateWithGoogle(['token'=>$this->token([]), 'logout'=>NULL] + ($ticked === NULL ? [] : ['trustdevice'=>$ticked]));
				$this->assertSame($trusts, GoogleTestFixtureDB::$trusts);
			}
		}

		public function testAnInsertRefusedForAnotherReasonStillFails() {
			$db = new GoogleTestFixtureDB;
			$db->refuse_with = 1205;	# lock wait timeout: not a duplicate
			$google = $this->signingInGoogle(['db'=>$db]);

			$this->expectException(RuntimeException::class);
			$google->AuthenticateOrDisauthenticateWithGoogle(['token'=>$this->token([]), 'logout'=>NULL]);
		}

		public function signingInGoogle($args) {
			$google = $this->newGoogle();
			$google->handler = (object)[
				'db_access'=>$args['db'],
				'authentication'=>new class {
					public $user_account;
					public $signed_in_as;

					public function Login_Successful($args) {
						$this->signed_in_as = (int)$args['useraccount'][0]['id'];
						GoogleTestFixtureDB::$trusts = $args['trustdevice'];
					}

					public function CheckCurrentAuthentication() {
					}
				},
			];

			return $google;
		}

		public function testVerifyIdToken() {
			$google = $this->newGoogle();

			$claims = $google->VerifyIdToken(['token'=>$this->token([])]);
			$this->assertSame('reader@example.test', $claims['email']);

			$this->assertNotNull($google->VerifyIdToken(['token'=>$this->token(['claims'=>['iss'=>'accounts.google.com']])]));

			$other_key = openssl_pkey_new(['private_key_bits'=>2048, 'private_key_type'=>OPENSSL_KEYTYPE_RSA]);

			$rejected = [
				'another site\'s client'=>['claims'=>['aud'=>'someone-else.apps.googleusercontent.com']],
				'not Google'=>['claims'=>['iss'=>'https://evil.example']],
				'expired'=>['claims'=>['exp'=>time() - 3600]],
				'issued in the future'=>['claims'=>['iat'=>time() + 3600]],
				'unverified email'=>['claims'=>['email_verified'=>FALSE]],
				'email_verified as a string'=>['claims'=>['email_verified'=>'true']],
				'unknown key'=>['header'=>['kid'=>'unknown-kid']],
				'not RS256'=>['header'=>['alg'=>'HS256']],
				'signed by another key'=>['key'=>$other_key],
			];

			foreach($rejected as $name => $token_args) {
				$this->assertNull($google->VerifyIdToken(['token'=>$this->token($token_args)]), $name);
			}

			$token = $this->token([]);
			[$header, $claims, $signature] = explode('.', $token);
			$forged = rtrim(strtr(base64_encode(json_encode(['iss'=>'https://accounts.google.com', 'aud'=>'fixture-client.apps.googleusercontent.com', 'exp'=>time() + 3600, 'email'=>'admin@example.test', 'email_verified'=>TRUE])), '+/', '-_'), '=');

			$this->assertNull($google->VerifyIdToken(['token'=>$header . '.' . $forged . '.' . $signature]), 'claims swapped under a real signature');
			$this->assertNull($google->VerifyIdToken(['token'=>'not-a-token']));
			$this->assertNull($google->VerifyIdToken(['token'=>'']));

			$google->certificates = [];
			$this->assertNull($google->VerifyIdToken(['token'=>$token]), 'certificates unavailable');
		}

			// J-283: no new account for an address on a blocked domain
		public function testNoNewAccountOnABlockedDomain() {
			$this->requireEngine(['file'=>'classes/Security/BlockedDomains.php']);
			$google = $this->newGoogle();

			$database = new class {
				public $created = [];

				public function GetRecords($args) {
					return [];
				}

				public function CreateRecord($args) {
					$this->created[] = $args;
					return ['id'=>7];
				}
			};

			$google->handler = (object)['db_access'=>$database, 'globals'=>new stdClass()];

			$results = $google->AuthenticateOrDisauthenticateWithGoogle([
				'token'=>$this->token(['claims'=>['email'=>'reader@mail.xyz']]),
				'logout'=>NULL,
			]);

			$this->assertStringContainsString('.xyz', $results['refused']);
			$this->assertSame([], $database->created, 'no account made');
		}
	}

	class GoogleTestFixtureDB {
		public $accounts = [];
		public static $trusts = NULL;		# what the last sign-in was told about "Trust this device"
		public $hide_accounts = FALSE;
		public $refuse_with = 0;

			// The first look finds nothing for each racer; a look after a refused insert sees the winner
		public function GetRecords($args) {
			if($this->hide_accounts && !$this->refused) {
				return [];
			}

			return array_values(array_filter($this->accounts, function($account) use ($args) {
				return strtolower($account['EmailAddress']) === strtolower($args['definition']['EmailAddress']);
			}));
		}

		public $refused = FALSE;

		public function CreateRecord($args) {
			$address = strtolower($args['definition']['EmailAddress']);

				// mysqli throws on a refused insert (PHP 8.1+), and DBAccess passes it on
			if($this->refuse_with) {
				throw new mysqli_sql_exception('Lock wait timeout exceeded', $this->refuse_with);
			}

			foreach($this->accounts as $account) {
				if(strtolower($account['EmailAddress']) === $address) {
					$this->refused = TRUE;

					throw new mysqli_sql_exception("Duplicate entry '" . $address . "' for key 'User.EmailAddress'", 1062);
				}
			}

			$id = count($this->accounts) + 1;
			$this->accounts[$id] = ['id'=>$id, 'EmailAddress'=>$args['definition']['EmailAddress']];

			return $this->accounts[$id];
		}
	}

?>
