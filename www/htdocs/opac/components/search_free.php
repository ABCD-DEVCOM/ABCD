<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/components/search_free.php
 *  Purpose:  Free search component: prepares the data and prints the theme
 *            partial (partials/search/free.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2022-03-07 rogercgui fixed index $prefijo=$x[1];
 *  2025-09-28 rogercgui added check if indice.ix has fields with columnas to show button
 *  2025-11-18 rogercgui corrected to use $hide_filter variable
 *  2026-03-24 rogercgui Change the layout to make it look more balanced; Create a valid conditional for the search button.
 *  2026-06-16 rogercgui Added a UX fix to allow the URL to open the index menu by default if requested.
 *  2026-11-30 rogercgui HTML moved to the theme; files read in functions/search_forms.php (OPAC themes, part 4)
 *  2026-12-02 rogercgui Link to leave the selected database (not in strict mode)
 * -------------------------------------------------------------------------
 */

// Current database ("" = all)
$base = $_REQUEST["base"] ?? "";

// Title (pages that set $titulo_pagina print their own)
$search_title = null;
if (!isset($titulo_pagina)) {
	$search_title = opac_search_title_data($base, $bd_list);
	if ($search_title['mode'] == 'base') {
		$yaidentificado = "S";
		if (isset($_REQUEST["coleccion"]) && $_REQUEST["coleccion"] != "") {
			$_REQUEST["coleccion"] = urldecode($_REQUEST["coleccion"]);
		}
	}
}

$show_free_search = (!isset($mostrar_libre) || $mostrar_libre != "N");
$free_search = [
	'title'     => $search_title,
	'base'      => $base,
	'show_form' => $show_free_search,
	'leave_base' => ($search_title !== null && $search_title['mode'] == 'base') ? opac_leave_base_data($base) : null,
];

if ($show_free_search) {
	if (isset($_REQUEST['Sub_Expresion'])) {
		$_REQUEST['Sub_Expresion'] = urldecode(str_replace('~', '', $_REQUEST['Sub_Expresion']));
	}

	// Database selector; strict mode reduces $bd_list to the requested database
	$database_menu = null;
	if ($hide_filter == "N") {
		$database_menu = opac_database_menu_data($bd_list, $base);
		$bd_list = $database_menu['bd_list'];
	}

	$show_submenu = (!isset($_REQUEST["submenu"]) || $_REQUEST["submenu"] != "N");
	$search_index = $show_submenu ? opac_search_index_data($base) : ['show_button' => false, 'button_url' => '', 'links' => [], 'prefijo' => null];
	if ($show_submenu) {
		$prefijo = $search_index['prefijo'];
	}

	$request_values = [];
	foreach (['db_path', 'Formato', 'indice_base', 'modo', 'coleccion', 'base'] as $key) {
		$request_values[$key] = $_REQUEST[$key] ?? null;
	}

	$free_search += [
		'ctx'              => (isset($actual_context) && $actual_context != "") ? $actual_context : "",
		'request'          => $request_values,
		'term'             => $_REQUEST['Sub_Expresion'] ?? null,
		'alcance'          => $_REQUEST['alcance'] ?? 'and',
		'database_menu'    => $database_menu,
		'show_submenu'     => $show_submenu,
		'index'            => $search_index,
		'submenu_display'  => (isset($_REQUEST["open_index"]) && $_REQUEST["open_index"] == 'Y') ? 'block' : 'none',
		'advanced'         => opac_advanced_search_available($base),
		'captcha_site_key' => (isset($opac_gdef['CAPTCHA']) && $opac_gdef['CAPTCHA'] === 'Y' && isset($opac_gdef['CAPTCHA_SITE_KEY'])) ? $opac_gdef['CAPTCHA_SITE_KEY'] : null,
		'captcha_check'    => (isset($opac_gdef['CAPTCHA']) && $opac_gdef['CAPTCHA'] === 'Y'),
		'Home'             => $Home ?? null,
	];
}

render_template('partials/search/free.php', $free_search);

if ($actualScript == "index.php") {
	unset($_REQUEST["base"]);
}
