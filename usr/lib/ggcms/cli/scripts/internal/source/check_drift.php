#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		What on this host differs from git: files changed, missing or extra
		under /usr/lib/ggcms, /etc/ggcms and /var/www/html, and uncommitted
		changes in the checkouts deploy.sh pulls.  See SourceDrift.  Read
		only.  Exits 0 when everything matches, 1 when anything differs,
		2 when it can't compare: an unknown argument, or a checkout git can't read.

			check_drift.php                          the host, every group
			check_drift.php --group=changed,extra    only those groups
			check_drift.php --limit=0                every path, not the first 50
			check_drift.php --json

			--root=/                     where the deployed tree starts
			--checkout=/opt/ggcms        the engine's checkout
			--config-checkout=/opt/ggcms-config
			                             the configuration repository's, or
			                             --config-checkout= for none
	*/

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Source/SourceDrift.php');

	$options = [
		'root'=>'/',
		'checkout'=>'/opt/ggcms',
		'config-checkout'=>'/opt/ggcms-config',
		'group'=>implode(',', SourceDrift::GROUPS),
		'limit'=>'50',
		'json'=>FALSE,
	];

	foreach(array_slice($argv, 1) as $argument) {
		if($argument === '--json') {
			$options['json'] = TRUE;
		} else if(preg_match('/^--(root|checkout|config-checkout|group|limit)=(.*)$/', $argument, $match)) {
			$options[$match[1]] = $match[2];
		} else {
			fwrite(STDERR, 'Unknown argument: ' . $argument . PHP_EOL);
			exit(2);
		}
	}

	$groups = array_intersect(SourceDrift::GROUPS, array_map('trim', explode(',', $options['group'])));
	$checkouts = array_values(array_filter([$options['checkout'], $options['config-checkout']], 'strlen'));
	$limit = max(0, (int)$options['limit']);

	$drift = new SourceDrift();
	try {
		$report = $drift->report(['root'=>$options['root'], 'checkouts'=>$checkouts]);
	} catch(RuntimeException $exception) {
		fwrite(STDERR, $exception->getMessage() . PHP_EOL);
		exit(2);		# not a finding: there's nothing to compare
	}
	$report = array_intersect_key($report, array_flip($groups));
	$found = array_sum(array_map('count', $report));

	if($options['json']) {
		print(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
		exit($found ? 1 : 0);
	}

	foreach($report as $group => $paths) {
		print($group . ': ' . count($paths) . PHP_EOL);
		foreach(($limit ? array_slice($paths, 0, $limit) : $paths) as $path) {
			print('  ' . $path . PHP_EOL);
		}
		if($limit && count($paths) > $limit) {
			print('  ... and ' . (count($paths) - $limit) . ' more; --limit=0 for all' . PHP_EOL);
		}
	}

	exit($found ? 1 : 0);

?>
