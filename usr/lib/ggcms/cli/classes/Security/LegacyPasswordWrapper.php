<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class LegacyPasswordWrapper {
		public function Run($args) {
			$argv = $args['argv'];
			$apply = in_array('--apply', $argv, TRUE);
			$selection = array_values(array_diff(array_slice($argv, 1), ['--apply']));
			if($selection === ['--help']) {
				print("Usage: wrap_legacy_passwords.php DOMAIN|--all [--apply]\n");
				return 0;
			}
			if(count($selection) !== 1) {
				fwrite(STDERR, "Specify one configured domain or --all.\n");
				return 2;
			}

			$sites = [];
			foreach(scandir(GGCMS_CONFIG_DIR) as $file) {
				if(preg_match('/^([a-z]+)\.([a-z0-9-]+)\.php$/iD', $file, $parts)) {
					$sites[$parts[2] . '.' . $parts[1]] = $parts[2];
				}
			}
			if($selection[0] !== '--all') {
				$sites = array_intersect_key($sites, array_flip($selection));
			}
			if(!$sites) {
				fwrite(STDERR, "No matching configured sites.\n");
				return 2;
			}
			$exit = 0;
			foreach($sites as $domain => $database) {
				try {
					$db = ggcms_mysqli($database);
					try {
						$counts = $this->Wrap(['db'=>$db, 'apply'=>$apply]);
					} finally {
						$db->close();
					}
					printf("%s: %d eligible, %d wrapped, %d changed since selection (%s)\n", $domain, $counts['eligible'], $counts['wrapped'], $counts['changed'], $apply ? 'apply' : 'preview');
					if($counts['changed']) {
						$exit = 1;
					}
				} catch(Throwable $failure) {
					fwrite(STDERR, $domain . ": migration failed. Check database access and schema.\n");
					$exit = 1;
				}
			}
			return $exit;
		}

		public function Wrap($args) {
			$db = $args['db'];
			$legacy = "PasswordHash = '' AND Password <> DEFAULT(Password) AND Password <> UNHEX(REPEAT('00', 32))";
			$counts = ['eligible'=>0, 'wrapped'=>0, 'changed'=>0];
			if(!$args['apply']) {
				$counts['eligible'] = (int) $db->query('SELECT COUNT(*) FROM `User` WHERE ' . $legacy)->fetch_row()[0];
				return $counts;
			}

			$cursor = 0;
			$select = $db->prepare('SELECT id, HEX(Password) AS LegacyHash FROM `User` WHERE id > ? AND ' . $legacy . ' ORDER BY id LIMIT 100');
			$select->bind_param('i', $cursor);
			$update = $db->prepare("UPDATE `User` SET PasswordHash = ?, Password = DEFAULT(Password) WHERE id = ? AND PasswordHash = '' AND Password = UNHEX(?)");
			$update->bind_param('sis', $wrapped, $cursor, $legacy_hash);
			do {
				$select->execute();
				$rows = $select->get_result()->fetch_all(MYSQLI_ASSOC);
				foreach($rows as $row) {
					$cursor = (int) $row['id'];
					$legacy_hash = strtolower($row['LegacyHash']);
					$wrapped = Authentication::WRAPPED_SHA256_PREFIX . password_hash($legacy_hash, PASSWORD_BCRYPT);
					$counts['eligible']++;
					$update->execute();
					$counts[$update->affected_rows === 1 ? 'wrapped' : 'changed']++;
				}
			} while(count($rows) === 100);
			return $counts;
		}
	}
