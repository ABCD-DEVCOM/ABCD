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

// The statement of the user is read as in the loan panel (sanctions, loans, overdue)
ob_start();
$arrHttp = array("usuario" => $usuario, "lang" => $_SESSION["lang"]);
include("../circulation/loan_configuration.php");
include_once("../circulation/leer_pft.php");
include("../circulation/loanobjects_read.php");
include("../circulation/fecha_de_devolucion.php");
include("../circulation/calendario_read.php");
include("../circulation/locales_read.php");
include("../circulation/grabar_log.php");
include("../circulation/borrowers_configure_read.php");
include_once("../circulation/functions.php");
$us_tab = LeerPft("loans_uskey.tab", "users");
$t = explode("\n", $us_tab);
$uskey = trim($t[0]);

$formato = $pft_uskey . '\'$$\'' . $pft_ustype . '\'$$\'' . $pft_usvig;
$query = "&Expresion=" . urlencode($uskey . $usuario) . "&base=users&cipar=" . abcd_par_path("users") . "&Pft=" . urlencode($formato);
$contenido = array();
$IsisScript = $xWxis . "cipres_usuario.xis";
include("../common/wxis_llamar.php");
$user = "";
foreach ($contenido as $linea) $user .= trim($linea);
if (trim($user) == "") reserve_answer(false, "userne");
$u = explode('$$', $user);
$type_user = strtoupper(trim($u[1] ?? ""));
$vigency_user = trim($u[2] ?? "");

$ec_output = "";
$nsusp = 0;
$nmulta = 0;
$nv = 0;
$prestamos = array();
include("../circulation/ec_include.php");
ob_end_clean();

if ($nsusp > 0 or $nmulta > 0) reserve_answer(false, "pending_sanctions");
if ($nv > 0) reserve_answer(false, "useroverdued");
if ($vigency_user != "" and $vigency_user < date("Ymd")) reserve_answer(false, "limituserdate");

// Copies of the title in the loan source and their types of object
$title = circ_reserve_title($base, $cn);
if ($title["copies"] == 0 or $title["blocked"]) reserve_answer(false, "cannot_be_reserved");
if (!circ_reserve_policy_allows($title["types"], $type_user)) reserve_answer(false, "cannot_be_reserved");

// A copy of the title with the user (loans_display.pft of trans: 12 control number, 13 database)
foreach ($prestamos as $value) {
	$p = explode('^', $value);
	if (trim($p[12] ?? "") == $cn and (trim($p[13] ?? "") == "" or strtolower(trim($p[13])) == $base)) reserve_answer(false, "duploan");
}

$mine = circ_reserve_user_reservations($usuario);
if (isset($mine["titles"][$base . "|" . $cn])) reserve_answer(false, "yareservado");
$allowed = circ_reserve_limit($type_user);
if ($mine["total"] + 1 > $allowed) reserve_answer(false, "no_more_reservations");

$queue = circ_reserve_queue($base, $cn);
if (!circ_reserve_create($usuario, $type_user, $base, $cn)) reserve_answer(false, "notreserved");
reserve_answer(true, "reserved", array("position" => count($queue) + 1));
