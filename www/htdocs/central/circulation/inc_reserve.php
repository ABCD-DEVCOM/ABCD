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
 * Used by reserve_add.php (reserve from the loan panel), item_search.php
 * (queue of the titles found) and the user area of the OPAC (opac/myabcd),
 * so a reserve follows the same rules wherever it is made.
 *
 * 2026-12-21 rogercgui Created (from reservar_ex.php).
 * 2026-12-21 rogercgui Pickup deadline: expired assigned reserves are cancelled and the title
 *            goes to the next reader (circ_reserve_expire, circ_reserve_housekeeping);
 *            notice e-mail of an assigned reserve (circ_reserve_notice).
 * 2026-12-21 rogercgui Checks of the user and of the title shared with the OPAC
 *            (circ_reserve_user_state, circ_reserve_check), cancel, list of a user.
 * 2026-12-21 rogercgui Hooks for loan plugins: filter circulation_reserve_check and the
 *            events circulation_reserve_created/_cancelled/_assigned/_expired.
 * 2026-12-21 rogercgui Cancelling a reserve whose copy was already set aside passes the
 *            copy to the next reader of the queue.
 * 2026-12-22 rogercgui Only one circ_reserve_expire() at a time, and it tells the e-mails sent.
 *
 * Hooks (central/common/hooks.php), for plugins that keep loans elsewhere
 * (for example a relational database):
 *   filter circulation_reserve_check ($error, $context): "" allows the reserve,
 *          a message key blocks it; context user, state, base, cn, opac.
 *   events circulation_reserve_created  (user, user_type, base, cn, operator)
 *          circulation_reserve_cancelled (mfn, user, operator)
 *          circulation_reserve_assigned  (mfn, base, cn, until, operator)
 *          circulation_reserve_expired   (mfn, base, cn, operator)
 */
include_once(__DIR__ . "/inc_access.php");
include_once(__DIR__ . "/inc_search.php");

/** Fires an event hook of the reserves, when the hook system is loaded. */
function circ_reserve_event(string $hook, array $context): void
{
	if (function_exists("abcd_do_action")) abcd_do_action($hook, $context);
}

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

/** Loan policy (typeofitems.tab): [type of object][type of user] => line. */
function circ_reserve_policy(): array
{
	global $politica, $db_path, $lang_db;
	if (isset($politica) and is_array($politica)) return $politica;
	$out = array();
	$file = $db_path . "circulation/def/" . $_SESSION["lang"] . "/typeofitems.tab";
	if (!is_file($file)) $file = $db_path . "circulation/def/" . $lang_db . "/typeofitems.tab";
	if (is_file($file)) {
		foreach (file($file) as $line) {
			$t = explode("|", trim($line));
			if (trim($line) != "" and isset($t[1])) $out[strtoupper(trim($t[0]))][strtoupper(trim($t[1]))] = trim($line);
		}
	}
	return $out;
}

/**
 * Loan policy: the 12th column (index 11) says whether the type of object
 * can be reserved by the type of user. In Central, libraries that never
 * filled that column keep reserving every title; the OPAC ($required)
 * always needs a "Y".
 */
function circ_reserve_policy_allows(array $types, string $type_user, bool $required = false): bool
{
	$policy = circ_reserve_policy();
	$used = $required;
	foreach ($policy as $users) {
		foreach ($users as $line) {
			if (trim(explode("|", $line)[11] ?? "") == "Y") $used = true;
		}
	}
	if (!$used) return true;
	foreach ($types as $type) {
		$line = $policy[strtoupper($type)][strtoupper($type_user)] ?? "";
		if (trim(explode("|", $line)[11] ?? "") == "Y") return true;
	}
	return false;
}

/**
 * State of a user for a reserve, read from users, suspml and trans
 * (formats of users/loans: loans_uskey.tab, loans_ustype.pft, loans_usvig.pft).
 *
 * @return array|null null when the user does not exist, else
 *   ["type", "expiry", "suspensions", "fines", "overdue", "loans" => ["db|cn" => true]]
 */
