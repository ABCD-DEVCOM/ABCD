<?php
/**
 * Reserves of titles in the circulation (reserve database).
 *
 * Fields of the reserve database: v1 status (0 waiting, 3 assigned),
 * v10 user, v12 type of user, v15 database, v20 control number,
 * v30/v31 date and time of the reserve, v32 operator, v40 wait until,
 * v60 date of the assignment, v130 cancelled, v200 loaned.
 * Index: CU_<user>, CN_<database>_<control number>, ST_<status>.
 *
 * Used by reserve_add.php (reserve from the loan panel) and
 * item_search.php (queue of the titles found).
 *
 * 2026-12-21 rogercgui Created (from reservar_ex.php).
 */
include_once(__DIR__ . "/inc_search.php");

/** Catalog databases whose titles can be reserved: the same as the loans. */
function circ_reserve_catalogs(): array
{
	return array_map("strtolower", circ_search_catalogs());
}

/** Is a reserve line (see the formats below) still active? */
function circ_reserve_active(array $v, string $today): bool
{
	// v130 cancelled, v200 loaned, v40 wait until passed
	if (trim($v[0] ?? "") != "" or trim($v[1] ?? "") != "") return false;
	if (trim($v[2] ?? "") != "" and trim($v[2]) < $today) return false;
	return true;
}

/**
 * Users in the queue of titles, in the order of the reserves.
 *
 * @param string[] $titles "db|cn"
 * @return array "db|cn" => list of user codes
 */
function circ_reserve_queues(array $titles): array
{
	$queue = array();
	$keys = array();
	foreach ($titles as $t) {
		list($base, $cn) = explode("|", $t, 2);
		$keys[] = "CN_" . circ_search_term($base, "reserve") . "_" . circ_search_term($cn, "reserve");
	}
	if (count($keys) == 0) return $queue;
	$today = date("Ymd");
	$rows = array();
	$expr = "(" . implode(" + ", array_unique($keys)) . ") * (ST_0 + ST_3)";
	$pft = "v130,'|',v200,'|',v40,'|',v15,'|',v20,'|',v10,'|',v30,v31,'|'/";
	foreach (circ_search_run("reserve", $expr, $pft, 1000) as $line) {
		$v = explode("|", $line);
		if (!circ_reserve_active($v, $today)) continue;
		$rows[strtolower(trim($v[3])) . "|" . trim($v[4])][] = array(trim($v[6] ?? ""), trim($v[5] ?? ""));
	}
	foreach ($rows as $key => $list) {
		sort($list);
		$queue[$key] = array_map(function ($r) {
			return $r[1];
		}, $list);
	}
	return $queue;
}

/** Users in the queue of one title. */
function circ_reserve_queue(string $base, string $cn): array
{
	return circ_reserve_queues(array($base . "|" . $cn))[$base . "|" . $cn] ?? array();
}

/**
 * Active reserves of a user.
 *
 * @return array ["titles" => ["db|cn" => date], "total" => n]
 */
function circ_reserve_user_reservations(string $user): array
{
	$out = array("titles" => array(), "total" => 0);
	$today = date("Ymd");
	$expr = "CU_" . circ_search_term($user, "reserve") . " * (ST_0 + ST_3)";
	$pft = "v130,'|',v200,'|',v40,'|',v15,'|',v20,'|',v30,'|'/";
	foreach (circ_search_run("reserve", $expr, $pft, 1000) as $line) {
		$v = explode("|", $line);
		if (!circ_reserve_active($v, $today)) continue;
		$out["total"]++;
		$out["titles"][strtolower(trim($v[3])) . "|" . trim($v[4])] = trim($v[5] ?? "");
	}
	return $out;
}

/** Number of reserves of a type of user: typeofusers.tab, 4th column (default 3). */
function circ_reserve_limit(string $type_user): int
{
	global $db_path, $lang_db;
	$file = $db_path . "circulation/def/" . $_SESSION["lang"] . "/typeofusers.tab";
	if (!is_file($file)) $file = $db_path . "circulation/def/" . $lang_db . "/typeofusers.tab";
	if (is_file($file)) {
		foreach (file($file) as $line) {
			$t = explode("|", trim($line) . "||||");
			if (strtoupper(trim($t[0])) == strtoupper($type_user) and trim($t[3]) != "") return (int) $t[3];
		}
	}
	return 3;
}

/**
 * Copies of a title in the loan source and their types of object.
 *
 * @return array ["copies" => n, "types" => [type, ...], "blocked" => pft_reserve.pft said NO]
 */
