<?php
/**
 * Search of copies (inventory numbers) and users for the loan form.
 * Returns JSON for the search box of inc_form_loan.php (loan_search.js),
 * which replaces the pop-up index (capturaclaves.php) in the loan.
 *
 *   item_search.php?type=item&q=<inventory or words of the title>[&db=<base>]
 *   item_search.php?type=user&q=<code or beginning of the name>
 *   item_search.php?type=title&q=<inventory or words>[&user=<code>]
 *     titles that have copies in the loan source, for the reserve and the
 *     situation of the copies: copies, copies on loan, reserves waiting
 *     and, with user, whether the user already reserved or has a copy.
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
 * 2026-12-21 rogercgui Titles (type=title) for the reserve and the situation of the copies.
 */
session_start();
include_once("inc_access.php");
$type = $_REQUEST["type"] ?? "item";
$type = in_array($type, array("user", "title"), true) ? $type : "item";
// Titles: any circulation permission (reserve, situation of the copies)
circ_access($type == "title" ? array() : array("CIRC_LOAN"));
include("../common/get_post.php");
include("../config.php");
include_once("leer_pft.php");
include_once("inc_search.php");
include_once("inc_reserve.php");

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$q = trim((string) ($arrHttp["q"] ?? ""));
$max = 20;
// Titles: more copies are read, they are grouped by title afterwards
$max_copies = $type == "title" ? 100 : $max;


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
$copies = array();   // inventory => [db, title, control number]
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
		foreach (circ_search_run("loanobjects", "IN_" . circ_search_term($q, "loanobjects") . "$", $pft_lo, $max_copies) as $line) {
			$v = explode("|", $line);
			foreach (explode("~", $v[2] ?? "") as $inv) {
				$inv = trim($inv);
				// Titles keep all the copies of the record
				if ($inv != "" and ($type == "title" or stripos($inv, $q) === 0)) $found[strtolower($v[0]) . "|" . $v[1]][] = $inv;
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
			foreach (circ_search_run($base, implode(" * ", $expr), $pft, $max_copies) as $line) {
				$v = explode("|", $line, 2);
				$cn = trim($v[0]);
				if ($cn == "") continue;
				$titles[$base . "|" . $cn] = trim($v[1] ?? "");
				$keys[] = "CN_" . circ_search_term($base, "loanobjects") . "_" . circ_search_term($cn, "loanobjects");
			}
			if (count($titles) >= $max_copies) break;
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
		list($base, $cn) = explode("|", $key, 2);
		foreach (array_unique($invs) as $inv) $copies[$inv] = array($base, $titles[$key] ?? "", $cn);
	}
} else {
	// Inventory numbers in the catalog databases
	foreach ($catalogs as $base) {
		$pref_in = circ_search_conf($base, "IN", "IN_");
		$pft_inv = trim(LeerPft("loans_inventorynumber.pft", $base));
		if ($pft_inv == "") continue;
		if (preg_match('/^v\d+(\^\w)?$/i', $pft_inv)) $pft_inv = "(" . $pft_inv . ",'~')";
		else $pft_inv = "replace(s(" . $pft_inv . "),'|',' ')";
		$pft = circ_search_pft("loans_cn.pft", $base, "v1") . ",'|'," . $pft_inv . ",'|'," . circ_search_pft("loans_display.pft", $base, "v245^a") . "/";
		$add = function ($expression, $by_number) use ($base, $pft, $q, $max_copies, $type, &$copies) {
			foreach (circ_search_run($base, $expression, $pft, $max_copies) as $line) {
				$v = explode("|", $line, 3);
				foreach (preg_split('/[~\r\n]+/', $v[1] ?? "") as $inv) {
					$inv = trim($inv);
					if ($inv == "") continue;
					// Searching by number: only the copies with that number
					if ($by_number and $type != "title" and stripos($inv, $q) !== 0) continue;
					$copies[$inv] = array($base, trim($v[2] ?? ""), trim($v[0]));
				}
				if (count($copies) >= $max_copies) return;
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
		if (count($copies) >= $max_copies) break;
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
$copies = array_slice($copies, 0, $max_copies, true);
$on_loan = circ_search_on_loan(array_map("strval", array_keys($copies)));

if ($type == "title") {
	// One line per title (database + control number) with its copies
	$user = trim((string) ($arrHttp["user"] ?? ""));
	$titles = array();
	foreach ($copies as $inv => $c) {
		$key = $c[0] . "|" . $c[2];
		if ($c[2] == "") continue;
		if (!isset($titles[$key])) {
			if (count($titles) >= $max) continue;
			$titles[$key] = array("db" => $c[0], "cn" => circ_search_utf8($c[2]), "title" => circ_search_utf8(strip_tags($c[1])),
				"copies" => 0, "on_loan" => 0, "queue" => 0, "user_reserved" => false, "user_loan" => false);
		}
		$borrower = $on_loan[mb_strtoupper(circ_search_utf8((string) $inv), "UTF-8")] ?? null;
		$titles[$key]["copies"]++;
		if ($borrower !== null) {
			$titles[$key]["on_loan"]++;
			if ($user != "" and strcasecmp($borrower, $user) == 0) $titles[$key]["user_loan"] = true;
		}
	}
	foreach (circ_reserve_queues(array_keys($titles)) as $key => $users) {
		if (!isset($titles[$key])) continue;
		$titles[$key]["queue"] = count($users);
		foreach ($users as $u) {
			if ($user != "" and strcasecmp($u, $user) == 0) $titles[$key]["user_reserved"] = true;
		}
	}
	$result["items"] = array_values($titles);
	$result["calls"] = $GLOBALS["circ_search_calls"] ?? 0;
	echo json_encode($result);
	exit;
}

$copies = array_slice($copies, 0, $max, true);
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