function circ_reserve_user_state(string $user): ?array
{
	$user = trim($user);
	if ($user == "" or preg_match('/[\s"$*+()^|<>]/', $user)) return null;
	$uskey = trim(explode("\n", LeerPft("loans_uskey.tab", "users"))[0]);
	if ($uskey == "") $uskey = "CO_";
	$pft = circ_search_pft("loans_ustype.pft", "users", "v10") . ",'|'," . circ_search_pft("loans_usvig.pft", "users", "''") . ",'|'/";
	$rows = circ_search_run("users", $uskey . circ_search_term($user, "users"), $pft, 1);
	if (count($rows) == 0) return null;
	$u = explode("|", $rows[0]);
	$state = array("type" => strtoupper(trim($u[0])), "expiry" => trim($u[1] ?? ""), "suspensions" => 0, "fines" => 0, "overdue" => 0, "loans" => array());
	$today = date("Ymd");
	// suspml: TR_<S|M>_<user> only for the active ones (v10 = 0); a suspension ends at v60
	$term = circ_search_term($user, "suspml");
	foreach (circ_search_run("suspml", "TR_S_" . $term . " + TR_M_" . $term, "v1,'|',v60,'|'/", 500) as $line) {
		$v = explode("|", $line);
		if (trim($v[0]) == "S" and substr(trim($v[1]), 0, 8) >= $today) $state["suspensions"]++;
		if (trim($v[0]) == "M") $state["fines"]++;
	}
	// trans: active loans (v40 due date, v95 control number, v98 database)
	foreach (circ_search_run("trans", "TRU_P_" . circ_search_term($user, "trans"), "v40,'|',v98,'|',v95,'|'/", 500) as $line) {
		$v = explode("|", $line);
		$due = substr(trim($v[0]), 0, 8);
		if ($due != "" and $due < $today) $state["overdue"]++;
		$state["loans"][strtolower(trim($v[1] ?? "")) . "|" . trim($v[2] ?? "")] = true;
	}
	return $state;
}

/**
 * Checks of a reserve, the same in Central and in the OPAC.
 *
 * @param array $state circ_reserve_user_state() of the user
 * @param bool  $opac  the policy must allow the reserve explicitly (column 12 = Y)
 * @return string "" when the title can be reserved, else the key of the message (prestamo.tab)
 */
function circ_reserve_check(string $user, array $state, string $base, string $cn, bool $opac = false): string
{
	$error = circ_reserve_check_rules($user, $state, $base, $cn, $opac);
	// Loan plugins may block a reserve, or allow one that the rules of ABCD refuse
	if (function_exists("abcd_run_hook")) {
		$error = (string) abcd_run_hook("circulation_reserve_check", $error,
			array("user" => $user, "state" => $state, "base" => $base, "cn" => $cn, "opac" => $opac));
	}
	return $error;
}

/** Rules of ABCD for a reserve (circ_reserve_check() without the hook). */
function circ_reserve_check_rules(string $user, array $state, string $base, string $cn, bool $opac): string
{
	if ($state["suspensions"] > 0 or $state["fines"] > 0) return "pending_sanctions";
	if ($state["overdue"] > 0) return "useroverdued";
	if ($state["expiry"] != "" and $state["expiry"] < date("Ymd")) return "limituserdate";
	if (!in_array($base, circ_reserve_catalogs(), true)) return "cannot_be_reserved";
	$title = circ_reserve_title($base, $cn);
	if ($title["copies"] == 0 or $title["blocked"]) return "cannot_be_reserved";
	if (!circ_reserve_policy_allows($title["types"], $state["type"], $opac)) return "cannot_be_reserved";
	if (isset($state["loans"][$base . "|" . $cn]) or isset($state["loans"]["|" . $cn])) return "duploan";
	$mine = circ_reserve_user_reservations($user);
	if (isset($mine["titles"][$base . "|" . $cn])) return "yareservado";
	if ($mine["total"] + 1 > circ_reserve_limit($state["type"])) return "no_more_reservations";
	return "";
}

/**
 * Reads records by MFN with an inline format (leer_mfnrange.xis).
 *
 * @return string[] one line per record
 */
function circ_reserve_read_mfn(string $base, int $mfn, string $pft, bool $raw = false): array
{
	global $db_path, $xWxis, $Wxis, $wxisUrl, $arrHttp;
	if ($mfn < 1 or !circ_valid_name($base)) return array();
	$IsisScript = $xWxis . "leer_mfnrange.xis";
	$query = "&base=" . urlencode($base) . "&cipar=" . urlencode(abcd_par_path($base)) . "&from=" . $mfn . "&to=" . $mfn . "&Pft=" . urlencode($pft);
	$contenido = array();
	include(__DIR__ . "/../common/wxis_llamar.php");
	if ($raw) return $contenido;
	$out = array();
	foreach ($contenido as $line) {
		$line = trim($line);
		if ($line != "" and strpos($line, "|") !== false) $out[] = $line;
	}
	return $out;
}

