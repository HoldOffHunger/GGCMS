<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_CLI_DIR . 'classes/Database/ChildRecordCoverage.php');
	if(!trait_exists('DomainValidation')) {
		clireq('traits/DomainValidation.php');
	}

	class EmptyFieldChecker extends ChildRecordCoverage {
		use DomainValidation;

		public function checkEmptyFields() {
			if(in_array('--help', $this->argv, TRUE) || in_array('-h', $this->argv, TRUE)) {
				print("Usage: check_empty_fields.php DOMAIN [--table=TABLE] [--field=FIELD] [--min=N] [--all]\n");
				print("  --min=N  Report findings with at least N missing entries or rows (default 1).\n");
				print("  --all    Include fully used tables and fields in the report.\n");
				return TRUE;
			}
			$this->arguments = ['table'=>'', 'field'=>'', 'min'=>1, 'all'=>FALSE, 'of'=>'all', 'threshold'=>100];
			foreach(array_slice($this->argv, 2) as $flag) {
				if($flag === '--all') {
					$this->arguments['all'] = TRUE;
				} elseif(preg_match('/^--(table|field)=([A-Za-z0-9_]+)$/D', $flag, $match)) {
					$this->arguments[$match[1]] = $match[2];
				} elseif(preg_match('/^--min=(\d+)$/D', $flag, $match)) {
					$this->arguments['min'] = (int) $match[1];
				} else {
					return $this->cancelAction(['message'=>'Unknown option ' . $flag . '. See --help.']);
				}
			}
			$this->setHandle();
			if(!$this->setDomain()) {
				return $this->cancelAction(['message'=>'Supply a valid domain.']);
			}
			$this->db_link = ggcms_mysqli();
			$rows = $this->inspectSite(['database'=>$this->host, 'fields'=>$this->modifiableEntryFields()]);
			return $this->printFindings(['rows'=>$rows]);
		}

		public function confirmDomainText() {
			return 'Checking empty fields for: ';
		}

		public function childTypesDomainLocation($args) {
			return GGCMS_CONFIG_DIR . $this->ReverseDomainName(['domain'=>$this->domain]) . '/child_types/enabled.php';
		}

		public function modifiableEntryFields() {
			$site_file = $this->ReverseDomainName(['domain'=>$this->domain]) . '.php';
			require_once(GGCMS_CONFIG_DIR . 'clonefrom.php');
			$class = 'defaultglobals';
			if(conf_isfile($site_file)) {
				require_once(GGCMS_CONFIG_DIR . $site_file);
				$class = 'globals';
			}
			// The field switch is independent of host, menu and API initialization.
			$globals = (new ReflectionClass($class))->newInstanceWithoutConstructor();
			return $globals->ShowModifiableFields();
		}

		public function inspectSite($args) {
			$database = $args['database'];
			if(!$this->hasTable(['database'=>$database, 'table'=>'Entry'])) {
				throw new RuntimeException('No Entry table found for the selected database.');
			}
			$types = $this->childTypes(['database'=>$database]);
			$enabled = $this->getEnabledFlags(['database'=>$database, 'tables'=>$types]);
			if($enabled === FALSE) {
				throw new RuntimeException('Could not read the child table switches.');
			}
			$tables = array_merge(['Entry'], array_keys(array_filter($enabled)));
			$candidates = $this->countCandidates(['database'=>$database]);
			$field_notes = $this->notFillableFields();
			$rows = [];
			foreach($tables as $table) {
				if($this->arguments['table'] && strcasecmp($this->arguments['table'], $table) !== 0) {
					continue;
				}
				$entry = $table === 'Entry';
				$switch = $entry ? 'Entry (core)' : $table . '_enabled()';
				$coverage = $entry ? ['Rows'=>$candidates, 'Missing'=>0]
					: $this->coverTable(['database'=>$database, 'table'=>$table, 'enabled'=>TRUE, 'candidates'=>$candidates]);
				$total = $coverage['Rows'];
				$missing = $coverage['Missing'];
				if(!$this->arguments['field']) {
					$rows[] = $this->finding([
						'subject'=>$table, 'switch'=>$switch, 'full'=>$candidates - $missing, 'empty'=>$missing,
						'mode'=>'', 'constant'=>FALSE, 'detail'=>$total . ' rows; entries with / without a row',
						'note'=>$coverage['Note'] ?? '',
					]);
				}
				foreach($this->contentColumns(['database'=>$database, 'table'=>$table]) as $column) {
					if(($this->arguments['field'] && strcasecmp($this->arguments['field'], $column) !== 0)
						|| ($entry && array_key_exists($column, $args['fields']) && !$args['fields'][$column])) {
						continue;
					}
					$stats = $this->fieldStats(['database'=>$database, 'table'=>$table, 'column'=>$column]);
					$filled = (int) $stats['Filled'];
					$constant = $total > 1 && (int) $stats['ModeCount'] === $total;
					$rows[] = $this->finding([
						'subject'=>$table . '.' . $column, 'switch'=>$entry && array_key_exists($column, $args['fields'])
							? 'ShowModifiableFields()[' . $column . ']' : $switch,
						'full'=>$filled, 'empty'=>max(0, $total - $filled), 'constant'=>$constant,
						'mode'=>$stats['ModeValue'], 'detail'=>'filled / empty rows',
						'note'=>$field_notes[$table . '.' . $column] ?? '',
					]);
				}
			}
			return $rows;
		}

		public function contentColumns($args) {
			$database = $this->escape(['value'=>$args['database']]);
			$table = $this->escape(['value'=>$args['table']]);
			$rows = $this->runQuery([
				'query'=>"SELECT COLUMN_NAME FROM information_schema.columns WHERE TABLE_SCHEMA = '$database'
					AND TABLE_NAME = '$table' AND DATA_TYPE IN ('char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext',
					'tinyint', 'smallint', 'mediumint', 'int', 'bigint', 'decimal', 'float', 'double', 'date', 'time',
					'datetime', 'timestamp', 'year', 'enum', 'set') ORDER BY ORDINAL_POSITION",
			]);
			return array_values(array_filter(array_column($rows, 'COLUMN_NAME'), function($column) {
				return !preg_match('/(?:id$|^(?:originalcreationdate|lastmodificationdate|ipaddress|emailaddress)$|password|sessiontoken|apikey|secret)/i', $column);
			}));
		}

		public function fieldStats($args) {
			$quoted = array_map(function($name) { return '`' . str_replace('`', '``', $name) . '`'; },
				[$args['database'], $args['table'], $args['column']]);
			[$database, $table, $column] = $quoted;
			$value = 'TRIM(CAST(' . $column . ' AS CHAR))';
			$rows = $this->runQuery([
				'query'=>"SELECT SUM(COUNT(*)) OVER () AS Filled, COUNT(*) AS ModeCount,
					MIN(LEFT($value, 60)) AS ModeValue
					FROM $database.$table WHERE $value NOT REGEXP '^[[:space:]]*$'
					GROUP BY SHA2($value, 256) ORDER BY ModeCount DESC, SHA2($value, 256) LIMIT 1",
			]);
			return $rows[0] ?? ['Filled'=>0, 'ModeCount'=>0, 'ModeValue'=>''];
		}

		public function finding($args) {
			$total = $args['full'] + $args['empty'];
			$coverage = $total ? ($args['full'] * 100) / $total : 0;
			$args['coverage'] = $coverage;
			$args['bucket'] = 'Fully used';
			if($args['constant'] || $coverage < 1) {
				$args['bucket'] = 'Probably unused';
			} elseif($args['empty']) {
				$args['bucket'] = 'Needs love';
			}
			$args['missing'] = $args['constant'] ? $total : $args['empty'];
			return $args;
		}

		public function printFindings($args) {
			$rows = $args['rows'];
			usort($rows, function($a, $b) {
				return ($b['missing'] <=> $a['missing']) ?: strcmp($a['subject'], $b['subject']);
			});
			$buckets = ['Probably unused', 'Needs love'];
			if($this->arguments['all']) {
				$buckets[] = 'Fully used';
			}
			foreach($buckets as $bucket) {
				print("\n" . $bucket . "\n");
				$printed = 0;
				foreach($rows as $row) {
					if($row['bucket'] !== $bucket || ($bucket !== 'Fully used' && $row['missing'] < $this->arguments['min'])) {
						continue;
					}
					$mode = $row['mode'] !== '' ? '; mode ' . json_encode($row['mode'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : '';
					printf("  %s: %d / %d (%.2f%%); %s; %s%s%s%s\n", $row['subject'], $row['full'], $row['empty'],
						$row['coverage'], $row['detail'], $row['switch'], $mode, $row['constant'] ? ' (constant)' : '',
						$row['note'] ? '; ' . $row['note'] : '');
					$printed++;
				}
				if(!$printed) {
					print("  None in this scope.\n");
				}
			}
			return TRUE;
		}
	}

?>
