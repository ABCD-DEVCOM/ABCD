<?php
/*
 * Script:      common/jobs/tasks.php
 * Description: The scheduled tasks of ABCD (see jobs.php).
 *
 *              Each task is a function ($options, $ctx) that returns
 *              ["ok", "error", "counts", "lines", "more"]; $ctx has "dry" (only show
 *              what would be done) and "deadline" (time at which it must stop).
 *              Texts of the screen: job_<task>, job_<task>_desc, job_<task>_res
 *              and job_opt_<option> of lang/<lang>/soporte.tab. An option with
 *              "suggest" has a text of these files as its default value.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created: reserves, notices, backup, clean, wxis, oai
 */
require_once __DIR__ . "/backup.php";

/** Tasks in the order in which they run: the harvest, that may take long, is the last. */
function abcd_jobs_list(): array
{
	return array(
		"reserves" => array(
			"run" => "abcd_job_reserves", "icon" => "fa-bookmark", "limit" => 600,
			"schedule" => array("mode" => "every", "every" => 60),
			"options" => array(),
		),
		"notices" => array(
			"run" => "abcd_job_notices", "icon" => "fa-envelope", "limit" => 600, "dry" => true,
			"schedule" => array("mode" => "daily", "at" => "08:00"),
			"options" => array(
				"before" => array("type" => "int", "default" => 2, "min" => 0, "max" => 30),
				"repeat" => array("type" => "int", "default" => 7, "min" => 1, "max" => 90),
				"times" => array("type" => "int", "default" => 3, "min" => 0, "max" => 20),
				"oldest" => array("type" => "int", "default" => 60, "min" => 1, "max" => 3650),
				"batch" => array("type" => "int", "default" => 100, "min" => 1, "max" => 2000),
				"tag_name" => array("type" => "int", "default" => 30, "min" => 1, "max" => 999),
				"tag_mail" => array("type" => "int", "default" => 160, "min" => 1, "max" => 999),
				"due_subject" => array("type" => "text", "default" => "", "max" => 200, "suggest" => true),
				"due_text" => array("type" => "textarea", "default" => "", "max" => 4000, "suggest" => true),
				"late_subject" => array("type" => "text", "default" => "", "max" => 200, "suggest" => true),
				"late_text" => array("type" => "textarea", "default" => "", "max" => 4000, "suggest" => true),
			),
		),
		// The server calls the other tasks while a long backup goes on
		"backup" => array(
			"run" => "abcd_job_backup", "icon" => "fa-file-archive", "limit" => 21600, "dry" => true, "report" => true, "long" => true,
			"schedule" => array("mode" => "daily", "at" => "20:00"),
			"options" => array(
				"keep" => array("type" => "int", "default" => 7, "min" => 2, "max" => 365),
				"media" => array("type" => "bool", "default" => false),
				"folder" => array("type" => "text", "default" => "", "max" => 300),
				"mail_ok" => array("type" => "bool", "default" => false),
				"ignore" => array("type" => "text", "default" => "", "max" => 2000),
			),
		),
		"clean" => array(
			"run" => "abcd_job_clean", "icon" => "fa-broom", "limit" => 600,
			"schedule" => array("mode" => "daily", "at" => "03:00"),
			"options" => array(
				"log_days" => array("type" => "int", "default" => 90, "min" => 7, "max" => 3650),
			),
		),
		"wxis" => array(
			"run" => "abcd_job_wxis", "icon" => "fa-stopwatch", "limit" => 60, "dry" => true,
			"schedule" => array("mode" => "every", "every" => 15),
			"options" => array(
				"minutes" => array("type" => "int", "default" => 30, "min" => 10, "max" => 1440),
			),
		),
		"oai" => array(
			"run" => "abcd_job_oai", "icon" => "fa-cloud-download-alt", "limit" => 600, "long" => true,
			"schedule" => array("mode" => "daily", "at" => "02:00"),
			"options" => array(),
		),
	);
}

/** Text of the language files as UTF-8 plain text (they bring &quot; and the charset of the page). */
function abcd_jobs_text(string $key): string
{
	$text = (string) ($GLOBALS["msgstr"][$key] ?? $key);
	if (!mb_check_encoding($text, "UTF-8")) $text = mb_convert_encoding($text, "UTF-8", "ISO-8859-1");
	return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, "UTF-8");
}

