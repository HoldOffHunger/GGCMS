<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class ModifyAssociationReuseTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();
			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/modify-association.php']);
			$this->requireEngine(['file'=>'modules/html/modify-results.php']);
		}

		public function testTypeInputsHaveClassesAndEscapedValues() {
			$module = $this->newWithoutConstructor(['class'=>'module_modifyassociation']);
			$type = $module->TypeInput(['list'=>'Association_Type', 'name'=>'association_Type', 'field'=>'Type',
				'record'=>['Type'=>'Role "<&'], 'mode'=>'blank']);
			$subtype = $module->TypeInput(['list'=>'Association_SubType', 'name'=>'association_SubType', 'field'=>'SubType',
				'record'=>NULL, 'mode'=>'hidden']);

			$this->assertStringContainsString('class="association_Type"', $type);
			$this->assertStringContainsString('value="Role &quot;&lt;&amp;"', $type);
			$this->assertStringContainsString('class="association_SubType"', $subtype);
			$this->assertStringNotContainsString('value=', $subtype);
		}

		public function testSavedAssociationsJsonIncludesTitlesAndOmitsBlankRows() {
			$module = $this->newWithoutConstructor(['class'=>'module_modifyresults']);
			$module->that = new class {
				public $association = [
					['ChosenEntryid'=>12, 'entry'=>['Title'=>'Author </script>'], 'Type'=>'Role', 'SubType'=>'Author'],
					['ChosenEntryid'=>37, 'Type'=>'Role', 'SubType'=>'Translator'],
					['ChosenEntryid'=>0],
				];

				public function Param($parameter) {
					return '{"37":"Translator Name"}';
				}
			};

			ob_start();
			$module->DisplaySavedAssociations();
			$output = ob_get_clean();

			$this->assertSame(1, substr_count($output, '</script>'));
			$this->assertMatchesRegularExpression('/^<script type="application\/json" id="ggcms-saved-associations">/', $output);
			$this->assertSame([
				['ChosenEntryid'=>'12', 'Title'=>'Author </script>', 'Type'=>'Role', 'SubType'=>'Author'],
				['ChosenEntryid'=>'37', 'Title'=>'Translator Name', 'Type'=>'Role', 'SubType'=>'Translator'],
			], json_decode(substr($output, strpos($output, '>') + 1, -strlen('</script>')), TRUE));
		}

			// What was recommended for the last entry is not offered again for the next
		public function testSavedAssociationsLeaveOutRecommendations() {
			$module = $this->newWithoutConstructor(['class'=>'module_modifyresults']);
			$module->that = new class {
				public $association = [
					['ChosenEntryid'=>51, 'Type'=>'Recommendation', 'SubType'=>'1'],
					['ChosenEntryid'=>12, 'entry'=>['Title'=>'Author'], 'Type'=>'Role', 'SubType'=>'Author'],
				];

				public function Param($parameter) {
					return '{}';
				}
			};

			ob_start();
			$module->DisplaySavedAssociations();
			$output = ob_get_clean();

			$this->assertStringContainsString('"12"', $output);
			$this->assertStringNotContainsString('Recommendation', $output);
		}

			// A choice of people has no text in it, so a recommendation's row holds its id instead, and a save keeps it
		public function testARecommendationsRowKeepsItsEntry() {
			$module = $this->newWithoutConstructor(['class'=>'module_modifyassociation']);
			$module->that = new class {
				public $chosen = [];

				public function showAssociationRawIds() {
					return FALSE;
				}

				public function displayAssociations($args) {
					$this->chosen[] = $args['selected'] ?? NULL;
				}
			};
			$module->form = new class {
				public $fields = [];

				public function DisplayFormField($args) {
					$this->fields[] = $args;
				}
			};

			ob_start();
			$module->DisplayChosenEntry(['mode'=>'row', 'record'=>['ChosenEntryid'=>'1317', 'Type'=>'Recommendation', 'SubType'=>'1']]);
			$this->assertSame('', ob_get_clean());
			$this->assertSame('1317', $module->form->fields[0]['value']);
			$this->assertSame([], $module->that->chosen);

			ob_start();
			$module->DisplayChosenEntry(['mode'=>'row', 'record'=>['ChosenEntryid'=>'12', 'Type'=>'Role', 'SubType'=>'Author']]);
			$module->DisplayChosenEntry(['mode'=>'blank', 'record'=>NULL]);
			$this->assertStringContainsString('<select', ob_get_clean());
			$this->assertSame(['12', NULL], $module->that->chosen);
			$this->assertCount(1, $module->form->fields);
		}
	}

?>
