<?php
/**
 * Dashboard at the start of the configuration of the circulation
 * (configure_menu.php), as in the settings of the OPAC: summary of the
 * configuration, numbers of the day and checks with links to the page
 * that fixes each problem.
 *
 * 2026-12-21 rogercgui Created.
 */
include_once(__DIR__ . "/inc_search.php");

/** Text of the lang files (prestamo.tab) with {name} replaced. */
function cdash_t(string $key, array $vars = array()): string
{
	global $msgstr;
	$s = (string) ($msgstr[$key] ?? $key);
	foreach ($vars as $k => $v) $s = str_replace("{" . $k . "}", (string) $v, $s);
	return $s;
}

function cdash_h($s): string
{
	global $content_charset;
	return htmlspecialchars((string) $s, ENT_QUOTES, $content_charset ?? "UTF-8");
}

/** File of circulation/def in the language of the session or the default one. */
function cdash_def_file(string $name): string
{
	global $db_path, $lang_db;
	$file = $db_path . "circulation/def/" . $_SESSION["lang"] . "/" . $name;
	if (!is_file($file)) $file = $db_path . "circulation/def/" . $lang_db . "/" . $name;
	return is_file($file) ? $file : "";
}

/** Rows of a .tab file split by "|" (empty lines left out). */
function cdash_tab_rows(string $name): array
{
	$file = cdash_def_file($name);
	$rows = array();
	if ($file == "") return $rows;
	foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
		if (trim($line) == "") continue;
		$rows[] = array_map("trim", explode("|", $line));
	}
	return $rows;
}

/** Does an ISIS database exist (master file)? */
function cdash_db_exists(string $base): bool
{
	global $db_path;
	return is_file($db_path . $base . "/data/" . $base . ".mst");
}

/** Is a file of the loans folder of a database there (language of the session or default)? */
function cdash_loans_file(string $base, string $name): bool
{
	global $db_path, $lang_db;
	return is_file($db_path . $base . "/loans/" . $_SESSION["lang"] . "/" . $name) or is_file($db_path . $base . "/loans/" . $lang_db . "/" . $name);
}

/**
 * Data of the dashboard.
 *
 * @return array ["cards" => [...], "numbers" => [...], "checks" => [[level, text, link], ...]]
 */
