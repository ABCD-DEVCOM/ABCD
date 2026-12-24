<?php
/*
 * Script:      common/jobs/cli.php
 * Description: Scheduled tasks of ABCD: the only command to put in cron (Linux) or in the
 *              task scheduler (Windows), every minute. The page Settings > Advanced
 *              services and features shows it ready to copy. It does nothing when it is
 *              opened with a browser.
 *
 *   * * * * * www-data php /opt/ABCD/www/htdocs/central/common/jobs/cli.php
 *
 *   php cli.php                 runs the enabled tasks whose hour has come
 *   php cli.php --list          tasks, last and next run
 *   php cli.php reserves        runs one task now, enabled or not
 *   php cli.php notices --dry   shows what the task would do (notices, backup, wxis)
 *   --db_path=/var/opt/ABCD/bases/   another databases folder
 *   -v, --verbose                    shows the result of each task
 *
 * Without --verbose only the errors are shown, so that cron does not send
 * an e-mail at each run.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created
 */
if (PHP_SAPI !== "cli") {
	http_response_code(404);
	exit;
}

$jobs_flags = array("list" => false, "dry" => false, "verbose" => false, "db_path" => "", "allow-root" => false);
$jobs_names = array();
foreach (array_slice($argv, 1) as $arg) {
	if ($arg === "-v") $arg = "--verbose";
	if (preg_match('/^--([a-z_-]+)(?:=(.*))?$/', $arg, $m)) {
		if (!isset($jobs_flags[$m[1]])) {
			fwrite(STDERR, "Unknown option: $arg\n");
			exit(2);
		}
		$jobs_flags[$m[1]] = $m[2] ?? true;
	} else {
		$jobs_names[] = $arg;
	}
}

// Files created by root could not be written by the web server afterwards
if (function_exists("posix_geteuid") && posix_geteuid() === 0 && !$jobs_flags["allow-root"]) {
	fwrite(STDERR, "Run this command as the user of the web server (for example www-data), not as root.\n");
	exit(2);
}

// config.php expects a web server
$jobs_htdocs = str_replace("\\", "/", dirname(__DIR__, 3));
$_SERVER["DOCUMENT_ROOT"] = $jobs_htdocs;
$_SERVER["SERVER_SOFTWARE"] = PHP_OS_FAMILY === "Windows" ? "Apache (Win64)" : "Apache (Unix)";
$_SERVER["SERVER_PORT"] = $_SERVER["SERVER_PORT"] ?? "80";
$_SERVER["PHP_SELF"] = "/central/common/jobs/cli.php";
$_SESSION = array("login" => "abcd-jobs");
$arrHttp = array();
if (!is_file($jobs_htdocs . "/central/config.php")) {
	fwrite(STDERR, "config.php not found (is ABCD being updated?)\n");
	exit(2);
}
ob_start();
require $jobs_htdocs . "/central/config.php";
ob_end_clean();
// There is no web server between this command and WXIS
$postMethod = 0;
if ($jobs_flags["db_path"] !== "" && $jobs_flags["db_path"] !== true) {
	$db_path = rtrim(str_replace("\\", "/", $jobs_flags["db_path"]), "/") . "/";
	if (!is_file($db_path . "abcd.def")) {
		fwrite(STDERR, "abcd.def not found in $db_path\n");
		exit(2);
	}
}

require_once __DIR__ . "/jobs.php";

$jobs_defs = abcd_jobs_list();
if (!is_writable($db_path) || abcd_jobs_dir() === "") {
	fwrite(STDERR, "The user of this command cannot write in $db_path (or in its folder log/jobs).\n");
	exit(2);
}

if ($jobs_flags["list"]) {
	$config = abcd_jobs_config();
	$state = abcd_jobs_state();
	date_default_timezone_set($config["timezone"]);
	foreach ($jobs_defs as $id => $def) {
		$job = $config["jobs"][$id];
		$s = $state["jobs"][$id] ?? array();
		$next = abcd_jobs_next($job, $s, $config["timezone"]);
		echo str_pad($id, 12), $job["enabled"] ? "on " : "off",
			"  last: ", isset($s["start"]) ? date("Y-m-d H:i", $s["start"]) . (empty($s["ok"]) ? " (error)" : "") : "-",
			"  next: ", $next ? date("Y-m-d H:i", $next) : "-", "\n";
	}
	exit(0);
}

$jobs_run = array();
if ($jobs_names) {
	foreach ($jobs_names as $id) {
		if (!isset($jobs_defs[$id])) {
			fwrite(STDERR, "Unknown task: $id. Tasks: " . implode(", ", array_keys($jobs_defs)) . "\n");
			exit(2);
		}
		$jobs_run[] = $id;
	}
	$jobs_flags["verbose"] = true;
} else {
	$jobs_call = time();
	abcd_jobs_heartbeat();
}

$jobs_failed = 0;
foreach ($jobs_names ? $jobs_run : array_keys($jobs_defs) as $id) {
	// Read again for each task: the previous one may have taken long
	$config = abcd_jobs_config();
	if (!$jobs_names) {
		$s = abcd_jobs_state()["jobs"][$id] ?? array();
		if (!abcd_jobs_is_due($config["jobs"][$id], $s, $config["timezone"], $jobs_call)) continue;
	}
	$r = abcd_jobs_run($id, array("dry" => (bool) $jobs_flags["dry"], "origin" => $jobs_names ? "command" : "schedule", "call" => $jobs_call ?? time()));
	// A simulation, or the same task in the screen: it is tried again in the next call
	if (!empty($r["busy"]) && !$jobs_names) abcd_jobs_log($id, "schedule BUSY");
	if (!$r["ok"] && empty($r["busy"])) $jobs_failed++;
	if ($jobs_flags["verbose"] || (!$r["ok"] && empty($r["busy"]))) {
		$text = $id . ": " . abcd_jobs_result_line($r);
		fwrite($r["ok"] ? STDOUT : STDERR, $text . "\n");
		if ($jobs_flags["verbose"]) foreach ($r["lines"] as $line) echo "  ", $line, "\n";
	}
}
exit($jobs_failed ? 1 : 0);
