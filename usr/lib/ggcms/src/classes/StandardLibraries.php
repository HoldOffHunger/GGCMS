<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
		
	function loadStandardGGCMSLibraries() {
				// Define Trait Classes
				// -----------------------------------------------------------------
		
		$standard_classes = [
			'ReverseDNSNotation',
			'GGCMSDateFormat',
			'LogRedaction',
		];
	
		$traits_folder_location_prefix = GGCMS_DIR . 'traits/';
		
				// Call Trait Classes
				// -----------------------------------------------------------------
		
		foreach($standard_classes as $class) {
			$location = $traits_folder_location_prefix . $class . '.php';
			require($location);
		}
	
				// Define Standard Class Folder
				// -----------------------------------------------------------------
		
		$folder_location_prefix = GGCMS_DIR . 'classes/';
		
				// Define Standard Classes
				// -----------------------------------------------------------------
		
		$standard_classes = [
			
					// API
					// -----------------------------------------------------------------
			
			'API/Google',
			
					// Charsets
					// -----------------------------------------------------------------
			
			'Charset/HTMLEntities',
			'Charset/UTF8Characters',
			
					// Database
					// -----------------------------------------------------------------
			
			'Database/DBAccess',
			'Database/HardcodedTableDescriptions',
			'Database/Time',
			'Database/TimeMySQL',
			'Database/RecordSelect',
			'Database/AssociationTypes',
			'Database/ORM',
			
					// Development
					// -----------------------------------------------------------------
					
			'Development/Version',
			
					// Errors
					// -----------------------------------------------------------------
			
			'Error/ErrorLogging',
			'Error/IssueLogging',
			
					// Format
					// -----------------------------------------------------------------
			
			'Format/Language',
			
					// Networking
					// -----------------------------------------------------------------
			
			'Networking/Cookie',
			'Networking/Domain',
			'Networking/IPAddress',
			'Networking/Handler',
			'Networking/Query',
			
					// Math
					// -----------------------------------------------------------------
			
			'Math/Base',
			'Math/Binary',
			
					// Security
					// -----------------------------------------------------------------
		
			'Security/Authentication',
			'Security/BreachedPasswords',
			'Security/HandleInput',
			'Security/PhishingCharacters',
			'Security/TrustedDevices',
			'Security/BlockedDomains',
			'Security/Usernames',
		
		];
		
				// Call Standard Classes
				// -----------------------------------------------------------------
		
		foreach($standard_classes as $class) {
			require($folder_location_prefix . $class . '.php');
		}
	}
	
	loadStandardGGCMSLibraries();	
?>