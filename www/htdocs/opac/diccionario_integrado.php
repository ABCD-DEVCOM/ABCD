<?php

/**
 * -------------------------------------------------------------------------
 * ABCD - Dicionário Integrado (Popup)
 * Corrigido para Multi-Contexto e Layout Limpo
 *
 * 2026-12-01 rogercgui Terms read by opac_dictionary_terms() (functions/browse.php);
 *                      HTML moved to templates/default/views/dictionary.php and
 *                      partials/browse/dictionary_*.php (OPAC themes, part 6a)
 * -------------------------------------------------------------------------
 */

if (isset($_REQUEST["db_path"]) && trim($_REQUEST["db_path"]) == "") {
	unset($_REQUEST["db_path"]);
}

// 1. Carrega a configuração
include realpath(__DIR__ . '/../central/config_opac.php');

// 2. Validação final
if (!isset($db_path) || $db_path == "") {
	die("Erro Crítico: Não foi possível determinar o caminho da base de dados (\$db_path). Verifique o config_opac.php.");
}

// 3. Captura o Contexto
$actual_context = isset($_REQUEST['ctx']) ? $_REQUEST['ctx'] : '';

// 4. Configuração de Layout (Para esconder menus)
$startpage = "N";
$sidebar = "N";       // Desativa sidebar
$mostrar_menu = "N";  // Desativa menu superior
$mostrar_libre = "N"; // Desativa busca livre

// Carrega o cabeçalho (scripts e estilos)
include("head.php");

include("Mobile_Detect.php");
$detect = new Mobile_Detect();

// Terms already chosen in this field of the advanced search (Sub_Expresion = term~~~term...)
if (isset($_REQUEST["Sub_Expresion"])) {
	$SE = explode('~~~', $_REQUEST["Sub_Expresion"]);
	if (!isset($_REQUEST["Seleccionados"]))
		if (isset($_REQUEST["Diccio"]) && isset($SE[$_REQUEST["Diccio"]]))
			$_REQUEST["Seleccionados"] = trim($SE[$_REQUEST["Diccio"]]);
}

// Terms of the dictionary (WXIS messages are printed above the list)
ob_start();
$dictionary = opac_dictionary_terms();
$wxis_output = ob_get_clean();

$request = [];
foreach (['campo', 'Opcion', 'alcance', 'LastKey', 'Seleccionados', 'llamado_desde', 'criterios'] as $key) {
	$request[$key] = isset($_REQUEST[$key]) ? $_REQUEST[$key] : null;
}

// Values kept from the search that opened the dictionary
$_REQUEST["resaltar"] = "S";
$preserved = [];
foreach (["lista_bases", "base", "indice_base", "cipar", "lista", "Diccio", "Sub_Expresion", "Sub_Expresiones", "Expresion", "Campos", "Operadores", "coleccion", "criterios", "modo", "llamado_desde", "Formato", "db_path", "lang", "resaltar", "prefijo", "Opcion"] as $campo) {
	if (isset($_REQUEST[$campo])) $preserved[$campo] = $_REQUEST[$campo];
}

render_template('views/dictionary.php', [
	'context'     => $actual_context,
	'request'     => $request,
	'mobile'      => $detect->isMobile(),
	'dictionary'  => $dictionary,
	'wxis_output' => $wxis_output,
	'preserved'   => $preserved,
]);
