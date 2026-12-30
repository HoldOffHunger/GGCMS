<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class DBAdminTest extends GGCMSTestCase {
			/*
				The site list comes from the settings files, the way an
				installed site is recognised everywhere else.  A folder named
				like a domain, the pre-/etc layout, is not a site any more.
			*/

		public function testPrimaryHostsAreReadFromSettingsFiles() {
			$this->requireEngine(['file'=>'classes/Database/DBAdmin.php']);
			$directory = $this->emptyScratchDirectory();
			foreach(['com.revoltlib.php', 'com.earthfluent.php', 'com.revoltlib', 'clonefrom.php', 'oldsite.com', 'com.half.php.bak'] as $name) {
				str_contains($name, '.php') ? touch($directory . '/' . $name) : mkdir($directory . '/' . $name);
			}

			$admin = $this->newWithoutConstructor(['class'=>'DBAdmin']);

			$this->assertSame(['earthfluent.com', 'revoltlib.com'], $admin->ViewAllPrimaryHosts(['directory'=>$directory]));
		}

			// dbstatus.php's table schemas called a function DBAdmin has never had
		public function testGetTableSchemas() {
			$this->requireEngine(['file'=>'classes/Database/DBAdmin.php']);

			$admin = new class([]) extends DBAdmin {
				public function __construct($args) {}
				public function GetTableNames() { return ['Tag']; }
			};
			$admin->dbaccessobject = new class {
				public function GetRecordDescription($args) {
					return ['id'=>['Type'=>'int', 'Null'=>'NO', 'Key'=>'PRI', 'Default'=>NULL, 'Extra'=>'auto_increment']];
				}
			};

			$this->assertSame([
				'Tag'=>[
					['Field', 'Type', 'Null', 'Key', 'Default', 'Extra'],
					['id', 'int', 'NO', 'PRI', NULL, 'auto_increment'],
				],
			], $admin->GetTableSchemas());
		}
	}