/** Loads soporte.tab in the language of the session. */
function abcd_jobs_load_texts(): void
{
	global $msgstr, $msg_tab, $charset, $abcd_msg_charset, $ABCD_scripts_path;
	include dirname(__DIR__, 2) . "/lang/soporte.php";
}

// --------------------------------------------------------------- reserves

/** Assigned reserves not picked up in time are cancelled and the next reader is called. */
function abcd_job_reserves(array $options, array $ctx): array
{
	global $db_path, $reserve_active;
	if (($reserve_active ?? "Y") === "N" || !is_file($db_path . "reserve/data/reserve.mst")) {
		return array("ok" => true, "counts" => array("expired" => 0, "assigned" => 0, "sent" => 0));
	}
	require_once dirname(__DIR__, 2) . "/circulation/inc_reserve.php";
	$done = circ_reserve_expire("abcd-jobs");
	return array("ok" => true, "counts" => array("expired" => count($done["expired"]), "assigned" => count($done["assigned"]), "sent" => (int) ($done["notified"] ?? 0)));
}

// ---------------------------------------------------------------- notices

/**
 * E-mails about loans: one before the due date and, after it, one every
 * "repeat" days up to "times" times. All the loans of a reader go in one
 * message of each kind.
 *
 * What was sent is kept in log/jobs/notices.json under a hash of the loan
 * (inventory, reader, dates): after a renewal the date is another one and the
 * reader is notified again. Loans that ended leave the file.
 */
