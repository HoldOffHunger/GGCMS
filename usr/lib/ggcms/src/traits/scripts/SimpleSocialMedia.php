<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	trait SimpleSocialMedia {
		public $social_media;
		
		public function SetSocialMediaBasics() {
			ggreq('classes/API/SocialMedia.php');
			
			$this->social_media = new SocialMedia();
		}
	}
	
?>