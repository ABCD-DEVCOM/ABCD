<?php
/**
 * Search of copies (inventory numbers) and users for the loan form.
 * Returns JSON for the search box of inc_form_loan.php (loan_search.js),
 * which replaces the pop-up index (capturaclaves.php) in the loan.
 *
 *   item_search.php?type=item&q=<inventory or words of the title>[&db=<base>]
 *   item_search.php?type=user&q=<code or beginning of the name>
 *
 * Copies:
 *  - without loans.dat the copies are in loanobjects (v1 control number,
 *    v10 database, v959^i inventory; index IN_ and CN_<DB>_<number>);
 *  - with loans.dat the inventory numbers are in the catalog databases
 *    (prefix IN of <db>/loans/<lang>/loans_conf.tab, loans_inventorynumber.pft).
 * Words of the title are searched with the TW_ index of the catalog.
 * A copy with a TR_P_<inventory> transaction is on loan.
 *
 * 2026-12-21 rogercgui Created.
 */
session_start();
include_once("inc_access.php");
circ_access(array("CIRC_LOAN"));
include("../common/get_post.php");
include("../config.php");
include("leer_pft.php");

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$type = ($arrHttp["type"] ?? "item") == "user" ? "user" : "item";
$q = trim((string) ($arrHttp["q"] ?? ""));
$max = 20;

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
	include("../common/wxis_llamar.php");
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

/** Copies on loan: TR_P_<inventory> in trans, one search for all of them. */
function circ_search_on_loan(array $inventories): array
{
	$on_loan = array();
	$keys = array();
	foreach (array_unique($inventories) as $inv) $keys[] = "TR_P_" . circ_search_term($inv, "trans");
	if (count($keys) == 0) return $on_loan;
	foreach (circ_search_run("trans", implode(" + ", $keys), "v10,'|'/", 200) as $line) {
		$inv = trim(explode("|", $line)[0]);
		if ($inv != "") $on_loan[mb_strtoupper(circ_search_utf8($inv), "UTF-8")] = true;
	}
	return $on_loan;
}

/** Catalog databases where titles are searched. */
function circ_search_catalogs(string $selected): array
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
			if ($v[0] != "" and is_dir($db_path . $v[0] . "/loans")) $list[] = $v[0];
		}
	}
	if ($selected != "" and in_array($selected, $list, true)) return array($selected);
	return array_values(array_filter($list, function ($b) {
		return circ_valid_name($b);
	}));
}

$result = array("type" => $type, "q" => $q, "items" => array());
if (mb_strlen($q, "UTF-8") < 1) {
	echo json_encode($result);
	exit;
}

if ($type == "user") {
	// loans_uskey.tab: 1st line prefix of the code, 2nd prefix of the name, 3rd format of the name
	$t = explode("\n", LeerPft("loans_uskey.tab", "users"));
	$pref_code = trim($t[0] ?? "") ?: "CO_";
	$pref_name = trim($t[1] ?? "") ?: "NO_";
	$fmt_name = trim($t[2] ?? "") ?: "v30";
	$fmt_code = trim(LeerPft("loans_uskey.pft", "users")) ?: "v20";
	$pft = "replace(s(" . $fmt_code . "),'|',' '),'|',replace(s(" . $fmt_name . "),'|',' '),'|',v10^*/";
	$term = circ_search_term($q, "users");
	$seen = array();
	foreach (array($pref_code . $term . "$ + " . $pref_name . $term . "$") as $expression) {
		foreach (circ_search_run("users", $expression, $pft, $max) as $line) {
			$v = explode("|", $line);
			$code = trim($v[0]);
			if ($code == "" or isset($seen[$code])) continue;
			$seen[$code] = true;
			$result["items"][] = array("code" => circ_search_utf8($code), "name" => circ_search_utf8(trim($v[1] ?? "")), "usertype" => circ_search_utf8(trim($v[2] ?? "")));
			if (count($result["items"]) >= $max) break 2;
		}
	}
	echo json_encode($result);
	exit;
}

// Copies
$selected = (string) ($arrHttp["db"] ?? "");
if (!circ_valid_name($selected)) $selected = "";
$catalogs = circ_search_catalogs($selected);
$copies = array();   // inventory => [db, title]
$with_loans_dat = is_file($db_path . "loans.dat");
// Words of the title: TW_ word * TW_ word$ (last word truncated)
$words = preg_split('/\s+/u', trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $q)));
$words = array_values(array_filter($words, function ($w) {
	return $w !== "";
}));
$looks_like_number = preg_match('/^[\p{L}\p{N}._\/-]+$/u', $q) === 1 && preg_match('/\d/', $q) === 1;