/**
 * Control number and title of a catalog record, by MFN (the OPAC knows the MFN).
 *
 * @return array|null ["cn", "title"]
 */
function circ_reserve_record(string $base, int $mfn): ?array
{
	if (!in_array($base, circ_reserve_catalogs(), true)) return null;
	$pft = "'#|'," . circ_search_pft("loans_cn.pft", $base, "v1") . ",'|'," . circ_search_pft("loans_display.pft", $base, "v245^a") . ",'|'/";
	$rows = circ_reserve_read_mfn($base, $mfn, $pft);
	if (count($rows) == 0) return null;
	$v = explode("|", $rows[0]);
	$cn = trim($v[1] ?? "");
	if ($cn == "") return null;
	return array("cn" => $cn, "title" => trim(strip_tags(circ_search_utf8($v[2] ?? ""))));
}

/**
 * Reserves of a user that are still active, with their place in the queue.
 *
 * @return array list of ["mfn", "base", "cn", "status" (0 waiting, 3 assigned),
 *   "date", "until" (pickup deadline of an assigned reserve), "assigned", "position"]
 */
function circ_reserve_user_list(string $user): array
{
	$list = array();
	$today = date("Ymd");
	$expr = "CU_" . circ_search_term($user, "reserve") . " * (ST_0 + ST_3)";
	$pft = "v130,'|',v200,'|',v40,'|',v15,'|',v20,'|',v1,'|',v30,'|',v60,'|',f(mfn,1,0),'|'/";
	$titles = array();
	foreach (circ_search_run("reserve", $expr, $pft, 1000) as $line) {
		$v = explode("|", $line);
		if (!circ_reserve_active($v, $today)) continue;
		$key = strtolower(trim($v[3])) . "|" . trim($v[4]);
		$titles[] = $key;
		$list[] = array("mfn" => (int) trim($v[8] ?? "0"), "base" => strtolower(trim($v[3])), "cn" => trim($v[4]),
			"status" => trim($v[5]), "date" => trim($v[6]), "until" => trim($v[2]), "assigned" => trim($v[7] ?? ""), "position" => 0);
	}
	if (count($titles)) {
		$queues = circ_reserve_queues(array_unique($titles));
		foreach ($list as $i => $r) {
			$pos = array_search($user, $queues[$r["base"] . "|" . $r["cn"]] ?? array(), true);
			$list[$i]["position"] = $pos === false ? 0 : $pos + 1;
		}
	}
	return $list;
}

/**
 * Cancels a reserve of a user (status 1, v130/v131/v132 as delete_reserve.php).
 * Only an active reserve of that user is changed. When a copy was already set
 * aside for it (status 3), the copy goes to the next reader of the queue.
 */
function circ_reserve_cancel(int $mfn, string $user, string $operator): bool
{
	global $db_path, $xWxis, $Wxis, $wxisUrl, $arrHttp;
	$rows = circ_reserve_read_mfn("reserve", $mfn, "v10,'|',v1,'|',v130,'|',v200,'|',v15,'|',v20,'|'/");
	if (count($rows) == 0) return false;
	$v = explode("|", $rows[0]);
	if (trim($v[0]) !== $user or !in_array(trim($v[1]), array("0", "3"), true) or trim($v[2]) != "" or trim($v[3]) != "") return false;
	$clean = str_replace(array("<", ">"), "", $operator);
	$ValorCapturado = "d1d130d131d132<1 0>1</1><130 0>" . date("Ymd") . "</130><131 0>" . date("H:i:s") . "</131><132 0>" . $clean . "</132>";
	$IsisScript = $xWxis . "actualizar_registro.xis";
	$query = "&base=reserve&cipar=" . abcd_par_path("reserve") . "&login=" . urlencode($clean) . "&Mfn=" . $mfn . "&ValorCapturado=" . urlencode($ValorCapturado);
	$contenido = array();
	include(__DIR__ . "/../common/wxis_llamar.php");
	$rows = circ_reserve_read_mfn("reserve", $mfn, "v1,'|'/");
	$ok = count($rows) > 0 and trim(explode("|", $rows[0])[0]) == "1";
	if ($ok) {
		circ_reserve_event("circulation_reserve_cancelled", array("mfn" => $mfn, "user" => $user, "operator" => $clean));
		if (trim($v[1]) === "3") {
			$next = circ_reserve_assign_next(strtolower(trim($v[4] ?? "")), trim($v[5] ?? ""), $clean);
			if ($next > 0) circ_reserve_notice($next);
		}
	}
	return $ok;
}