function circ_reserve_title(string $base, string $cn): array
{
	global $db_path;
	$out = array("copies" => 0, "types" => array());
	if (!is_file($db_path . "loans.dat")) {
		// loanobjects: one record per title, v959^i inventory, v959^o type of object
		$expr = "CN_" . circ_search_term($base, "loanobjects") . "_" . circ_search_term($cn, "loanobjects");
		foreach (circ_search_run("loanobjects", $expr, "(v959^i,'|',v959^o,'|'/)", 10) as $line) {
			$v = explode("|", $line);
			if (trim($v[0]) == "") continue;
			$out["copies"]++;
			$out["types"][] = trim($v[1] ?? "");
		}
	} else {
		$pref_nc = circ_search_conf($base, "NC", "CN_");
		$pft_inv = trim(LeerPft("loans_inventorynumber.pft", $base));
		if ($pft_inv == "") return $out;
		if (preg_match('/^v\d+(\^\w)?$/i', $pft_inv)) $pft_inv = "(" . $pft_inv . ",'~')";
		else $pft_inv = "replace(s(" . $pft_inv . "),'|',' ')";
		$pft = $pft_inv . ",'|'," . circ_search_pft("loans_typeofobject.pft", $base, "''") . ",'|'/";
		foreach (circ_search_run($base, $pref_nc . circ_search_term($cn, $base), $pft, 10) as $line) {
			$v = explode("|", $line);
			foreach (preg_split('/[~\r\n]+/', $v[0]) as $inv) {
				if (trim($inv) == "") continue;
				$out["copies"]++;
				$out["types"][] = trim($v[1] ?? "");
			}
		}
	}
	$out["types"] = array_values(array_unique($out["types"]));
	// pft_reserve.pft of the database (databases_configure.php): "NO" blocks the reserve
	$out["blocked"] = false;
	$pft_reserve = trim(LeerPft("pft_reserve.pft", $base));
	if ($out["copies"] > 0 and $pft_reserve != "") {
		$pref_nc = circ_search_conf($base, "NC", "CN_");
		$pft = "replace(s(" . $pft_reserve . "),'|',' '),'|'/";
		foreach (circ_search_run($base, $pref_nc . circ_search_term($cn, $base), $pft, 1) as $line) {
			if (strtoupper(trim(explode("|", $line)[0])) == "NO") $out["blocked"] = true;
		}
	}
	return $out;
}

/**
 * Loan policy (typeofitems.tab, read by loanobjects_read.php in $politica):
 * the 12th column (index 11) says whether the type of object can be reserved
 * by the type of user. Libraries that never filled that column keep
 * reserving every title.
 */
function circ_reserve_policy_allows(array $types, string $type_user): bool
{
	global $politica;
	if (!isset($politica) or !is_array($politica)) return true;
	$used = false;
	foreach ($politica as $users) {
		foreach ($users as $line) {
			if (trim(explode("|", $line)[11] ?? "") == "Y") $used = true;
		}
	}
	if (!$used) return true;
	foreach ($types as $type) {
		$line = $politica[strtoupper($type)][strtoupper($type_user)] ?? "";
		if (trim(explode("|", $line)[11] ?? "") == "Y") return true;
	}
	return false;
}

/** Creates the reserve record (and the log of the transactions, when the library keeps it). */
function circ_reserve_create(string $user, string $type_user, string $base, string $cn): bool
{
	global $db_path, $Wxis, $wxisUrl, $xWxis, $arrHttp;
	$login = $_SESSION["login"];
	$clean = function ($s) {
		return str_replace(array("<", ">"), "", $s);
	};
	$ValorCapturado = "<1 0>0</1>";
	$ValorCapturado .= "<10 0>" . $clean($user) . "</10>";
	$ValorCapturado .= "<12 0>" . $clean($type_user) . "</12>";
	$ValorCapturado .= "<15 0>" . $clean($base) . "</15>";
	$ValorCapturado .= "<20 0>" . $clean($cn) . "</20>";
	$ValorCapturado .= "<30 0>" . date("Ymd") . "</30>";
	$ValorCapturado .= "<31 0>" . date("H:i:s") . "</31>";
	$ValorCapturado .= "<32 0>" . $clean($login) . "</32>";
	$IsisScript = $xWxis . "crear_registro.xis";
	$Pft = "v10'|'v15'|'v20/";
	$query = "&base=reserve&cipar=" . abcd_par_path("reserve") . "&login=" . urlencode($login) . "&Pft=" . urlencode($Pft) . "&ValorCapturado=" . urlencode($ValorCapturado);
	if (file_exists($db_path . "logtrans/data/logtrans.mst") and function_exists("GrabarLog")) {
		$datos_trans = array("BD" => $base, "NUM_CONTROL" => $cn, "CODIGO_USUARIO" => $user, "TIPO_USUARIO" => $type_user);
		$query .= "&logtrans=" . GrabarLog("D", $datos_trans, $Wxis, $xWxis, $wxisUrl, $db_path, "RETORNAR");
	}
	$contenido = array();
	include("../common/wxis_llamar.php");
	foreach ($contenido as $line) {
		if (strpos($line, $cn) !== false) return true;
	}
	return false;
}
