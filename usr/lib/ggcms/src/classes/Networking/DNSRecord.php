<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class DNSRecord {
		public function GetDNSRecordTypes() {
			$dns_types = [
				'A',
				'MX',
				'NS',
				'SOA',
				'PTR',
				'CNAME',
				'AAAA',
				'A6',
				'SRV',
				'NAPTR',
				'TXT',
				'ANY',
			];
			
			return $dns_types;
		}
	}

?>