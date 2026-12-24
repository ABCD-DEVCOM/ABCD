<?php
/*
 * Script:      settings/inc_jobs.php
 * Description: Scheduled tasks (abcd-jobs) in settings/advanced_services.php:
 *              choose the tasks, their hours and options, run one now and see the
 *              result. The page that includes it checked the login and CENTRAL_ALL.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created
 */
require_once __DIR__ . "/../common/jobs/jobs.php";

/** Text of the settings (UTF-8) in the charset of the page, escaped. */
function jobs_h($s): string
{
	global $charset;
	$s = htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8");
	return strtoupper((string) $charset) === "UTF-8" ? $s : mb_encode_numericentity($s, array(0x80, 0x10FFFF, 0, 0x1FFFFF), "UTF-8");
}

/** Message with {name} => value (values escaped; the message comes ready for HTML). */
function jobs_t(string $key, array $values = array()): string
{
	global $msgstr;
	$text = $msgstr[$key] ?? $key;
	foreach ($values as $name => $value) $text = str_replace("{" . $name . "}", jobs_h($value), $text);
	return $text;
}

/** Value of the form in UTF-8. */
function jobs_post($value): string
{
	$value = is_string($value) ? $value : "";
	return mb_check_encoding($value, "UTF-8") ? $value : mb_convert_encoding($value, "UTF-8", "Windows-1252");
}

function jobs_date(int $time, string $zone): string
{
	global $config_date_format;
	$format = strtolower(substr((string) $config_date_format, 0, 1)) === "m" ? "m/d/Y H:i" : "d/m/Y H:i";
	return $time > 0 ? (new DateTimeImmutable("@" . $time))->setTimezone(new DateTimeZone($zone))->format($format) : "-";
}

/**
 * Saves the form or runs a task. The token was checked by the page.
 *
 * @return array ["type" => ok|error, "html", "lines" => what the task did]
 */
