<?php

	/*
		Read a JSON Lines snapshot of Entry id, Publish, Title, Subtitle,
		ListTitle, ListTitleSortKey, Code, parents and simplecode from stdin. Print the audit as
		JSON. The report makes no database connection.
	*/

	require dirname(__DIR__, 4) . '/src/traits/scripts/SimpleForms.php';

	$formatter = new class {
		use SimpleForms;

		public $entry;
		public $entry_unset = ['id'=>0, 'association'=>[]];
		public $master_record = ['id'=>0];
		public $tag = [];
		public $quote = [['Quote'=>'']];
		public $description = [['Description'=>'']];
		public $eventdate = [];

		public function isUserAdmin() {
			return TRUE;
		}

		public function Param($parameter) {
			return NULL;
		}
	};

	$fields = ['Title', 'Subtitle', 'ListTitle', 'Code'];
	$counts = array_fill_keys($fields, 0);
	$report = [
		'entries'=>0,
		'candidatesbyfield'=>$counts,
		'proposedbyfield'=>$counts,
		'sortkeymismatches'=>0,
		'sortkeysamples'=>[],
		'proposals'=>[],
		'held'=>[],
		'collisions'=>[],
	];

	// A comma inside a grouped number is part of that number.
	$token = '/(?<![\pL\pN]|[0-9],)0[0-9]+(?![\pL\pN]|,[0-9])/u';
	$ordinal = '/(\b(?:chapter|section|part|volume|book|letter|article|number|appendix|memoir|study|subsection)\s+)(0[0-9]+)(?![\pL\pN]|,[0-9])/iu';

	$strip = static fn($value) => ltrim($value, '0') ?: '0';
	$entries = [];
	$siblings = [];
	while(($line = fgets(STDIN)) !== FALSE) {
		if(trim($line) === '') {
			continue;
		}

		$entry = json_decode($line, TRUE, flags: JSON_THROW_ON_ERROR);
		$entries[] = $entry;
		foreach($entry['parents'] ?? [] as $parent) {
			$siblings[$parent][strtolower($entry['Code'])][$entry['id']] = TRUE;
		}
	}

	foreach($entries as $entry) {
		$report['entries']++;
		$changes = [];
		$held = [];
		foreach($fields as $field) {
			$value = $entry[$field];
			if(!preg_match($token, $value)) {
				continue;
			}
			$report['candidatesbyfield'][$field]++;
			if($field === 'Code') {
				$proposed = preg_replace_callback('/((?:^|-)(?:chapter|section|part|volume|book|letter|article|appendix|memoir|study|subsection)-)(0[0-9]+)(?![a-z0-9])/i',
					static fn($match) => $match[1] . $strip($match[2]), $value);
				$formatter->entry = $changes + $entry;
				$title_and_subtitle = $formatter->entry['Title'] . '-' . $formatter->entry['Subtitle'];
				// Only use the engine's short path when the snapshot proves it needs no other inputs.
				$available = $proposed !== $value && !empty($entry['parents']) && !empty($entry['simplecode'])
					&& strlen($title_and_subtitle . '-----') <= 55 && $formatter->GenerateEntryCode() === $proposed;
				foreach($entry['parents'] ?? [] as $parent) {
					$holders = $siblings[$parent][strtolower($proposed)] ?? [];
					unset($holders[$entry['id']]);
					if($holders) {
						$report['collisions'][] = ['id'=>$entry['id'], 'parent'=>$parent,
							'proposed'=>$proposed, 'holders'=>array_keys($holders)];
						$available = FALSE;
					}
				}
				if($available) {
					foreach($entry['parents'] as $parent) {
						$siblings[$parent][strtolower($proposed)][$entry['id']] = TRUE;
					}
					$changes[$field] = $proposed;
					$report['proposedbyfield'][$field]++;
				} else {
					$held[$field] = $value;
				}
				continue;
			}

			$proposed = preg_replace_callback($ordinal, static fn($match) => $match[1] . $strip($match[2]), $value);
			if($field === 'ListTitle') {
				$plain = preg_replace_callback($token, static fn($match) => $strip($match[0]), $value);
				$expected = $formatter->GenerateEntryListTitle(['entry'=>$changes + $entry]);
				if($plain === $expected && $plain !== $value) {
					$proposed = $plain;
				}
			}
			if($proposed !== $value && !preg_match($token, $proposed)) {
				$changes[$field] = $proposed;
				$report['proposedbyfield'][$field]++;
			} else {
				$held[$field] = $value;
			}
		}

		$current_sort = $formatter->GenerateEntryListTitleSortKey(['entry'=>$entry]);
		if($entry['ListTitleSortKey'] !== $current_sort) {
			$report['sortkeymismatches']++;
			if(count($report['sortkeysamples']) < 20) {
				$report['sortkeysamples'][] = [
					'id'=>$entry['id'],
					'current'=>$entry['ListTitleSortKey'],
					'generated'=>$current_sort,
				];
			}
		}

		if($held) {
			$report['held'][] = ['id'=>$entry['id'], 'title'=>$entry['Title'], 'fields'=>$held];
		}
		if(!$changes) {
			continue;
		}

		$proposed_sort = $formatter->GenerateEntryListTitleSortKey(['entry'=>$changes + $entry]);
		if($entry['ListTitleSortKey'] !== $proposed_sort) {
			$changes['ListTitleSortKey'] = $proposed_sort;
		}
		$report['proposals'][] = ['id'=>$entry['id'], 'published'=>(int)$entry['Publish'] === 1,
			'before'=>array_intersect_key($entry, $changes), 'after'=>$changes];
	}

	print(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
