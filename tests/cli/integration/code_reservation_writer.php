<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	// Standalone: CodeReservationWriter uses the CLI's DBAccess trait, which the unit suite can't load beside the
	// engine's DBAccess class, so its row loop is checked here. No database: its answers are stood in.
	//   php tests/cli/integration/code_reservation_writer.php
	// Lola's case (R-249.2): "104oops" and "107oops" must never be read as 104 and 107.

	require(__DIR__ . '/../../../usr/lib/ggcms/cli/system/RepoDirectories.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
	clireq('classes/Entries/CodeReservation.php');
	clireq('classes/Entries/CodeReservationWriter.php');

	$writer = new class(['argv'=>[]]) extends CodeReservationWriter {
		public $calls = [];
		public function entryExists($args) { return $args['id'] === 104; }
		public function assignments($args) { return $args['entryid'] === 104 ? [107] : []; }
		public function liveCode($args) { return FALSE; }
		public function reservations($args) { return []; }
		public function writeReservation($args) { $this->calls[] = $args; return count($this->calls); }
		public function showRow($args) { return TRUE; }
	};
	$writer->apply = TRUE;
	$writer->rows = [
		['Entryid'=>'104oops', 'Assignmentid'=>'107', 'Code'=>'old-one'],
		['Entryid'=>'104', 'Assignmentid'=>'107oops', 'Code'=>'old-two'],
		['Entryid'=>'104', 'Assignmentid'=>'107', 'Code'=>'old-three'],
	];
	$writer->addRows();

	$wanted = [['entryid'=>104, 'assignmentid'=>107, 'code'=>'old-three']];
	if($writer->calls !== $wanted || $writer->counts !== ['bad id'=>2, 'insert'=>1]) {
		fwrite(STDERR, "FAIL: wrote " . var_export($writer->calls, TRUE) . ", counted " . var_export($writer->counts, TRUE) . "\n");
		exit(1);
	}

	print("PASS only the well-formed row is written; two malformed ids refused as bad id\n");

?>