function jobs_handle(): array
{
	$action = (string) ($_POST["accion"] ?? "");
	if ($action === "jobs_save") {
		$new = array("timezone" => (string) ($_POST["jobs_zone"] ?? ""), "lang" => (string) ($_POST["jobs_lang"] ?? ""),
			"mail" => abcd_jobs_addresses(jobs_post($_POST["jobs_mail"] ?? "")), "jobs" => array());
		$old = abcd_jobs_config();
		if (!in_array($new["timezone"], DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) $new["timezone"] = $old["timezone"];
		if (!in_array($new["lang"], abcd_jobs_languages(), true)) $new["lang"] = $old["lang"];
		foreach (abcd_jobs_list() as $id => $def) {
			$form = is_array($_POST["job"][$id] ?? null) ? $_POST["job"][$id] : array();
			$when = (string) ($form["when"] ?? "");
			$job = array("enabled" => !empty($form["enabled"]), "at" => (string) ($form["at"] ?? ""), "day" => $form["day"] ?? 0,
				"mode" => ctype_digit($when) ? "every" : $when, "options" => array());
			if (ctype_digit($when)) $job["every"] = (int) $when;
			foreach ($def["options"] as $key => $o) {
				$job["options"][$key] = $o["type"] === "bool" ? !empty($form["options"][$key]) : jobs_post($form["options"][$key] ?? "");
				// A text left as it was suggested follows the language of the messages
				if (!empty($o["suggest"])) {
					$value = trim(str_replace("\r", "", $job["options"][$key]));
					if ($value === trim(jobs_default_text($key, $old["lang"]))) $job["options"][$key] = "";
				}
			}
			$new["jobs"][$id] = $job;
		}
		if (abcd_jobs_save_config($new)) return array("type" => "ok", "html" => jobs_t("job_saved"), "lines" => array());
		return array("type" => "error", "html" => jobs_t("job_not_saved") . " " . jobs_h(abcd_jobs_config_file()), "lines" => array());
	}
	if ($action === "jobs_ack") {
		abcd_jobs_dismiss();
		if (isset($_POST["jobs_home"])) {
			header("Location: ../common/inicio.php");
			exit;
		}
		return array("type" => "ok", "html" => jobs_t("job_dismissed"), "lines" => array());
	}
	if ($action === "jobs_ignore") {
		// Only something that the last backup reported
		$item = jobs_post($_POST["jobs_id"] ?? "");
		$config = abcd_jobs_config();
		if (!in_array($item, abcd_jobs_state()["jobs"]["backup"]["items"] ?? array(), true)) return array("type" => "error", "html" => "Invalid request", "lines" => array());
		$list = $config["jobs"]["backup"]["options"]["ignore"];
		$config["jobs"]["backup"]["options"]["ignore"] = $list === "" ? $item : $list . ", " . $item;
		if (!abcd_jobs_save_config($config)) return array("type" => "error", "html" => jobs_t("job_not_saved") . " " . jobs_h(abcd_jobs_config_file()), "lines" => array());
		abcd_jobs_state_update(function (array &$state) use ($item) {
			$s = &$state["jobs"]["backup"];
			$s["items"] = array_values(array_diff($s["items"] ?? array(), array($item)));
			if (!$s["items"] && !empty($s["only_items"])) $s["ack"] = abcd_jobs_ack_key($s);
		});
		return array("type" => "ok", "html" => jobs_t("job_ignored", array("item" => $item)), "lines" => array());
	}
	// The task may take long: the other pages of this user do not wait for it, and it
	// goes on when the browser stops waiting
	session_write_close();
	ignore_user_abort(true);
	@set_time_limit(0);
	if ($action === "jobs_mail") {
		$config = abcd_jobs_config();
		if ($config["mail"] === "") return array("type" => "error", "html" => jobs_t("job_mail_none"), "lines" => array());
		ob_start();
		$error = abcd_jobs_mail($config["mail"], abcd_jobs_text("job_mail_test"), array(abcd_jobs_text("job_mail_test")));
		ob_end_clean();
		if ($error === "") return array("type" => "ok", "html" => jobs_t("job_mail_sent", array("mail" => $config["mail"])), "lines" => array());
		return array("type" => "error", "html" => jobs_h($error), "lines" => array());
	}
	$id = (string) ($_POST["jobs_id"] ?? "");
	$def = abcd_jobs_list()[$id] ?? null;
	if ($def === null) return array("type" => "error", "html" => "Invalid request", "lines" => array());
	// The tasks that work in steps go on when the scheduler runs, or with another click
	$dry = $action === "jobs_dry";
	$r = abcd_jobs_run($id, array("dry" => $dry, "limit" => 40, "origin" => "screen"));
	$html = "<strong>" . jobs_t("job_" . $id) . "</strong>: ";
	if (!empty($r["busy"])) return array("type" => "error", "html" => $html . jobs_t("job_busy") . " " . jobs_running($id), "lines" => array());
	if ($r["counts"]) $html .= ($dry ? jobs_t("job_dry_res") . " " : "") . jobs_t("job_" . $id . "_res", $r["counts"]);
	if ($r["error"] !== "") $html .= "<br>" . jobs_h($r["error"]);
	if ($r["more"]) $html .= "<br>" . jobs_t("job_more");
	return array("type" => $r["ok"] ? "ok" : "error", "html" => $html, "lines" => $r["lines"]);
}

/** Suggested text of an option, in the language of the messages (UTF-8). */
function jobs_default_text(string $key, string $lang): string
{
	global $msgstr;
	$page = array($msgstr, $_SESSION["lang"]);
	$_SESSION["lang"] = $lang;
	abcd_jobs_load_texts();
	$text = str_replace('\n', "\n", abcd_jobs_text("job_mail_" . $key));
	list($msgstr, $_SESSION["lang"]) = $page;
	return $text;
}

/**
 * Task of the Windows Task Scheduler. A file, because the quotes of a long command
 * are read in another way by PowerShell and by cmd. With it the task also runs on
 * battery, and a long backup does not stop the next calls.
 */
function jobs_windows_xml(string $php, string $script, string $option): string
{
	$x = function (string $s): string {
		return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, "UTF-8");
	};
	// S-1-5-18 = SYSTEM, in Windows of any language
	return '<?xml version="1.0" encoding="UTF-16"?>
<Task version="1.2" xmlns="http://schemas.microsoft.com/windows/2004/02/mit/task">
  <RegistrationInfo>
    <Description>ABCD: scheduled tasks</Description>
  </RegistrationInfo>
  <Triggers>
    <TimeTrigger>
      <Repetition>
        <Interval>PT1M</Interval>
        <StopAtDurationEnd>false</StopAtDurationEnd>
      </Repetition>
      <StartBoundary>2026-01-01T00:00:00</StartBoundary>
      <Enabled>true</Enabled>
    </TimeTrigger>
  </Triggers>
  <Principals>
    <Principal id="Author">
      <UserId>S-1-5-18</UserId>
      <RunLevel>HighestAvailable</RunLevel>
    </Principal>
  </Principals>
  <Settings>
    <MultipleInstancesPolicy>Parallel</MultipleInstancesPolicy>
    <DisallowStartIfOnBatteries>false</DisallowStartIfOnBatteries>
    <StopIfGoingOnBatteries>false</StopIfGoingOnBatteries>
    <AllowHardTerminate>true</AllowHardTerminate>
    <StartWhenAvailable>true</StartWhenAvailable>
    <RunOnlyIfNetworkAvailable>false</RunOnlyIfNetworkAvailable>
    <AllowStartOnDemand>true</AllowStartOnDemand>
    <Enabled>true</Enabled>
    <Hidden>false</Hidden>
    <RunOnlyIfIdle>false</RunOnlyIfIdle>
    <WakeToRun>false</WakeToRun>
    <ExecutionTimeLimit>PT24H</ExecutionTimeLimit>
    <Priority>7</Priority>
  </Settings>
  <Actions Context="Author">
    <Exec>
      <Command>' . $x($php) . '</Command>
      <Arguments>' . $x('"' . $script . '"' . $option) . '</Arguments>
      <WorkingDirectory>' . $x(dirname($script)) . '</WorkingDirectory>
    </Exec>
  </Actions>
</Task>
';
}

