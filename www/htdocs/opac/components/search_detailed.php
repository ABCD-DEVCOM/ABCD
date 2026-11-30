<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/components/search_detailed.php
 *  Purpose:  Detailed search component: prepares the data and prints the
 *            theme partial (partials/search/detailed.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui HTML moved to the theme (OPAC themes, part 4: search forms)
 * -------------------------------------------------------------------------
 */

$startpage = "N";

// Integrated mode searches all databases
if (isset($_REQUEST["modo"]) and $_REQUEST["modo"] == "integrado") {
	if (isset($_REQUEST["base"])) unset($_REQUEST["base"]);
}

// Title: the database or "all catalogues"
if (!isset($_REQUEST["base"]) or $_REQUEST["base"] == "") {
	$base = "";
	$print_title = $msgstr["front_todos_c"];
} else {
	$base = $_REQUEST["base"];
	$print_title = isset($bd_list[$_REQUEST["base"]]["titulo"]) ? $bd_list[$_REQUEST["base"]]["titulo"] : $_REQUEST["base"];
}

// Collection, if any
$collection = null;
if (isset($_REQUEST["coleccion"]) and $_REQUEST["coleccion"] != "") {
	$_REQUEST["coleccion"] = urldecode($_REQUEST["coleccion"]);
	$col = explode('|', $_REQUEST["coleccion"]);
	if (isset($col[1])) {
		$collection = $col[1];
	}
}

// Form data first: it also normalises $_REQUEST, which the "back" form sends again
$detailed_form = opac_detailed_form_vars();

render_template('partials/search/detailed.php', [
	'print_title' => $print_title,
	'collection'  => $collection,
	'form'        => $detailed_form,
	'request'     => $_REQUEST,
]);
