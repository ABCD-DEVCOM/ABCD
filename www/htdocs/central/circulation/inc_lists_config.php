<?php
/**
 * Columns of the circulation lists, for the editor (adm_lists.php): fields that
 * can be chosen, check of the columns and files circ_list.tab.
 *
 * 2026-12-31 rogercgui Created.
 */
include_once(__DIR__ . "/inc_lists.php");

/**
 * Fields of the database (FDT) for a column: format => [text, kind].
 * The passwords are left out.
 */
function clist_fields(string $base): array
{
	global $db_path, $lang_db;
	$file = $db_path . $base . "/def/" . $_SESSION["lang"] . "/" . $base . ".fdt";
	if (!is_file($file)) $file = $db_path . $base . "/def/" . $lang_db . "/" . $base . ".fdt";
	$dates = array();
	foreach (clist_defaults($base)["columns"] as $c) {
		if ($c[1] == "date" and preg_match('/^v(\d+)$/', $c[2], $m)) $dates[] = $m[1];
	}
	$fields = array();
	$tag = $name = "";
	$subfields = array();
	foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : array() as $line) {
		$t = array_map("trim", explode("|", circ_search_utf8($line)));
		if (($t[0] ?? "") == "S" and count($subfields) > 0) {
			$letter = array_shift($subfields);
			if ($tag != "") $fields["v" . $tag . "^" . $letter] = array($tag . "^" . $letter . " " . $name . ": " . ($t[2] ?? ""), "text");
			continue;
		}
		$tag = "";
		$subfields = array();
		if (!ctype_digit($t[1] ?? "") or (int) $t[1] == 0) continue;
		if (($t[7] ?? "") == "P" or ($base == "users" and (int) $t[1] == 610)) continue;
		$tag = $t[1];
		$name = $t[2] ?? "";
		$subfields = preg_match('/^[a-z0-9]+$/i', $t[5] ?? "") ? str_split($t[5]) : array();
		$date = (($t[7] ?? "") == "ISO" or in_array($tag, $dates, true));
		$fields["v" . $tag] = array($tag . " " . $name, $date ? "date" : "text");
	}
	return $fields;
}

/** MFN of a record that can be read, to try a format; 0 = none among the first ones. */
function clist_sample(string $base): int
{
	for ($mfn = 1; $mfn <= 20; $mfn++) {
		if (count(clist_read($base, array("x" => "'x'"), "", $mfn, true)) == 1) return $mfn;
	}
	return 0;
}

/**
 * Columns sent by the form, in its order: col[n][key, on, label, kind, format].
 *
 * @return array [rows of the form, messages of what is wrong]
 */
function clist_config_request(string $base, $request): array
{
	$own = clist_defaults($base)["columns"];
	$rows = $errors = $used = array();
	$text = function ($v, int $max): string {
		return is_string($v) ? mb_substr(trim(preg_replace('/[\s\x00-\x1F|]+/u', ' ', circ_search_utf8($v))), 0, $max, "UTF-8") : "";
	};
	$sample = -1;
	foreach (is_array($request) ? array_slice($request, 0, 60) : array() as $c) {
		if (!is_array($c)) continue;
		$key = is_string($c["key"] ?? null) && preg_match('/^[a-z][a-z0-9_]{0,29}$/i', $c["key"]) ? $c["key"] : "";
		$row = array("key" => $key, "own" => isset($own[$key]), "on" => isset($c["on"]), "label" => $text($c["label"] ?? "", 80), "kind" => "", "format" => "");
		if ($row["own"]) {
			if (isset($used[$key])) continue;
		} else {
			$row["kind"] = in_array($c["kind"] ?? "", array("text", "list", "date", "number"), true) ? $c["kind"] : "text";
			$row["format"] = is_string($c["format"] ?? null) ? mb_substr(trim(preg_replace('/\s+/u', ' ', circ_search_utf8($c["format"]))), 0, 1000, "UTF-8") : "";
			if ($row["format"] == "" and $row["label"] == "") continue;
			// Name of a new column: from its field
			if ($key == "" or isset($used[$key])) {
				$name = preg_match('/^v\d+(\^[a-z0-9])?$/i', $row["format"]) ? str_replace("^", "", strtolower($row["format"])) : "col";
				for ($n = 1, $key = $name; isset($used[$key]) or isset($own[$key]); $n++) $key = $name . "_" . $n;
				$row["key"] = $key;
			}
			$title = $row["label"] != "" ? $row["label"] : $row["format"];
			if ($row["label"] == "") $errors[] = clist_t("clist_cfg_no_label", array("name" => $title));
			$good = clist_format_ok($row["format"]);
			if ($good) {
				if ($sample < 0) $sample = clist_sample($base);
				$format = circ_search_is_ansi($base) ? mb_convert_encoding($row["format"], "ISO-8859-1", "UTF-8") : $row["format"];
				if ($sample > 0) $good = count(clist_read($base, array("x" => $format), "", $sample, true)) == 1;
			}
			if (!$good) $errors[] = clist_t("clist_cfg_bad_format", array("name" => $title));
		}
		$used[$row["key"]] = true;
		$rows[] = $row;
	}
	if (count(array_filter(array_column($rows, "on"))) == 0) $errors[] = clist_t("clist_cfg_none");
	return array($rows, $errors);
}

