<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	#[PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
	class UserPanelMyDataTest extends GGCMSTestCase {
		private function Panel($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			$this->requireEngine(['file'=>'scripts/user-panel.php']);
			$panel = $this->getMockBuilder('userpanel')
				->disableOriginalConstructor()
				->onlyMethods(['SetOrmBasics', 'SetRecordTree', 'ValidateOrm', 'Param'])
				->getMock();
			$panel->method('ValidateOrm')->willReturn(TRUE);
			$panel->expects($this->never())->method('Param');
			$panel->script_format_lower = 'html';
			$panel->handler = (object)[
				'authentication'=>(object)['user_account'=>['id'=>$args['userid']]],
				'db_access'=>new UserPanelMyDataFixtureDB,
			];

			return $panel;
		}

		public function testSignedOutHasNoExportAndReadsNothing() {
			$panel = $this->Panel(['userid'=>0]);

			$this->assertFalse($panel->mydata());
			$this->assertSame([], $panel->handler->db_access->calls);
		}

		public function testOwnCommentsAndReactionsInAllThreeFormats() {
			$panel = $this->Panel(['userid'=>7]);
			$this->assertTrue($panel->mydata());
			$data = $panel->my_data;
			$this->assertSame([7, 7, 7, 7], $panel->handler->db_access->calls);
			$this->assertSame(['approved', 'waiting', 'refused'], array_column($data['Comments'], 'State'));
			$this->assertSame(['like', 'dislike'], array_column($data['Reactions'], 'Reaction'));
			$this->assertSame('reader@example.invalid', $data['EmailAddress']);
			$this->assertSame('/?id=71', $data['Comments'][0]['EntryAddress']);
			$this->assertSame('sample-ad', $data['HiddenHouseAds'][0]['AdCode']);
			$this->assertStringNotContainsString('PRIVATE-FIXTURE', json_encode($data));

			$template = (function($format) {
				$this->script_format_lower = $format;
				ob_start();
				require GGCMS_DIR . 'templates/default/user-panel/mydata.php';

				return ob_get_clean();
			})->bindTo($panel);
			$html = $template('html');
			$this->assertStringContainsString('&lt;strong&gt;', $html);
			$this->assertStringContainsString('refused', $html);
			$this->assertStringContainsString('dislike', $html);

			$template('json');
			$this->assertSame($data, json_decode(json_encode($panel->record_to_use), TRUE));
			$template('csv');
			$this->requireEngine(['file'=>'classes/Format/Base/AbstractBaseFormat.php']);
			$this->requireEngine(['file'=>'classes/Format/CSV.php']);
			$csv = $this->newWithoutConstructor(['class'=>'CSV']);
			$csv->script = $panel;
			$contents = $csv->GenerateCSV();
			$this->assertStringContainsString("Comments,3,State,refused\n", $contents);
			$this->assertStringContainsString("Reactions,2,Reaction,dislike\n", $contents);
			$this->assertStringNotContainsString('PRIVATE-FIXTURE', $contents);
		}
	}

	class UserPanelMyDataFixtureDB {
		public $calls = [];

		public function RunQuery($args) {
			$this->calls[] = $args['args'][0];
			if(str_contains($args['sql'], 'FROM User ')) {
				return [['id'=>7, 'Username'=>'Reader', 'EmailAddress'=>'reader@example.invalid',
					'OriginalCreationDate'=>'2026-10-01', 'LastModificationDate'=>'2026-11-02', 'Password'=>'PRIVATE-FIXTURE']];
			}

			$base = ['Userid'=>7, 'Entryid'=>31, 'EntryTitle'=>'Fixture', 'Permalinkid'=>71,
				'OriginalCreationDate'=>'2026-10-01', 'LastModificationDate'=>'2026-11-02', 'IPAddress'=>'PRIVATE-FIXTURE'];
			if(str_contains($args['sql'], 'FROM Comment')) {
				$base += ['Comment'=>'<strong>Own words</strong>', 'Language'=>'en'];

				return [
					['id'=>1, 'Approved'=>1, 'Rejected'=>0] + $base,
					['id'=>2, 'Approved'=>0, 'Rejected'=>0] + $base,
					['id'=>3, 'Approved'=>0, 'Rejected'=>1] + $base,
					['id'=>4, 'Userid'=>99, 'Comment'=>'PRIVATE-FIXTURE'] + $base,
				];
			}

			if(str_contains($args['sql'], 'FROM LikeDislike')) {
				return [
					['id'=>1, 'LikeOrDislike'=>1] + $base,
					['id'=>2, 'LikeOrDislike'=>0] + $base,
					['id'=>3, 'Userid'=>99, 'LikeOrDislike'=>1] + $base,
				];
			}

			return [['id'=>1, 'AdCode'=>'sample-ad'] + $base];
		}
	}

?>
