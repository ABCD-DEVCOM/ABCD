<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   views/view_selection.php
 *  Purpose:  Selected records page (index.php?cookie=... or sendto=...).
 *            Reads the selection and prints the theme view views/selection.php.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui HTML moved to templates/default/views/selection.php,
 *                       selection to functions/selection.php (OPAC themes, part 5)
 *  2026-12-01 rogercgui E-mail and reservation forms from functions/send.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */

unset($_REQUEST["usuario"]);
$desde = 1;
$count = "";
$accion = "";

if (isset($_REQUEST["sendto"]) and $_REQUEST["sendto"] != "") $_REQUEST["cookie"] = $_REQUEST["sendto"];
if (isset($_REQUEST["Accion"])) $accion = trim($_REQUEST["Accion"]);

// E-mail and reservation forms (they keep $_REQUEST before the selection changes it)
$hidden_fields = opac_send_hidden_fields($_REQUEST);
$reserve_fields = opac_send_hidden_fields($_REQUEST, ['items_por_reservar']);
$disclaimer = opac_reserve_disclaimer($db_path, $_REQUEST["lang"]);
// As before (reserve_iframe.php): the request is kept in the session
foreach ($_REQUEST as $var => $value) {
	$_SESSION["$var"] = $value;
}

$show_toolbar = ($accion != "mail_one" and $accion != "print_one" and $accion != "reserve_one");
$toolbar = $show_toolbar ? opac_selection_toolbar_data($db_path, $lang, (isset($WebReservation) and $WebReservation == "Y")) : null;

// Selected records (WXIS messages are printed where the records start)
$selection = null;
$selection_output = '';
if (isset($_REQUEST["cookie"])) {
	ob_start();
	$selection = opac_selection_data($_REQUEST["cookie"]);
	$selection_output = ob_get_clean();
}

$print = ($accion == "print" or $accion == "print_one");
if ($print) {
	foreach ($_REQUEST as $var => $value) {
		$_SESSION[$var] = $value;
	}
}

render_template('views/selection.php', [
	'accion'           => $accion,
	'hidden_fields'    => $hidden_fields,
	'reserve_fields'   => $reserve_fields,
	'disclaimer'       => $disclaimer,
	'show_toolbar'     => $show_toolbar,
	'toolbar'          => $toolbar,
	'selection'        => $selection,
	'selection_output' => $selection_output,
	'print'            => $print,
]);