function abcd_job_notices(array $options, array $ctx): array
{
	global $db_path, $lang_db;
	$counts = array("sent" => 0, "failed" => 0, "no_address" => 0);
	if (!is_file($db_path . "trans/data/trans.mst")) return array("ok" => true, "counts" => $counts);
	require_once dirname(__DIR__, 2) . "/circulation/inc_access.php";
	require_once dirname(__DIR__, 2) . "/circulation/inc_search.php";
	require_once dirname(__DIR__, 2) . "/circulation/inc_mail.php";
	$ini = circ_mail_config($db_path);
	if (!$ctx["dry"] && (empty($ini) || trim($ini["FROM"] ?? "") === "")) {
		return array("ok" => false, "error" => abcd_jobs_text("job_no_mail"), "counts" => $counts);
	}
	$test = trim($ini["TEST"] ?? "");

	$file = abcd_jobs_dir() . "notices.json";
	$sent = abcd_jobs_read($file);
	$today = new DateTimeImmutable("today");
	$active = array();
	$groups = array();
	// The title goes at the end: a line break in it only cuts the title
	$pft = "if v1='P' then f(mfn,1,0),'|',v10,'|',v20,'|',v30,'|',v40,'|',replace(s(mhl,v100),'|',' ')/ fi";
	foreach (circ_search_run("trans", "TR_P$", $pft, 999999) as $line) {
		$v = array_map("trim", explode("|", $line));
		$user = $v[2] ?? "";
		if ($user === "" || !preg_match('/^(\d{4})(\d{2})(\d{2})/', $v[4] ?? "", $d)) continue;
		if (!checkdate((int) $d[2], (int) $d[3], (int) $d[1])) continue;
		$due = new DateTimeImmutable($d[1] . "-" . $d[2] . "-" . $d[3]);
		$key = sha1($v[1] . "|" . $user . "|" . $v[3] . "|" . $v[4]);
		$active[$key] = true;
		$days = (int) $today->diff($due)->format("%r%a");
		if ($days >= 0) {
			$kind = "due";
			if ($options["before"] == 0 || $days > $options["before"] || isset($sent[$key]["due"])) continue;
		} else {
			$kind = "late";
			$n = (int) ($sent[$key]["n"] ?? 0);
			if ($n >= $options["times"] || -$days > $options["oldest"]) continue;
			if ($n > 0 && (int) (new DateTimeImmutable($sent[$key]["late"]))->diff($today)->format("%r%a") < $options["repeat"]) continue;
		}
		$groups[$user . "|" . $kind][] = array("key" => $key, "title" => circ_search_utf8($v[5] ?? ""), "inventory" => circ_search_utf8($v[1]), "due" => $due);
	}
	// Loans that were returned or renewed
	$sent = array_intersect_key($sent, $active);

	$prefix = "CO_";
	foreach (array($_SESSION["lang"] ?? "", $lang_db) as $l) {
		$tab = $db_path . "users/loans/" . $l . "/loans_uskey.tab";
		if ($l !== "" && is_file($tab)) {
			$first = trim((string) (file($tab)[0] ?? ""));
			if ($first !== "") $prefix = $first;
			break;
		}
	}
	$format = strtolower(substr((string) ($GLOBALS["config_date_format"] ?? "d"), 0, 1)) === "m" ? "m/d/Y" : "d/m/Y";
	$library = (string) ($GLOBALS["institution_name"] ?? "");
	if (!mb_check_encoding($library, "UTF-8")) $library = mb_convert_encoding($library, "UTF-8", "ISO-8859-1");
	$h = function (string $s): string {
		return htmlspecialchars($s, ENT_QUOTES, "UTF-8");
	};

	$lines = array();
	$more = false;
	$error = "";
	$in_a_row = 0;
	$position = 0;
	foreach ($groups as $group => $loans) {
		abcd_jobs_progress(++$position . "/" . count($groups));
		$at = strrpos($group, "|");
		$user = (string) substr($group, 0, $at);
		$kind = substr($group, $at + 1);
		if (time() >= $ctx["deadline"] || (!$ctx["dry"] && $counts["sent"] >= $options["batch"])) {
			$more = true;
			break;
		}
		$rows = circ_search_run("users", $prefix . circ_search_term(circ_search_utf8($user), "users"),
			"replace(v" . $options["tag_name"] . "[1],'|',' '),'|',v" . $options["tag_mail"] . "[1],'|'/", 1);
		$v = explode("|", $rows[0] ?? "");
		$name = circ_search_utf8(trim($v[0]));
		$to = trim(preg_split('/[;,\s]+/', trim($v[1] ?? ""))[0]);
		if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
			$counts["no_address"]++;
			$lines[] = $user . " " . $name . ": " . abcd_jobs_text("job_no_address");
			continue;
		}
		$items = "";
		$plain = array();
		foreach ($loans as $loan) {
			$date = $loan["due"]->format($format);
			$items .= "<li>" . $h($loan["title"]) . " (" . $h($loan["inventory"]) . ") - " . $h(abcd_jobs_text("job_mail_date")) . ": " . $date . "</li>";
			$plain[] = $loan["inventory"] . " (" . $date . ")";
		}
		$subject = $options[$kind . "_subject"] !== "" ? $options[$kind . "_subject"] : abcd_jobs_text("job_mail_" . $kind . "_subject");
		$text = $options[$kind . "_text"] !== "" ? $options[$kind . "_text"] : str_replace('\n', "\n", abcd_jobs_text("job_mail_" . $kind . "_text"));
		$subject = strtr(str_replace("\n", " ", $subject), array("{name}" => $name, "{library}" => $library));
		$body = strtr(nl2br($h($text)), array("{name}" => $h($name), "{library}" => $h($library), "{items}" => "<ul>" . $items . "</ul>"));
		if ($ctx["dry"]) {
			$counts["sent"]++;
			$lines[] = abcd_jobs_text("job_kind_" . $kind) . " -> " . $user . " " . $name . " <" . $to . ">: " . implode(", ", $plain);
			continue;
		}
		$r = circ_mail_send($ini, $test !== "" ? $test : $to, $name, $body, $subject);
		if (!$r["ok"]) {
			$counts["failed"]++;
			$error = trim(strip_tags($r["error"]));
			$lines[] = $user . ": " . $error;
			// The mail server is down or refuses everything: try again another time
			if (++$in_a_row >= 3) break;
			continue;
		}
		$in_a_row = 0;
		$counts["sent"]++;
		// In test mode (TEST of correo.ini) the reader got nothing
		if ($test !== "") continue;
		foreach ($loans as $loan) {
			if ($kind === "due") {
				$sent[$loan["key"]]["due"] = $today->format("Y-m-d");
			} else {
				$sent[$loan["key"]]["late"] = $today->format("Y-m-d");
				$sent[$loan["key"]]["n"] = (int) ($sent[$loan["key"]]["n"] ?? 0) + 1;
			}
		}
		abcd_jobs_write($file, $sent);
	}
	if (!$ctx["dry"]) abcd_jobs_write($file, $sent);
	// In test mode the same messages would go again at each run
	if ($test !== "") $more = false;
	return array("ok" => $counts["failed"] === 0, "error" => preg_replace('/\S+@\S+/', "...", $error), "counts" => $counts, "lines" => $lines, "more" => $more);
}

