<?php
/**
 * Renewal of a loan, the same in Central (renovar_ex.php) and in the OPAC
 * (opac/myabcd/loanrenovation.php).
 *
 * Fields of trans used here: v1 P (active loan), v10 inventory, v20 user,
 * v30/v35 date and time of the loan, v40/v45 due date and time, v70 type of
 * user, v80 (v81 for loans converted from PRESTA) type of object, v85 policy
 * of the loan, v95 control number, v98 database, v200 previous loans (one
 * per renewal), v201 operator of each renewal.
 *
 * Policy columns (typeofitems.tab): 3 days or hours of the loan, 5 unit
 * (D or H), 6 renewals allowed, 13 can renew when overdue (Y), 15 user
 * limit date, 16 object limit date.
 *
 * 2026-12-21 rogercgui Created (from renovar_ex.php).
 */
include_once(__DIR__ . "/inc_reserve.php");
include_once(__DIR__ . "/fecha_de_devolucion.php");

/** Calendar, opening days and policy read by FechaDevolucion() (globals of Central). */
function circ_renew_calendar(): void
{
	global $db_path, $lang_db, $feriados, $locales, $politica, $can_reserve;
	static $done = false;
	if ($done) return;
	$done = true;
	include(__DIR__ . "/calendario_read.php");
	include(__DIR__ . "/locales_read.php");
}

/** Policy of a loan: the one saved with it (v85), else typeofitems.tab with its fallbacks. */
function circ_renew_policy(string $saved, string $type_object, string $type_user): string
{
	if (trim($saved) != "") return trim($saved);
	$policy = circ_reserve_policy();
	foreach (array(array($type_object, $type_user), array("0", $type_user), array($type_user, "0"), array("0", "0")) as $k) {
		$line = $policy[$k[0]][$k[1]] ?? "";
		if (trim($line) != "") return trim($line);
	}
	return "";
}

/**
 * Renews the loan of trans with this MFN.
 *
 * @param array $opt "user" (only a loan of this user: OPAC), "operator" (v201,
 *                   default the Central login), "days" (another number of days or
 *                   hours, Central only), "ill" (type of object of the interlibrary
 *                   loans: no reserve check)
 * @return array ["ok" => bool, "code" => key of prestamo.tab, "detail" => text,
 *               "inventory", "due" => new due date (Ymd)]
 */
