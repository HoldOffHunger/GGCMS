<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_CLI_DIR . 'classes/Storage/StatsArchiver.php');

	/*
		J-1010: which months the archiver takes on a given day.  It must name
		a month as UserTracking does, by the calendar.
	*/

	class StatsArchiverOnADay extends StatsArchiver {
		public $today;

		public function now() {
			return $this->today;
		}
	}

		// The year turns after the clock has been read some number of times

	class StatsArchiverAtMidnight extends StatsArchiver {
		public $reads_before_midnight;

		public function now() {
			return mktime(0, 0, 0, 1, 1, 2027) - ($this->reads_before_midnight-- > 0 ? 1 : 0);
		}
	}

	class StatsArchiverMonthTest extends GGCMSTestCase {
		public function eligible($args) {
			$archiver = new StatsArchiverOnADay(['argv'=>['archive_stats.php', '--keep=' . $args['keep']]]);
			$archiver->setArguments();
			$archiver->today = $args['today'];

			$months = [];

			foreach($args['months'] as $month) {
				$months[$month] = ['bytes'=>1];
			}

			return array_keys($archiver->selectEligible(['months'=>$months]));
		}

		public function testTheFirstDaysOfJanuary() {
			$months = ['2026-Jan', '2026-Aug', '2026-Sep', '2026-Oct', '2026-Nov', '2026-Dec', '2027-Jan'];

			foreach([1, 2, 3, 4] as $day) {
				$today = mktime(0, 30, 0, 1, $day, 2027);

				$this->assertSame(['2026-Jan', '2026-Aug', '2026-Sep'], $this->eligible(['today'=>$today, 'keep'=>3, 'months'=>$months]), $day . ' January');
				$this->assertSame(array_slice($months, 0, 6), $this->eligible(['today'=>$today, 'keep'=>0, 'months'=>$months]), $day . ' January, the month being written is left');
			}
		}

			// Three months back from April is 1 January, whose ISO year is 2026

		public function testAllOfAprilCountsBackToThisJanuary() {
			foreach([1, 15, 30] as $day) {
				$this->assertSame(['2026-Nov', '2026-Dec'], $this->eligible([
					'today'=>mktime(12, 0, 0, 4, $day, 2027),
					'keep'=>3,
					'months'=>['2026-Nov', '2026-Dec', '2027-Jan', '2027-Feb', '2027-Mar', '2027-Apr'],
				]), $day . ' April');
			}
		}

			// GPT's case on R-1010.1: October and November are kept on either side of midnight

		public function testTheYearTurningMidwayKeepsTheMonthsThatAreKept() {
			for($reads = 0; $reads <= 4; $reads++) {
				$archiver = new StatsArchiverAtMidnight(['argv'=>['archive_stats.php', '--keep=3']]);
				$archiver->setArguments();
				$archiver->reads_before_midnight = $reads;

				$months = array_fill_keys(['2026-Aug', '2026-Oct', '2026-Nov', '2026-Dec'], ['bytes'=>1]);

				$this->assertSame(['2026-Aug'], array_keys($archiver->selectEligible(['months'=>$months])), $reads . ' reads before midnight');
			}
		}

		public function testTheReportNamesTheCalendarsMonth() {
			$archiver = new StatsArchiverOnADay(['argv'=>['archive_stats.php']]);
			$archiver->setArguments();
			$archiver->today = mktime(12, 0, 0, 1, 2, 2027);

			ob_start();
			$archiver->reportMonths(['months'=>[], 'eligible'=>[]]);

			$this->assertStringContainsString('2027-Jan (never touched)', ob_get_clean());
		}
	}
