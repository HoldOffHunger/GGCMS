<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class BackupAllDatabasesTest extends GGCMSTestCase {
		public function testBackupAll() {
			$this->requireCLI(['file'=>'classes/Database/BackupAll.php']);
			$backup = new class(['argv'=>['backup_all_databases.php', '--all-databases', '--quiet']]) extends BackupAllDatabases {
				public $root;
				public $attempts = [];

				public function databaseDumpRoot() { return $this->root; }
				public function serverUnreachable() { return ''; }
				public function liveDatabases() { return ['shared_fixture']; }
				public function nightlyBackupWanted($args) { return FALSE; }
				public function backupSite($args) {
					$this->attempts[$args['domain']] = $args['database'];
					return ['domain'=>$args['domain'], 'status'=>'OK', 'size'=>'-', 'note'=>''];
				}
			};
			$backup->root = $this->emptyScratchDirectory() . '/';
			$sites = [];
			foreach(scandir(GGCMS_CONFIG_DIR) as $name) {
				if(preg_match('/^([a-z]+)\.([a-z0-9-]+)\.php$/i', $name, $match)) {
					$sites[$match[2] . '.' . $match[1]] = $match[2];
				}
			}
			$this->assertNotEmpty($sites);
			ksort($sites);
			$domain = array_key_first($sites);
			$dir = $backup->root . $domain . '/backup/';
			mkdir($dir, 0755, TRUE);
			file_put_contents($dir . 'mysqldump_fixture.sql.gz.partial', 'partial');
			touch($dir . 'mysqldump_empty.sql.gz');

			ob_start();
			try {
				$backup->backupAll();
				ksort($backup->attempts);
				$this->assertSame($sites, $backup->attempts);

				file_put_contents($dir . 'mysqldump_fixture.sql.gz', 'retained complete dump');
				$backup->attempts = [];
				$backup->backupAll();
				ksort($backup->attempts);
				unset($sites[$domain]);
				$this->assertSame($sites, $backup->attempts);
			} finally {
				ob_end_clean();
			}
		}
	}