function cdash_data(): array
{
	global $db_path, $msgstr;
	// Reserves not picked up in time go to the next reader before counting
	include_once(__DIR__ . "/inc_reserve.php");
	circ_reserve_housekeeping();
	$checks = array();
	$check = function ($level, $text, $link) use (&$checks) {
		$checks[] = array($level, $text, $link);
	};

	// Types of users, types of items and loan policy
	$users = array();
	foreach (cdash_tab_rows("typeofusers.tab") as $r) $users[strtoupper($r[0])] = $r[1] ?? $r[0];
	$items = array();
	foreach (cdash_tab_rows("items.tab") as $r) $items[strtoupper($r[0])] = $r[1] ?? $r[0];
	$policy = cdash_tab_rows("typeofitems.tab");
	if (count($users) == 0) $check("error", cdash_t("cdash_no_usertypes"), "adm_typeofusers.php");
	if (count($items) == 0) $check("error", cdash_t("cdash_no_itemtypes"), "adm_typeofitems.php");
	if (count($policy) == 0) $check("error", cdash_t("cdash_no_policy"), "adm_loanobjects.php");
	$used_users = array();
	$used_items = array();
	$unknown = array();
	foreach ($policy as $r) {
		$it = strtoupper($r[0]);
		$ut = strtoupper($r[1] ?? "");
		$used_items[$it] = true;
		$used_users[$ut] = true;
		if (count($items) and !isset($items[$it])) $unknown[] = $r[0];
		if (count($users) and $ut != "" and !isset($users[$ut])) $unknown[] = $r[1];
	}
	if (count($unknown)) $check("warn", cdash_t("cdash_policy_unknown", array("list" => implode(", ", array_unique($unknown)))), "adm_loanobjects.php");
	if (count($policy)) {
		$no_policy = array_diff_key($users, $used_users);
		if (count($no_policy)) $check("warn", cdash_t("cdash_usertype_nopolicy", array("list" => implode(", ", array_keys($no_policy)))), "adm_loanobjects.php");
		$no_policy = array_diff_key($items, $used_items);
		if (count($no_policy)) $check("warn", cdash_t("cdash_itemtype_nopolicy", array("list" => implode(", ", array_keys($no_policy)))), "adm_loanobjects.php");
	}

	// Currency, opening days and hours (locales.tab)
	$locales = array();
	$file = cdash_def_file("locales.tab");
	if ($file != "") $locales = @parse_ini_file($file, true) ?: array();
	$currency = trim((string) ($locales["currency"] ?? ""));
	if ($currency == "") $check("warn", cdash_t("cdash_no_currency"), "adm_form_locales.php");
	$days = array();
	$names = array(1 => "mon", 2 => "tue", 3 => "wed", 4 => "thu", 5 => "fri", 6 => "sat", 0 => "sun");
	foreach ($names as $n => $key) {
		$d = $locales[$n] ?? $locales[(string) $n] ?? array();
		if (is_array($d) and trim($d["from"] ?? "") != "") {
			$days[] = array(cdash_t($key), trim($d["from"]) . ($d["f_ampm"] ?? "") . "-" . trim($d["to"] ?? "") . ($d["t_ampm"] ?? ""));
		}
	}
	if (count($days) == 0) $check("warn", cdash_t("cdash_no_days"), "adm_form_locales.php");

	// Calendar: holidays marked with F in feriados.tab (one line per month)
	$holidays = 0;
	$months = array_fill(1, 12, "");
	$file = cdash_def_file("feriados.tab");
	if ($file != "") {
		$lines = file($file, FILE_IGNORE_NEW_LINES);
		foreach (array_slice($lines, 1, 12) as $i => $line) {
			$months[$i + 1] = (string) $line;
			$holidays += substr_count($line, "F");
		}
	}
	// Weekdays without opening hours (0 = Sunday)
	$closed = array();
	for ($n = 0; $n < 7; $n++) {
		$d = $locales[$n] ?? $locales[(string) $n] ?? array();
		if (!is_array($d) or trim($d["from"] ?? "") == "") $closed[] = $n;
	}
	if ($holidays == 0) $check("info", cdash_t("cdash_no_holidays"), "adm_calendario.php");

	// Source of the copies
	$catalogs = circ_search_catalogs();
	if (is_file($db_path . "loans.dat")) {
		$source = cdash_t("cdash_source_loansdat");
		foreach ($catalogs as $base) {
			if (!cdash_db_exists($base)) {
				$check("error", cdash_t("cdash_db_missing", array("db" => $base)), "adm_databases.php");
				continue;
			}
			$missing = array();
			foreach (array("loans_conf.tab", "loans_inventorynumber.pft", "loans_cn.pft", "loans_display.pft") as $f) {
				if (!cdash_loans_file($base, $f)) $missing[] = $f;
			}
			if (count($missing)) $check("error", cdash_t("cdash_db_files", array("db" => $base, "list" => implode(", ", $missing))), "databases_configure.php?base=" . urlencode($base) . "&encabezado=s");
		}
	} else {
		$source = cdash_t("cdash_source_copies");
		foreach (array("loanobjects", "copies") as $base) {
			if (!cdash_db_exists($base)) $check("error", cdash_t("cdash_db_missing", array("db" => $base)), "adm_databases.php");
		}
		foreach ($catalogs as $base) {
			$missing = array();
			foreach (array("loans_cn.pft", "loans_display.pft") as $f) {
				if (!cdash_loans_file($base, $f)) $missing[] = $f;
			}
			if (count($missing)) $check("warn", cdash_t("cdash_db_files", array("db" => $base, "list" => implode(", ", $missing))), "databases_configure.php?base=" . urlencode($base) . "&encabezado=s");
		}
	}
	if (count($catalogs) == 0) $check("error", cdash_t("cdash_no_catalogs"), "adm_databases.php");

	// Borrowers database and the databases of the circulation
	$missing = array();
	foreach (array("loans_uskey.tab", "loans_uskey.pft", "loans_ustype.pft", "loans_usdisp.pft") as $f) {
		if (!cdash_loans_file("users", $f)) $missing[] = $f;
	}
	if (count($missing)) $check("error", cdash_t("cdash_db_files", array("db" => "users", "list" => implode(", ", $missing))), "borrowers_configure.php");
	foreach (array("users", "trans", "reserve", "suspml") as $base) {
		if (!cdash_db_exists($base)) $check("error", cdash_t("cdash_db_missing", array("db" => $base)), "adm_databases.php");
	}

	// E-mail (reserve notices, receipts)
	$mail = is_file($db_path . "correo.ini") ? (@parse_ini_file($db_path . "correo.ini") ?: array()) : array();
	$mail_ok = trim((string) ($mail["HOST"] ?? "")) != "";
	if (!$mail_ok) $check("info", cdash_t("cdash_no_mail"), isset($_SESSION["permiso"]["CENTRAL_ALL"]) ? "../settings/editar_correo_ini.php" : "");

	// Numbers of the day
	$numbers = array("loans" => 0, "overdue" => 0, "waiting" => 0, "assigned" => 0, "suspensions" => 0, "fines" => 0);
	$today = date("Ymd");
	if (cdash_db_exists("trans")) {
		foreach (circ_search_run("trans", "TM_P", "v40,'|'/", 100000) as $line) {
			$numbers["loans"]++;
			$due = substr(trim(explode("|", $line)[0]), 0, 8);
			if ($due != "" and $due < $today) $numbers["overdue"]++;
		}
	}
	if (cdash_db_exists("reserve")) {
		foreach (circ_search_run("reserve", "ST_0 + ST_3", "v1,'|',v130,'|',v200,'|',v40,'|'/", 100000) as $line) {
			$v = explode("|", $line);
			if (trim($v[1]) != "" or trim($v[2]) != "") continue;
			if (trim($v[3]) != "" and trim($v[3]) < $today) continue;
			if (trim($v[0]) == "3") $numbers["assigned"]++;
			else $numbers["waiting"]++;
		}
	}
	if (cdash_db_exists("suspml")) {
		foreach (circ_search_run("suspml", "ST_0", "v1,'|'/", 100000) as $line) {
			$t = strtoupper(trim(explode("|", $line)[0]));
			if ($t == "S") $numbers["suspensions"]++;
			elseif ($t == "M") $numbers["fines"]++;
		}
	}

	$cards = array(
		"source" => array($source, implode(", ", $catalogs)),
		"currency" => array($currency != "" ? $currency : "-", cdash_t("cdash_decimals", array("n" => $locales["decimals"] ?? "-"))),
		"days" => $days,
		"holidays" => $holidays,
		"months" => $months,
		"closed" => count($days) ? $closed : array(),
		"types" => array(count($users), count($items), count($policy)),
		"mail" => $mail_ok,
	);
	$order = array("error" => 0, "warn" => 1, "info" => 2);
	usort($checks, function ($a, $b) use ($order) {
		return $order[$a[0]] - $order[$b[0]];
	});
	return array("cards" => $cards, "numbers" => $numbers, "checks" => $checks);
}

