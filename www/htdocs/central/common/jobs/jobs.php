<?php
/*
 * Script:      common/jobs/jobs.php
 * Description: Scheduled tasks of ABCD: settings, schedule, lock, log and run.
 *              Used by the command line (cli.php) and by the screen of the
 *              administrator (settings/advanced_services.php). The tasks are in
 *              tasks.php; only tasks of this package can be scheduled.
 *
 *              bases/jobs.json            settings chosen in the screen
 *              bases/log/jobs/state.json  last run of each task
 *              bases/log/jobs/YYYY-MM.log what each run did
 *              bases/log/jobs/<task>.lock the same task never runs twice at once
 *              bases/log/jobs/<task>.now  what the task that is running does
 *
 *              The folder of the databases may be readable by web address (/docs/
 *              in the example of the virtual host), so names and e-mails of the
 *              readers are never written in these files.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created
 */
require_once __DIR__ . "/tasks.php";

/** Minutes between two runs that the screen offers. */
const ABCD_JOBS_EVERY = array(15, 30, 60, 120, 240, 720);

/** Folder of the state and logs, created when needed ("" when it is not possible). */
function abcd_jobs_dir(): string
{
	global $db_path;
	$dir = $db_path . "log/jobs/";
	if (!is_dir($dir)) @mkdir($dir, 0775, true);
	return is_dir($dir) && is_writable($dir) ? $dir : "";
}

function abcd_jobs_config_file(): string
{
	global $db_path;
	return $db_path . "jobs.json";
}

/** Writes a file through a temporary one: a reader never gets half a file. */
function abcd_jobs_write(string $file, array $data): bool
{
	$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	if ($json === false) return false;
	$tmp = $file . "." . getmypid() . ".tmp";
	if (@file_put_contents($tmp, $json . "\n") === false) return false;
	// In Windows the file cannot be replaced while another program reads it
	for ($try = 0; $try < 20; $try++) {
		if (@rename($tmp, $file)) return true;
		usleep(50000);
	}
	@unlink($tmp);
	return false;
}

function abcd_jobs_read(string $file): array
{
	$data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
	return is_array($data) ? $data : array();
}

/** One task of jobs.json with every value valid (defaults for the others). */
function abcd_jobs_clean(array $def, array $job): array
{
	$out = array("enabled" => !empty($job["enabled"]), "since" => (int) ($job["since"] ?? 0));
	$mode = $job["mode"] ?? $def["schedule"]["mode"];
	$out["mode"] = in_array($mode, array("every", "daily", "weekly"), true) ? $mode : $def["schedule"]["mode"];
	$every = (int) ($job["every"] ?? $def["schedule"]["every"] ?? 60);
	$out["every"] = in_array($every, ABCD_JOBS_EVERY, true) ? $every : 60;
	$at = $job["at"] ?? "";
	$out["at"] = is_string($at) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $at) ? $at : ($def["schedule"]["at"] ?? "03:00");
	$out["day"] = min(6, max(0, (int) ($job["day"] ?? 0)));
	$out["options"] = array();
	foreach ($def["options"] as $key => $o) {
		$value = $job["options"][$key] ?? $o["default"];
		if ($o["type"] === "int") {
			$value = is_numeric($value) ? min($o["max"], max($o["min"], (int) $value)) : $o["default"];
		} elseif ($o["type"] === "bool") {
			$value = (bool) $value;
		} else {
			$value = is_string($value) ? mb_substr(trim(str_replace("\r", "", $value)), 0, $o["max"], "UTF-8") : "";
		}
		$out["options"][$key] = $value;
	}
	return $out;
}

/** Valid addresses of a text with commas, semicolons or spaces, as "a, b". */
function abcd_jobs_addresses(string $text): string
{
	$list = array_filter(preg_split('/[;,\s]+/', $text) ?: array(), function ($a) {
		return filter_var($a, FILTER_VALIDATE_EMAIL) !== false;
	});
	return implode(", ", array_slice(array_unique($list), 0, 10));
}

/** Languages of Central that have the texts of the tasks. */
function abcd_jobs_languages(): array
{
	$list = array();
	foreach (glob(dirname(__DIR__, 2) . "/lang/*/soporte.tab") ?: array() as $file) $list[] = basename(dirname($file));
	return $list;
}

