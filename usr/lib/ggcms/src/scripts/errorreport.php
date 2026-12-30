<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	ggreq('classes/Error/ErrorReportStore.php');

	class errorreport extends basicscript {
		public $report_status;

		public function IsSecure() {
			return TRUE;
		}

		public function RequiresLogin() {
			return FALSE;
		}

		public function Display() {
			header('Cache-Control: no-store');
			header('X-Robots-Tag: noindex');
			$this->navigation = FALSE;
			if(($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
				explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0] !== '/errorreport.php') {
				header('Allow: POST');
				$this->report_status = 405;
			} else {
				$domain = $this->handler->domain->primary_domain_lowercased;
				$this->report_status = ErrorReportStore::Submit([
					'post'=>$_POST,
					'domain'=>$domain,
					'directory'=>ErrorReportStore::Directory(['domain'=>$domain]),
					'address'=>ErrorReportStore::ClientAddress(['server'=>$_SERVER]),
					'db'=>$this->handler->db_access,
					'now'=>time(),
				]);
			}
			http_response_code($this->report_status);
			return TRUE;
		}

		public function DisplayTemplates() {
			$messages = [
				200=>'Thank you. Your report was saved.',
				400=>'Please enter a message using the form on the error page.',
				403=>'This report link is invalid.',
				405=>'Please send reports from the form on the error page.',
				409=>'This occurrence already has a report or is no longer available.',
				429=>'Too many reports. Please wait a minute before trying again.',
				503=>'We could not save your report. Please try again later.',
			];
			print('<main><h1>Error report</h1><p>' . $messages[$this->report_status] . '</p><p><a href="/">Home</a></p></main>');
		}
	}

?>
