<?php
/**
 * Helpers of the circulation searches (item_search.php, reserve_add.php):
 * WXIS searches with an inline format, terms in the charset of the
 * database, prefixes and formats of the loans folder of a catalog.
 *
 * 2026-12-21 rogercgui Created (moved from item_search.php).
 */
include_once(__DIR__ . "/leer_pft.php");

/** Is the database ANSI (dr_path.def UNICODE=0 or missing)? */
function circ_search_is_ansi(string $base): bool
{
	global $db_path, $def;
	$u = $def["UNICODE"] ?? "0";
	$file = $db_path . $base . "/dr_path.def";
	if (is_file($file)) {
		$d = parse_ini_file($file);
		if (isset($d["UNICODE"])) $u = $d["UNICODE"];
	}
	return !($u == "1" or strtolower((string) $u) == "utf8" or strtolower((string) $u) == "utf-8");
}

/** Text from the database to UTF-8 (JSON). */
function circ_search_utf8(string $s): string
{
	return mb_check_encoding($s, "UTF-8") ? $s : mb_convert_encoding($s, "UTF-8", "ISO-8859-1");
}

/** Search term in the charset of the database, uppercase, without characters of the search language. */
function circ_search_term(string $term, string $base): string
{
	$term = mb_strtoupper(trim(preg_replace('/[\s"$*+()^]+/u', ' ', $term)), "UTF-8");
	if (circ_search_is_ansi($base)) $term = mb_convert_encoding($term, "ISO-8859-1", "UTF-8");
	return $term;
}

/**
 * Runs a search with an inline format; one output line per record.
 *
 * @return string[]
 */
function circ_search_run(string $base, string $expression, string $pft, int $count = 20): array
{
	global $db_path, $xWxis, $Wxis, $wxisUrl, $arrHttp;
	$GLOBALS["circ_search_calls"] = ($GLOBALS["circ_search_calls"] ?? 0) + 1;
	$IsisScript = $xWxis . "cipres_usuario.xis";
	$query = "&base=" . urlencode($base) . "&cipar=" . urlencode(abcd_par_path($base))
		. "&Expresion=" . urlencode($expression) . "&from=1&to=" . $count . "&Pft=" . urlencode($pft);
	$contenido = array();
	include(__DIR__ . "/../common/wxis_llamar.php");
	$out = array();
	foreach ($contenido as $line) {
		$line = trim($line);
		if ($line != "" and strpos($line, "|") !== false) $out[] = $line;
	}
	return $out;
}

/** Prefix of a loans_conf.tab key (IN, NC) of a catalog database. */
function circ_search_conf(string $base, string $key, string $default): string
{
	global $db_path, $lang_db;
	$file = $db_path . $base . "/loans/" . $_SESSION["lang"] . "/loans_conf.tab";
	if (!is_file($file)) $file = $db_path . $base . "/loans/" . $lang_db . "/loans_conf.tab";
	if (is_file($file)) {
		foreach (file($file) as $line) {
			$line = trim($line);
			$ix = strpos($line, " ");
			if ($ix !== false and trim(substr($line, 0, $ix)) == $key) return trim(substr($line, $ix));
		}
	}
	return $default;
}

/** Format of a loans/*.pft of a database as one line, without "|". */
function circ_search_pft(string $name, string $base, string $default): string
{
	$pft = trim(LeerPft($name, $base));
	if ($pft == "") $pft = $default;
	return "replace(s(" . $pft . "),'|',' ')";
}

/**
 * Copies on loan: TR_P_<inventory> in trans, one search for all of them.
 *
 * @return array inventory (uppercase) => code of the user
 */
function circ_search_on_loan(array $inventories): array
{
	$on_loan = array();
	$keys = array();
	foreach (array_unique($inventories) as $inv) $keys[] = "TR_P_" . circ_search_term($inv, "trans");
	if (count($keys) == 0) return $on_loan;
	foreach (circ_search_run("trans", implode(" + ", $keys), "v10,'|',v20,'|'/", 500) as $line) {
		$v = explode("|", $line);
		$inv = trim($v[0]);
		if ($inv != "") $on_loan[mb_strtoupper(circ_search_utf8($inv), "UTF-8")] = trim($v[1] ?? "");
	}
	return $on_loan;
}

/**
 * Catalog databases of the loans: loans.dat or, without it, the databases
 * of bases.dat that have a loans folder (copies in loanobjects).
 */
function circ_search_catalogs(string $selected = ""): array
{
	global $db_path;
	$list = array();
	if (is_file($db_path . "loans.dat")) {
		foreach (file($db_path . "loans.dat") as $line) {
			$v = explode("|", trim($line));
			if ($v[0] != "") $list[] = $v[0];
		}
	} elseif (is_file($db_path . "bases.dat")) {
		foreach (file($db_path . "bases.dat") as $line) {
			$v = explode("|", trim($line));
			// users also has a loans folder (formats of the borrowers)
			if ($v[0] != "" and !in_array(strtolower($v[0]), array("users", "trans", "reserve", "suspml", "loanobjects", "copies"), true)
				and is_dir($db_path . $v[0] . "/loans")) $list[] = $v[0];
		}
	}
	if ($selected != "" and in_array($selected, $list, true)) return array($selected);
	return array_values(array_filter($list, function ($b) {
		return circ_valid_name($b);
	}));
}