// ------------------------------------------------------------------ clean

/**
 * Cache of the OPAC (expired files and size limit) and old logs of ABCD:
 * log/log_YYYYMMDD.log (every WXIS call) and the logs of these tasks.
 * php_error.log is cut when it is larger than 10 MB. The logs of the searches
 * in the OPAC (opac_YYYY-MM.log) are statistics and are kept.
 */
function abcd_job_clean(array $options, array $ctx): array
{
	global $db_path;
	require_once dirname(__DIR__, 3) . "/opac/functions/opac_cache.php";
	$max = CACHE_MAX_MB_DEFAULT;
	$def = $db_path . "opac_conf/opac.def";
	if (is_file($def)) {
		foreach (file($def, FILE_IGNORE_NEW_LINES) as $line) {
			if (preg_match('/^\s*CACHE_MAX_MB\s*=\s*(\d+)/', $line, $m)) $max = (int) $m[1];
		}
	}
	$cache = opac_cache_gc($max * 1024 * 1024);

	$logs = 0;
	$limit = strtotime("-" . $options["log_days"] . " days");
	foreach (glob($db_path . "log/log_*.log") ?: array() as $file) {
		if (preg_match('/log_(\d{8})\.log$/', $file, $m) && $m[1] < date("Ymd", $limit) && @unlink($file)) $logs++;
	}
	foreach (glob($db_path . "log/jobs/????-??.log") ?: array() as $file) {
		if (substr(basename($file), 0, 7) < date("Y-m", $limit) && @unlink($file)) $logs++;
	}
	$errors = $db_path . "log/php_error.log";
	if (is_file($errors) && filesize($errors) > 10 * 1024 * 1024) {
		$tail = (string) file_get_contents($errors, false, null, filesize($errors) - 1024 * 1024);
		if (@file_put_contents($errors, substr($tail, (int) strpos($tail, "\n") + 1), LOCK_EX) !== false) $logs++;
	}
	return array("ok" => true, "counts" => array("cache" => (int) $cache["removed"], "logs" => $logs));
}

// ------------------------------------------------------------------- wxis

/**
 * WXIS processes of this ABCD that run for more than "minutes": a page that
 * the reader closed long ago. Processes of mx (inverted index, export) are
 * never ended.
 */
function abcd_job_wxis(array $options, array $ctx): array
{
	global $cgibin_path;
	$list = PHP_OS_FAMILY === "Windows" ? abcd_job_wxis_windows() : abcd_job_wxis_linux();
	if ($list === null) return array("ok" => false, "error" => abcd_jobs_text("job_no_processes"), "counts" => array("ended" => 0));
	$folder = rtrim(str_replace("\\", "/", (string) realpath($cgibin_path)), "/") . "/";
	$ended = 0;
	$failed = 0;
	$lines = array();
	foreach ($list as $p) {
		$path = str_replace("\\", "/", $p["path"]);
		$inside = PHP_OS_FAMILY === "Windows" ? stripos($path, $folder) === 0 : strpos($path, $folder) === 0;
		if ($folder === "/" || !$inside || $p["age"] < $options["minutes"] * 60) continue;
		$lines[] = "wxis " . $p["pid"] . ": " . (int) ($p["age"] / 60) . " min";
		if ($ctx["dry"]) {
			$ended++;
			continue;
		}
		if (PHP_OS_FAMILY === "Windows") {
			exec("taskkill /F /PID " . (int) $p["pid"] . " 2>&1", $out, $status);
			$ok = $status === 0;
		} else {
			$ok = posix_kill((int) $p["pid"], 15);
			for ($i = 0; $ok && $i < 10 && is_dir("/proc/" . (int) $p["pid"]); $i++) usleep(200000);
			// Still there and still the same program
			if ($ok && @readlink("/proc/" . (int) $p["pid"] . "/exe") === $p["path"]) $ok = posix_kill((int) $p["pid"], 9);
		}
		if ($ok) $ended++; else $failed++;
	}
	return array("ok" => $failed === 0, "error" => $failed ? abcd_jobs_text("job_not_ended") . ": " . $failed : "", "counts" => array("ended" => $ended), "lines" => $lines);
}