/**
 * Creates the reserve record (and the log of the transactions, when the library keeps it).
 *
 * @param string $operator v32: login of the operator, or "OPAC"
 * @param array  $extra    more fields, tag => value (the OPAC keeps v41, days the reader can wait)
 */
function circ_reserve_create(string $user, string $type_user, string $base, string $cn, string $operator = "", array $extra = array()): bool
{
	global $db_path, $Wxis, $wxisUrl, $xWxis, $arrHttp;
	$login = $operator != "" ? $operator : (string) ($_SESSION["login"] ?? "");
	$clean = function ($s) {
		return str_replace(array("<", ">"), "", (string) $s);
	};
	$ValorCapturado = "<1 0>0</1>";
	$ValorCapturado .= "<10 0>" . $clean($user) . "</10>";
	$ValorCapturado .= "<12 0>" . $clean($type_user) . "</12>";
	$ValorCapturado .= "<15 0>" . $clean($base) . "</15>";
	$ValorCapturado .= "<20 0>" . $clean($cn) . "</20>";
	$ValorCapturado .= "<30 0>" . date("Ymd") . "</30>";
	$ValorCapturado .= "<31 0>" . date("H:i:s") . "</31>";
	$ValorCapturado .= "<32 0>" . $clean($login) . "</32>";
	foreach ($extra as $tag => $value) {
		if (ctype_digit((string) $tag) and trim((string) $value) != "") $ValorCapturado .= "<" . $tag . " 0>" . $clean($value) . "</" . $tag . ">";
	}
	$IsisScript = $xWxis . "crear_registro.xis";
	$Pft = "v10'|'v15'|'v20/";
	$query = "&base=reserve&cipar=" . abcd_par_path("reserve") . "&login=" . urlencode($login) . "&Pft=" . urlencode($Pft) . "&ValorCapturado=" . urlencode($ValorCapturado);
	if (file_exists($db_path . "logtrans/data/logtrans.mst") and function_exists("GrabarLog")) {
		$datos_trans = array("BD" => $base, "NUM_CONTROL" => $cn, "CODIGO_USUARIO" => $user, "TIPO_USUARIO" => $type_user);
		$query .= "&logtrans=" . GrabarLog("D", $datos_trans, $Wxis, $xWxis, $wxisUrl, $db_path, "RETORNAR");
	}
	$contenido = array();
	include(__DIR__ . "/../common/wxis_llamar.php");
	foreach ($contenido as $line) {
		if (strpos($line, $cn) !== false) {
			circ_reserve_event("circulation_reserve_created", array("user" => $user, "user_type" => $type_user, "base" => $base, "cn" => $cn, "operator" => $login));
			return true;
		}
	}
	return false;
}

/** Calendar, opening days and policy read by FechaDevolucion() (globals of Central). */
function circ_reserve_calendar(): void
{
	global $db_path, $lang_db, $feriados, $locales, $politica, $can_reserve;
	static $done = false;
	if ($done) return;
	$done = true;
	include_once(__DIR__ . "/fecha_de_devolucion.php");
	if (!isset($feriados) or !is_array($feriados)) include(__DIR__ . "/calendario_read.php");
	if (!isset($locales) or !is_array($locales) or !isset($politica)) include(__DIR__ . "/locales_read.php");
}

/** Days to pick up an assigned reserve: policy column 19 (index 18) of a type of object and the type of user; 2 by default. */
function circ_reserve_pickup_days(array $types, string $type_user): int
{
	$policy = circ_reserve_policy();
	foreach ($types as $type) {
		$days = trim(explode("|", $policy[strtoupper($type)][strtoupper($type_user)] ?? "")[18] ?? "");
		if (ctype_digit($days) and (int) $days > 0) return (int) $days;
	}
	return 2;
}

/**
 * Assigns a title to the first reader waiting for it (status 0 -> 3, v60
 * date of the assignment, v40 last day to pick it up), as devolver_ex.php
 * does when a copy is returned.
 *
 * @return int MFN of the reserve assigned, 0 when nobody waits
 */
