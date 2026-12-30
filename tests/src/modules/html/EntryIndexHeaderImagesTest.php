<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'modules/spacing.php');
	require_once(GGCMS_DIR . 'modules/html/entry-header.php');
	require_once(GGCMS_DIR . 'modules/html/entry-index-header.php');

	/*
		The five pictures at the head of a section: one large, four small.
		The site's logo used to take a small place before the section's own
		pictures were counted.
	*/

	class EntryIndexHeaderImagesTest extends GGCMSTestCase {
		private function Pictures($ids) {
			return array_map(function($id) {
				return ['id'=>$id, 'Description'=>''];
			}, $ids);
		}

		private function Shown($args) {
			$that = new stdClass();
			$that->entry = ['id'=>4, 'image'=>$this->Pictures($args['own']), 'association'=>[]];
			$that->master_record = ['id'=>3, 'image'=>$this->Pictures(['logo'])];
			$that->record_list = [];
			$that->children = array_map(function($id) {
				return ['id'=>$id, 'image'=>$this->Pictures([$id]), 'children'=>[]];
			}, $args['children'] ?? []);

			$header = new module_entryindexheader(['that'=>$that, 'main_text'=>'', 'sub_text'=>'', 'sub2_text'=>'', 'sub_title'=>'']);
			$images = $header->getImages();

			return array_merge([$images['primary']['id'] ?? ''], array_slice(array_column($images['headercluster'], 'id'), 0, 4));
		}

		public function testFivePicturesLeaveNoRoomForTheLogo() {
			$this->assertSame(['a', 'b', 'c', 'd', 'e'], $this->Shown(['own'=>['a', 'b', 'c', 'd', 'e']]));
		}

		public function testTheLogoFillsTheLastPlaceWhenThereIsNothingElse() {
			$this->assertSame(['a', 'b', 'c', 'd', 'logo'], $this->Shown(['own'=>['a', 'b', 'c', 'd']]));
		}

		public function testAChildsPictureComesBeforeTheLogo() {
			$this->assertSame(['a', 'b', 'c', 'd', 'child'], $this->Shown(['own'=>['a', 'b', 'c', 'd'], 'children'=>['child']]));
		}

		public function testASectionWithoutPicturesShowsTheLogoOnce() {
			$this->assertSame(['logo'], $this->Shown(['own'=>[]]));
		}
	}

?>