/** Rows of the form for the columns in use; the hidden ones of ABCD at the end. */
function clist_config_rows(string $base): array
{
	$list = clist_definition($base);
	$rows = array();
	foreach ($list["columns"] + $list["own"] as $key => $c) {
		$own = isset($list["own"][$key]);
		$rows[] = array("key" => $own ? $key : substr($key, 2), "own" => $own, "on" => isset($list["columns"][$key]),
			"label" => $c[0], "kind" => $own ? "" : $c[1], "format" => $own ? "" : $c[2]);
	}
	return $rows;
}

/** Languages of the list: folders of <base>/pfts that are languages of ABCD. */
function clist_config_languages(string $base): array
{
	global $db_path;
	$languages = array((string) $_SESSION["lang"]);
	foreach ((array) glob($db_path . $base . "/pfts/*", GLOB_ONLYDIR) as $dir) {
		if (is_dir(__DIR__ . "/../lang/" . basename($dir))) $languages[] = basename($dir);
	}
	return array_unique($languages);
}

/**
 * Writes circ_list.tab. The columns and their order are the same in all the
 * languages; the labels are changed only in the language of the session.
 *
 * @return string[] files that could not be written
 */
function clist_config_save(string $base, array $rows): array
{
	global $db_path;
	$own = clist_defaults($base)["columns"];
	$failed = array();
	foreach (clist_config_languages($base) as $lang) {
		$file = $db_path . $base . "/pfts/" . $lang . "/circ_list.tab";
		$old = is_file($file) ? clist_read_file($file, $own) : array();
		$text = "";
		foreach ($rows as $r) {
			if (!$r["on"]) continue;
			$label = $r["label"];
			// Without a label the list uses the one of ABCD in that language
			if ($lang != $_SESSION["lang"]) $label = $old[($r["own"] ? "" : "c_") . $r["key"]][0] ?? ($r["own"] ? "" : $label);
			$text .= $r["key"] . "|" . $label . ($r["own"] ? "" : "|" . $r["kind"] . "|" . $r["format"]) . "\n";
		}
		// As the other files of the database, when the text fits
		$ansi = mb_convert_encoding($text, "ISO-8859-1", "UTF-8");
		if (mb_convert_encoding($ansi, "UTF-8", "ISO-8859-1") === $text) $text = $ansi;
		if (!is_dir(dirname($file))) @mkdir(dirname($file), 0755, true);
		if (@file_put_contents($file, $text, LOCK_EX) !== strlen($text)) $failed[] = $base . "/pfts/" . $lang . "/circ_list.tab";
	}
	return $failed;
}

/** Takes the files away: the list has the columns of ABCD again. */
function clist_config_reset(string $base): array
{
	global $db_path;
	$failed = array();
	foreach (clist_config_languages($base) as $lang) {
		$file = clist_columns_file($base, $lang);
		if ($file != "" and !@unlink($file)) $failed[] = $base . "/pfts/" . $lang . "/circ_list.tab";
	}
	return $failed;
}