function circ_reserve_assign_next(string $base, string $cn, string $operator): int
{
	global $db_path, $xWxis, $Wxis, $wxisUrl, $arrHttp;
	$today = date("Ymd");
	$expr = "CN_" . circ_search_term($base, "reserve") . "_" . circ_search_term($cn, "reserve") . " * ST_0";
	$waiting = array();
	foreach (circ_search_run("reserve", $expr, "v130,'|',v200,'|',v40,'|',v30,v31,'|',f(mfn,1,0),'|',v12,'|',v1,'|'/", 1000) as $line) {
		$v = explode("|", $line);
		if (trim($v[6] ?? "") !== "0" or !circ_reserve_active($v, $today)) continue;
		$waiting[trim($v[3]) . " " . str_pad(trim($v[4]), 10, "0", STR_PAD_LEFT)] = array((int) trim($v[4]), trim($v[5] ?? ""));
	}
	if (count($waiting) == 0) return 0;
	ksort($waiting);
	list($mfn, $type_user) = reset($waiting);
	circ_reserve_calendar();
	$days = circ_reserve_pickup_days(circ_reserve_title($base, $cn)["types"], $type_user);
	$until = substr(FechaDevolucion($days, "D", $today), 0, 8);
	$clean = str_replace(array("<", ">"), "", $operator);
	$ValorCapturado = "d1d40d60d61d62<1 0>3</1><60 0>" . $today . "</60><61 0>" . date("H:i:s") . "</61><62 0>" . $clean . "</62><40 0>" . $until . "</40>";
	$IsisScript = $xWxis . "actualizar_registro.xis";
	$query = "&base=reserve&cipar=" . abcd_par_path("reserve") . "&login=" . urlencode($clean) . "&Mfn=" . $mfn . "&ValorCapturado=" . urlencode($ValorCapturado);
	$contenido = array();
	include(__DIR__ . "/../common/wxis_llamar.php");
	circ_reserve_event("circulation_reserve_assigned", array("mfn" => $mfn, "base" => $base, "cn" => $cn, "until" => $until, "operator" => $clean));
	return $mfn;
}

/**
 * Assigned reserves not picked up in time (status 3, v40 before today): they
 * are cancelled (status 1, v130 date, v132 operator) and the title goes to
 * the next reader of the queue, who gets the notice e-mail.
 *
 * @return array ["expired" => [mfn, ...], "assigned" => [mfn, ...], "notified" => e-mails sent]
 */
function circ_reserve_expire(string $operator = "AUTO"): array
{
	global $db_path, $xWxis, $Wxis, $wxisUrl, $arrHttp;
	$done = array("expired" => array(), "assigned" => array(), "notified" => 0);
	// The scheduled task and a page may come here at the same time; the lock ends with this function
	$lock = @fopen($db_path . "log/reserve_expire.lock", "c");
	if ($lock and !flock($lock, LOCK_EX | LOCK_NB)) return $done;
	$today = date("Ymd");
	$titles = array();
	foreach (circ_search_run("reserve", "ST_3", "v130,'|',v200,'|',v40,'|',v15,'|',v20,'|',f(mfn,1,0),'|',v1,'|'/", 5000) as $line) {
		$v = explode("|", $line);
		$until = trim($v[2]);
		if (trim($v[6] ?? "") !== "3" or trim($v[0]) != "" or trim($v[1]) != "" or $until == "" or $until >= $today) continue;
		$mfn = (int) trim($v[5]);
		$clean = str_replace(array("<", ">"), "", $operator);
		$ValorCapturado = "d1d130d131d132<1 0>1</1><130 0>" . $today . "</130><131 0>" . date("H:i:s") . "</131><132 0>" . $clean . "</132>";
		$IsisScript = $xWxis . "actualizar_registro.xis";
		$query = "&base=reserve&cipar=" . abcd_par_path("reserve") . "&login=" . urlencode($clean) . "&Mfn=" . $mfn . "&ValorCapturado=" . urlencode($ValorCapturado);
		$contenido = array();
		include(__DIR__ . "/../common/wxis_llamar.php");
		$done["expired"][] = $mfn;
		circ_reserve_event("circulation_reserve_expired", array("mfn" => $mfn, "base" => strtolower(trim($v[3])), "cn" => trim($v[4]), "operator" => $clean));
		$titles[strtolower(trim($v[3])) . "|" . trim($v[4])] = true;
	}
	foreach (array_keys($titles) as $t) {
		list($base, $cn) = explode("|", $t, 2);
		// Another reader of the queue may already hold a copy of the title
		$mfn = circ_reserve_assign_next($base, $cn, $operator);
		if ($mfn > 0) {
			$done["assigned"][] = $mfn;
			if (circ_reserve_notice($mfn)["sent"]) $done["notified"]++;
		}
	}
	return $done;
}