/** HTML of the dashboard. */
function cdash_render(): string
{
	$d = cdash_data();
	$c = $d["cards"];
	$n = $d["numbers"];
	$errors = count(array_filter($d["checks"], function ($x) {
		return $x[0] == "error";
	}));
	$warnings = count(array_filter($d["checks"], function ($x) {
		return $x[0] == "warn";
	}));
	$card = function ($icon, $title, $value, $small, $link) {
		return "<div class=\"cdash-card\"><h5><i class=\"fas " . $icon . "\"></i> " . cdash_h($title) . "</h5>"
			. "<div class=\"cdash-value\">" . $value . "</div>" . ($small !== "" ? "<small>" . $small . "</small><br>" : "")
			. ($link !== "" ? "<a class=\"cdash-link\" href=\"" . cdash_h($link) . "\">" . cdash_h(cdash_t("cdash_change")) . " <i class=\"fas fa-arrow-right\"></i></a>" : "")
			. "</div>\n";
	};
	$out = "<style>
.cdash-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; margin: 10px 0 20px; }
.cdash-card { border: 1px solid #ddd; border-radius: 6px; padding: 12px 15px; background: #fff; text-align: left; }
.cdash-card h5 { margin: 0 0 8px; font-size: 13px; color: #555; text-transform: uppercase; letter-spacing: .03em; }
.cdash-value { font-size: 20px; font-weight: bold; margin-bottom: 6px; }
.cdash-card small { color: #666; }
.cdash-link { font-size: 13px; }
.cdash-ok { color: #198754; } .cdash-warn { color: #b58900; } .cdash-error { color: #dc3545; } .cdash-info { color: #2c5a8a; }
.cdash-checks { list-style: none; padding: 0; margin: 0 0 20px; text-align: left; }
.cdash-checks li { padding: 8px 10px; border-bottom: 1px solid #eee; display: flex; gap: 10px; align-items: baseline; }
.cdash-checks li a { margin-left: auto; white-space: nowrap; font-size: 13px; }
.cdash-days { font-size: 13px; font-weight: normal; line-height: 1.5; }
.cdash-cal { grid-column: span 2; }
.cdash-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
.cdash-cal-head strong { font-size: 15px; }
.cdash-cal-head button { border: 1px solid #ccc; background: #f8f8f8; border-radius: 4px; padding: 0 9px; cursor: pointer; }
.cdash-cal-head button:disabled { opacity: .35; cursor: default; }
.cdash-cal table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 13px; }
.cdash-cal th { color: #777; font-weight: normal; text-align: center; padding: 2px 0; }
.cdash-cal td { text-align: center; padding: 3px 0; border-radius: 4px; }
.cdash-cal td.h { background: #f8d7da; color: #a61d24; font-weight: bold; }
.cdash-cal td.c { background: #eee; color: #888; }
.cdash-cal td.t { outline: 2px solid #2c5a8a; outline-offset: -2px; font-weight: bold; }
.cdash-cal td.p { color: #bbb; }
.cdash-cal-legend { font-size: 12px; color: #666; margin: 6px 0; }
.cdash-cal-legend span { display: inline-block; width: 11px; height: 11px; border-radius: 2px; vertical-align: -1px; margin: 0 3px 0 8px; }
.cdash-cal-next { font-size: 13px; margin: 4px 0 6px; }
</style>\n";
	$out .= "<div class=\"cdash\"><h3 style=\"text-align:left\">" . cdash_h(cdash_t("cdash_title")) . "</h3>\n";
	$out .= "<p style=\"text-align:left\">" . cdash_h(cdash_t("cdash_intro")) . "</p>\n";

	// Diagnosis and numbers of the day
	$out .= "<div class=\"cdash-grid\">\n";
	if ($errors == 0 and $warnings == 0) {
		$diag = "<span class=\"cdash-ok\"><i class=\"fas fa-check-circle\"></i> " . cdash_h(cdash_t("cdash_all_ok")) . "</span>";
	} else {
		$diag = "<span class=\"" . ($errors ? "cdash-error" : "cdash-warn") . "\">" . cdash_h(cdash_t("cdash_summary", array("errors" => $errors, "warnings" => $warnings))) . "</span>";
	}
	$out .= $card("fa-stethoscope", cdash_t("cdash_diagnosis"), $diag, "", "");
	$out .= $card("fa-book", cdash_t("cdash_loans"), (int) $n["loans"], "<span class=\"" . ($n["overdue"] ? "cdash-error" : "") . "\">" . cdash_h(cdash_t("cdash_overdue", array("n" => $n["overdue"]))) . "</span>", "");
	$out .= $card("fa-bookmark", cdash_t("cdash_reserves"), (int) $n["waiting"], cdash_h(cdash_t("cdash_assigned", array("n" => $n["assigned"]))), "");
	$out .= $card("fa-user-slash", cdash_t("cdash_sanctions"), (int) $n["suspensions"], cdash_h(cdash_t("cdash_fines", array("n" => $n["fines"]))), "");
	$out .= "</div>\n";

	// Checks
	if (count($d["checks"])) {
		$icons = array("error" => "fa-times-circle cdash-error", "warn" => "fa-exclamation-triangle cdash-warn", "info" => "fa-info-circle cdash-info");
		$out .= "<ul class=\"cdash-checks\">\n";
		foreach ($d["checks"] as $x) {
			$link = $x[2];
			if (strpos($link, "?") === false) $link .= "?encabezado=s";
			$go = $x[2] == "" ? "" : " <a href=\"" . cdash_h($link) . "\">" . cdash_h(cdash_t("cdash_fix")) . " <i class=\"fas fa-arrow-right\"></i></a>";
			$out .= "<li><i class=\"fas " . $icons[$x[0]] . "\"></i> <span>" . cdash_h($x[1]) . "</span>" . $go . "</li>\n";
		}
		$out .= "</ul>\n";
	}

	// Summary of the configuration
	$days = "";
	foreach ($c["days"] as $day) $days .= cdash_h($day[0]) . ": " . cdash_h($day[1]) . "<br>";
	$out .= "<div class=\"cdash-grid\">\n";
	$out .= cdash_calendar($c["months"], $c["closed"], (int) $c["holidays"]);
	$out .= $card("fa-database", cdash_t("cdash_source"), cdash_h($c["source"][0]), cdash_h($c["source"][1]), "adm_databases.php?encabezado=s");
	$out .= $card("fa-coins", cdash_t("cdash_currency"), cdash_h($c["currency"][0]), cdash_h($c["currency"][1]), "adm_form_locales.php?encabezado=s");
	$out .= $card("fa-clock", cdash_t("cdash_days"), "<div class=\"cdash-days\">" . ($days != "" ? $days : "-") . "</div>", "", "adm_form_locales.php?encabezado=s");
	$out .= $card("fa-sliders-h", cdash_t("objectpolicy"), (int) $c["types"][2], cdash_h(cdash_t("cdash_types", array("users" => $c["types"][0], "items" => $c["types"][1]))), "adm_loanobjects.php?encabezado=s");
	$out .= $card("fa-envelope", cdash_t("cdash_mail"), $c["mail"] ? "<span class=\"cdash-ok\"><i class=\"fas fa-check\"></i></span>" : "<span class=\"cdash-warn\">-</span>", cdash_h(cdash_t($c["mail"] ? "cdash_mail_ok" : "cdash_mail_no")), isset($_SESSION["permiso"]["CENTRAL_ALL"]) ? "../settings/editar_correo_ini.php" : "");
	$out .= "</div></div>\n";
	return $out;
}

/**
 * Calendar card: months of feriados.tab from the current one, with holidays,
 * closed weekdays and today marked, and the next holiday.
 */
function cdash_calendar(array $months, array $closed, int $holidays): string
{
	global $msgstr;
	$today = new DateTime("today");
	$year = (int) $today->format("Y");
	$month = (int) $today->format("n");
	$is_holiday = function (DateTime $d) use ($months) {
		$line = $months[(int) $d->format("n")] ?? "";
		return substr($line, (int) $d->format("j") - 1, 1) == "F";
	};
	// Next holiday within one year
	$next = "";
	$d = clone $today;
	for ($i = 0; $i < 366; $i++) {
		if ($is_holiday($d)) {
			$wd = array("sun", "mon", "tue", "wed", "thu", "fri", "sat")[(int) $d->format("w")];
			$when = $d->format("j") . " " . ($msgstr["m" . $d->format("n")] ?? $d->format("n")) . " (" . cdash_t($wd) . ")";
			$next = $i == 0 ? cdash_t("cdash_holiday_today", array("date" => $when))
				: cdash_t("cdash_next_holiday", array("date" => $when, "n" => $i));
			break;
		}
		$d->modify("+1 day");
	}
	$out = "<div class=\"cdash-card cdash-cal\"><h5><i class=\"fas fa-calendar-alt\"></i> " . cdash_h(cdash_t("calendar")) . "</h5>\n";
	$out .= "<div class=\"cdash-cal-next\">" . ($next != "" ? "<i class=\"fas fa-umbrella-beach cdash-error\"></i> " . cdash_h($next) : cdash_h(cdash_t("cdash_no_next_holiday"))) . "</div>\n";
	$head = "<tr>";
	for ($i = 1; $i <= 7; $i++) $head .= "<th>" . cdash_h($msgstr["d" . $i] ?? "") . "</th>";
	$head .= "</tr>";
	// Twelve months from the current one, one visible at a time
	for ($k = 0; $k < 12; $k++) {
		$m = ($month - 1 + $k) % 12 + 1;
		$y = $year + intdiv($month - 1 + $k, 12);
		$first = new DateTime(sprintf("%04d-%02d-01", $y, $m));
		$title = ($msgstr["m" . $m] ?? $m) . " " . $y;
		$out .= "<div class=\"cdash-cal-month\" data-k=\"" . $k . "\"" . ($k ? " hidden" : "") . ">";
		$out .= "<div class=\"cdash-cal-head\"><button type=\"button\" data-go=\"" . ($k - 1) . "\"" . ($k == 0 ? " disabled" : "") . " title=\"" . cdash_h(cdash_t("cdash_prev")) . "\">&lsaquo;</button>"
			. "<strong>" . cdash_h($title) . "</strong>"
			. "<button type=\"button\" data-go=\"" . ($k + 1) . "\"" . ($k == 11 ? " disabled" : "") . " title=\"" . cdash_h(cdash_t("cdash_next")) . "\">&rsaquo;</button></div>";
		$out .= "<table>" . $head . "<tr>";
		$lead = ((int) $first->format("N")) - 1; // Monday first
		for ($i = 0; $i < $lead; $i++) $out .= "<td></td>";
		$days = (int) $first->format("t");
		for ($day = 1; $day <= $days; $day++) {
			$d = new DateTime(sprintf("%04d-%02d-%02d", $y, $m, $day));
			$cls = array();
			if ($is_holiday($d)) $cls[] = "h";
			elseif (in_array((int) $d->format("w"), $closed)) $cls[] = "c";
			if ($d == $today) $cls[] = "t";
			elseif ($d < $today) $cls[] = "p";
			$out .= "<td" . ($cls ? " class=\"" . implode(" ", $cls) . "\"" : "") . ">" . $day . "</td>";
			if (($lead + $day) % 7 == 0 and $day < $days) $out .= "</tr><tr>";
		}
		$rest = (7 - ($lead + $days) % 7) % 7;
		for ($i = 0; $i < $rest; $i++) $out .= "<td></td>";
		$out .= "</tr></table></div>\n";
	}
	$out .= "<div class=\"cdash-cal-legend\"><span style=\"background:#f8d7da;margin-left:0\"></span>" . cdash_h(cdash_t("cdash_legend_holiday"))
		. "<span style=\"background:#eee\"></span>" . cdash_h(cdash_t("cdash_legend_closed"))
		. "<span style=\"outline:2px solid #2c5a8a;outline-offset:-2px\"></span>" . cdash_h(cdash_t("cdash_legend_today"))
		. " &middot; " . cdash_h(cdash_t("cdash_holidays_year", array("n" => $holidays))) . "</div>\n";
	$out .= "<a class=\"cdash-link\" href=\"adm_calendario.php?encabezado=s\">" . cdash_h(cdash_t("cdash_change")) . " <i class=\"fas fa-arrow-right\"></i></a>\n";
	$out .= "<script>document.querySelectorAll('.cdash-cal button[data-go]').forEach(function (b) {
	b.addEventListener('click', function () {
		document.querySelectorAll('.cdash-cal-month').forEach(function (m) { m.hidden = m.dataset.k !== b.dataset.go; });
	});
});</script>\n";
	return $out . "</div>\n";
}
