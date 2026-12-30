<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'modules/html/modify-records.php');

		/*
			An entry's associations on a modify.php form: the entry it is
			associated with, by raw id or chosen from a list, and the
			association's type and subtype, typed with the suggestions
			displayAssociationTypes() printed above the form.

			As Edit always printed them, the blank row's type and subtype
			are those of the last association looked at, shown or not --
			the loop's variable was still set -- and are blank when there
			were none.
		*/

	class module_modifyassociation extends module_modifyrecords {
		public function Records() {
			return $this->that->association;
		}

		public function IsShown($args) {
			return $args['record'] && strlen($args['record']['ChosenEntryid']);
		}

		public function Slug() {
			return 'association';
		}

		public function AddLabel() {
			return 'Add Association';
		}

		public function DisplayAddButton($args) {
			parent::DisplayAddButton($args);
			print('<button type="button" id="reuse-last-association" class="float-right" disabled title="No saved associations to reuse.">Reuse last</button>');

			return TRUE;
		}

		public function DisplayFields($args) {
			$mode = $args['mode'];
			$record = $mode === 'blank' ? $this->last_record : $args['record'];

			print('<span data-ggcms-association>Entry ID Associated With : ');

			$this->DisplayChosenEntry($args);

			print('Type : ');
			print($this->TypeInput(['list'=>'Association_Type', 'name'=>'association_Type', 'field'=>'Type', 'record'=>$record, 'mode'=>$mode]));

			print('SubType : ');
			print($this->TypeInput(['list'=>'Association_SubType', 'name'=>'association_SubType', 'field'=>'SubType', 'record'=>$record, 'mode'=>$mode]));
			print('</span>');

			return TRUE;
		}

			// IsRecommendation()
			// Tests: ModifyAssociationReuseTest::testARecommendationsRowKeepsItsEntry()
			// Test file: tests/src/modules/html/ModifyAssociationReuseTest.php
			/*
				What an entry recommends may be any entry, and the list of
				choices is the people's or the artists'.  Shown as a choice it
				was not among them, so "(none)" was selected and a save lost it.
				Its row takes the id instead.
			*/

		public function IsRecommendation($args) {
			return $args['mode'] === 'row' && AssociationTypes::IsRecommendation(['association'=>$args['record']]);
		}

			// Add's blank choice is marked for the Replicate button to fill.

		public function DisplayChosenEntry($args) {
			$mode = $args['mode'];
			$name = $this->Name(['name'=>'ChosenEntryid', 'mode'=>$mode]);
			$class = $this->adding && $mode === 'blank' ? 'ChosenEntryid' : NULL;

			if($this->that->showAssociationRawIds() || $this->IsRecommendation($args)) {
				$id_args = ['type'=>'text', 'name'=>$name, 'size'=>40, 'maxlength'=>255, 'class'=>$class];

				if($mode === 'row') {
					$id_args['value'] = $args['record']['ChosenEntryid'];
				}

				$this->form->DisplayFormField($id_args);

				return TRUE;
			}

			print('<select' . ($class ? ' class="' . ggattr($class) . '"' : '') . ' name="' . ggattr($name) . '">');
			$this->that->displayAssociations($this->AssociationsArgs($args));
			print('</select>');

			return TRUE;
		}

			// What displayAssociations() is given to list the choices: a
			// row's choice is selected.

		public function AssociationsArgs($args) {
			if($args['mode'] === 'row') {
				return ['selected'=>$args['record']['ChosenEntryid'], 'defaultblankoption'=>TRUE];
			}

			return ['defaultblankoption'=>TRUE];
		}

			// The hidden row's inputs have no value at all; the others' have
			// one, empty or not.

		public function TypeInput($args) {
			$input = '<input type="text" list="' . ggattr($args['list']) . '" name="' . ggattr($this->Name($args)) . '" class="' . ggattr($args['name']) . '" size="40" maxlength="255"';

			if($args['mode'] !== 'hidden') {
				$input .= ' value="' . htmlspecialchars((string)($args['record'][$args['field']] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8') . '"';
			}

			return $input . '>';
		}
	}

?>