/**
 * circ_reserve_expire() at most every 10 minutes (Central pages of the
 * circulation and the user area of the OPAC call it, for the libraries that do
 * not use the scheduled tasks, common/jobs/).
 */
function circ_reserve_housekeeping(): void
{
	global $db_path;
	if (!is_file($db_path . "reserve/data/reserve.mst")) return;
	$stamp = rtrim(sys_get_temp_dir(), "/\\") . "/abcd_reserve_" . md5($db_path) . ".stamp";
	if (is_file($stamp) and time() - (int) @filemtime($stamp) < 600) return;
	@touch($stamp);
	circ_reserve_expire();
}

/**
 * Notice e-mail of an assigned reserve, from reserve/pfts/<lang>/reserve_assigned.pft
 * (#TO:address#, #FROM:...#, #SUBJECT:...#, #REFER# = loans_display.pft of the title),
 * the same message as the e-mail button of the reserves list. Sent only when
 * correo.ini exists and RESERVE_NOTICE is not N.
 *
 * @return array ["sent" => bool, "error" => string]
 */
function circ_reserve_notice(int $mfn): array
{
	global $db_path, $lang_db;
	include_once(__DIR__ . "/inc_mail.php");
	$ini = circ_mail_config($db_path);
	if (empty($ini) or strtoupper(trim($ini["RESERVE_NOTICE"] ?? "Y")) == "N") return array("sent" => false, "error" => "no mail");
	$pft = $db_path . "reserve/pfts/" . ($_SESSION["lang"] ?? $lang_db) . "/reserve_assigned.pft";
	if (!is_file($pft)) $pft = $db_path . "reserve/pfts/" . $lang_db . "/reserve_assigned.pft";
	if (!is_file($pft)) return array("sent" => false, "error" => "reserve_assigned.pft");
	// The format text goes inline: WXIS cuts long @file paths
	$rows = circ_reserve_read_mfn("reserve", $mfn, "v15,'|',v20,'|',v1,'|',/" . file_get_contents($pft), true);
	$v = explode("|", trim(implode("\n", $rows)), 4);
	if (count($v) < 4) return array("sent" => false, "error" => "reserve");
	if (trim($v[2]) !== "3") return array("sent" => false, "error" => "status");
	$body = $v[3];
	$take = function (string $tag) use (&$body): string {
		$ix = strpos($body, "#" . $tag . ":");
		if ($ix === false) return "";
		// A tag ends at the next "#" or, when it has none, at the end of its line
		$end = strpos($body, "#", $ix + 1);
		$eol = strpos($body, "\n", $ix + 1);
		if ($end === false or ($eol !== false and $eol < $end)) $end = $eol;
		if ($end === false) return "";
		$value = trim(substr($body, $ix + strlen($tag) + 2, $end - $ix - strlen($tag) - 2));
		$body = substr($body, 0, $ix) . substr($body, $end + 1);
		return $value;
	};
	$to = $take("TO");
	$take("FROM");
	$subject = $take("SUBJECT");
	if ($to == "" or strpos($to, "@") === false) return array("sent" => false, "error" => "no address");
	$base = strtolower(trim($v[0]));
	$refer = "";
	if (circ_valid_name($base)) {
		$rows = circ_search_run($base, circ_search_conf($base, "NC", "CN_") . circ_search_term(trim($v[1]), $base), circ_search_pft("loans_display.pft", $base, "v245^a") . ",'|'/", 1);
		$refer = explode("|", $rows[0] ?? "")[0];
	}
	$body = str_replace("#REFER#", $refer, $body);
	if (!empty($ini["TEST"])) $to = $ini["TEST"];
	$result = circ_mail_send($ini, $to, "", $body, $subject != "" ? $subject : null);
	return array("sent" => (bool) $result["ok"], "error" => (string) ($result["error"] ?? ""));
}
