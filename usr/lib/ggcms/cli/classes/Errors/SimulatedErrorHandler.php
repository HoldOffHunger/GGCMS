<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Handler as a page gets it, with the one door to the error tables
		watched.  See ErrorSimulator.  Loaded only in the simulator's child
		process, after the engine.
	*/

	class SimulatedErrorDBAccess extends DBAccess {
		public $simulator;

			/*
				ErrorLogging and IssueLogging both write through here and
				nothing else does.  Without --record it answers FALSE, the
				engine's own answer for a ticket it couldn't write, so the page
				comes without a report form, as it should.  A lost link goes on
				to the real method either way: failing to record is the point.
			*/

		public function CreateCountedRecord($args) {
			$note = ['table'=>$args['type'], 'id'=>0, 'failure'=>''];

			if(!$this->simulator->arguments['record'] && $this->db_link) {
				$this->simulator->noted[] = $note;

				return FALSE;
			}

			try {
				$answer = parent::CreateCountedRecord($args);
				$note['id'] = $answer ? $this->TicketNumber($args) : 0;

				return $answer;
			} catch(Throwable $throwable) {
				$note['failure'] = $throwable->getMessage();

				throw $throwable;
			} finally {
				$this->simulator->noted[] = $note;
			}
		}

			// The ticket's own number: for an error the engine answers with the occurrence's instead

		public function TicketNumber($args) {
			$statement = $this->db_link->prepare('SELECT id FROM ' . $args['type'] . ' WHERE Signature = ?');
			$statement->bind_param('s', $args['definition']['Signature']);
			$statement->execute();

			return (int)($statement->get_result()->fetch_row()[0] ?? 0);
		}
	}

	class SimulatedErrorHandler extends Handler {
		public $simulator;
		public $db_access;

			// Set before the parent's constructor, which opens the database

		public function __construct($args) {
			$this->simulator = $args['simulator'];

			parent::__construct();
		}

		public function Construct_DBAccess() {
			$this->db_access = new SimulatedErrorDBAccess($this->getArgs());
			$this->db_access->simulator = $this->simulator;

			return $this->db_access->DBStart();
		}
	}

?>
