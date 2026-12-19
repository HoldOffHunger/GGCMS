<?php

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

			// Problem()
			// Tests: UsernamesTest
		public static function Problem($username) {
			$username = trim((string)$username);

			if($username === '') {
				return 'empty';
			}

			if(mb_strlen($username, 'UTF-8') > self::MAX_LENGTH) {
				return 'too_long';
			}

			if(strpbrk($username, self::FORBIDDEN) !== FALSE || preg_match('/[\x00-\x1F\x7F]/', $username)) {
				return 'characters';
			}

			if(preg_match('/^user\s*#/i', $username)) {
				return 'reserved';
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