/**
 * Commands for the person who takes care of the server.
 *
 * @param bool $panel the line for the cron page of a hosting panel (cPanel), "" in Windows
 */
function jobs_commands(bool $panel = false): array
{
	global $db_path;
	$script = str_replace("\\", "/", dirname(__DIR__)) . "/common/jobs/cli.php";
	$option = "";
	$suffix = "";
	// The login screen may have chosen another databases folder (dbpath.dat)
	if (!empty($_SESSION["db_path"])) {
		// With the disk: "/xampp/..." is another folder for a program that runs in D:
		$option = ' --db_path="' . rtrim(str_replace("\\", "/", realpath($db_path) ?: $db_path), "/") . '/"';
		// Each databases folder has its own task in the server
		$suffix = "-" . preg_replace('/[^A-Za-z0-9_-]+/', "-", basename($db_path));
	}
	if (PHP_OS_FAMILY === "Windows") {
		if ($panel) return array();
		$ini = php_ini_loaded_file();
		$php = $ini && is_file(dirname($ini) . "\\php.exe") ? dirname($ini) . "\\php.exe" : "php.exe";
		$script = str_replace("/", "\\", $script);
		$name = "ABCD jobs" . $suffix;
		$file = abcd_jobs_dir() === "" ? "" : str_replace("/", "\\", (realpath(abcd_jobs_dir()) ?: abcd_jobs_dir()) . "/abcd-jobs-windows.xml");
		$xml = "\xFF\xFE" . mb_convert_encoding(str_replace("\n", "\r\n", jobs_windows_xml($php, $script, $option)), "UTF-16LE", "UTF-8");
		if ($file === "" || ((string) @file_get_contents($file) !== $xml && @file_put_contents($file, $xml) === false)) return array(jobs_t("job_no_dir"));
		return array('schtasks /create /f /tn "' . $name . '" /ru SYSTEM /xml "' . $file . '"', 'schtasks /run /tn "' . $name . '"');
	}
	$user = function_exists("posix_geteuid") ? (posix_getpwuid(posix_geteuid())["name"] ?? "www-data") : "www-data";
	$php = is_executable(PHP_BINDIR . "/php") ? PHP_BINDIR . "/php" : "php";
	// In a hosting the tasks run as the user of the account, that is not written there
	if ($panel) return array($php . " " . $script . $option);
	return array("echo '* * * * * " . $user . " " . $php . " " . $script . $option . "' | sudo tee /etc/cron.d/abcd" . $suffix);
}

