<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_DIR . 'modules/html/entry-children-grandchildren.php');

		/*
			A section divided into shelves: RevoltLib's Anarchism, whose works
			stand one level further down, on The Greats, Spain and the rest.
			Every shelf is a card with its subtitle, how many works it holds,
			and a few of them drawn at random; then a few works "from the
			stacks", as on the front page.

			A shelf is a child whose own children are called works.  Anything
			else directly under the section is a work nobody has shelved yet;
			Display() returns FALSE when there are no shelves, so a template
			can show the section as it was.

			The index action takes only the five newest children, so the
			shelves are asked for here, all of them, in the order of their
			titles.
		*/

	class module_indexshelves extends module_entrychildrengrandchildren {
		public $shelves;
		public $counts;

		public function __construct($args) {
			parent::__construct($args);

			$this->shelves = [];
			$this->counts = [];
		}

		public function Load() {
			$shelves = $this->that->orm->GetRecordChildren([
				'entry'=>$this->that->entry,
				'startindex'=>1,
				'endindex'=>200,
				'orderby'=>'ListTitleSortKey',
				'where'=>[
					'sql'=>'WHERE Entry1.Publish = 1 AND Entry1.ChildNoun = ? ',
					'bind'=>'s',
					'value'=>['Work'],
				],
			]);

			$this->shelves = $this->that->FilterValidChildren(['children'=>$shelves]);

			if(!count($this->shelves)) {
				return FALSE;
			}

			$works = $this->that->orm->GetRecordsChildren([
				'parentids'=>array_column($this->shelves, 'id'),
				'startindex'=>1,
				'endindex'=>3,
				'orderby'=>'RAND()',
				'publish'=>TRUE,
			]);

			foreach($this->shelves as $key => $shelf) {
				$this->counts[$shelf['id']] = (int)$this->that->orm->GetRecordChildrenCount(['entry'=>$shelf]);
				$this->shelves[$key]['children'] = $this->that->SetChildRecordsOfChildren_Take(['map'=>$works, 'id'=>$shelf['id']]);
			}

			return TRUE;
		}

			// how many works the shelves hold between them
		public function WorkCount() {
			return array_sum($this->counts);
		}

			// how many works stand directly under the section, on no shelf
		public function UnshelvedCount() {
			return max(0, (int)$this->that->children_count - count($this->shelves));
		}

		public function Display() {
			if(!count($this->shelves)) {
				return FALSE;
			}

			print('<section class="block collections-block" aria-labelledby="collections-title">');
			print('<h2 class="block-title" id="collections-title">' . ($this->header ? $this->header : 'The shelves') . '</h2>');
			print('<div class="collections">');

			foreach($this->shelves as $shelf) {
				$count = $this->counts[$shelf['id']];
				$this->kicker = number_format($count) . ($count === 1 ? ' work' : ' works');
				$this->DisplayCollection(['child'=>$shelf]);
			}

			print('</div>');
			$this->DisplayUnshelved();
			print('</section>');

			return TRUE;
		}

		public function DisplayUnshelved() {
			$count = $this->UnshelvedCount();

			if($count === 0) {
				return FALSE;
			}

			print('<p class="browse-all">');
			print('<a class="btn btn-line" href="view.php?action=browse">');
			print('Browse ' . number_format($count) . ' more, not yet on a shelf &rarr;');
			print('</a>');
			print('</p>');

			return TRUE;
		}

			// a few works, each from a different shelf, no more than there is room for
		public function DisplayStacks() {
			$children = $this->that->children;
			$shelves = array_values(array_filter($this->shelves, function($shelf) {
				return !empty($shelf['children']);
			}));

			shuffle($shelves);
			$this->that->children = array_slice($shelves, 0, 6);
			$displayed = parent::DisplayStacks();
			$this->that->children = $children;

			return $displayed;
		}
	}

?>
