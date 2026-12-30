<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		What an Association row is for, by its Type (J-46).

		Until December 2026 every association was a credit: a Role -- an
		author, an editor, an artist -- or, on RevoltSource, the Writing a
		quote is from.  Every reader took whatever rows an entry had, and the
		first of them for its author.  A Recommendation is in the same table
		and is none of those: Entryid is the entry read, ChosenEntryid the
		entry to read next, and SubType its place in the list, 1 first.

		So every reader of Association says which it wants, and asks here:

		  Credits()          the rows that say who or what an entry is by,
		                     about or from: every type but Recommendation.
		                     Not "Type = Role" alone, since RevoltSource's
		                     4,106 Writing rows, and nine Author rows of
		                     RevoltLib's with a blank Type, are shown today
		  Recommendations()  the rows that say what to read next, in order
		  CreditsSQL()       the first of these, for a query that reads the
		                     table itself

		The ORM divides them as it loads: an entry's 'association' and
		'associated' hold credits, and 'recommendation' is there only when the
		entry has some.
	*/

	class AssociationTypes {
		const RECOMMENDATION = 'Recommendation';

			// IsRecommendation()
			// Tests: AssociationTypesTest::testIsRecommendation()
			// Test file: tests/src/classes/Database/AssociationTypesTest.php
			// Read as CreditsSQL()'s query reads it: the column's collation does not mind case.

		public static function IsRecommendation($args) {
			$type = $args['association']['Type'] ?? '';

			return is_string($type) && strcasecmp($type, static::RECOMMENDATION) === 0;
		}

			// Credits()
			// Tests: AssociationTypesTest::testCredits()
			// Test file: tests/src/classes/Database/AssociationTypesTest.php
			// Handed back as they came when there is nothing to leave out.

		public static function Credits($args) {
			$associations = $args['associations'];

			if(!is_array($associations)) {
				return $associations;
			}

			$credits = [];

			foreach($associations as $association) {
				if(!static::IsRecommendation(['association'=>$association])) {
					$credits[] = $association;
				}
			}

			return count($credits) === count($associations) ? $associations : $credits;
		}

			// Recommendations()
			// Tests: AssociationTypesTest::testRecommendations()
			// Test file: tests/src/classes/Database/AssociationTypesTest.php
			// By SubType as a number, 2 before 10; one without a number goes last, and equals go by id.

		public static function Recommendations($args) {
			$recommendations = [];

			foreach((array)$args['associations'] as $association) {
				if(static::IsRecommendation(['association'=>$association])) {
					$recommendations[] = $association;
				}
			}

			usort($recommendations, function($a, $b) {
				return [static::Place(['association'=>$a]), (int)($a['id'] ?? 0)] <=> [static::Place(['association'=>$b]), (int)($b['id'] ?? 0)];
			});

			return $recommendations;
		}

		public static function Place($args) {
			$place = trim((string)($args['association']['SubType'] ?? ''));

			return ctype_digit($place) ? (int)$place : PHP_INT_MAX;
		}

			// CreditsSQL()
			// Tests: AssociationTypesTest::testCreditsSQL()
			// Test file: tests/src/classes/Database/AssociationTypesTest.php
			// A fixed clause: the table's name or alias comes from the code that asks, and there is no value in it.

		public static function CreditsSQL($args) {
			return $args['table'] . '.Type <> \'' . static::RECOMMENDATION . '\'';
		}
	}

?>