/** "Running since ..., what it does", "" when the task is not running. */
function jobs_running(string $id): string
{
	$run = abcd_jobs_now($id);
	if ($run === null) return "";
	$html = "<i class='fas fa-spinner fa-spin'></i> " . jobs_t($run["dry"] ? "job_running_dry" : "job_running", array("date" => jobs_date($run["start"], abcd_jobs_config()["timezone"])));
	return $html . ($run["text"] === "" ? "" : "<br><small>" . jobs_h($run["text"]) . "</small>");
}

/** Column "last run". */
function jobs_cell_last(string $id, array $s, string $zone): string
{
	$html = jobs_running($id);
	if ($html !== "") return $html;
	if (empty($s["start"])) return jobs_t("job_never");
	$html = jobs_date((int) $s["start"], $zone) . "<br>";
	if (empty($s["end"])) return $html . "<span style='color:#a40000'>" . jobs_t("job_interrupted") . "</span>";
	if (!empty($s["counts"])) $html .= "<small>" . jobs_t("job_" . $id . "_res", $s["counts"]) . "</small>";
	if (empty($s["ok"])) $html .= "<br><span style='color:#a40000'><i class='fas fa-exclamation-triangle'></i> " . jobs_h($s["error"] ?? "") . "</span>";
	if (empty($s["ok"]) && !empty($s["last_ok"])) $html .= "<br><small>" . jobs_t("job_last_ok", array("date" => jobs_date((int) $s["last_ok"], $zone))) . "</small>";
	if (!empty($s["alert_error"])) $html .= "<br><small style='color:#a40000'>" . jobs_t("job_alert_failed") . " " . jobs_h($s["alert_error"]) . "</small>";
	if (!empty($s["more"])) $html .= "<br><small>" . jobs_t("job_more") . "</small>";
	foreach (empty($s["ok"]) ? ($s["items"] ?? array()) : array() as $item) {
		$html .= "<br><small>" . jobs_h($item) . ": <a href='#' data-item=\"" . jobs_h($item) . "\" onclick='JobsRun(\"jobs_ignore\", this.getAttribute(\"data-item\")); return false'>" . jobs_t("job_ignore") . "</a></small>";
	}
	return $html;
}

/** Column "next run". */
function jobs_cell_next(array $job, array $s, string $zone): string
{
	$next = abcd_jobs_next($job, $s, $zone);
	return $next === 0 ? jobs_t("job_off") : ($next <= time() ? jobs_t("job_soon") : jobs_date($next, $zone));
}

/** Box with the state of the scheduler of the server. */
function jobs_beat(array $state, string $zone): string
{
	$beat = (int) ($state["scheduler"]["last"] ?? 0);
	$gap = (int) ($state["scheduler"]["gap"] ?? 0);
	if ($beat > 0 && time() - $beat < 3600) {
		$html = jobs_t("job_beat_ok", array("date" => jobs_date($beat, $zone)));
		// Installed with another interval: the tasks wait for the next call
		if ($gap >= 150 && $gap < 3600) $html .= "<br><strong>" . jobs_t("job_beat_slow", array("n" => (int) round($gap / 60))) . "</strong>";
		return $html;
	}
	return $beat > 0 ? jobs_t("job_beat_old", array("date" => jobs_date($beat, $zone))) : jobs_t("job_beat_none");
}

