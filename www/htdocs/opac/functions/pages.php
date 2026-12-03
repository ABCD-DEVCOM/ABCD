<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/pages.php
 *  Purpose:  Engine of small OPAC pages: the title of the advanced search
 *            (avanzada.php). Returns plain data for the theme templates
 *            (views/advanced.php). The home page of a database is in
 *            functions/base_home.php.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from inicio_base.php and avanzada.php (OPAC themes, part 6c)
 *  2026-12-03 rogercgui opac_base_home() replaced by functions/base_home.php (the home page no longer comes from the URL)
 * -------------------------------------------------------------------------
 */

/**
 * Title of the advanced search: the database (or "all catalogs") and the
 * collection ($_REQUEST["coleccion"], already decoded: "code|name"), when there is one.
 *
 * @return array ['title' => string, 'collection' => ?string]
 */
function opac_advanced_title(?string $base, ?string $collection): array
{
    global $bd_list, $msgstr;

    $title = ($base === null || $base == "") ? $msgstr["front_todos_c"] : $bd_list[$base]["titulo"];

    $collection_name = null;
    if ($collection !== null && $collection != "") {
        $col = explode('|', $collection);
        $collection_name = $col[1] ?? "";
    }

    return ['title' => $title, 'collection' => $collection_name];
}
