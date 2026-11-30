<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/form_search_detailed.php
 *  Purpose:  DibujarFormaBusqueda(): prints the detailed search form. The
 *            data comes from opac_detailed_form_data() (functions/search_forms.php)
 *            and the HTML from the theme (partials/search/detailed_form.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui HTML moved to the theme (OPAC themes, part 4: search forms)
 * -------------------------------------------------------------------------
 */

/**
 * Variables of partials/search/detailed_form.php. Also normalises $_REQUEST
 * (see opac_detailed_form_data()).
 */
function opac_detailed_form_vars(): array
{
    global $db_path, $actual_context;

    if (!isset($actual_context) && isset($_REQUEST['ctx'])) {
        $actual_context = $_REQUEST['ctx'];
    }

    $vars = opac_detailed_form_data();
    $vars['db_path'] = $db_path ?? "";
    $vars['ctx'] = (isset($actual_context) && $actual_context != "") ? $actual_context : "";
    // Values sent again in the hidden fields of the form (null when absent)
    $vars['request'] = [];
    foreach (['db_path', 'lang', 'modo', 'base', 'coleccion', 'indice_base', 'Formato', 'ctx', 'Seleccionados', 'Diccio'] as $key) {
        $vars['request'][$key] = $_REQUEST[$key] ?? null;
    }
    return $vars;
}

/**
 * Prints the detailed search form (compatibility wrapper).
 */
function DibujarFormaBusqueda($Diccio)
{
    render_template('partials/search/detailed_form.php', opac_detailed_form_vars());
}
