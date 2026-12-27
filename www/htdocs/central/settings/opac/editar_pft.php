<?php
/*
* @file        editar_pft.php
* @description Edits a display format (.pft) of a database, opened from
*              formatos_salida.php. The file is found through the .par of the
*              database; it is never taken from the request.
*
* CHANGE LOG:
* 2026-12-03 rogercgui Access only for CENTRAL_ALL; db_path from the configuration;
*                      saves only the .pft of the selected database and format
*                      (it used to write any file named in the request).
* 2026-12-03 rogercgui Token of the session in the form (inc_security.php)
* 2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
* 2026-12-27 rogercgui Access also with the right CENTRAL_OPACCONF
*/
session_start();
include_once __DIR__ . "/../../common/inc_page_access.php";
if (!abcd_has_right(array("CENTRAL_OPACCONF"))) {
	header("Location: ../../common/error_page.php");
	exit;
}
$is_opac_admin = true;
include("../../config_opac.php");

include "../../lang/opac.php";
include "../../lang/admin.php";
include_once "../../common/inc_par_path.php";
include_once "inc_security.php";
include_once "opac_functions.php";
echo "<link rel=\"stylesheet\" href=\"/assets/css/all.min.css\"><link rel=\"stylesheet\" href=\"assets/css/styles.css\">\n";

function pft_out($text){
	return htmlspecialchars((string)$text, ENT_QUOTES);
}

$base = basename((string)($_REQUEST["base"] ?? ""));
$Pft = basename((string)($_REQUEST["Pft"] ?? ""));
if (substr($Pft, -4) == ".pft") $Pft = substr($Pft, 0, -4);
if ($base == "" or !is_dir($db_path . $base) or !preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $Pft)) {
	echo "Error: " . (isset($msgstr["seldb"]) ? $msgstr["seldb"] : "invalid database or format");
	die;
}
$Pft .= ".pft";

// Path of the format: <base>.par, else <base>/pfts/<lang>/<format>.pft
$par_array = array();
$archivo_par = abcd_par_path($base, $db_path);
if (file_exists($archivo_par)) {
	foreach (file($archivo_par) as $value) {
		$value = trim($value);
		if ($value != "" and strpos($value, '=') !== false) {
			$p = explode('=', $value, 2);
			$par_array[trim($p[0])] = trim($p[1]);
		}
	}
}
if (isset($par_array[$Pft])) {
	$archivo = str_replace('%path_database%', $db_path, $par_array[$Pft]);
	$archivo = str_replace('%lang%', $lang, $archivo);
} else {
	$archivo = $db_path . $base . "/pfts/" . $lang . "/" . $Pft;
}

// Only a .pft inside the databases folder
$real_db = realpath($db_path);
$real_file = realpath($archivo);
if (substr($archivo, -4) != ".pft" or $real_db === false or $real_file === false
	or strpos(str_replace('\\', '/', $real_file), rtrim(str_replace('\\', '/', $real_db), '/') . '/') !== 0) {
	echo "Error: missing file " . pft_out($archivo);
	die;
}

if (isset($_POST["Opcion"]) and $_POST["Opcion"] == "Guardar") {
	if (!opac_cfg_csrf_ok()) {
		echo opac_cfg_message("error", $msgstr["cfg_not_saved_token"] ?? "Not saved: the form did not come from this session.");
		die;
	}
	if (file_put_contents($real_file, (string)($_POST["Formato"] ?? "")) === false) {
		echo opac_cfg_message("error", $msgstr["cfg_not_saved"], $archivo);
	} else {
		echo opac_cfg_message("success", $msgstr["updated"], $archivo);
	}
	die;
}

echo "Base: " . pft_out($base) . "<br>";
echo "Pft: " . pft_out($Pft) . "<br>";
echo "Lang: " . pft_out($lang) . "<br>";
if (!isset($par_array[$Pft])) echo opac_cfg_message("warning", $msgstr["missing"], $base . ".par");
echo pft_out($archivo) . "<p>";
$texto = file_get_contents($real_file);
echo "<form name=forma1 method=post>\n";
echo "<input type=hidden name=Opcion value=Guardar>\n";
echo "<input type=hidden name=opac_csrf value=\"" . opac_cfg_csrf_token() . "\">\n";
echo "<input type=hidden name=lang value=\"" . pft_out($lang) . "\">\n";
echo "<input type=hidden name=base value=\"" . pft_out($base) . "\">\n";
echo "<input type=hidden name=Pft value=\"" . pft_out($Pft) . "\">\n";
// The file may be UTF-8 or ISO-8859-1: escaped without changing its bytes
$texto_charset = mb_check_encoding($texto, "UTF-8") ? "UTF-8" : "ISO-8859-1";
echo "<textarea name=Formato cols=100 rows=30>" . htmlspecialchars($texto, ENT_QUOTES, $texto_charset) . "</textarea>";
echo "<p><input type=submit value=\"" . pft_out($msgstr["save"] . " " . $Pft) . "\">";
echo "</form>";
