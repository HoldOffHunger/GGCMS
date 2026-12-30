<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class Error404 {
		public $handler;
		
		public function __construct($args) {
			$this->handler = $args['handler'];
		}
		
		/*
			An entry that exists but is not published is not the same as a
			URL that names nothing, and telling a reader we could not find
			something we found perfectly well is both untrue and unhelpful.
			It is worse for whoever wrote the page: on 3 September 2026 an
			entry sat unreachable for twenty-one months without ever saying
			so, because the refusal had no voice.
			
			Still a 404 -- to a reader without permission the resource is
			genuinely not there, and a crawler should not index it -- but a
			404 that says which of the two things happened.
			
			And no automatic redirect home.  The reader asked for a real
			thing that is not ready; taking them somewhere else five seconds
			later loses the address they were holding.
		*/

		public function DisplayUnavailableEntry($args) {
			$entry = $this->handler->unavailable_entry;

			print('<br><br>');
			print('<div style="font-family:arial;max-width:40em;margin:2em auto;padding:1em;border:2px solid #000;">');
			print('<h3 style="margin-top:0;">Not available yet</h3>');

			print('<p>');
			if(strlen($entry['Title'])) {
				print('&ldquo;' . htmlspecialchars($entry['Title'], ENT_QUOTES, 'UTF-8') . '&rdquo; ');
				print('exists, but it has not been published yet.');
			} else {
				print('That entry exists, but it has not been published yet.');
			}
			print('</p>');

			if($this->handler->authentication->user_session['UserAdmin.id']) {
				print('<p style="border-top:1px solid #999;padding-top:0.75em;">');
				print('<strong>Admin:</strong> set <code>Entry.Publish = 1</code>');
				if($entry['id']) {
					print(' for entry <code>' . (int)$entry['id'] . '</code>');
				}
				print(' to make this page live.');
				print('</p>');
			}

			print('<p><a href="/">Home</a></p>');
			print('</div>');

			return TRUE;
		}

		public function Display($args) {
			if($this->handler->unavailable_entry) {
				return $this->DisplayUnavailableEntry($args);
			}

			if(!class_exists('ErrorPage', FALSE)) {
				ggreq('classes/Error/ErrorPage.php');
			}
			header('Content-Type: text/html; charset=utf-8');
			$page = new ErrorPage(['handler'=>$this->handler]);
			$page->Start(['title'=>'Page not found']);
			print('<p>There is no page at this address.</p>');
			$address = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
			print('<p><code>' . ErrorPage::Escape(['value'=>$address ?: '/']) . '</code></p>');
			$page->Navigation(['sections'=>TRUE]);
			// J-249 will add suggested destinations here.
			$page->Finish();

			return TRUE;
		}
	}

?>
