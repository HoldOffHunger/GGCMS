#!/usr/bin/php
<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		The commonest 404s real people hit, from nginx's access logs, with
		scanners, probes and bots taken out.  See CommonNotFound.  Read only:
		the logs are read, never moved.  No visitor's address is printed.

			show_common_404s.php --site=revoltlib.com      one site, or a few
			show_common_404s.php --all                     every site
			show_common_404s.php --all --days=7 --limit=25
			show_common_404s.php --all --group=inbound,none
			show_common_404s.php --all --json

			--logdir=/var/log/nginx    where access.log and its rotations are
	*/

	if(getenv('GGCMS_CONFIG_REPO')) {
		require(__DIR__ . '/../../../system/RepoDirectories.php');
	} else {
		require('/var/www/ggcms_cli_directories.php');
		require('/var/www/ggcms_install_directories.php');
	}

	require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
	require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');

	require(GGCMS_CLI_DIR . 'classes/Networking/CommonNotFound.php');

	$options = ['site'=>'', 'all'=>FALSE, 'days'=>'7', 'limit'=>'25', 'group'=>implode(',', CommonNotFound::GROUPS), 'logdir'=>'/var/log/nginx', 'json'=>FALSE];

	foreach(array_slice($argv, 1) as $argument) {
		if($argument === '--all' || $argument === '--json') {
			$options[substr($argument, 2)] = TRUE;
		} else if(preg_match('/^--(site|days|limit|group|logdir)=(.*)$/', $argument, $match)) {
			$options[$match[1]] = $match[2];
		} else {
			fwrite(STDERR, 'Unknown argument: ' . $argument . PHP_EOL);
			exit(2);
		}
	}

	if(!$options['all'] && $options['site'] === '') {
		print('Name a site, --site=revoltlib.com, or --all.' . PHP_EOL);
		exit(2);
	}

	$finder = new CommonNotFound();
	$since = time() - max(1, (int)$options['days']) * 86400;
	$report = $finder->report([
		'files'=>$finder->logFiles(['directory'=>$options['logdir'], 'since'=>$since]),
		'since'=>$since,
		'our_sites'=>$finder->ourSites(['config'=>GGCMS_CONFIG_DIR]),
		'sites'=>$options['all'] ? NULL : array_map('trim', explode(',', $options['site'])),
		'limit'=>max(0, (int)$options['limit']),
	]);
	$report['groups'] = array_intersect_key($report['groups'], array_flip(array_map('trim', explode(',', $options['group']))));

	if($options['json']) {
		print(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
		exit(0);
	}

	print($report['total'] . ' 404s on our sites in ' . (int)$options['days'] . ' days; ' . $report['kept'] . ' kept after the filter.' . PHP_EOL);
	print('Dropped: ' . implode(', ', array_map(fn($reason, $count) => $count . ' ' . $reason, array_keys($report['dropped']), $report['dropped'])) . PHP_EOL);

	$titles = ['own'=>'Broken links on our own pages', 'inbound'=>'Old links from other sites', 'none'=>'No referrer'];
	foreach($report['groups'] as $group => $summary) {
		print(PHP_EOL . $titles[$group] . ': ' . $summary['addresses'] . ' addresses' . PHP_EOL);
		foreach($summary['rows'] as $row) {
			printf("  %5d visitors %6d hits  %s%s\n", $row['visitors'], $row['hits'], $row['site'], $row['path']);
			foreach($row['referrers'] as $referrer => $count) {
				printf("      %5d from %s\n", $count, mb_substr($referrer, 0, 100));
			}
		}
	}

?>
