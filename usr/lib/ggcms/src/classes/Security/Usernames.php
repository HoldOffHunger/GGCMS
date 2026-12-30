<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			What a username a user chooses may be (J-294).  Ben's note: "No
			quotes are brackets allowed in username."  A username is shown on
			every comment and in links to the user's page, so it may not hold
			quotes or brackets, nor control characters, nor start with "User #",
			which is how an account with no username is shown (ggusername()).

			Problem() names what's wrong, as a code the caller turns into its
			own words (the comment form's English, the preferences page's
			language files): '' when the username is fine.  Whether it's taken
			is the caller's question: it needs the database.
		*/

	class Usernames {
		public const MAX_LENGTH = 60;
		public const FORBIDDEN = '"\'`()[]{}<>';

			// Clean()
			// The username as it's saved: trimmed of every kind of space and
			// invisible formatting character at either end, not only ASCII
			// spaces, so "Ben" and "Ben" with a no-break space after it can't
			// both be taken.  Callers save Clean() of what was sent.
			// Tests: UsernamesTest, UsernamesRetestTest
		public static function Clean($username) {
			$username = (string)$username;
			if(!mb_check_encoding($username, 'UTF-8')) {
				return $username;		# Problem() refuses it; nothing to trim safely
			}

			return preg_replace('/^[\s\p{Z}\p{Cf}]+|[\s\p{Z}\p{Cf}]+$/u', '', $username);
		}

			// Problem()
			// The checks read Unicode classes, not only ASCII (J-294's retest):
			// a name of only no-break or zero-width spaces is empty, "User #7"
			// with a no-break or zero-width space or a fullwidth "#" is the
			// reserved shape, and C1 controls and format characters such as the
			// right-to-left override are refused, as is text that isn't UTF-8.
			// The zero-width joiner alone is allowed, since emoji are built
			// with it.
			// Tests: UsernamesTest, UsernamesRetestTest
		public static function Problem($username) {
			$username = (string)$username;

			if(!mb_check_encoding($username, 'UTF-8')) {
				return 'characters';
			}

			$username = self::Clean($username);
			$bare = preg_replace('/[\s\p{Z}\p{Cf}]+/u', '', $username);

			if($bare === '') {
				return 'empty';
			}

			if(mb_strlen($username, 'UTF-8') > self::MAX_LENGTH) {
				return 'too_long';
			}

			if(preg_match('/^user#/iu', str_replace(["\u{FF03}", "\u{FE5F}"], '#', $bare))) {
				return 'reserved';
			}

			if(strpbrk($username, self::FORBIDDEN) !== FALSE || preg_match('/\p{Cc}|(?!\x{200D})\p{Cf}/u', $username)) {
				return 'characters';
			}

			return '';
		}

			// EnglishMessage()
			// For the comment form, which is in English.
		public static function EnglishMessage($problem) {
			$messages = [
				'empty'=>'Choose a username.',
				'too_long'=>'Usernames can be at most ' . self::MAX_LENGTH . ' characters.',
				'characters'=>'Usernames can\'t contain quotes or brackets: " \' ` ( ) [ ] { } < >',
				'reserved'=>'Usernames can\'t start with "User #": that\'s how accounts without a name are shown.',
				'taken'=>'That username is already taken.',
			];

			return $messages[$problem] ?? '';
		}
	}

?>
