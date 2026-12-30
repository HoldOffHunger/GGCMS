<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// The arguments and the verdict.  The errors themselves need a site and its database: tests/cli/integration/error_simulator.php
	class ErrorSimulatorTest extends GGCMSTestCase {
		protected function setUp(): void {
			parent::setUp();
			$this->requireCLI(['file'=>'classes/Errors/ErrorSimulator.php']);
		}

		private function simulator($arguments) {
			$simulator = new ErrorSimulator(['argv'=>array_merge(['simulate_error.php'], $arguments)]);
			$simulator->setArguments();

			return $simulator;
		}

			// Any configured site will do; which ones there are is the private repository's business
		private function site() {
			foreach(glob(GGCMS_CONFIG_DIR . 'com.*.php') as $file) {
				return substr(basename($file, '.php'), 4) . '.com';
			}

			$this->markTestSkipped('No site is configured.');
		}

		public function testTypes() {
			foreach($this->simulator([])->types() as $type => $details) {
				$this->assertContains($details['status'], [0, 404, 500], (string)$type);
				$this->assertContains($details['queue'], ['', 'unreachable', 'InternalServerError', 'InternalServerIssue'], (string)$type);
				$this->assertNotSame('', $details['does'], (string)$type);
			}
		}

		public function testSetArguments() {
			$simulator = new ErrorSimulator(['argv'=>['simulate_error.php', '--domain=Example.COM', '--type=404', '--record']]);
			$this->assertSame('', $simulator->setArguments());
			$this->assertSame('example.com', $simulator->arguments['domain']);
			$this->assertSame('404', $simulator->arguments['type']);
			$this->assertTrue($simulator->arguments['record']);
			$this->assertFalse($simulator->arguments['show']);

			foreach(['--recrod', '--record=no', 'example.com', '--type'] as $wrong) {
				$simulator = new ErrorSimulator(['argv'=>['simulate_error.php', $wrong]]);
				$this->assertStringContainsString($wrong, $simulator->setArguments());
			}
		}

		public function testArgumentProblem() {
			$site = $this->site();

			$this->assertSame('', $this->simulator(['--domain=' . $site, '--type=database'])->argumentProblem(['production'=>FALSE]));
			$this->assertSame('', $this->simulator(['--domain=' . $site, '--type=all'])->argumentProblem(['production'=>FALSE]));

			$wrong = [
				[],
				['--type=database'],
				['--domain=' . $site],
				['--domain=' . $site, '--type=nonsense'],
				['--domain=' . $site, '--type=all', '--child'],
				['--domain=no-such-site-here.com', '--type=database'],
				['--domain=clonefrom', '--type=database'],
				['--domain=../' . $site, '--type=database'],
				['--domain=' . $site . "\n", '--type=database'],
			];

			foreach($wrong as $arguments) {
				$this->assertNotSame('', $this->simulator($arguments)->argumentProblem(['production'=>FALSE]), implode(' ', $arguments));
			}
		}

		public function testArgumentProblemRefusesProductionUnlessNamed() {
			$site = $this->site();
			$asked = ['--domain=' . $site, '--type=database'];

			$this->assertStringContainsString('This is production', $this->simulator($asked)->argumentProblem(['production'=>TRUE]));
			$this->assertStringContainsString('This is production', $this->simulator(array_merge($asked, ['--record', '--child']))->argumentProblem(['production'=>TRUE]));
			$this->assertStringContainsString('This is production', $this->simulator(array_merge($asked, ['--on-production=another.com']))->argumentProblem(['production'=>TRUE]));
			$this->assertStringContainsString('This is production', $this->simulator(array_merge($asked, ['--on-production=']))->argumentProblem(['production'=>TRUE]));
			$this->assertSame('', $this->simulator(array_merge($asked, ['--on-production=' . $site]))->argumentProblem(['production'=>TRUE]));
		}

		public function testReadReport() {
			$simulator = $this->simulator([]);
			$mark = ErrorSimulator::REPORT_MARK;

			$this->assertSame(['status'=>500], $simulator->readReport(['errors'=>"a log line\n" . $mark . "{\"status\":500}\nanother\n"]));
			$this->assertSame([], $simulator->readReport(['errors'=>'a log line']));
			$this->assertSame([], $simulator->readReport(['errors'=>$mark . '{"status":']));
			$this->assertStringContainsString('memory runs out', $simulator->readReport(['errors'=>"\nFatal error: Allowed memory size of 1 bytes exhausted"])['impossible']);
		}

		public function testResultProblems() {
			$simulator = $this->simulator([]);
			$page = '<main><h1>Something went wrong</h1></main></html>';
			$note = ['table'=>'InternalServerError', 'id'=>0, 'failure'=>''];
			$report = ['status'=>500, 'carried_on'=>FALSE, 'noted'=>[$note]];

			$problems = function($type, $page, $report, $record = FALSE) use ($simulator) {
				return $simulator->resultProblems(['type'=>$type, 'result'=>['page'=>$page, 'report'=>$report], 'record'=>$record]);
			};

			$this->assertSame([], $problems('database', $page, $report));
			$this->assertCount(1, $problems('database', $page, []));
			$this->assertCount(1, $problems('database', $page, array_merge($report, ['status'=>200])));
			$this->assertCount(2, $problems('database', '', $report));
			$this->assertCount(1, $problems('database', $page, array_merge($report, ['noted'=>[]])));
			$this->assertCount(1, $problems('database', $page, array_merge($report, ['noted'=>[$note, $note]])));

				// Asked to record, a ticket with no number is a failure
			$this->assertCount(1, $problems('database', $page, $report, TRUE));
			$this->assertSame([], $problems('database', $page, array_merge($report, ['noted'=>[array_merge($note, ['id'=>7])]]), TRUE));

				// Nor is it well if the queue couldn't be reached, asked to record or not
			$this->assertCount(1, $problems('database', $page, array_merge($report, ['noted'=>[array_merge($note, ['failure'=>'no link'])]])));

				// A lost link cannot be recorded, and a warning is passed over
			$this->assertSame([], $problems('connection', $page, array_merge($report, ['noted'=>[array_merge($note, ['failure'=>'no link'])]]), TRUE));
			$carried_on = ['status'=>0, 'carried_on'=>TRUE, 'noted'=>[]];
			$this->assertSame([], $problems('warning', '', $carried_on, TRUE));
			$this->assertCount(1, $problems('warning', '', array_merge($carried_on, ['carried_on'=>FALSE])));
			$this->assertCount(1, $problems('warning', '', array_merge($carried_on, ['noted'=>[$note]])));
		}
	}

?>
