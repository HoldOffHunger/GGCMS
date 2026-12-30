<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The judgements UserAccountChecker makes once the rows are in: which
		accounts are duplicates, which pair was made together, which account
		to keep, which can never sign in, and what a merge would do.  None of
		it needs a database; the queries are checked by running the tool
		against Fumiko's copies.
	*/

	class UserAccountCheckerTest extends GGCMSTestCase {
		public function newChecker($args = []) {
			$this->requireCLI(['file'=>'classes/Database/UserAccountChecker.php']);

			$checker = new UserAccountChecker([
				'argv'=>$args['argv'] ?? ['check_user_accounts.php'],
			]);

			ob_start();
			$checker->setArguments();
			ob_end_clean();

			return $checker;
		}

		public function account($args) {
			return $args + ['Username'=>'', 'EmailAddress'=>'', 'PasswordHash'=>'', 'PasswordHex'=>'30' . str_repeat('0', 62), 'OriginalCreationDate'=>'2021-01-01 00:00:00'];
		}

		public function testSetArguments() {
			$checker = $this->newChecker(['argv'=>['check_user_accounts.php', '--site=revoltlib.com, earthfluent', '--merge=24,25', '--apply']]);

			$this->assertSame(['revoltlib', 'earthfluent'], $checker->arguments['site']);
			$this->assertSame(['keep'=>24, 'drop'=>25], $checker->arguments['merge']);
			$this->assertTrue($checker->arguments['apply']);
			$this->assertFalse($checker->arguments['all']);
		}

		public function testSetArgumentsRefusesABadMerge() {
			foreach(['--merge=24', '--merge=24,24', '--merge=0,5', '--merge=a,b'] as $merge) {
				$checker = $this->newChecker(['argv'=>['check_user_accounts.php', '--site=revoltlib', $merge]]);

				$this->assertSame([], $checker->arguments['merge'], $merge);
				$this->assertTrue($checker->arguments['help'], $merge);
			}
		}

		public function testFindsAPlantedDoubleSignIn() {
			$checker = $this->newChecker();

			$accounts = [
				$this->account(['id'=>23, 'EmailAddress'=>'someone@example.test', 'OriginalCreationDate'=>'2020-11-01 09:00:00']),
				$this->account(['id'=>24, 'EmailAddress'=>'Reader@Example.test', 'OriginalCreationDate'=>'2020-11-28 14:02:11']),
				$this->account(['id'=>25, 'EmailAddress'=>'reader@example.test', 'OriginalCreationDate'=>'2020-11-28 14:02:11']),
			];

			$findings = $checker->findProblems([
				'accounts'=>$accounts,
				'owned'=>[25=>['UserSession'=>1]],
				'admins'=>[],
				'orphans'=>['LikeDislike'=>0],
			]);

			$this->assertCount(1, $findings);
			$this->assertStringStartsWith('duplicate email: account 24 (made 2020-11-28 14:02:11; owns nothing) and account 25 (made 2020-11-28 14:02:11; 1 UserSession)', $findings[0]);
			$this->assertStringContainsString('made together: double sign-in', $findings[0]);
			$this->assertStringContainsString('to merge: --merge=25,24', $findings[0], 'the account with the session is kept');
			$this->assertStringNotContainsString('@', $findings[0], 'no address is printed');
		}

		public function testASecondSignUpDaysLaterIsNotADoubleSignIn() {
			$checker = $this->newChecker();

			$findings = $checker->findProblems([
				'accounts'=>[
					$this->account(['id'=>3, 'Username'=>'anna', 'PasswordHash'=>'$2y$12$x', 'OriginalCreationDate'=>'2022-01-01 00:00:00']),
					$this->account(['id'=>9, 'Username'=>'Anna', 'PasswordHash'=>'$2y$12$y', 'OriginalCreationDate'=>'2022-03-01 00:00:00']),
				],
				'owned'=>[],
				'admins'=>[9=>TRUE],
				'orphans'=>[],
			]);

			$this->assertCount(1, $findings);
			$this->assertStringStartsWith('duplicate username: account 3', $findings[0]);
			$this->assertStringContainsString('account 9 (made 2022-03-01 00:00:00; admin)', $findings[0]);
			$this->assertStringNotContainsString('double sign-in', $findings[0]);
			$this->assertStringContainsString('--merge=3,9', $findings[0], 'neither has a session: the older is kept');
		}

		public function testAccountsThatCannotSignIn() {
			$checker = $this->newChecker();

			$findings = $checker->findProblems([
				'accounts'=>[
					$this->account(['id'=>1, 'Username'=>'admin', 'PasswordHex'=>strtoupper(hash('sha256', 'x'))]),	# legacy SHA-256: can sign in
					$this->account(['id'=>2, 'EmailAddress'=>'google@example.test']),									# Google: can sign in
					$this->account(['id'=>3]),																		# nothing at all
					$this->account(['id'=>4, 'Username'=>'ghost']),													# a name and no way in
					$this->account(['id'=>5, 'Username'=>'zero', 'PasswordHex'=>str_repeat('0', 64)]),
				],
				'owned'=>[],
				'admins'=>[],
				'orphans'=>['Comment'=>2, 'UserSession'=>0],
			]);

			$this->assertSame([
				'no name: account 3 has neither a username nor an email address',
				'cannot sign in: account 4 has no password and no email address Google could sign in with',
				'cannot sign in: account 5 has no password and no email address Google could sign in with',
				'orphans: 2 Comment row(s) belong to an account that is gone',
			], $findings);
		}

			// J-244: a trusted device left behind by a merge would belong to nobody
		public function testATrustedDeviceIsAnAccountsOwn() {
			$this->assertSame('Userid', $this->newChecker()->ownerTables()['UserTrustedDevice']);
		}

		public function testMergeStatements() {
			$checker = $this->newChecker();

			$steps = $checker->mergeStatements([
				'database'=>'revoltlib',
				'keep'=>25,
				'drop'=>24,
				'keepaccount'=>['Username'=>'', 'EmailAddress'=>'reader@example.test'],
				'dropaccount'=>['Username'=>'reader', 'EmailAddress'=>'reader@example.test'],
				'tables'=>['UserSession'=>'Userid', 'UserAdmin'=>'Userid', 'LikeDislike'=>'Userid', 'UserPermission'=>'Usernameid'],
			]);

			$this->assertSame([
				'votes on an entry both voted on, the kept vote taking the earlier first date',
				'LikeDislike rows both accounts hold, the dropped copy deleted',
				'UserAdmin rows both accounts hold, the dropped copy deleted',
				'UserSession rows moved',
				'UserAdmin rows moved',
				'LikeDislike rows moved',
				'UserPermission rows moved',
				'account 24 deleted',
				'Username copied to the kept account',
			], array_column($steps, 'label'));

			$this->assertSame('UPDATE `revoltlib`.UserPermission SET Usernameid = ? WHERE Usernameid = ?', $steps[6]['sql']);
			$this->assertSame([25, 24], $steps[6]['values']);
			$this->assertSame([24], $steps[6]['countvalues']);
			$this->assertSame('DELETE FROM `revoltlib`.User WHERE id = ?', $steps[7]['sql']);
		}

			/*
				R-254.1, finding 2: copying the dropped account's address onto
				the kept one while the dropped one still holds it is refused by
				User's email key, so the whole merge rolled back.  The dropped
				account goes first, and its address is copied as a value.
			*/

		public function testMergeCopiesTheAddressOnlyOnceTheDroppedAccountIsGone() {
			$steps = $this->newChecker()->mergeStatements([
				'database'=>'revoltlib',
				'keep'=>10,
				'drop'=>11,
				'keepaccount'=>['Username'=>'kropotkin', 'EmailAddress'=>''],
				'dropaccount'=>['Username'=>'Kropotkin', 'EmailAddress'=>'peter@example.test'],
				'tables'=>[],
			]);

			$labels = array_column($steps, 'label');
			$deleted = array_search('account 11 deleted', $labels, TRUE);
			$copied = array_search('EmailAddress copied to the kept account', $labels, TRUE);

			$this->assertIsInt($deleted);
			$this->assertIsInt($copied);
			$this->assertLessThan($copied, $deleted, 'the dropped account is deleted before its address is copied');
			$this->assertSame('UPDATE `revoltlib`.User SET EmailAddress = ? WHERE id = ?', $steps[$copied]['sql']);
			$this->assertSame(['peter@example.test', 10], $steps[$copied]['values']);
		}

			/*
				R-254.1, finding 3: where both voted on an entry, a withdrawn
				vote kept over the dropped account's live one took a like off
				the page.  The kept vote takes the live vote first.
			*/

		public function testMergeKeepsTheLiveVoteWhereTheKeptOneIsWithdrawn() {
			$steps = $this->newChecker()->mergeStatements([
				'database'=>'revoltlib',
				'keep'=>24,
				'drop'=>25,
				'keepaccount'=>['Username'=>'', 'EmailAddress'=>'pair@example.test'],
				'dropaccount'=>['Username'=>'', 'EmailAddress'=>'pair2@example.test'],
				'tables'=>['LikeDislike'=>'Userid'],
				'likeactive'=>TRUE,
			]);

			$this->assertSame('votes on an entry both voted on where only the dropped vote is live, the kept vote taking it', $steps[0]['label']);
			$this->assertSame('UPDATE `revoltlib`.LikeDislike k JOIN `revoltlib`.LikeDislike d ON d.Entryid = k.Entryid SET k.LikeOrDislike = d.LikeOrDislike, k.Active = 1 WHERE k.Userid = ? AND d.Userid = ? AND k.Active = 0 AND d.Active = 1', $steps[0]['sql']);
			$this->assertSame([24, 25], $steps[0]['values']);

				// Before the schema patch there is no Active column, and no withdrawn vote to fix
			$steps = $this->newChecker()->mergeStatements([
				'database'=>'revoltlib',
				'keep'=>24,
				'drop'=>25,
				'keepaccount'=>['Username'=>'', 'EmailAddress'=>'pair@example.test'],
				'dropaccount'=>['Username'=>'', 'EmailAddress'=>'pair2@example.test'],
				'tables'=>['LikeDislike'=>'Userid'],
				'likeactive'=>FALSE,
			]);

			$this->assertSame('votes on an entry both voted on, the kept vote taking the earlier first date', $steps[0]['label']);
		}
	}

?>