/** WXIS processes of this user: [["pid", "path", "age" (seconds)]], null when the system does not tell. */
function abcd_job_wxis_linux(): ?array
{
	if (!function_exists("posix_kill") || !is_readable("/proc/uptime")) return null;
	$uptime = (float) file_get_contents("/proc/uptime");
	$ticks = (int) trim((string) @shell_exec("getconf CLK_TCK 2>/dev/null")) ?: 100;
	$list = array();
	foreach (glob("/proc/[0-9]*", GLOB_ONLYDIR) ?: array() as $dir) {
		$path = @readlink($dir . "/exe");
		if ($path === false || strpos(basename($path), "wxis") !== 0) continue;
		// The fields after the name of the program, that may have spaces: the start time is the 20th
		$stat = (string) @file_get_contents($dir . "/stat");
		$fields = explode(" ", trim(substr($stat, (int) strrpos($stat, ")") + 1)));
		if (!isset($fields[19])) continue;
		$list[] = array("pid" => (int) basename($dir), "path" => $path, "age" => (int) ($uptime - (float) $fields[19] / $ticks));
	}
	return $list;
}

function abcd_job_wxis_windows(): ?array
{
	$script = "Get-CimInstance Win32_Process -Filter \"Name like 'wxis%'\" | ForEach-Object { "
		. "'{0}|{1}|{2}' -f \$_.ProcessId, [int]((Get-Date) - \$_.CreationDate).TotalSeconds, \$_.ExecutablePath }";
	exec("powershell -NoProfile -NonInteractive -EncodedCommand " . base64_encode(mb_convert_encoding($script, "UTF-16LE", "UTF-8")) . " 2>NUL", $out, $status);
	if ($status !== 0) return null;
	$list = array();
	foreach ($out as $line) {
		$v = explode("|", trim($line), 3);
		if (count($v) === 3 && ctype_digit($v[0]) && $v[2] !== "") $list[] = array("pid" => (int) $v[0], "path" => $v[2], "age" => (int) $v[1]);
	}
	return $list;
}

// -------------------------------------------------------------------- oai

/** OAI-PMH harvest of the repositories enabled in OPAC settings > OAI-PMH harvest. */
function abcd_job_oai(array $options, array $ctx): array
{
	global $db_path;
	require_once dirname(__DIR__) . "/external/harvest.php";
	$counts = array("added" => 0, "updated" => 0, "deleted" => 0);
	$lines = array();
	$errors = array();
	$more = false;
	$state = abcd_ext_harvest_state($db_path);
	$run = array_filter(abcd_ext_harvest_list($db_path), function ($h) {
		return !empty($h["enabled"]);
	});
	// The repository that waits longest goes first: a long harvest does not leave the others out
	uksort($run, function ($a, $b) use ($state) {
		return strcmp($state[$a]["last_run"] ?? "", $state[$b]["last_run"] ?? "");
	});
	foreach ($run as $id => $harvest) {
		$left = $ctx["deadline"] - time();
		if ($left < 5) {
			$more = true;
			break;
		}
		abcd_jobs_progress((string) $id);
		$r = abcd_ext_harvest_run($harvest, $db_path, array("time_limit" => $left));
		foreach (array_keys($counts) as $key) $counts[$key] += $r[$key];
		$lines[] = $id . ": +" . $r["added"] . " ~" . $r["updated"] . " -" . $r["deleted"] . ($r["complete"] ? "" : " ...") . ($r["ok"] ? "" : " " . $r["error"]);
		if (!$r["ok"]) {
			$errors[] = $id . ": " . $r["error"];
		} elseif (!$r["complete"]) {
			$more = true;
		}
	}
	return array("ok" => !$errors, "error" => implode("; ", $errors), "counts" => $counts, "lines" => $lines, "more" => $more);
}