/** Settings of all the tasks: ["timezone", "lang" (of the messages), "mail" (who gets the alerts), "jobs" => [id => ...]]. */
function abcd_jobs_config(): array
{
	$data = abcd_jobs_read(abcd_jobs_config_file());
	$zone = (string) ($data["timezone"] ?? "");
	if (!in_array($zone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) $zone = date_default_timezone_get();
	$lang = (string) ($data["lang"] ?? "");
	if (!in_array($lang, abcd_jobs_languages(), true)) $lang = (string) ($_SESSION["lang"] ?? "en");
	$config = array("timezone" => $zone, "lang" => $lang, "mail" => abcd_jobs_addresses((string) ($data["mail"] ?? "")), "jobs" => array());
	foreach (abcd_jobs_list() as $id => $def) {
		$job = $data["jobs"][$id] ?? array();
		$config["jobs"][$id] = abcd_jobs_clean($def, is_array($job) ? $job : array());
	}
	return $config;
}

/**
 * Saves the settings. A task that is enabled, or whose hour changes, counts
 * from now: it does not run at once because its hour of today has passed.
 */
function abcd_jobs_save_config(array $new): bool
{
	$old = abcd_jobs_config();
	foreach (abcd_jobs_list() as $id => $def) {
		$job = abcd_jobs_clean($def, $new["jobs"][$id] ?? array());
		$before = $old["jobs"][$id];
		$job["since"] = $before["since"];
		$same = $new["timezone"] === $old["timezone"];
		foreach (array("enabled", "mode", "every", "at", "day") as $key) $same = $same && $job[$key] === $before[$key];
		if ($job["enabled"] && !$same) $job["since"] = time();
		$new["jobs"][$id] = $job;
	}
	return abcd_jobs_write(abcd_jobs_config_file(), array("timezone" => $new["timezone"], "lang" => $new["lang"], "mail" => $new["mail"], "jobs" => $new["jobs"]));
}

// --------------------------------------------------------------- schedule

/** Last moment at which a daily or weekly task should have started. */
function abcd_jobs_last_slot(array $job, string $zone, int $now): int
{
	$t = (new DateTimeImmutable("@" . $now))->setTimezone(new DateTimeZone($zone));
	list($h, $m) = array_map("intval", explode(":", $job["at"]));
	$slot = $t->setTime($h, $m);
	if ($job["mode"] === "weekly") {
		$back = ((int) $t->format("w") - $job["day"] + 7) % 7;
		$slot = $slot->modify("-$back days")->setTime($h, $m);
	}
	if ($slot->getTimestamp() > $now) $slot = $slot->modify($job["mode"] === "weekly" ? "-7 days" : "-1 day")->setTime($h, $m);
	return $slot->getTimestamp();
}

function abcd_jobs_is_due(array $job, array $state, string $zone, ?int $now = null): bool
{
	if (!$job["enabled"]) return false;
	$now = $now ?? time();
	$last = (int) ($state["start"] ?? 0);
	// "call" is the minute at which the server called ABCD: the task may have waited for others
	$minutes = intdiv($now, 60) - intdiv((int) ($state["call"] ?? $last), 60);
	// The last run stopped at its limit: it goes on 15 minutes later (limits of the mail servers)
	if (!empty($state["more"]) && $minutes >= 15) return true;
	if ($job["mode"] === "every") return $minutes >= $job["every"];
	return abcd_jobs_last_slot($job, $zone, $now) > max($last, $job["since"]);
}

/** Next run (time), or 0 when the task is off. */
function abcd_jobs_next(array $job, array $state, string $zone, ?int $now = null): int
{
	if (!$job["enabled"]) return 0;
	$now = $now ?? time();
	if (abcd_jobs_is_due($job, $state, $zone, $now)) return $now;
	if ($job["mode"] === "every") return (int) ($state["call"] ?? $state["start"] ?? $now) + $job["every"] * 60;
	list($h, $m) = array_map("intval", explode(":", $job["at"]));
	return (new DateTimeImmutable("@" . abcd_jobs_last_slot($job, $zone, $now)))->setTimezone(new DateTimeZone($zone))
		->modify($job["mode"] === "weekly" ? "+7 days" : "+1 day")->setTime($h, $m)->getTimestamp();
}

// ------------------------------------------------------------------ state

function abcd_jobs_state(): array
{
	$dir = abcd_jobs_dir();
	return $dir === "" ? array() : abcd_jobs_read($dir . "state.json");
}

/** Changes the state with the file locked (two tasks may end at the same time). */
function abcd_jobs_state_update(callable $change): void
{
	$dir = abcd_jobs_dir();
	if ($dir === "") return;
	$lock = @fopen($dir . "state.lock", "c");
	if ($lock) flock($lock, LOCK_EX);
	$state = abcd_jobs_read($dir . "state.json");
	$change($state);
	abcd_jobs_write($dir . "state.json", $state);
	if ($lock) fclose($lock);
}

/** The scheduler of the system called ABCD (shown in the screen). */
function abcd_jobs_heartbeat(): void
{
	abcd_jobs_state_update(function (array &$state) {
		$last = (int) ($state["scheduler"]["last"] ?? 0);
		$state["scheduler"] = array("last" => time(), "gap" => $last > 0 ? time() - $last : 0, "php" => PHP_VERSION);
	});
}

/** Lock of a task: the open file, null when the task is running, false when the file cannot be written. */
function abcd_jobs_lock(string $id)
{
	$dir = abcd_jobs_dir();
	$fp = $dir === "" ? false : @fopen($dir . $id . ".lock", "c");
	if (!$fp) return false;
	// More than once: abcd_jobs_is_running() has the file for a moment
	for ($try = 0; $try < 5; $try++) {
		if (flock($fp, LOCK_EX | LOCK_NB)) return $fp;
		usleep(100000);
	}
	fclose($fp);
	return null;
}

function abcd_jobs_is_running(string $id): bool
{
	$dir = abcd_jobs_dir();
	if ($dir === "" || !is_file($dir . $id . ".lock")) return false;
	$fp = @fopen($dir . $id . ".lock", "r");
	if (!$fp) return false;
	$free = flock($fp, LOCK_SH | LOCK_NB);
	fclose($fp);
	return !$free;
}

/** What a running task does: ["start", "origin", "dry", "text"], null when it is not running. */
function abcd_jobs_now(string $id): ?array
{
	if (!abcd_jobs_is_running($id)) return null;
	$now = abcd_jobs_read(abcd_jobs_dir() . $id . ".now");
	return array("start" => (int) ($now["start"] ?? 0), "origin" => (string) ($now["origin"] ?? ""), "dry" => !empty($now["dry"]), "text" => (string) ($now["text"] ?? ""));
}

/**
 * The running task tells what it does, for the screen (at most once a second,
 * unless it is an important $step).
 * Never names or e-mails of readers.
 */
function abcd_jobs_progress(string $text, bool $step = false): void
{
	static $last = 0;
	if (!isset($GLOBALS["abcd_jobs_current"]) || (!$step && $text !== "" && time() === $last)) return;
	$last = time();
	$now = $GLOBALS["abcd_jobs_current"];
	$now["data"]["text"] = $text;
	abcd_jobs_write($now["file"], $now["data"]);
}

function abcd_jobs_log(string $id, string $text): void
{
	$dir = abcd_jobs_dir();
	if ($dir === "") return;
	$text = preg_replace('/\s+/', " ", $text);
	@file_put_contents($dir . date("Y-m") . ".log", date("Y-m-d H:i:s") . " " . $id . " " . $text . "\n", FILE_APPEND | LOCK_EX);
}

/** Last lines of the log of this month and the previous one, newest first. */
function abcd_jobs_log_tail(int $count = 60): array
{
	$dir = abcd_jobs_dir();
	$lines = array();
	if ($dir === "") return $lines;
	$files = glob($dir . "????-??.log") ?: array();
	rsort($files);
	foreach (array_slice($files, 0, 2) as $file) {
		$lines = array_merge($lines, array_reverse(file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array()));
		if (count($lines) >= $count) break;
	}
	return array_slice($lines, 0, $count);
}

// ----------------------------------------------------------------- alerts

/**
 * E-mail to the administrators (settings of the e-mail: correo.ini). It goes to
 * them also in the test mode of correo.ini, that only protects the readers.
 *
 * @return string error, "" when it was sent
 */
function abcd_jobs_mail(string $to, string $subject, array $lines): string
{
	global $db_path;
	require_once dirname(__DIR__, 2) . "/circulation/inc_mail.php";
	$ini = circ_mail_config($db_path);
	if (empty($ini) || trim($ini["FROM"] ?? "") === "") return abcd_jobs_text("job_no_mail");
	unset($ini["CC"]);
	$library = (string) ($GLOBALS["institution_name"] ?? "");
	if (!mb_check_encoding($library, "UTF-8")) $library = mb_convert_encoding($library, "UTF-8", "ISO-8859-1");
	$text = htmlspecialchars(implode("\n", $lines), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
	$body = "<p>" . htmlspecialchars(trim($library . " - " . php_uname("n"), " -"), ENT_QUOTES, "UTF-8") . "<br>" . date("Y-m-d H:i T") . "</p>"
		. "<pre style=\"white-space:pre-wrap\">" . $text . "</pre>";
	$error = "";
	foreach (explode(", ", $to) as $address) {
		try {
			$r = circ_mail_send($ini, $address, $address, $body, "ABCD: " . $subject);
			if (!$r["ok"]) $error = trim(strip_tags($r["error"])) ?: "?";
		} catch (\Throwable $e) {
			$error = $e->getMessage();
		}
	}
	return $error;
}

/**
 * Tells the administrators that a task of the schedule failed: at once, then once
 * a day while it goes on failing, and when it works again. $state is the one of the
 * task before this run.
 *
 * @return array changes in the state of the task
 */
function abcd_jobs_alert(string $id, array $def, array $config, array $state, array $r): array
{
	if ($config["mail"] === "") return array("alert" => 0, "alert_error" => "");
	$title = abcd_jobs_text("job_" . $id);
	$last = (int) ($state["alert"] ?? 0);
	$report = !empty($config["jobs"][$id]["options"]["mail_ok"]);
	$text = abcd_jobs_text("job_" . $id . "_res");
	foreach ($r["counts"] as $key => $n) $text = str_replace("{" . $key . "}", (string) $n, $text);
	$lines = array_merge(array($title), $r["counts"] ? array($text) : array(), $r["error"] !== "" ? array($r["error"]) : array());
	// The lines of the other tasks may have names of readers
	if (!empty($def["report"])) $lines = array_merge($lines, array(""), $r["lines"]);
	if (!$r["ok"]) {
		// The administrator has seen this same error and dismissed it
		if (($state["ack"] ?? "") === sha1($r["error"])) return array();
		// A little less than a day: the task of each day does not start always at the same second
		if ($last > 0 && time() - $last < 23 * 3600) return array();
		$error = abcd_jobs_mail($config["mail"], abcd_jobs_text("job_alert_error") . ": " . $title, $lines);
		return array("alert" => $error === "" ? time() : $last, "alert_error" => $error);
	}
	if ($last === 0 && !$report) return array("alert_error" => "");
	$error = abcd_jobs_mail($config["mail"], abcd_jobs_text($last > 0 ? "job_alert_ok" : "job_alert_report") . ": " . $title, $lines);
	return array("alert" => $error === "" ? 0 : $last, "alert_error" => $error);
}

/** Dismisses the present problems (or the one of a task): they are shown again when they change. */
function abcd_jobs_dismiss(?string $only = null): void
{
	$problems = abcd_jobs_problems();
	abcd_jobs_state_update(function (array &$state) use ($problems, $only) {
		foreach (array_keys($problems) as $id) {
			if ($only !== null && $only !== $id) continue;
			if ($id === "scheduler") $state["scheduler"]["ack"] = (int) ($state["scheduler"]["last"] ?? 0);
			else $state["jobs"][$id]["ack"] = abcd_jobs_ack_key($state["jobs"][$id]);
		}
	});
}

function abcd_jobs_ack_key(array $s): string
{
	return sha1(empty($s["end"]) ? "interrupted " . ($s["start"] ?? 0) : (string) ($s["error"] ?? ""));
}

/** Tasks that need the attention of the administrator: [id => failed|late], and "scheduler" when the server does not call. */
function abcd_jobs_problems(): array
{
	$config = abcd_jobs_config();
	$enabled = array_filter($config["jobs"], function ($job) {
		return $job["enabled"];
	});
	if (!$enabled) return array();
	$state = abcd_jobs_state();
	$problems = array();
	$now = time();
	$since = min(array_map(function ($job) {
		return $job["since"];
	}, $enabled));
	$last = (int) ($state["scheduler"]["last"] ?? 0);
	if ($now - max($last, $since) > 3600 && ($state["scheduler"]["ack"] ?? -1) !== $last) $problems["scheduler"] = "late";
	foreach ($enabled as $id => $job) {
		$s = $state["jobs"][$id] ?? array();
		// "end" is 0 while the task runs, or when it was interrupted
		if (!empty($s["end"]) ? empty($s["ok"]) : (!empty($s["start"]) && !abcd_jobs_is_running($id))) {
			if (($s["ack"] ?? "") !== abcd_jobs_ack_key($s)) $problems[$id] = "failed";
		}
	}
	return $problems;
}

// -------------------------------------------------------------------- run

/** Counts of a result in one line (log and command line). */
function abcd_jobs_result_line(array $r): string
{
	$parts = array($r["ok"] ? "OK" : "ERROR");
	foreach ($r["counts"] as $key => $n) $parts[] = $key . "=" . $n;
	if ($r["error"] !== "") $parts[] = $r["error"];
	if (!empty($r["more"])) $parts[] = "(goes on in the next run)";
	return implode(" ", $parts);
}

/**
 * Runs a task now.
 *
 * @param array $context dry    (true: only shows what would be done),
 *                       limit  seconds for the task (default: the one of the task),
 *                       origin "schedule", "command" or "screen" (for the log),
 *                       call   time at which the server called (default: now)
 * @return array ["ok", "error", "counts" => [name => number], "lines" => text for
 *               the person who runs it, "more" (not finished), "busy" (already running)]
 */
function abcd_jobs_run(string $id, array $context = array()): array
{
	$empty = array("ok" => false, "error" => "", "counts" => array(), "lines" => array(), "more" => false, "busy" => false, "items" => array(), "only_items" => false);
	$def = abcd_jobs_list()[$id] ?? null;
	if ($def === null) return array_merge($empty, array("error" => "Unknown task"));
	if (abcd_jobs_dir() === "") return array_merge($empty, array("error" => "The folder log/jobs of the databases cannot be written"));
	$lock = abcd_jobs_lock($id);
	if ($lock === false) return array_merge($empty, array("error" => "The file log/jobs/" . $id . ".lock of the databases cannot be written"));
	if ($lock === null) return array_merge($empty, array("busy" => true, "error" => "Already running"));

	$config = abcd_jobs_config();
	$zone = date_default_timezone_get();
	date_default_timezone_set($config["timezone"]);
	$session_lang = $_SESSION["lang"] ?? null;
	$_SESSION["lang"] = $config["lang"];
	$texts = $GLOBALS["msgstr"] ?? array();
	abcd_jobs_load_texts();
	$dry = !empty($context["dry"]) && !empty($def["dry"]);
	$origin = $context["origin"] ?? "command";
	$start = time();
	$before = abcd_jobs_state()["jobs"][$id] ?? array();
	$GLOBALS["abcd_jobs_current"] = array("file" => abcd_jobs_dir() . $id . ".now", "data" => array("start" => $start, "origin" => $origin, "dry" => $dry));
	abcd_jobs_progress("");
	if (!empty($def["long"])) abcd_jobs_log($id, $origin . ($dry ? " dry" : "") . " START");
	if (!$dry) {
		$call = (int) ($context["call"] ?? $start);
		abcd_jobs_state_update(function (array &$state) use ($id, $start, $origin, $call) {
			$state["jobs"][$id] = array_merge($state["jobs"][$id] ?? array(), array("start" => $start, "call" => $call, "origin" => $origin, "end" => 0));
		});
	}
	$ctx = array("dry" => $dry, "deadline" => $start + max(5, (int) ($context["limit"] ?? $def["limit"])));

	// WXIS errors are printed by wxis_llamar.php
	ob_start();
	try {
		$r = array_merge($empty, $def["run"]($config["jobs"][$id]["options"], $ctx));
	} catch (\Throwable $e) {
		$r = array_merge($empty, array("error" => $e->getMessage() . " (" . basename($e->getFile()) . ":" . $e->getLine() . ")"));
	}
	$printed = trim(html_entity_decode(strip_tags((string) ob_get_clean())));
	if (strpos($printed, "WXIS|") !== false || strpos($printed, "Error →") !== false) {
		$r["ok"] = false;
		$r["error"] = trim($r["error"] . " " . mb_strcut($printed, 0, 300));
	}

	if (!$dry) {
		$change = array("end" => time(), "ok" => $r["ok"], "error" => $r["error"], "counts" => $r["counts"], "more" => $r["more"], "items" => $r["items"], "only_items" => $r["only_items"]);
		if ($r["ok"]) {
			$change["last_ok"] = $start;
			$change["ack"] = "";
		}
		if ($origin === "schedule") {
			ob_start();
			$change = array_merge($change, abcd_jobs_alert($id, $def, $config, $before, $r));
			ob_end_clean();
			if (!empty($change["alert_error"])) abcd_jobs_log($id, "alert not sent: " . preg_replace('/\S+@\S+/', "...", $change["alert_error"]));
		}
		abcd_jobs_state_update(function (array &$state) use ($id, $change) {
			$state["jobs"][$id] = array_merge($state["jobs"][$id] ?? array(), $change);
		});
	}
	abcd_jobs_log($id, $origin . ($dry ? " dry" : "") . " " . (time() - $start) . "s " . abcd_jobs_result_line($r));
	@unlink($GLOBALS["abcd_jobs_current"]["file"]);
	unset($GLOBALS["abcd_jobs_current"]);
	date_default_timezone_set($zone);
	$_SESSION["lang"] = $session_lang;
	$GLOBALS["msgstr"] = $texts;
	fclose($lock);
	return $r;
}
