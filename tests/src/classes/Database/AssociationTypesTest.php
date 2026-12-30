<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'classes/Database/AssociationTypes.php');

		// Which associations are credits and which are recommendations (J-46)
	class AssociationTypesTest extends GGCMSTestCase {
		public function rows() {
			return [
				['id'=>1, 'Type'=>'Role', 'SubType'=>'Author', 'ChosenEntryid'=>50],
				['id'=>2, 'Type'=>'Recommendation', 'SubType'=>'10', 'ChosenEntryid'=>51],
				['id'=>3, 'Type'=>'Writing', 'SubType'=>'', 'ChosenEntryid'=>52],
				['id'=>4, 'Type'=>'recommendation', 'SubType'=>'2', 'ChosenEntryid'=>53],
				['id'=>5, 'Type'=>'', 'SubType'=>'Author', 'ChosenEntryid'=>54],
				['id'=>6, 'Type'=>'Recommendation', 'SubType'=>'', 'ChosenEntryid'=>55],
				['id'=>7, 'Type'=>'Recommendation', 'SubType'=>'2', 'ChosenEntryid'=>56],
			];
		}

		public function testIsRecommendation() {
			foreach(['Recommendation', 'recommendation', 'RECOMMENDATION'] as $type) {
				$this->assertTrue(AssociationTypes::IsRecommendation(['association'=>['Type'=>$type]]), $type);
			}

			foreach(['Role', 'Writing', '', NULL, 'Recommendations', 'Recommended by'] as $type) {
				$this->assertFalse(AssociationTypes::IsRecommendation(['association'=>['Type'=>$type]]), (string)$type);
			}

			$this->assertFalse(AssociationTypes::IsRecommendation(['association'=>NULL]));
			$this->assertFalse(AssociationTypes::IsRecommendation(['association'=>[]]));
		}

			// Every type but Recommendation, a blank one and RevoltSource's Writing with them, keyed from 0
		public function testCredits() {
			$credits = AssociationTypes::Credits(['associations'=>$this->rows()]);

			$this->assertSame([1, 3, 5], array_column($credits, 'id'));
			$this->assertSame([0, 1, 2], array_keys($credits), 'the first of them is still [0]');

				// With nothing to leave out, what came is what goes back, whatever it was
			foreach([NULL, FALSE, [], [5=>['id'=>1, 'Type'=>'Role']]] as $untouched) {
				$this->assertSame($untouched, AssociationTypes::Credits(['associations'=>$untouched]));
			}
		}

			// By number and not by letter, equals by id, and one without a number last
		public function testRecommendations() {
			$this->assertSame([4, 7, 2, 6], array_column(AssociationTypes::Recommendations(['associations'=>$this->rows()]), 'id'));
			$this->assertSame([], AssociationTypes::Recommendations(['associations'=>NULL]));
			$this->assertSame([], AssociationTypes::Recommendations(['associations'=>[['id'=>1, 'Type'=>'Role']]]));
		}

		public function testCreditsSQL() {
			$this->assertSame('Association1.Type <> \'Recommendation\'', AssociationTypes::CreditsSQL(['table'=>'Association1']));
		}

			/*
				Every query that reads the table by who or what an entry is
				credited to leaves recommendations out.  A new one that does not
				is listed here, for whoever wrote it to say which it wants.
			*/
		public function testEveryQueryOfAssociationSaysWhichItWants() {
			$unfiltered = [];

			foreach(['classes/Database/ORM.php', 'classes/Database/ORMStats.php', 'classes/Database/ORMDictionary.php', 'traits/scripts/SimpleORM.php', 'scripts/dbstatus.php'] as $file) {
				$lines = file(GGCMS_DIR . $file);

				foreach($lines as $index => $line) {
					$query = implode('', array_slice($lines, $index, 6));		# the WHERE of one built a line at a time

					if(preg_match('/(FROM|JOIN) Association\b/i', $line) && strpos($query, 'CreditsSQL') === FALSE) {
						$unfiltered[] = trim($line);
					}
				}
			}

				// A deleted entry's associations go with it, whatever they said of it
			$this->assertSame([
				'\'query\'=>\'SELECT * FROM Association WHERE ChosenEntryid = ?\',',
				'$sql = \'DELETE FROM Association WHERE ChosenEntryid = ?;\';',
				'\'FROM Association AS Association1 \' .',		# ORMStats, whose WHERE is forty lines on
			], $unfiltered);
			$this->assertStringContainsString('WHERE Association1.ChosenEntryid = ? AND \' . AssociationTypes::CreditsSQL', file_get_contents(GGCMS_DIR . 'classes/Database/ORMStats.php'));
		}
	}

?>
