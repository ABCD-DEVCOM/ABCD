<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automatisation des Bibliothèques et des Centres de Documentation
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   alfabetico.php
 *  Purpose:  Displays the alphabetical index in the OPAC
 *  Author:   Guilda Ascencio
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2016-01-01 gascencio Created
 *  2025-04-02 rogercgui changes the location where available alphabets are checked for the database folder.
 * 	2015-11-10 rogercgui Bug fixes in the alphabetical index pagination.
 *  2025-11-15 rogercgui The collection filter has been removed from the alphabetical index, as alfabetico.xis no longer allows search terms.
 *	2025-11-18 rogercgui Fixed JavaScript errors in the alphabetical index navigation functions.
 *  2026-12-01 rogercgui Index read by functions/browse.php (mostrar_indice.php removed);
 *                       HTML moved to templates/default/views/alphabetical_index.php (OPAC themes, part 6a)
 * -------------------------------------------------------------------------
 */

// Prefix of the index: "prefijoindice" when a page is reloaded, else "prefijo"
$prefijo_final = "";
if (isset($_REQUEST["prefijoindice"]) and $_REQUEST["prefijoindice"] != "") {
	$prefijo_final = $_REQUEST["prefijoindice"];
} elseif (isset($_REQUEST["prefijo"]) and $_REQUEST["prefijo"] != "") {
	$prefijo_final = $_REQUEST["prefijo"];
}
$_REQUEST["prefijoindice"] = $prefijo_final;
$_REQUEST["prefijo"] = $prefijo_final;

$lang = $_REQUEST["lang"];

// Alphabets and their letters
$base_request = (isset($_REQUEST["base"]) && $_REQUEST["base"] != "") ? $_REQUEST["base"] : null;
$index_alphabets = opac_index_alphabets($db_path, $lang, $base_request, $meta_encoding);
$index_letters = [];
foreach ($index_alphabets as $alfabeto) {
	$alfabeto = trim($alfabeto);
	if (!empty($alfabeto)) $index_letters[$alfabeto] = opac_index_letters($db_path, $meta_encoding, $alfabeto);
}

// Values of the form, before the index changes $_REQUEST
$index_request = [];
foreach (['titulo', 'db_path', 'lang', 'prefijoindice', 'base', 'modo'] as $key) {
	$index_request[$key] = isset($_REQUEST[$key]) ? $_REQUEST[$key] : null;
}

// Page of terms (not for the date index)
if (!isset($_REQUEST["Opcion"])) $_REQUEST["Opcion"] = "";
$index_keys = [];
$index_output = "";
if ($_REQUEST["Opcion"] != "fecha") {
	if (isset($_REQUEST["letra"])) $_REQUEST["letra"] = urldecode($_REQUEST["letra"]);
	ob_start();
	$index_keys = opac_index_keys($_REQUEST["prefijoindice"]);
	$index_output = ob_get_clean();
}
$index_entries = opac_index_entries($index_keys, $_REQUEST["prefijoindice"]);

// First key of the page, also used by forms.php (form indiceAlfa)
$primero = urlencode(substr($index_entries['first'], strlen($_REQUEST["prefijoindice"])));

render_template('views/alphabetical_index.php', [
	'first_alphabet'    => count($index_alphabets) > 0 ? $index_alphabets[0] : "",
	'context'           => (isset($actual_context) && $actual_context != "") ? $actual_context : "",
	'request'           => $index_request,
	'wxis_output'       => $index_output,
	'alphabets'         => $index_alphabets,
	'selected_alphabet' => $opac_gdef["ALPHABET"] ?? null,
	'alfa'              => $_REQUEST["alfa"] ?? null,
	'letters'           => $index_letters,
	'has_keys'          => count($index_keys) > 0,
	'terms'             => $index_entries['terms'],
	'primero'           => $primero,
	'ultimo'            => urlencode(substr($index_entries['last'], strlen($_REQUEST["prefijoindice"]))),
]);
