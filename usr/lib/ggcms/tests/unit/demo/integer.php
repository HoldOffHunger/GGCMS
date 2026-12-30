<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
	use PHPUnit\Framework\TestCase;
	
	require('/usr/lib/ggcms/tests/traits/Files/TestFile.php');
	testreq('traits/Demo/Integer.php');
	
	class IntegerTest extends TestCase {
		use IntegerTrait;
	}
?>