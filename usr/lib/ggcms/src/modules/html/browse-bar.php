<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			The bar over a page of results: which of them this page shows,
			and how many to show at a time, and in what order where the site
			offers more than one.  The form posts back to the page it is on,
			with the fields view.php reads -- perpage, CustomPerPage, page
			and sort.

				ggreq('modules/html/browse-bar.php');
				$browse_bar = new module_browsebar(['that'=>$this]);
				$browse_bar->Display();
		*/

	class module_browsebar extends module_spacing {
		public $that;

		public function __construct($args) {
			$this->that = $args['that'];
		}

		public function Display() {
			print('<div class="block page-wide browse-bar">');
			$this->DisplayCount();
			$this->DisplayPerPage();
			print('</div>');

			return TRUE;
		}

		public function DisplayCount() {
			$total = (int) $this->that->entry_count;
			$start = (int) $this->that->child_record_start_index;
			$end = (int) $this->that->child_record_end_index;

			print('<p class="browse-count">');

			if($total < 1) {
				print('Nothing here yet.');
			} elseif($start <= 1 && $end >= $total) {
				print('Showing all <strong>' . number_format($total) . '</strong>');
			} else {
				print('Showing <strong>' . number_format($start) . '&ndash;' . number_format($end) . '</strong> of <strong>' . number_format($total) . '</strong>');
			}

			print('</p>');

			return TRUE;
		}

			/*
				Only where it can change something: the smallest choice is
				ten, so a list of ten or fewer on a single page has no use
				for it.  The custom box shows only while Custom is chosen.

				The order menu shows where the site offers more than one
				order (J-257), on a list of more than one.
			*/

		public function DisplayPerPage() {
			$offers_sizes = !((int) $this->that->entry_count <= 10 && (int) $this->that->total_pages < 2);
			$sorts = (array) ($this->that->browse_sorts ?? []);
			$offers_sorts = count($sorts) > 1 && (int) $this->that->entry_count > 1;

			if(!$offers_sizes && !$offers_sorts) {
				return FALSE;
			}

			$perpage = (int) $this->that->perpage;
			$custom = !empty($this->that->custom_per_page_selected);

			print('<form class="browse-perpage" method="post">');

			if($offers_sorts) {
				$this->DisplaySort(['sorts'=>$sorts]);
			}

			if(!$offers_sizes) {
				print('<input type="hidden" name="perpage" value="' . ggattr($perpage) . '">');
				print('<input type="hidden" name="page" value="1">');
				print('<button class="btn btn-line" type="submit">Update</button>');
				print('</form>');

				return TRUE;
			}

			print('<label for="perpage">Per page</label>');
			print('<select id="perpage" name="perpage">');

			for($i = 10; $i <= 200; $i += 10) {
				print('<option value="' . ggattr($i) . '"' . ($i === $perpage && !$custom ? ' selected' : '') . '>' . $i . '</option>');
			}

			print('<option value="custom"' . ($custom ? ' selected' : '') . '>Custom</option>');
			print('</select>');
			print('<input id="CustomPerPage" name="CustomPerPage" type="number" min="1" value="' . ggattr($perpage) . '" aria-label="How many per page">');
			print('<input type="hidden" name="page" value="1">');
			print('<button class="btn btn-line" type="submit">Update</button>');
			print('</form>');

			return TRUE;
		}

		public function DisplaySort($args) {
			$labels = $this->SortLabels();
			$current = $this->that->browse_sort ?? $args['sorts'][0];

			print('<label for="browse-sort">Order</label>');
			print('<select id="browse-sort" name="sort">');

			foreach($args['sorts'] as $sort) {
				print('<option value="' . ggattr($sort) . '"' . ($sort === $current ? ' selected' : '') . '>' . ggattr($labels[$sort] ?? $sort) . '</option>');
			}

			print('</select>');

			return TRUE;
		}

		public function SortLabels() {
			return [
				'title'=>'By title',
				'newest'=>'Newest',
				'oldest'=>'Blast from the past',
				'likes'=>'Most liked',
				'comments'=>'Most discussed',
			];
		}
	}

?>