/** The log with the names of the tasks in the language of the page. */
function jobs_log(): string
{
	$lines = array();
	foreach (abcd_jobs_log_tail() as $line) {
		if (!preg_match('/^(\S+ \S+) (\w+) (schedule|screen|command)( dry)? (.*)$/', $line, $m) || !isset(abcd_jobs_list()[$m[2]])) {
			$lines[] = jobs_h($line);
			continue;
		}
		$lines[] = $m[1] . "  " . jobs_t("job_" . $m[2]) . " (" . jobs_t("job_from_" . $m[3]) . ($m[4] !== "" ? ", " . jobs_t("job_dry_log") : "") . "): "
			. ($m[5] === "START" ? jobs_t("job_started") : ($m[5] === "BUSY" ? jobs_t("job_busy") : jobs_h($m[5])));
	}
	return $lines ? implode("\n", $lines) : jobs_t("job_log_empty");
}

/** State of the tasks for the page, that asks for it from time to time (JSON). */
function jobs_status(): void
{
	session_write_close();
	$config = abcd_jobs_config();
	$state = abcd_jobs_state();
	$out = array("beat" => jobs_beat($state, $config["timezone"]), "log" => jobs_log(), "now" => jobs_date(time(), $config["timezone"]), "active" => time() - (int) ($state["scheduler"]["last"] ?? 0) < 3600, "jobs" => array());
	foreach (abcd_jobs_list() as $id => $def) {
		$s = $state["jobs"][$id] ?? array();
		$out["jobs"][$id] = array("last" => jobs_cell_last($id, $s, $config["timezone"]), "next" => jobs_cell_next($config["jobs"][$id], $s, $config["timezone"]), "running" => abcd_jobs_is_running($id));
	}
	jobs_json($out);
}

/** Sends JSON in UTF-8, whatever the charset of the page. */
function jobs_json(array $data): void
{
	array_walk_recursive($data, function (&$v) {
		if (is_string($v) && !mb_check_encoding($v, "UTF-8")) $v = mb_convert_encoding($v, "UTF-8", "Windows-1252");
	});
	header("Content-Type: application/json; charset=utf-8");
	header("Cache-Control: no-store");
	echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
}

function jobs_message(array $message): string
{
	return "<div class='jobs-msg jobs-" . $message["type"] . "'>" . $message["html"]
		. ($message["lines"] ? "<pre>" . jobs_h(implode("\n", $message["lines"])) . "</pre>" : "") . "</div>\n";
}

