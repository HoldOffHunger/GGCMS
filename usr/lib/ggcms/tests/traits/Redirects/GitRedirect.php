<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
	use GuzzleHttp\Client;
	trait GitRedirectTrait {
		public function testGitRedirect() {
			$protocol = 'http://';
			$domain = 'localhost';
			
			$condition = TRUE;
			
			$client = new Client([
					'base_uri'=> $protocol . $domain,
					'timeout'  => 2.0,
				]
			);
			
			$version = new Version();
			$expected_location_header = $version->GetOpenSourceURL();
			
			$response = $client->request('GET', '/git', [
				'http_errors' => FALSE,
				'allow_redirects' => FALSE,
			]);
			
			$location_headers = $response->getHeader('location');
			
			$this->assertEquals($expected_location_header, $location_headers[0]);
			
			$response = $client->request('GET', '/.git', [
				'http_errors' => FALSE,
				'allow_redirects' => FALSE,
			]);
			
			$location_headers = $response->getHeader('location');
			
			$this->assertEquals($expected_location_header, $location_headers[0]);
			
			return TRUE;
		}
	}

?>