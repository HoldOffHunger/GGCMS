<?php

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
	}
