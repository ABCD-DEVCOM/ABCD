<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   facets.php
 *  Purpose:  Controls the facets of the pages in the OPAC
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-04-04 rogercgui Refactor visual of facets with Bootstrap 5, added collapse functionality and counts for each facet term.
 *  2026-04-10 rogercgui Added dynamic badge counts to facet terms and total counts for each facet category.
 *  2026-09-28 rogercgui Fixes the submission of characters such as apostrophes without breaking the JavaScript.
 *  2026-09-29 rogercgui Added a hook for additional facets in the sidebar if the function exists.
 *  2026-11-29 rogercgui Performance: one WXIS call per database for all facets (was one per facet).
 *  2026-11-29 rogercgui Performance: facets cached per search (RELEVANCE_CACHE_ENABLED/TTL).
 *  2026-11-30 rogercgui Counting moved to functions/facets.php, HTML to the theme (OPAC themes, part 4).
 *  2026-12-02 rogercgui Selected database shown with the terms; it can be removed (not in strict mode).
 * -------------------------------------------------------------------------
 */

if (function_exists('PresentarExpresion')) {

    // Cleaned-up expression (without prefixes), e.g. 'maria and Rio de Janeiro'
    $resultadoLimpo = PresentarExpresion($base);

    // Terms of the current search and the refine form
    $query_terms = opac_query_terms_data();
    $expresion = $query_terms['expresion'];
    render_template('partials/search/query_terms.php', $query_terms + [
        'link_logo' => $link_logo,
        'leave_base' => opac_leave_base_data($_REQUEST['base'] ?? ''),
        'request'   => [
            'base'        => $_REQUEST['base'] ?? null,
            'lang'        => $_REQUEST['lang'] ?? null,
            'indice_base' => $_REQUEST['indice_base'] ?? null,
        ],
    ]);

    // Facets (one WXIS call per database, cached)
    facetas();
}
