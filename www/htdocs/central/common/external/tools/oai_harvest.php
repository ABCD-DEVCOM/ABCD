<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/tools/oai_harvest.php
 *  Purpose:  OAI-PMH harvest into the replica base extsrc from the command
 *            line, for cron or the Windows task scheduler (runs only from
 *            the command line, never through the web server). The
 *            repositories are those of bases/external_sources.json
 *            ("harvest"), configured in Central > OPAC settings >
 *            OAI-PMH harvest.
 *
 *    php oai_harvest.php                 every enabled repository
 *    php oai_harvest.php dnb-020         one repository (even if disabled)
 *    php oai_harvest.php dnb-020 --restart   forget the last date: all again
 *    php oai_harvest.php --list          repositories and their state
 *    php oai_harvest.php --describe=https://services.dnb.de/oai/repository
 *    --time=600                          stop after 600 seconds (default:
 *                                        no limit; the next run goes on)
 *    --db_path=/ABCD/www/bases/          another databases folder
 *
 *  Example of crontab (every night at 2:30):
 *    30 2 * * * php /ABCD/www/htdocs/central/common/external/tools/oai_harvest.php
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-05 rogercgui Created (external sources, part 7: harvesting)
 * -------------------------------------------------------------------------
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

$args = [];
$flags = ['restart' => false, 'list' => false, 'describe' => '', 'time' => '0', 'db_path' => ''];
foreach (array_slice($argv, 1) as $arg) {
	if (preg_match('/^--([a-z_]+)(?:=(.*))?$/', $arg, $m)) {
		$flags[$m[1]] = isset($m[2]) ? $m[2] : true;
	} else {
		$args[] = $arg;
	}
}

// Paths of the installation (config.php expects a web server)
$htdocs = str_replace('\\', '/', (string) realpath(__DIR__ . '/../../../..'));
$_SERVER['DOCUMENT_ROOT'] = $htdocs;
$_SERVER['SERVER_SOFTWARE'] = PHP_OS_FAMILY === 'Windows' ? 'Apache (Win64)' : 'Apache (Unix)';
$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? '80';
ob_start();
require $htdocs . '/central/config.php';
ob_end_clean();
if ($flags['db_path'] !== '') $db_path = rtrim($flags['db_path'], '/\\') . '/';
if (!is_dir($db_path)) {
	fwrite(STDERR, "Databases folder not found: $db_path\n");
	exit(2);
}

require_once dirname(__DIR__) . '/harvest.php';

if ($flags['describe'] !== '' && $flags['describe'] !== true) {
	$identify = abcd_ext_oai_identify($flags['describe']);
	if (!$identify['ok']) {
		echo 'ERROR: ', $identify['error'], "\n";
		exit(1);
	}
	echo $identify['name'], "\n", 'Earliest: ', $identify['earliest'], ', deleted records: ', $identify['deleted'], ', granularity: ', $identify['granularity'], "\n";
	$describe = abcd_ext_oai_describe($flags['describe']);
	echo 'Formats: ', implode(', ', $describe['formats']), "\n";
	foreach ($describe['sets'] as $spec => $name) echo '  ', $spec, '  ', $name, "\n";
	exit(0);
}

$list = abcd_ext_harvest_list($db_path);
$state = abcd_ext_harvest_state($db_path);

if ($flags['list']) {
	$info = abcd_ext_replica_info($db_path);
	echo 'Base: ', $info['db'], ($info['exists'] ? '' : ' (not created yet)'), "\n";
	if ($info['exists']) echo 'Records: ', abcd_ext_replica_count($db_path), "\n";
	foreach ($list as $id => $h) {
		$s = $state[$id] ?? [];
		echo str_pad($id, 20), ($h['enabled'] ? 'on ' : 'off'), '  ', $h['url'], ' ', $h['prefix'], ($h['set'] !== '' ? ' set=' . $h['set'] : ''), "\n";
		echo str_repeat(' ', 25), 'last run: ', $s['last_run'] ?? '-', ', complete until: ', ($s['last_complete'] ?? '') ?: '-',
			(($s['token'] ?? '') !== '' ? ', unfinished' : ''), (($s['last_error'] ?? '') !== '' ? ', error: ' . $s['last_error'] : ''), "\n";
	}
	exit(0);
}

if (isset($args[0]) && $args[0] !== 'all') {
	if (!isset($list[$args[0]])) {
		fwrite(STDERR, "Unknown repository: {$args[0]}\n");
		exit(2);
	}
	$run = [$args[0] => $list[$args[0]]];
} else {
	$run = array_filter($list, function ($h) {
		return !empty($h['enabled']);
	});
}
if (!$run) {
	echo "No repository to harvest.\n";
	exit(0);
}

$failed = 0;
$time = (int) $flags['time'];
foreach ($run as $id => $harvest) {
	echo date('Y-m-d H:i:s'), ' ', $id, ' ', $harvest['url'], "\n";
	do {
		$result = abcd_ext_harvest_run($harvest, $db_path, ['time_limit' => $time > 0 ? $time : 3600, 'restart' => $flags['restart']]);
		$flags['restart'] = false;
		echo '  pages ', $result['pages'], ', added ', $result['added'], ', changed ', $result['updated'], ', deleted ', $result['deleted'],
			($result['complete_size'] !== null ? ', list size ' . $result['complete_size'] : ''), ', ', $result['time'], " s\n";
		// Without --time, a long harvest goes on until the end of the list
	} while ($result['ok'] && !$result['complete'] && $time <= 0);
	if (!$result['ok']) {
		echo '  ERROR: ', $result['error'], "\n";
		$failed++;
	} elseif (!$result['complete']) {
		echo "  Unfinished: the next run goes on from here.\n";
	}
}
echo 'Records in the base: ', abcd_ext_replica_count($db_path), "\n";
exit($failed ? 1 : 0);