function jobs_render(string $token, ?array $message): void
{
	$config = abcd_jobs_config();
	$state = abcd_jobs_state();
	$zone = $config["timezone"];
	$now = time();
	$beat = (int) ($state["scheduler"]["last"] ?? 0);
	?>
	<style>
		.jobs-msg { padding:10px; border:1px solid; margin-bottom:10px; }
		.jobs-ok { color:#1d6b2f; background:#eaffea; }
		.jobs-error { color:#a40000; background:#ffeaea; }
		.jobs-warn { color:#6b4e00; background:#fff8e1; }
		.jobs-msg pre, .jobs-log { white-space:pre-wrap; word-break:break-word; max-height:300px; overflow:auto; background:#f7f7f7; color:#333; padding:8px; }
		.jobs-table td { vertical-align:top; }
		.jobs-table small { color:#555; }
		.jobs-options label { display:block; margin:6px 0; }
		.jobs-options input[type=text], .jobs-options textarea { width:100%; max-width:640px; box-sizing:border-box; display:block; }
	</style>
	<h2 id="jobs"><i class="fas fa-clock"></i> <?php echo jobs_t("job_title"); ?></h2>
	<p><?php echo jobs_t("job_intro"); ?></p>
	<?php
	echo "<div id='jobs_message'>" . ($message !== null ? jobs_message($message) : "") . "</div>\n";
	$active = $beat > 0 && $now - $beat < 3600;
	echo "<div class='jobs-msg jobs-" . ($active ? "ok" : "warn") . "'>";
	echo "<div id='jobs_beat'>" . jobs_beat($state, $zone) . "</div>";
	echo "<details" . ($active ? "" : " open") . "><summary>" . jobs_t(PHP_OS_FAMILY === "Windows" ? "job_command_win" : "job_command") . "</summary><pre>" . jobs_h(implode("\n", jobs_commands())) . "</pre>"
		. (jobs_commands(true) ? jobs_t("job_command_panel") . "<pre>" . jobs_h(implode("\n", jobs_commands(true))) . "</pre>" : "") . "</details></div>\n";
	if (abcd_jobs_dir() === "") echo "<div class='jobs-msg jobs-error'>" . jobs_t("job_no_dir") . "</div>\n";
	?>
	<form name="jobs_form" method="post" action="advanced_services.php#jobs">
		<input type="hidden" name="accion" value="jobs_save">
		<input type="hidden" name="token" value="<?php echo jobs_h($token); ?>">
		<input type="hidden" name="jobs_id" value="">
		<table class="listTable jobs-table" style="width:100%">
			<thead><tr>
				<th><?php echo jobs_t("job_col_on"); ?></th>
				<th><?php echo jobs_t("job_col_task"); ?></th>
				<th><?php echo jobs_t("job_col_when"); ?></th>
				<th><?php echo jobs_t("job_col_last"); ?></th>
				<th><?php echo jobs_t("job_col_next"); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php
			foreach (abcd_jobs_list() as $id => $def) {
				$job = $config["jobs"][$id];
				$s = $state["jobs"][$id] ?? array();
				$n = "job[" . $id . "]";
				echo "<tr><td style='text-align:center'><input type='checkbox' name='{$n}[enabled]' value='1'" . ($job["enabled"] ? " checked" : "") . " aria-label=\"" . jobs_t("job_" . $id) . "\"></td>";
				echo "<td><i class='fas " . $def["icon"] . "'></i> <strong>" . jobs_t("job_" . $id) . "</strong><br><small>" . jobs_t("job_" . $id . "_desc") . "</small>";
				if ($id === "notices") echo "<br><small><a href='editar_correo_ini.php'>" . jobs_t("set_mail") . "</a></small>";
				if ($id === "backup") echo "<br><small><a href='admin_backup.php'>" . jobs_t("job_bk_link") . "</a></small>";
				if ($id === "oai") echo "<br><small><a href='opac/oai_harvest.php'>" . jobs_t("job_oai_link") . "</a></small>";
				if ($def["options"]) {
					echo "<details class='jobs-options'><summary>" . jobs_t("job_options") . "</summary>";
					foreach ($def["options"] as $key => $o) {
						$name = "{$n}[options][$key]";
						$value = $job["options"][$key];
						if ($o["type"] === "int") {
							echo "<label><input type='number' name='$name' value='" . (int) $value . "' min='" . $o["min"] . "' max='" . $o["max"] . "' style='width:80px'> " . jobs_t("job_opt_" . $key) . "</label>";
						} elseif ($o["type"] === "bool") {
							echo "<label><input type='checkbox' name='$name' value='1'" . ($value ? " checked" : "") . "> " . jobs_t("job_opt_" . $key) . "</label>";
						} else {
							if ($value === "" && !empty($o["suggest"])) $value = jobs_default_text($key, $config["lang"]);
							echo "<label>" . jobs_t("job_opt_" . $key);
							if ($o["type"] === "text") echo "<input type='text' name='$name' value='" . jobs_h($value) . "' maxlength='" . $o["max"] . "'>";
							else echo "<textarea name='$name' rows='6' maxlength='" . $o["max"] . "'>" . jobs_h($value) . "</textarea>";
							echo "</label>";
						}
					}
					if ($id === "notices") echo "<small>" . jobs_t("job_mail_help") . "</small>";
					echo "</details>";
				}
				echo "</td><td style='white-space:nowrap'><select name='{$n}[when]' onchange='JobsWhen(this)'>";
				foreach (ABCD_JOBS_EVERY as $minutes) {
					$text = $minutes < 60 ? jobs_t("job_every_min", array("n" => $minutes)) : ($minutes == 60 ? jobs_t("job_every_hour") : jobs_t("job_every_hours", array("n" => $minutes / 60)));
					echo "<option value='$minutes'" . ($job["mode"] === "every" && $job["every"] === $minutes ? " selected" : "") . ">" . $text . "</option>";
				}
				foreach (array("daily", "weekly") as $mode) echo "<option value='$mode'" . ($job["mode"] === $mode ? " selected" : "") . ">" . jobs_t("job_" . $mode) . "</option>";
				echo "</select> <select name='{$n}[day]' class='jobs-day'>";
				for ($d = 0; $d < 7; $d++) echo "<option value='$d'" . ($job["day"] === $d ? " selected" : "") . ">" . jobs_t("job_day_" . $d) . "</option>";
				echo "</select> <input type='time' name='{$n}[at]' class='jobs-at' value='" . $job["at"] . "'></td>";

				echo "<td id='jobs_last_" . $id . "'>" . jobs_cell_last($id, $s, $zone) . "</td>";
				echo "<td id='jobs_next_" . $id . "' style='white-space:nowrap'>" . jobs_cell_next($job, $s, $zone) . "</td>";
				echo "<td id='jobs_do_" . $id . "' style='white-space:nowrap" . (abcd_jobs_is_running($id) ? "; visibility:hidden" : "") . "'>";
				echo "<a href=\"javascript:JobsRun('jobs_run','" . $id . "')\" class='bt bt-blue bt-sm'><i class='fas fa-play'></i> " . jobs_t("job_run") . "</a>";
				if (!empty($def["dry"])) echo "<br><br><a href=\"javascript:JobsRun('jobs_dry','" . $id . "')\" class='bt bt-gray bt-sm'><i class='fas fa-eye'></i> " . jobs_t("job_dry") . "</a>";
				echo "</td></tr>\n";
			}
			?>
			</tbody>
		</table>
		<p>
			<label><?php echo jobs_t("job_zone"); ?>
				<select name="jobs_zone">
				<?php
				$zones = DateTimeZone::listIdentifiers();
				if (!in_array($zone, $zones, true)) array_unshift($zones, $zone);
				foreach ($zones as $z) echo "<option" . ($z === $zone ? " selected" : "") . ">" . jobs_h($z) . "</option>";
				?>
				</select></label>
			<small>(<?php echo str_replace("{date}", "<span id='jobs_now'>" . jobs_date($now, $zone) . "</span>", jobs_t("job_now")); ?>)</small>
			&nbsp;
			<label><?php echo jobs_t("job_lang"); ?>
				<select name="jobs_lang">
				<?php foreach (abcd_jobs_languages() as $l) echo "<option" . ($l === $config["lang"] ? " selected" : "") . ">" . jobs_h($l) . "</option>"; ?>
				</select></label>
		</p>
		<p>
			<label><?php echo jobs_t("job_alert_to"); ?>
				<input type="text" name="jobs_mail" value="<?php echo jobs_h($config["mail"]); ?>" size="50" maxlength="500"></label>
			<a href="javascript:JobsRun('jobs_mail','')" class="bt bt-gray bt-sm"><i class="fas fa-paper-plane"></i> <?php echo jobs_t("job_mail_test"); ?></a><br>
			<small><?php echo jobs_t("job_alert_help"); ?> <a href="editar_correo_ini.php"><?php echo jobs_t("set_mail"); ?></a></small>
		</p>
		<p id="jobs_wait" class="jobs-msg jobs-warn" style="display:none"><i class="fas fa-spinner fa-spin"></i> <?php echo jobs_t("job_wait"); ?></p>
		<p><button type="submit" class="bt bt-green"><i class="far fa-save"></i> <?php echo jobs_t("job_save"); ?></button></p>
	</form>
	<details>
		<summary><?php echo jobs_t("job_log"); ?></summary>
		<pre class="jobs-log" id="jobs_log"><?php echo jobs_log(); ?></pre>
	</details>
	<script>
	function JobsWhen(list) {
		var cell = list.parentNode;
		cell.querySelector(".jobs-day").style.display = list.value == "weekly" ? "" : "none";
		cell.querySelector(".jobs-at").style.display = isNaN(list.value) ? "" : "none";
	}
	document.querySelectorAll("select[name$='[when]']").forEach(JobsWhen);
	var jobsChanged = false;
	document.jobs_form.addEventListener("change", function () { jobsChanged = true; });
	function JobsRun(action, id) {
		// The task runs with the settings that are saved
		if (jobsChanged && action != "jobs_ack") {
			alert(<?php echo json_encode(abcd_jobs_text("job_save_first")); ?>);
			return;
		}
		var f = document.jobs_run_form;
		f.accion.value = action;
		f.jobs_id.value = id;
		var quick = action == "jobs_ignore" || action == "jobs_mail";
		var wait = document.getElementById("jobs_wait"), box = document.getElementById("jobs_message");
		if (!quick) wait.style.display = "";
		var data = new FormData(f);
		data.append("jobs_ajax", "1");
		var end = function (html) {
			wait.style.display = "none";
			// A message of the server, or nothing when it stopped waiting: the table has the result
			box.innerHTML = html;
			if (html) box.scrollIntoView({block: "center"});
			if (action == "jobs_ignore") {
				var list = document.jobs_form.elements["job[backup][options][ignore]"];
				list.value += (list.value ? ", " : "") + id;
			}
			JobsStatus();
		};
		fetch(f.getAttribute("action"), {method: "POST", body: data, credentials: "same-origin"})
			.then(function (r) { return r.json(); })
			.then(function (r) { end(r.message); }, function () { end(""); });
		setTimeout(JobsStatus, 1500);
	}
	var jobsTimer = 0;
	function JobsStatus() {
		clearTimeout(jobsTimer);
		if (document.hidden) {
			jobsTimer = setTimeout(JobsStatus, 5000);
			return;
		}
		fetch("advanced_services.php?jobs_status=1", {credentials: "same-origin"})
			.then(function (r) { return r.json(); })
			.then(function (r) {
				var running = false;
				document.getElementById("jobs_beat").innerHTML = r.beat;
				document.getElementById("jobs_beat").parentNode.className = "jobs-msg " + (r.active ? "jobs-ok" : "jobs-warn");
				document.getElementById("jobs_now").textContent = r.now;
				document.getElementById("jobs_log").innerHTML = r.log;
				Object.keys(r.jobs).forEach(function (id) {
					document.getElementById("jobs_last_" + id).innerHTML = r.jobs[id].last;
					document.getElementById("jobs_next_" + id).innerHTML = r.jobs[id].next;
					document.getElementById("jobs_do_" + id).style.visibility = r.jobs[id].running ? "hidden" : "";
					running = running || r.jobs[id].running;
				});
				jobsTimer = setTimeout(JobsStatus, running ? 3000 : 15000);
			}, function () { jobsTimer = setTimeout(JobsStatus, 30000); });
	}
	JobsStatus();
	</script>
	<form name="jobs_run_form" method="post" action="advanced_services.php#jobs">
		<input type="hidden" name="accion">
		<input type="hidden" name="jobs_id">
		<input type="hidden" name="token" value="<?php echo jobs_h($token); ?>">
	</form>
	<?php
}

/** Line of the home page of Central, only when a task needs attention. */
function jobs_home_alert(): void
{
	global $msgstr;
	$problems = abcd_jobs_problems();
	if (!$problems) return;
	if (empty($_SESSION["adv_token"])) $_SESSION["adv_token"] = bin2hex(random_bytes(16));
	$page = $msgstr;
	abcd_jobs_load_texts();
	$names = array();
	foreach (array_keys($problems) as $id) $names[] = jobs_t($id === "scheduler" ? "job_home_scheduler" : "job_" . $id);
	echo "<div style='color:#a40000; padding:10px; border:1px solid #a40000; margin:10px; background:#ffeaea;'><i class='fas fa-exclamation-triangle'></i> "
		. jobs_t("job_home") . " <strong>" . implode(", ", $names) . "</strong>. <a href='../settings/advanced_services.php#jobs'>" . jobs_t("job_home_link") . "</a>"
		. "<form method='post' action='../settings/advanced_services.php' style='display:inline; margin-left:15px'><input type='hidden' name='accion' value='jobs_ack'><input type='hidden' name='jobs_home' value='1'>"
		. "<input type='hidden' name='token' value='" . jobs_h($_SESSION["adv_token"]) . "'><button type='submit' class='bt bt-gray bt-sm' title=\"" . jobs_t("job_dismiss_help") . "\">" . jobs_t("job_dismiss") . "</button></form></div>\n";
	$msgstr = $page;
}
