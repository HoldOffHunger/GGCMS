<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class WarRoomTagSuggestionsTest extends GGCMSTestCase {
			/*
				J-313: the war room marks a suggestion by its id, on any site.
				Marked that way a suggested tag would read "Added" and never
				have been.
			*/

		private function warroom($type) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);

			foreach(['DBAdminFunctions', 'DBFunctions', 'SimpleForms'] as $trait) {
				if(!trait_exists($trait, FALSE)) {
					ggreq('traits/scripts/' . $trait . '.php');
				}
			}

			if(!class_exists('warroom', FALSE)) {
				eval('?>' . preg_replace('/^\s*ggreq\(.*$/m', '', file_get_contents(GGCMS_DIR . 'scripts/warroom.php')));
			}

			$client_db = new class($type) {
				public $row;
				public function __construct($type) { $this->row = ['id'=>4, 'SuggestionType'=>$type, 'Approved'=>0, 'Rejected'=>0]; }

				public function RunQuery($args) {
					if(preg_match('/^UPDATE Suggestion SET (\w+) = TRUE WHERE id = \?(.*)$/', $args['sql'], $matches)) {
						if($matches[2] === '' || (str_contains($matches[2], "SuggestionType <> 'Tag'") && $this->row['SuggestionType'] !== 'Tag')) {
							$this->row[$matches[1]] = 1;
						}

						return [];
					}

					return [$this->row];
				}
			};

			return new class($client_db) extends warroom {
				public $client_db;
				public function __construct($client_db) { $this->client_db = $client_db; }
				public function getClientAndId() { return ['client'=>'example.com', 'id'=>4]; }
				public function getClientDB($args) { return $this->client_db; }
			};
		}

		public function testATagIsNotMarkedFromHere() {
			foreach(['acceptSuggestion'=>'Approved', 'rejectSuggestion'=>'Rejected'] as $action => $field) {
				$warroom = $this->warroom('Tag');
				$this->assertFalse($warroom->$action());
				$this->assertSame(0, $warroom->client_db->row[$field]);

				$warroom = $this->warroom('URL');
				$this->assertTrue($warroom->$action());
				$this->assertSame(1, $warroom->client_db->row[$field], 'a link is, as before');
			}
		}
	}

?>
