<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	if($this->script_format_lower === 'json' || $this->script_format_lower === 'csv') {
		$this->record_to_use = $this->my_data;
		if($this->script_format_lower === 'csv') {
			array_walk_recursive($this->record_to_use, static function(&$value) {
				if(is_string($value) && preg_match('/^\s*[=+@-]|^[\t\r\n]/u', $value)) {
					$value = "'" . $value;
				}
			});
		}

		return TRUE;
	}

	$escape = static function($value) {
		return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
	};
	$sections = [
		'Account'=>[array_filter($this->my_data, static fn($value) => !is_array($value))],
		'Comments'=>$this->my_data['Comments'],
		'Likes and dislikes'=>$this->my_data['Reactions'],
		'Hidden ads'=>$this->my_data['HiddenHouseAds'],
	];
	print('<main class="horizontal-center width-80percent"><h1>Download my data</h1>');
	print('<p><a href="/user-panel.json?action=mydata">JSON</a> · <a href="/user-panel.csv?action=mydata">CSV</a></p>');
	print('<p>This export includes your account details, comments, reactions and saved settings. Password hashes, sessions and IP addresses are excluded.</p>');
	foreach($sections as $title => $rows) {
		print('<h2>' . $escape($title) . '</h2>');
		if(!$rows) {
			print('<p>None.</p>');
			continue;
		}

		foreach($rows as $row) {
			print('<dl>');
			foreach($row as $field => $value) {
				print('<dt>' . $escape($field) . '</dt><dd>');
				if($field === 'EntryAddress' && $value) {
					print('<a href="' . $escape($value) . '">' . $escape($value) . '</a>');
				} else {
					print(nl2br($escape($value)));
				}
				print('</dd>');
			}
			print('</dl>');
		}
	}
	print('</main>');

?>
