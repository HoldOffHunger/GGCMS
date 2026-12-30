<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	use PHPUnit\Framework\Attributes\PreserveGlobalState;
	use PHPUnit\Framework\Attributes\RunInSeparateProcess;

	class OnlineCoursesTest extends GGCMSTestCase {
			/*
				J-693: online-courses.php?language=ja gave a 500, because the
				headings basicscript makes for a page in another language read a
				lookup list through getListAndItems(), and the online courses
				script never loaded the trait that has it.  basicscript now has it
				for every script.  Run alone, so the loads happen in the order a
				request makes them: basicscript first, then the page's own script,
				which may load the trait again.
			*/

		private function onlineCourses($args) {
			$this->requireEngine(['file'=>'scripts/Format/base_format.php']);
			$this->requireEngine(['file'=>'scripts/Format/HTML/basicscript.php']);
			ggreq('traits/scripts/SimpleLookupLists.php');		// as sitemap.php and 17 others load it, with no guard
			$this->requireEngine(['file'=>'scripts/online-courses.php']);
			$courses = $this->newWithoutConstructor(['class'=>'onlinecourses']);
			$courses->handler = (object)[
				'language'=>new class($args['language']) {
					public function __construct(public string $code) {}
					public function getLanguageCode() { return $this->code; }
				},
			];
			$courses->master_record = [
				'id'=>1,
				'Title'=>'EarthFluent',
				'Subtitle'=>'Learn a language',
				'description'=>[['Description'=>'Free language courses.']],
				'quote'=>[['Quote'=>'Every word counts.']],
			];
			return $courses;
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testTheHeadingsRenderInEnglish() {
			$courses = $this->onlineCourses(['language'=>'en']);

			$this->assertSame('Online courses and resources', $courses->GetHTMLFormatData_Title());
			$this->assertSame('Free language courses.', $courses->GetHTMLFormatData_Description());
		}

		#[RunInSeparateProcess]
		#[PreserveGlobalState(FALSE)]
		public function testTheHeadingsRenderInAnotherLanguage() {
			$courses = $this->onlineCourses(['language'=>'ja']);

			$this->assertTrue(method_exists($courses, 'getListAndItems'));
			$this->assertSame('Online courses and resources', @$courses->GetHTMLFormatData_Title());
			$this->assertSame('Free language courses.', @$courses->GetHTMLFormatData_Description());
		}
	}

?>
