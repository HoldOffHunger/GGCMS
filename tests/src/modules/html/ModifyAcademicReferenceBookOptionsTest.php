<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// The Book select of an academic reference's row on the Edit form (J-952)
	class ModifyAcademicReferenceBookOptionsTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();

			$this->requireEngine(['file'=>'modules/spacing.php']);
			$this->requireEngine(['file'=>'modules/html/modify-academic-reference.php']);
		}

		public function subject() {
			return $this->newWithoutConstructor(['class'=>'module_modifyacademicreference']);
		}

		public function books() {
			return [['id'=>36368, 'Title'=>'We Do Not Fear Anarchy, We Invoke It'], ['id'=>36369, 'Title'=>'Seeing Like a State']];
		}

		public function values($options) {
			return array_map(function($option) { return (string)$option['optionvalue']; }, $options);
		}

		public function testASourceOutsideTheReferenceBranchIsOfferedSoASaveKeepsIt() {
			$options = $this->subject()->BookOptions(['books'=>$this->books(), 'chosen'=>'6055']);

			$this->assertSame(['', '36368', '36369', '6055'], $this->values($options));
			$this->assertSame('Entry 6055 (not a Reference book)', $options[3]['optiontitle']);
		}

		public function testAReferenceBookIsListedOnceAndANewRowAddsNothing() {
			$this->assertSame(['', '36368', '36369'], $this->values($this->subject()->BookOptions(['books'=>$this->books(), 'chosen'=>'36369'])));
			$this->assertSame(['', '36368', '36369'], $this->values($this->subject()->BookOptions(['books'=>$this->books(), 'chosen'=>''])));
			$this->assertSame(['', '36368', '36369'], $this->values($this->subject()->BookOptions(['books'=>$this->books(), 'chosen'=>'0'])));
		}
	}

?>