if (!$with_loans_dat) {
	// Copies in loanobjects
	$pft_lo = "v10,'|',v1,'|',(v959^i,'~')/";
	$found = array();   // "db|cn" => inventories
	$titles = array();  // "db|cn" => title
	if ($looks_like_number) {
		foreach (circ_search_run("loanobjects", "IN_" . circ_search_term($q, "loanobjects") . "$", $pft_lo, $max) as $line) {
			$v = explode("|", $line);
			foreach (explode("~", $v[2] ?? "") as $inv) {
				$inv = trim($inv);
				if ($inv != "" and stripos($inv, $q) === 0) $found[strtolower($v[0]) . "|" . $v[1]][] = $inv;
			}
		}
	}
	// A number searches the inventory; words of the title only when it found nothing
	if (count($words) > 0 and count($found) == 0) {
		$keys = array();
		foreach ($catalogs as $base) {
			$expr = array();
			foreach ($words as $i => $w) $expr[] = "TW_" . circ_search_term($w, $base) . ($i == count($words) - 1 ? "$" : "");
			$pft = circ_search_pft("loans_cn.pft", $base, "v1") . ",'|'," . circ_search_pft("loans_display.pft", $base, "v245^a") . "/";
			foreach (circ_search_run($base, implode(" * ", $expr), $pft, $max) as $line) {
				$v = explode("|", $line, 2);
				$cn = trim($v[0]);
				if ($cn == "") continue;
				$titles[$base . "|" . $cn] = trim($v[1] ?? "");
				$keys[] = "CN_" . circ_search_term($base, "loanobjects") . "_" . circ_search_term($cn, "loanobjects");
			}
			if (count($titles) >= $max) break;
		}
		// Copies of all the records found, in one search
		if (count($keys) > 0) {
			foreach (circ_search_run("loanobjects", implode(" + ", array_unique($keys)), $pft_lo, 100) as $line) {
				$v = explode("|", $line);
				foreach (explode("~", $v[2] ?? "") as $inv) {
					$inv = trim($inv);
					if ($inv != "") $found[strtolower($v[0]) . "|" . $v[1]][] = $inv;
				}
			}
		}
	}
	// Titles of the copies found by inventory number: one search per database
	$missing = array();
	foreach ($found as $key => $invs) {
		if (!isset($titles[$key])) {
			list($base, $cn) = explode("|", $key, 2);
			if (circ_valid_name($base) and is_dir($db_path . $base)) $missing[$base][] = $cn;
		}
	}
	foreach ($missing as $base => $cns) {
		$pref_nc = circ_search_conf($base, "NC", "CN_");
		$expr = array();
		foreach (array_unique($cns) as $cn) $expr[] = $pref_nc . circ_search_term($cn, $base);
		$pft = circ_search_pft("loans_cn.pft", $base, "v1") . ",'|'," . circ_search_pft("loans_display.pft", $base, "v245^a") . "/";
		foreach (circ_search_run($base, implode(" + ", $expr), $pft, 100) as $line) {
			$v = explode("|", $line, 2);
			$titles[$base . "|" . trim($v[0])] = trim($v[1] ?? "");
		}
	}
	foreach ($found as $key => $invs) {
		$base = explode("|", $key, 2)[0];
		foreach (array_unique($invs) as $inv) $copies[$inv] = array($base, $titles[$key] ?? "");
	}
} else {
	// Inventory numbers in the catalog databases
	foreach ($catalogs as $base) {
		$pref_in = circ_search_conf($base, "IN", "IN_");
		$pft_inv = trim(LeerPft("loans_inventorynumber.pft", $base));
		if ($pft_inv == "") continue;
		if (preg_match('/^v\d+(\^\w)?$/i', $pft_inv)) $pft_inv = "(" . $pft_inv . ",'~')";
		else $pft_inv = "replace(s(" . $pft_inv . "),'|',' ')";
		$pft = $pft_inv . ",'|'," . circ_search_pft("loans_display.pft", $base, "v245^a") . "/";
		$add = function ($expression, $by_number) use ($base, $pft, $q, $max, &$copies) {
			foreach (circ_search_run($base, $expression, $pft, $max) as $line) {
				$v = explode("|", $line, 2);
				foreach (preg_split('/[~\r\n]+/', $v[0]) as $inv) {
					$inv = trim($inv);
					if ($inv == "") continue;
					// Searching by number: only the copies with that number
					if ($by_number and stripos($inv, $q) !== 0) continue;
					$copies[$inv] = array($base, trim($v[1] ?? ""));
				}
				if (count($copies) >= $max) return;
			}
		};
		$before = count($copies);
		if ($looks_like_number) $add($pref_in . circ_search_term($q, $base) . "$", true);
		// Words of the title only when the number found nothing
		if (count($words) > 0 and count($copies) == $before) {
			$expr = array();
			foreach ($words as $i => $w) $expr[] = "TW_" . circ_search_term($w, $base) . ($i == count($words) - 1 ? "$" : "");
			$add(implode(" * ", $expr), false);
		}
		if (count($copies) >= $max) break;
	}
}

// Exact inventory number first, then natural order
$exact = mb_strtoupper($q, "UTF-8");
uksort($copies, function ($a, $b) use ($exact) {
	$ea = mb_strtoupper((string) $a, "UTF-8") == $exact ? 0 : 1;
	$eb = mb_strtoupper((string) $b, "UTF-8") == $exact ? 0 : 1;
	if ($ea != $eb) return $ea - $eb;
	return strnatcasecmp((string) $a, (string) $b);
});
$copies = array_slice($copies, 0, $max, true);
$on_loan = circ_search_on_loan(array_map("strval", array_keys($copies)));
$result["calls"] = $GLOBALS["circ_search_calls"] ?? 0;
foreach ($copies as $inv => $c) {
	$inv = (string) $inv;
	$result["items"][] = array(
		"inventory" => circ_search_utf8($inv),
		"db" => $c[0],
		"title" => circ_search_utf8(strip_tags($c[1])),
		"on_loan" => isset($on_loan[mb_strtoupper(circ_search_utf8($inv), "UTF-8")]),
	);
}
echo json_encode($result);
