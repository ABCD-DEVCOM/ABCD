<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   permalink.php
 *  Purpose: Generates a permalink for a record and displays it in a modal.
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 * 2025-05-31 rogercgui - Initial version
 * 2024-10-15 rogercgui - Refactor to use permalink.xis
 * 2025-11-02 rogercgui - Read permalink prefix from relevance.def if exists
 * 2026-12-01 rogercgui - Search moved to opac_permalink_record() (functions/record_details.php),
 *                        HTML to templates/default/partials/record/permalink_*.php (OPAC themes, part 5)
 * 2026-12-17 rogercgui - The record is looked up in head.php ($opac_permalink), before the <head>
 * -------------------------------------------------------------------------
 */


$mostrar_menu = "N";

$desde = 1;
$count = "1";

$base = $_GET['base'];
$key_k = $_GET['k'];

// MFN of the record with this key (prefix of [permalink] in opac/relevance.def)
// head.php has already looked up the record (404 and robots meta tag of the page)
$permalink = $opac_permalink ?? opac_permalink_record($base, $key_k);
$mfn = $permalink['mfn'];

if ($mfn) {
    // Opens the record detail modal when the page is loaded
    render_template('partials/record/permalink_open.php', [
        'base'      => $base,
        'mfn'       => $mfn,
        'formato'   => $_REQUEST["Formato"] ?? null,
        'opac_http' => $OpacHttp,
    ]);
} else {
    render_template('partials/record/permalink_not_found.php', ['key' => $key_k, 'expression' => $permalink['expression']]);
}
