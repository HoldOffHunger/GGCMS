<?php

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
	}

?>