function circ_renew(int $mfn, array $opt = array()): array
{
	global $db_path, $xWxis, $Wxis, $wxisUrl, $arrHttp, $reserve_active;
	$renew = array("ok" => false, "code" => "notloaned", "detail" => "", "inventory" => "", "due" => "");
	$fail = function (string $code, string $detail = "") use (&$renew) {
		$renew["code"] = $code;
		$renew["detail"] = $detail;
		return $renew;
	};
	$pft = "v1,'|',v10,'|',v20,'|',v30,'|',v35,'|',v40,'|',v45,'|',v70,'|',if p(v81) then v81 else v80 fi,'|',f(nocc(v200),1,0),'|',v95,'|',v98,'|',v85,'|'/";
	$rows = circ_reserve_read_mfn("trans", $mfn, $pft);
	if (count($rows) == 0) return $fail("notloaned");
	$t = explode("|", $rows[0], 13);
	list($status, $inventory, $user, $date_loan, $time_loan, $due, $due_time, $type_user, $type_object, $renewals, $cn, $base) = array_map("trim", array_slice($t, 0, 12));
	$saved_policy = rtrim(trim($t[12] ?? ""), "|");
	$type_user = strtoupper($type_user);
	$type_object = strtoupper($type_object);
	$renew["inventory"] = $inventory;
	if ($status !== "P") return $fail("notloaned");
	if (isset($opt["user"]) and $user !== (string) $opt["user"]) return $fail("notloaned");

	$ppres = circ_renew_policy($saved_policy, $type_object, $type_user);
	$p = explode("|", $ppres . str_repeat("|", 20));
	$lapso = trim($p[3]);
	$unit = trim($p[5]) != "" ? trim($p[5]) : "D";
	$today = date("Ymd");

	// Renewals allowed by the policy
	if (trim($p[6]) != "" and (int) $renewals >= (int) $p[6]) return $fail("nomorenew");
	// Limit dates of the user and of the object
	if (trim($p[15]) != "" and trim($p[15]) < $today) return $fail("limituserdate", trim($p[15]));
	if (trim($p[16]) != "" and trim($p[16]) < $today) return $fail("limitobjectdate");
	// Other readers wait for the title
	$ill = (string) ($opt["ill"] ?? "");
	if (!($ill != "" and $ill == $type_object) and (!isset($reserve_active) or $reserve_active != "N")) {
		if ($cn != "" and count(circ_reserve_queue(strtolower($base), $cn)) > 0) return $fail("reservednorenew");
	}
	// Overdue: only when the policy allows it (column 13 = Y; empty column keeps the old behaviour)
	$overdue = $unit == "H" ? strtotime(substr($due, 0, 4) . "-" . substr($due, 4, 2) . "-" . substr($due, 6, 2) . " " . $due_time) < time() : $due < $today;
	if ($overdue and trim($p[13]) != "Y" and trim($p[13]) != "") return $fail("loanoverdued");
	// Suspensions and fines
	$state = circ_reserve_user_state($user);
	if ($state !== null and ($state["suspensions"] > 0 or $state["fines"] > 0)) return $fail("pending_sanctions");

	// New due date, with the calendar and the opening days
	circ_renew_calendar();
	$days = isset($opt["days"]) && ctype_digit((string) $opt["days"]) ? (string) $opt["days"] : $lapso;
	$new_due = FechaDevolucion($days, $unit, "");
	$ix = strpos($new_due, " ");
	if ($ix > 0) $new_due = trim(substr($new_due, 0, $ix));
	$now = date("Ymd h:i:s A");
	$ix = strpos($now, " ");
	$time_now = trim(substr($now, $ix));
	$date_now = trim(substr($now, 0, $ix));

	$operator = (string) ($opt["operator"] ?? ($_SESSION["login"] ?? ""));
	$clean = function ($s) {
		return str_replace(array("<", ">"), "", (string) $s);
	};
	$ValorCapturado = "d30d35d40d45";
	$ValorCapturado .= "<30 0>" . $date_now . "</30>";
	$ValorCapturado .= "<35 0>" . $time_now . "</35>";
	$ValorCapturado .= "<40 0>" . $new_due . "</40>";
	$ValorCapturado .= "<45 0>" . $time_now . "</45>";
	$o = explode("|", $ppres . "||");
	if ($saved_policy == "" and strtoupper(trim($o[1])) == $type_user and strtoupper(trim($o[0])) == $type_object) $ValorCapturado .= "<85 0>" . $clean($ppres) . "</85>";
	// Previous loan and due date (as renovar_ex.php: ^d keeps the time of the loan)
	$ValorCapturado .= "<200 0>^a" . $date_loan . "^b" . $time_loan . "^c" . $due . "^d" . $time_loan . "^e" . $clean($operator) . "</200>";
	$ValorCapturado .= "<201 0>^a" . $clean($operator) . "^b" . date("Ymd h:i A") . "^tR</201>";
	$IsisScript = $xWxis . "actualizar_registro.xis";
	$query = "&base=trans&cipar=" . abcd_par_path("trans") . "&login=" . urlencode($clean($operator)) . "&Mfn=" . $mfn . "&ValorCapturado=" . urlencode($ValorCapturado);
	if (file_exists($db_path . "logtrans/data/logtrans.mst") and function_exists("GrabarLog")) {
		$datos_trans = array("BD" => $base, "NUM_CONTROL" => $cn, "NUM_INVENTARIO" => $inventory, "TIPO_OBJETO" => $type_object,
			"CODIGO_USUARIO" => $user, "TIPO_USUARIO" => $type_user, "FECHA_DEVOLUCION" => $new_due);
		$log = GrabarLog("C", $datos_trans, $Wxis, $xWxis, $wxisUrl, $db_path, "RETORNAR");
		if ($log != "") $query .= "&logtrans=" . $log;
	}
	$contenido = array();
	include(__DIR__ . "/../common/wxis_llamar.php");

	// The record must have the new due date
	$check = circ_reserve_read_mfn("trans", $mfn, "v40,'|',f(nocc(v200),1,0),'|'/");
	$c = explode("|", $check[0] ?? "");
	if (trim($c[0]) != $new_due or (int) trim($c[1] ?? "0") != (int) $renewals + 1) return $fail("renew_failed");

	// HOOK (event): a loan was renewed
	if (function_exists('abcd_do_action')) {
		abcd_do_action('circulation_loan_renewed', [
			'mfn'               => $mfn,
			'user_code'         => $user,
			'user_type'         => $type_user,
			'inventory'         => $inventory,
			'control_number'    => $cn,
			'database'          => $base,
			'object_type'       => $type_object,
			'renewal_date'      => $date_now,
			'previous_due_date' => $due,
			'due_date'          => $new_due,
			'renewals_before'   => (int) $renewals,
			'source'            => (string) ($opt["source"] ?? "ABCD"),
			'operator'          => $operator,
		]);
	}
	$renew["ok"] = true;
	$renew["code"] = "renewed";
	$renew["due"] = $new_due;
	return $renew;
}
