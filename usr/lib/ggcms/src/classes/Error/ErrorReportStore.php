<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class ErrorReportStore {
		public const TABLE = 'InternalServerErrorInstance';
		public const REPORT_LIMIT = 3;

		/*
			The secret and rate counters live outside the document root, with
			the site's other application logs. A lock also covers first use.
		*/
		public static function Secret($args) {
			$path = $args['directory'] . '/error-report.key';
			$handle = @fopen($path, 'c+b');
			if(!$handle) {
				return FALSE;
			}
			try {
				if(!flock($handle, LOCK_EX)) {
					return FALSE;
				}
				$secret = stream_get_contents($handle, 33);
				if($secret === '' && @chmod($path, 0600)) {
					$secret = random_bytes(32);
					if(fwrite($handle, $secret) !== 32 || !fflush($handle)) {
						ftruncate($handle, 0);
						return FALSE;
					}
				}
				return is_string($secret) && strlen($secret) === 32 ? $secret : FALSE;
			} finally {
				fclose($handle);
			}
		}

		public static function Directory($args) {
			return rtrim(GGCMS_LOG_DIR, '/') . '/' . $args['domain'];
		}

		public static function Token($args) {
			return hash_hmac('sha256', "ggcms-error-report\n" . $args['domain'] . "\n" . $args['id'], $args['secret']);
		}

		public static function ClientAddress($args) {
			$server = $args['server'];
			$address = $server['REMOTE_ADDR'] ?? '';
			// Only the configured loopback reverse proxy can supply the final address.
			if(in_array($address, ['127.0.0.1', '::1'], TRUE)) {
				$chain = explode(',', $server['HTTP_X_FORWARDED_FOR'] ?? '');
				$forwarded = trim(end($chain));
				if(filter_var($forwarded, FILTER_VALIDATE_IP)) {
					return $forwarded;
				}
			}
			return $address;
		}

		public static function Allow($args) {
			$packed = @inet_pton($args['address']);
			if($packed === FALSE) {
				return FALSE;
			}
			$key = hash_hmac('sha256', $packed, $args['secret']);
			$path = $args['directory'] . '/error-report-rate-' . substr($key, 0, 2);
			$handle = @fopen($path, 'c+b');
			if(!$handle) {
				return FALSE;
			}
			try {
				if(!flock($handle, LOCK_EX)) {
					return FALSE;
				}
				$now = $args['now'];
				$lines = stream_get_contents($handle, 65537);
				if(!is_string($lines) || strlen($lines) > 65536) {
					return FALSE;
				}
				$active = [];
				$count = 0;
				foreach(explode("\n", trim($lines)) as $line) {
					[$timestamp, $address] = array_pad(explode(' ', $line, 2), 2, '');
					if((int)$timestamp > $now - 60) {
						$active[] = $line;
						$count += (int)($address === $key);
					}
				}
				if($count >= self::REPORT_LIMIT || count($active) >= 500) {
					return FALSE;
				}
				$active[] = $now . ' ' . $key;
				$updated = implode("\n", $active) . "\n";
				rewind($handle);
				return ftruncate($handle, 0) && fwrite($handle, $updated) === strlen($updated) && fflush($handle);
			} finally {
				fclose($handle);
			}
		}

		public static function CleanMessage($args) {
			$message = $args['message'];
			if(!is_string($message) || !mb_check_encoding($message, 'UTF-8')) {
				return '';
			}
			return trim(mb_substr(strip_tags($message), 0, 2000, 'UTF-8'));
		}

		public static function Save($args) {
			// The empty-value condition is part of the update, so concurrent
			// submits cannot overwrite the first reader's report.
			$updated = $args['db']->UpdateRecord([
				'type'=>self::TABLE,
				'update'=>['UserReport'=>$args['message']],
				'where'=>['id'=>$args['id'], 'UserReport'=>''],
			]);
			if(!is_array($updated) || !empty($updated['line'])) {
				return 503;
			}
			return (int)($updated[0]['id'] ?? 0) === $args['id'] ? 200 : 409;
		}

		public static function Submit($args) {
			$id = $args['post']['instance'] ?? NULL;
			$token = $args['post']['token'] ?? NULL;
			if(!is_string($id) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $id) ||
				(float)$id > 2147483647 || !is_string($token) || strlen($token) !== 64) {
				return 400;
			}
			$message = self::CleanMessage(['message'=>$args['post']['message'] ?? NULL]);
			if($message === '') {
				return 400;
			}
			$secret = self::Secret(['directory'=>$args['directory']]);
			if(!$secret) {
				return 503;
			}
			if(!hash_equals(self::Token(['secret'=>$secret, 'domain'=>$args['domain'], 'id'=>$id]), $token)) {
				return 403;
			}
			if(!self::Allow([
				'secret'=>$secret,
				'directory'=>$args['directory'],
				'address'=>$args['address'],
				'now'=>$args['now'],
			])) {
				return 429;
			}
			return self::Save(['db'=>$args['db'], 'id'=>(int)$id, 'message'=>$message]);
		}
	}

?>
