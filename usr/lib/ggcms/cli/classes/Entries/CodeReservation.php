<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Decides what to do with one row of a reservations file: an old address
		that should lead to an entry, written into EntryCodeReservation so that
		HandlerRedirects::handleReservedCodeRedirect() sends it to the entry's
		page with a 301 (J-249, J-554).

		The belt writes a reservation only as a side effect of changing an
		entry's code: the old code, and the old path of the entry and each of
		its children.  An old address that never passed through the belt --
		RevoltLib's old URL style, from before reservations existed, or a
		chapter whose book was renamed before children were reserved too --
		has nothing to lead it anywhere, so it is a 404.  This is the one way
		to add the row the belt would have added.

		A code is reserved the way the belt reserves it, decoded and without
		its leading slash: `anarchism/notes-[feb-1887]` for a path, or a bare
		`notes-[feb-1887]`.  A path is the safer of the two, because the
		handler asks for the whole path first, and a bare code is shared by
		every entry ever coded that way (EarthFluent has thirteen lessons of
		each code).

		Kept apart from the database so the decisions can be tested on their
		own.  CodeReservationWriter does the reading and the writing.
	*/

	class CodeReservation {
		public $longest;

		public function __construct($args) {
			$this->longest = $args['longest'] ?? 510;		# EntryCodeReservation.Code is varchar(510)
		}

			// Normalise()
			// -----------------------------------------------

			/*
				The code as the handler will ask for it: no slash at either end,
				and no script on the end, since `.../view.php` and `.../` are one
				entry's address.  NULL for anything that can't be a reservation:
				empty, too long, or holding a character that never reaches the
				path (`?` starts the query, `#` the fragment), whitespace or a
				control character.
			*/

		public function Normalise($args) {
			$code = (string)($args['code'] ?? '');

			$code = trim($code, '/');
			$code = preg_replace('#(^|/)[A-Za-z_]+\.(php|brf|epub|txt|pdf)$#', '', $code);
			$code = trim($code, '/');

			if($code === '') {
				return NULL;
			}

			if(preg_match('/[?#\s\x00-\x1F\x7F]/u', $code)) {
				return NULL;
			}

			if(!mb_check_encoding($code, 'UTF-8')) {
				return NULL;
			}

			if(mb_strlen($code, 'UTF-8') > $this->longest) {
				return NULL;
			}

			if(strpos($code, '//') !== FALSE) {
				return NULL;
			}

			return $code;
		}

			// Decide()
			// -----------------------------------------------

			/*
				Given what the database says about a row, one outcome:

				  insert    -- write it
				  same      -- already reserved for this entry; nothing to do
				  taken     -- reserved for another entry; never moved
				  live      -- a bare code that is some entry's current code,
				               which the matching-code redirect already answers
				  repeated  -- the same code earlier in this file
				  bad id    -- Entryid, or a given Assignmentid, isn't a whole positive number
				  bad code  -- Normalise() refused it
				  no entry  -- no entry with that id
				  no assignment, which assignment -- the entry has no place,
				               or more than one and the row didn't say which

				The lookups are passed in, not made here:
				  entry_exists   bool
				  assignments    the entry's Assignment ids
				  live_code      bool, only asked for a bare code
				  reservations   [['Entryid'=>, 'Assignmentid'=>], ...] for this code
				  seen           codes already taken by earlier rows of the file
			*/

			// An id as the file gives it, or NULL unless it is a whole positive number: "104oops" must never be read
			// as entry 104 and send readers to it (R-249.2, Lola)
		public static function Id($value) {
			$value = trim((string)$value);
			return preg_match('/^[1-9][0-9]{0,9}$/', $value) ? (int)$value : NULL;
		}

		public function Decide($args) {
			$row = $args['row'];
			$code = $this->Normalise(['code'=>$row['Code'] ?? '']);

			if((self::Id($row['Entryid'] ?? '') === NULL) ||
					((trim((string)($row['Assignmentid'] ?? '')) !== '') && (self::Id($row['Assignmentid']) === NULL))) {
				return ['outcome'=>'bad id', 'code'=>(string)($row['Code'] ?? '')];
			}

			if($code === NULL) {
				return ['outcome'=>'bad code', 'code'=>(string)($row['Code'] ?? '')];
			}

			if(in_array($code, $args['seen'] ?? [], TRUE)) {
				return ['outcome'=>'repeated', 'code'=>$code];
			}

			if(empty($args['entry_exists'])) {
				return ['outcome'=>'no entry', 'code'=>$code];
			}

			$assignments = array_map('intval', $args['assignments'] ?? []);
			$wanted = (int)self::Id($row['Assignmentid'] ?? '');

			if(!count($assignments)) {
				return ['outcome'=>'no assignment', 'code'=>$code];
			}

			if($wanted) {
				if(!in_array($wanted, $assignments, TRUE)) {
					return ['outcome'=>'which assignment', 'code'=>$code];
				}
				$assignmentid = $wanted;
			} elseif(count($assignments) === 1) {
				$assignmentid = $assignments[0];
			} else {
				return ['outcome'=>'which assignment', 'code'=>$code];
			}

			foreach($args['reservations'] ?? [] as $reservation) {
				if((int)$reservation['Entryid'] === self::Id($row['Entryid'])) {
					return ['outcome'=>'same', 'code'=>$code, 'assignmentid'=>$assignmentid];
				}
			}

			if(count($args['reservations'] ?? [])) {
				return ['outcome'=>'taken', 'code'=>$code];
			}

			if((strpos($code, '/') === FALSE) && !empty($args['live_code'])) {
				return ['outcome'=>'live', 'code'=>$code];
			}

			return ['outcome'=>'insert', 'code'=>$code, 'assignmentid'=>$assignmentid];
		}
	}

?>
