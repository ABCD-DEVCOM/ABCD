<?php
/**
 * Reserves a title for a user, from the loan panel (panel_loans.php in
 * reserve mode). Returns JSON. Replaces reservar_ex.php, which was reached
 * only through the long search form of reserve_buscar.php.
 *
 *   POST reserve_add.php  usuario=<code> base=<database> cn=<control number>
 *
 * Only titles that have copies in the loan source can be reserved
 * (loanobjects without loans.dat, the databases of loans.dat with it).
 * The reserve is for the title (database + control number) and enters the
 * queue; devolver_ex.php assigns it when a copy is returned.
 *
 * Checks: user exists, no sanctions or overdue loans, user not expired,
 * no copy of the title with the user, title not reserved yet by the user,
 * number of reserves of the type of user (typeofusers.tab, 4th column,
 * default 3), pft_reserve.pft of the database and, when the loan policy uses the reserve column
 * (typeofitems.tab, 12th column), a type of object that can be reserved.
 *
 * 2026-12-21 rogercgui Created.
 * 2026-12-21 rogercgui Checks moved to inc_reserve.php (circ_reserve_check), shared with the OPAC.
 */
include("../common/get_post.php");
session_start();
include_once("inc_access.php");
circ_access(array("CIRC_LOAN", "CIRC_RESERVE"), true);
circ_require_post();
include("../config.php");
include("../lang/admin.php");
include("../lang/prestamo.php");
include("inc_reserve.php");

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

/** Answer and stop. */
function reserve_answer(bool $ok, string $msg_key, array $extra = array()): void
{
	global $msgstr;
	while (ob_get_level() > 0) ob_end_clean();
	$msg = (string) ($msgstr[$msg_key] ?? $msg_key);
	if (!mb_check_encoding($msg, "UTF-8")) $msg = mb_convert_encoding($msg, "UTF-8", "ISO-8859-1");
	echo json_encode(array_merge(array("ok" => $ok, "code" => $msg_key, "msg" => $msg), $extra));
	exit;
}

$usuario = trim((string) ($arrHttp["usuario"] ?? ""));
$base = strtolower(trim((string) ($arrHttp["base"] ?? "")));
$cn = trim((string) ($arrHttp["cn"] ?? ""));
if ($usuario == "" or $cn == "" or !circ_valid_name($base) or preg_match('/[\s"$*+()^|<>]/', $usuario . $cn)) {
	reserve_answer(false, "notreserved");
}
if (!in_array($base, circ_reserve_catalogs(), true)) reserve_answer(false, "notreserved");

// Same checks as the reserves of the OPAC (inc_reserve.php)
include_once("../circulation/grabar_log.php");
$state = circ_reserve_user_state($usuario);
if ($state === null) reserve_answer(false, "userne");
$error = circ_reserve_check($usuario, $state, $base, $cn);
if ($error != "") reserve_answer(false, $error);
$type_user = $state["type"];

$queue = circ_reserve_queue($base, $cn);
if (!circ_reserve_create($usuario, $type_user, $base, $cn)) reserve_answer(false, "notreserved");
reserve_answer(true, "reserved", array("position" => count($queue) + 1));
