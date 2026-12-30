<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	trait URLs {
		public function validateRedirect($args) {
			$url = $args['url'];
			
			$redirect_domain = parse_url($url, PHP_URL_HOST);
			$primary_domain = $this->domain_object->primary_domain_lowercased;
			
			$redirect_domain = preg_replace('/^www\./', '', $redirect_domain);
			
				# The visitor's own address on int (J-705): earthfluent.com.localhost is earthfluent.com
			if(($this->domain_object->address_suffix ?? '') !== '') {
				$redirect_domain = preg_replace('/\.localhost\z/i', '', (string)$redirect_domain);
			}
			
			if($redirect_domain === $primary_domain) {
				return TRUE;
			}
			
			return FALSE;
		}
	}

?>