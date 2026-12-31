<?php
/**
 * Lists of the circulation (browse.php and show_record.php): borrowers (users),
 * loans (trans), suspensions and fines (suspml) and reserves (reserve).
 *
 * The columns of the database are here; the file circ_list.tab of the database
 * chooses their order and labels and can add others (clist_columns()). The rows are read from the database with the
 * name of the borrower, and filtered and sorted in PHP. All texts are UTF-8 here;
 * clist_h() writes them for a page of any charset.
 *
 * 2026-12-30 rogercgui Created.
 * 2026-12-31 rogercgui Columns of <base>/pfts/<lang>/circ_list.tab
 */
include_once(__DIR__ . "/inc_search.php");
include_once(__DIR__ . "/inc_config_dashboard.php");

/** Text of the lang files, in UTF-8, with {name} replaced. */
function clist_t(string $key, array $vars = array()): string
{
	return circ_search_utf8(html_entity_decode(cdash_t($key, $vars), ENT_QUOTES | ENT_HTML5, "ISO-8859-1"));
}

/** HTML of a UTF-8 text, only with ASCII characters: right in ISO-8859-1 and UTF-8 pages. */
function clist_h($text): string
{
	return mb_encode_numericentity(htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"), array(0x80, 0x10FFFF, 0, 0x1FFFFF), "UTF-8");
}

/** Lowercase and without accents, to compare. */
function clist_fold(string $text): string
{
	static $map = null;
	if ($map === null) {
		$from = preg_split('//u', "áàâãäåéèêëíìîïóòôõöúùûüçñýÿ", -1, PREG_SPLIT_NO_EMPTY);
		$map = array_combine($from, str_split("aaaaaaeeeeiiiiooooouuuucnyy"));
	}
	return strtr(mb_strtolower($text, "UTF-8"), $map);
}

/** 20261230 in the date format of ABCD. */
function clist_date(string $date): string
{
	global $config_date_format;
	if (!preg_match('/^(\d{4})(\d{2})(\d{2})/', $date, $d) or !checkdate((int) $d[2], (int) $d[3], (int) $d[1])) return $date;
	$format = strtoupper(substr((string) $config_date_format, 0, 1)) == "M" ? "m/d/Y" : "d/m/Y";
	return date($format, mktime(12, 0, 0, (int) $d[2], (int) $d[3], (int) $d[1]));
}

/** code => description of a .tab file of circulation/def, codes in uppercase. */
function clist_table(string $name): array
{
	$list = array();
	foreach (cdash_tab_rows($name) as $r) $list[mb_strtoupper(circ_search_utf8($r[0]), "UTF-8")] = circ_search_utf8(($r[1] ?? "") != "" ? $r[1] : $r[0]);
	return $list;
}

/** Bases with a list. */
function clist_bases(): array
{
	return array("trans", "suspml", "reserve", "users");
}

/** File with the columns of a list, or "" */
function clist_columns_file(string $base, string $lang): string
{
	global $db_path;
	$file = $db_path . $base . "/pfts/" . $lang . "/circ_list.tab";
	return is_file($file) ? $file : "";
}

/**
 * Lines of a circ_list.tab, in UTF-8. One column in each line:
 *   key|label                a column of ABCD (see clist_definition())
 *   key|label|kind|format    a column of the library: text, list, date or number
 * The lines that can not be used are left out.
 *
 * @param array $own columns of ABCD of the list
 * @return array key => [label, kind, format]; the keys of the library start with "c_"
 */
function clist_read_file(string $file, array $own): array
{
	$columns = array();
	$lines = @file($file, FILE_IGNORE_NEW_LINES);
	foreach (is_array($lines) ? $lines : array() as $i => $line) {
		if ($i == 0) $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
		$t = array_map("trim", explode("|", circ_search_utf8($line), 4));
		$key = $t[0];
		if (!preg_match('/^[a-z][a-z0-9_]{0,29}$/i', $key)) continue;
		if (isset($own[$key])) {
			$columns[$key] = $columns[$key] ?? array($t[1] ?? "", $own[$key][1], $own[$key][2]);
			continue;
		}
		if (!in_array($t[2] ?? "", array("text", "list", "date", "number"), true) or !clist_format_ok($t[3] ?? "")) continue;
		$columns["c_" . $key] = $columns["c_" . $key] ?? array($t[1] != "" ? $t[1] : $key, $t[2], $t[3]);
	}
	return $columns;
}

/**
 * Can the format of a column be used inside the format of the list? Quotes and
 * parentheses are complete, and it does not read the password of the users (in
 * the list of users the field is taken out by inc_private_fields.php).
 */
function clist_format_ok(string $format): bool
{
	if ($format == "" or strpos($format, "~") !== false or strpos($format, "@") !== false) return false;
	$code = preg_replace('/\'[^\']*\'|"[^"]*"|\|[^|]*\|/', ' ', $format);
	if (preg_match('/[\'"|]/', $code)) return false;
	$open = 0;
	foreach (str_split($code) as $c) {
		if ($c == "(") $open++;
		if ($c == ")" and --$open < 0) return false;
	}
	if ($open != 0) return false;
	return !(preg_match('/\bref\s*\(/i', $code) and preg_match('/v\s*0*610(?!\d)/i', $format));
}

/**
 * Columns to show: the ones of circ_list.tab in the language of the session, or
 * of the default language, or all the columns of ABCD when there is no file.
 */
function clist_columns(string $base, array $own): array
{
	global $lang_db;
	foreach (array_unique(array((string) ($_SESSION["lang"] ?? ""), (string) $lang_db)) as $i => $lang) {
		$file = $lang != "" ? clist_columns_file($base, $lang) : "";
		if ($file == "") continue;
		$columns = clist_read_file($file, $own);
		// The labels of another language are not used when ABCD has its own
		foreach ($columns as $key => $c) if (isset($own[$key]) and ($i > 0 or $c[0] == "")) $columns[$key][0] = $own[$key][0];
		if (count($columns) > 0) return $columns;
	}
	return $own;
}

/**
 * Definition of a list, with the columns chosen by the library. "columns" are
 * the ones shown; "own" are the ones of ABCD, always read because the situation,
 * the name of the borrower and the views need them.
 */
function clist_definition(string $base): ?array
{
	$list = clist_defaults($base);
	if ($list === null) return null;
	$list["own"] = $list["columns"];
	$list["columns"] = clist_columns($base, $list["own"]);
	return $list;
}

/**
 * The lists as they come with ABCD.
 *
 * columns: key => [label, kind, format]. Kinds: text, list (filter with the
 *   values found), date. A column without format is filled by clist_rows().
 * views: the situations offered above the list; "" = all records.
 * index: search expression of a view, when the inverted file can give it.
 */
function clist_defaults(string $base): ?array
{
	$t = "clist_t";
	switch ($base) {
		case "trans":
			return array(
				"title" => $t("clist_loans"), "default" => "loaned", "sort" => array("due", "asc"), "user" => "user",
				"views" => array("loaned" => $t("clist_on_loan"), "overdue" => $t("clist_overdue"), "returned" => $t("clist_returned"), "" => $t("clist_all")),
				"index" => array("loaned" => "TR_P_$", "overdue" => "TR_P_$"),
				"columns" => array(
					"state" => array($t("status"), "state", "v1"),
					"inventory" => array($t("inventory"), "text", "v10"),
					"title" => array($t("title"), "text", "v100"),
					"user" => array($t("usercode"), "text", "v20"),
					"name" => array($t("clist_borrower"), "text", ""),
					"usertype" => array($t("usertype"), "list", "v70"),
					"itemtype" => array($t("clist_item_type"), "list", "v80"),
					"loan" => array($t("loandate"), "date", "v30"),
					"due" => array($t("clist_due"), "date", "v40"),
					"back" => array($t("clist_returned_on"), "date", "if p(v500) then v500[1] else v60[1] fi"),
				));
		case "suspml":
			return array(
				"title" => $t("clist_sanctions"), "default" => "active", "sort" => array("date", "desc"), "user" => "user",
				"views" => array("active" => $t("clist_active"), "closed" => $t("clist_closed"), "" => $t("clist_all")),
				"index" => array("active" => "ST_0"),
				"columns" => array(
					"state" => array($t("status"), "state", "v10"),
					"kind" => array($t("clist_kind"), "list", "v1"),
					"user" => array($t("usercode"), "text", "v20"),
					"name" => array($t("clist_borrower"), "text", ""),
					"date" => array($t("date"), "date", "v30"),
					"reason" => array($t("concept"), "text", "v40"),
					"amount" => array($t("amount"), "number", "v50"),
					"until" => array($t("expire"), "date", "v60"),
					"notes" => array($t("clist_notes"), "text", "v100"),
				));
		case "reserve":
			return array(
				"title" => $t("reservas"), "default" => "active", "sort" => array("date", "asc"), "user" => "user",
				"views" => array("active" => $t("clist_active"), "ready" => $t("clist_ready"), "closed" => $t("clist_closed"), "" => $t("clist_all")),
				"index" => array("active" => "ST_0 + ST_3", "ready" => "ST_3"),
				"columns" => array(
					"state" => array($t("status"), "state", "v1"),
					"title" => array($t("title"), "text", ""),
					"database" => array($t("database"), "list", "v15"),
					"cn" => array($t("control_n"), "text", "v20"),
					"user" => array($t("usercode"), "text", "v10"),
					"name" => array($t("clist_borrower"), "text", ""),
					"usertype" => array($t("usertype"), "list", "v12"),
					"date" => array($t("clist_reserved_on"), "date", "v30"),
					"assigned" => array($t("clist_ready_on"), "date", "v60"),
					"until" => array($t("clist_pickup_until"), "date", "v40"),
					"operator" => array($t("clist_operator"), "list", "v32"),
				));
		case "users":
			return array(
				"title" => $t("users"), "default" => "", "sort" => array("name", "asc"), "user" => "user",
				"views" => array("" => $t("clist_all"), "valid" => $t("clist_valid"), "expired" => $t("clist_expired")),
				"index" => array(),
				"columns" => array(
					"name" => array($t("clist_borrower"), "text", clist_user_name_format()),
					"user" => array($t("usercode"), "text", clist_user_code_format()),
					"usertype" => array($t("usertype"), "list", clist_user_format("loans_ustype.pft", "v10^*")),
					"idcard" => array($t("clist_idcard"), "text", "v35"),
					"location" => array($t("clist_location"), "list", "v45"),
					"until" => array($t("clist_valid_until"), "date", "v18"),
				));
	}
	return null;
}

function clist_user_format(string $file, string $default): string
{
	$pft = trim(LeerPft($file, "users"));
	return $pft != "" ? $pft : $default;
}

function clist_user_code_format(): string
{
	return clist_user_format("loans_uskey.pft", "if p(v20) then v20 else v35 fi");
}

/** Third line of loans_uskey.tab, as in borrowers_configure_read.php. */
function clist_user_name_format(): string
{
	$lines = explode("\n", LeerPft("loans_uskey.tab", "users"));
	$pft = trim($lines[2] ?? "");
	return $pft != "" ? $pft : "v30";
}

/**
 * Text of a value: without HTML and subfield marks ("^aTitle^bRest" = "Title. Rest").
 * Done here because the modes mdl/mhl of WXIS on Linux can change letters of the text.
 */
function clist_clean(string $value): string
{
	$value = html_entity_decode(strip_tags(circ_search_utf8($value)), ENT_QUOTES | ENT_HTML5, "UTF-8");
	$value = preg_replace('/^\s*\^[a-z0-9*]/i', '', $value);
	$value = preg_replace('/([.,:;\/=(-])\s*\^[a-z0-9]\s*/i', '$1 ', $value);
	return trim(preg_replace('/\s*\^[a-z0-9]\s*/i', '. ', $value));
}

/**
 * Reads a database with one format for each column.
 *
 * @param array  $formats    key => format
 * @param string $expression search expression, or "" for all the records
 * @param int    $mfn        only this record
 * @param bool   $quiet      does not show the errors of WXIS
 * @return array rows key => text; "mfn" is added
 */
function clist_read(string $base, array $formats, string $expression = "", int $mfn = 0, bool $quiet = false): array
{
	global $db_path, $xWxis, $Wxis, $wxisUrl, $arrHttp;
	$pft = "'~|',f(mfn,1,0)";
	foreach ($formats as $format) $pft .= ",'|',replace(s(" . $format . "),'|',' ')";
	$pft .= ",'|~'/";
	$query = "&base=" . urlencode($base) . "&cipar=" . urlencode(abcd_par_path($base)) . "&Pft=" . urlencode($pft);
	if ($expression != "") {
		$IsisScript = $xWxis . "cipres_usuario.xis";
		$query .= "&Expresion=" . urlencode($expression) . "&from=1&to=999999";
	} else {
		$IsisScript = $xWxis . "leer_mfnrange.xis"; // leaves out the deleted records
		$query .= "&from=" . ($mfn > 0 ? $mfn : 1) . "&to=" . ($mfn > 0 ? $mfn : 999999999);
	}
	$contenido = array();
	if ($quiet) ob_start();
	include(__DIR__ . "/../common/wxis_llamar.php");
	if ($quiet) ob_end_clean();
	$rows = array();
	$keys = array_keys($formats);
	// A long value can come in more than one line
	foreach (explode("~|", str_replace(array("\r", "\n"), "", implode("", $contenido))) as $record) {
		$end = strrpos($record, "|~");
		if ($end === false) continue;
		$v = explode("|", substr($record, 0, $end));
		if (count($v) != count($keys) + 1) continue;
		$row = array("mfn" => (int) $v[0]);
		foreach ($keys as $i => $key) $row[$key] = clist_clean($v[$i + 1]);
		$rows[] = $row;
	}
	return $rows;
}

/** Borrowers by code (uppercase): ["user", "name", "usertype"]. */
function clist_users(string $only = ""): array
{
	$formats = array("user" => clist_user_code_format(), "name" => clist_user_name_format(), "usertype" => clist_user_format("loans_ustype.pft", "v10^*"));
	$expression = "";
	if ($only != "") {
		$prefix = trim(explode("\n", LeerPft("loans_uskey.tab", "users"))[0]);
		$expression = ($prefix != "" ? $prefix : "CO_") . circ_search_term($only, "users");
	}
	$users = array();
	foreach (clist_read("users", $formats, $expression) as $row) {
		if ($row["user"] != "") $users[mb_strtoupper($row["user"], "UTF-8")] = $row;
	}
	return $users;
}

/** Titles of the catalogs for the rows of the reserves. */
function clist_titles(array $rows): array
{
	$wanted = array();
	foreach ($rows as $r) {
		if (($r["title"] ?? "") == "" and $r["cn"] != "" and circ_valid_name($r["database"])) $wanted[$r["database"]][$r["cn"]] = true;
	}
	$found = array();
	foreach ($wanted as $base => $numbers) {
		if (!in_array($base, circ_search_catalogs(), true) and !cdash_db_exists($base)) continue;
		$formats = array("cn" => "replace(s(" . (trim(LeerPft("loans_cn.pft", $base)) ?: "v1") . "),'|',' ')", "title" => trim(LeerPft("loans_display.pft", $base)) ?: "v245^a");
		foreach (array_chunk(array_keys($numbers), 40) as $part) {
			$keys = array();
			foreach ($part as $cn) $keys[] = circ_search_conf($base, "NC", "CN_") . circ_search_term((string) $cn, $base);
			foreach (clist_read($base, $formats, implode(" + ", $keys)) as $t) $found[$base . "|" . $t["cn"]] = $t["title"];
		}
	}
	foreach ($rows as $i => $r) {
		if (($r["title"] ?? "") == "") $rows[$i]["title"] = $found[$r["database"] . "|" . $r["cn"]] ?? "";
	}
	return $rows;
}

/** Situation of a row: [view it belongs to, text, css class]. */
function clist_state(string $base, array $r, string $today): array
{
	switch ($base) {
		case "trans":
			if (strtoupper($r["state"]) != "P") return array("returned", clist_t("clist_returned"), "off");
			if (preg_match('/^\d{8}/', $r["due"]) and substr($r["due"], 0, 8) < $today) {
				$days = (int) round((strtotime($today) - strtotime(substr($r["due"], 0, 8))) / 86400);
				return array("overdue", clist_t("clist_overdue_days", array("n" => $days)), "bad");
			}
			return array("loaned", clist_t("clist_on_loan"), "ok");
		case "suspml":
			$text = array("0" => "clist_active", "1" => "clist_cancelled", "2" => "clist_paid", "3" => "clist_inactive");
			return array($r["state"] === "0" ? "active" : "closed", isset($text[$r["state"]]) ? clist_t($text[$r["state"]]) : $r["state"], $r["state"] === "0" ? "bad" : "off");
		case "reserve":
			$text = array("0" => "clist_waiting", "1" => "clist_cancelled", "2" => "clist_cancelled_user", "3" => "clist_ready", "4" => "clist_on_loan");
			if ($r["state"] === "0" and preg_match('/^\d{8}/', $r["until"]) and substr($r["until"], 0, 8) < $today) return array("closed", clist_t("clist_expired"), "off");
			$view = $r["state"] === "3" ? "ready" : ($r["state"] === "0" ? "active" : "closed");
			return array($view, isset($text[$r["state"]]) ? clist_t($text[$r["state"]]) : $r["state"], $view == "ready" ? "ok" : ($view == "active" ? "wait" : "off"));
		case "users":
			$expired = (preg_match('/^\d{8}/', $r["until"]) and substr($r["until"], 0, 8) < $today);
			return $expired ? array("expired", clist_t("clist_expired"), "bad") : array("valid", clist_t("clist_valid"), "ok");
	}
	return array("", "", "");
}

/** Is a row with this situation part of the view? */
function clist_in_view(string $view, string $state): bool
{
	if ($view == "" or $view == $state) return true;
	return ($view == "loaned" and $state == "overdue") or ($view == "active" and $state == "ready");
}

/**
 * Rows for the columns of ABCD and of the library. WXIS gives no record at all when
 * one format is wrong: then the formats of the library are tried one by one, and the
 * wrong ones are left empty.
 */
function clist_read_columns(string $base, array $def, string $expression, int $mfn): array
{
	$formats = $extra = array();
	foreach ($def["own"] as $key => $c) if ($c[2] != "") $formats[$key] = $c[2];
	foreach ($def["columns"] as $key => $c) {
		if (!isset($def["own"][$key])) $extra[$key] = circ_search_is_ansi($base) ? mb_convert_encoding($c[2], "ISO-8859-1", "UTF-8") : $c[2];
	}
	if (count($extra) == 0) return clist_read($base, $formats, $expression, $mfn);
	$rows = clist_read($base, $formats + $extra, $expression, $mfn, true);
	if (count($rows) > 0) return $rows;
	$rows = clist_read($base, $formats, $expression, $mfn);
	if (count($rows) == 0) return $rows;
	$good = array();
	foreach ($extra as $key => $format) {
		if (count(clist_read($base, array($key => $format), "", $rows[0]["mfn"], true)) == 1) $good[$key] = $format;
	}
	if (count($good) > 0) {
		$again = clist_read($base, $formats + $good, $expression, $mfn, true);
		if (count($again) > 0) $rows = $again;
	}
	foreach ($rows as $i => $r) $rows[$i] += array_fill_keys(array_keys($extra), "");
	return $rows;
}

/** Rows of a view, with the name of the borrower and the situation. */
function clist_rows(string $base, array $def, string $view, int $mfn = 0): array
{
	$rows = clist_read_columns($base, $def, $mfn > 0 ? "" : ($def["index"][$view] ?? ""), $mfn);
	$users = array();
	if ($base != "users" and count($rows) > 0) {
		if ($mfn > 0) $users = clist_users($rows[0]["user"]);
		// The list, or a borrower that is not in the inverted file
		if (count($users) == 0) $users = clist_users();
	}
	$types = array("usertype" => clist_table("typeofusers.tab"), "itemtype" => clist_table("items.tab"),
		"kind" => array("M" => clist_t("clist_fine"), "S" => clist_t("clist_suspension")));
	$today = date("Ymd");
	$out = array();
	foreach ($rows as $r) {
		// A record without any value (for example of an interrupted import)
		if (trim(implode("", array_slice($r, 1))) == "") continue;
		if ($base != "users") {
			$user = $users[mb_strtoupper($r["user"], "UTF-8")] ?? null;
			$r["name"] = $user["name"] ?? "";
			$r["user_found"] = $user !== null;
		}
		if ($base == "reserve") $r["title"] = "";
		$r["state_info"] = clist_state($base, $r, $today);
		if ($mfn == 0 and !clist_in_view($view, $r["state_info"][0])) continue;
		$r["state"] = $r["state_info"][1];
		foreach ($types as $key => $table) {
			if (isset($r[$key]) and $r[$key] != "") $r[$key] = $table[mb_strtoupper($r[$key], "UTF-8")] ?? $r[$key];
		}
		$out[] = $r;
	}
	return $out;
}

/** Filter of the request for the columns of the list, cleaned. */
function clist_filters(array $def, $request): array
{
	$filters = array();
	if (!is_array($request)) return $filters;
	foreach ($def["columns"] as $key => $c) {
		$value = $request[$key] ?? null;
		if ($c[1] == "list" and is_array($value)) {
			$value = array_values(array_filter(array_map(function ($v) {
				return is_string($v) ? circ_search_utf8($v) : "";
			}, $value), "strlen"));
			if (count($value)) $filters[$key] = $value;
		} elseif ($c[1] == "date" and is_array($value)) {
			$range = array();
			foreach (array("from", "to") as $end) {
				if (is_string($value[$end] ?? null) and preg_match('/^\d{4}-\d{2}-\d{2}$/', $value[$end])) $range[$end] = $value[$end];
			}
			if (count($range)) $filters[$key] = $range;
		} elseif (($c[1] == "text" or $c[1] == "number") and is_string($value) and trim($value) != "") {
			$filters[$key] = mb_substr(trim(circ_search_utf8($value)), 0, 100, "UTF-8");
		}
	}
	return $filters;
}

function clist_match(array $r, array $def, array $filters): bool
{
	foreach ($filters as $key => $value) {
		$cell = (string) ($r[$key] ?? "");
		switch ($def["columns"][$key][1]) {
			case "list":
				if (!in_array($cell == "" ? "-" : $cell, $value, true)) return false;
				break;
			case "date":
				$date = substr($cell, 0, 8);
				if (!preg_match('/^\d{8}$/', $date)) return false;
				if (isset($value["from"]) and $date < str_replace("-", "", $value["from"])) return false;
				if (isset($value["to"]) and $date > str_replace("-", "", $value["to"])) return false;
				break;
			default:
				if (strpos(clist_fold($cell), clist_fold($value)) === false) return false;
		}
	}
	return true;
}

/** All the words of the search in any column of the row. */
function clist_match_words(array $r, array $def, string $search): bool
{
	$text = array();
	foreach ($def["columns"] as $key => $c) $text[] = $c[1] == "date" ? clist_date($r[$key] ?? "") : ($r[$key] ?? "");
	$text = clist_fold(implode(" ", $text));
	foreach (preg_split('/\s+/u', clist_fold($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
		if (strpos($text, $word) === false) return false;
	}
	return true;
}

/** Sorts by a column; the empty values always go to the end. */
function clist_sort(array $rows, array $def, string $key, bool $desc): array
{
	$kind = $def["columns"][$key][1] ?? $def["own"][$key][1] ?? "mfn";
	$values = array();
	foreach ($rows as $i => $r) {
		$v = $r[$key] ?? "";
		$values[$i] = ($kind == "mfn") ? (int) $v : ($kind == "number" ? ($v == "" ? "" : (float) str_replace(",", ".", $v)) : clist_fold((string) $v));
	}
	uksort($values, function ($a, $b) use ($values, $desc, $kind) {
		$x = $values[$a];
		$y = $values[$b];
		if (($x === "") != ($y === "")) return $x === "" ? 1 : -1;
		$c = ($kind == "text" or $kind == "list" or $kind == "state") ? strnatcmp((string) $x, (string) $y) : ($x <=> $y);
		if ($c == 0) return $a <=> $b;
		return $desc ? -$c : $c;
	});
	$sorted = array();
	foreach (array_keys($values) as $i) $sorted[] = $rows[$i];
	return $sorted;
}
