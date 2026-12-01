<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/pages.php
 *  Purpose:  Engine of small OPAC pages: the home page of a database
 *            (inicio_base.php) and the title of the advanced search
 *            (avanzada.php). Returns plain data for the theme templates
 *            (views/base_home.php, views/advanced.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from inicio_base.php and avanzada.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */

/**
 * Home page of a database ($_REQUEST["home"]): "[LINK]url" opens the
 * address in a frame, "[TEXT]file" shows a file of opac_conf/<lang>.
 *
 * @return array|null ['type' => 'link', 'url'] or ['type' => 'text', 'lines'],
 *                    or null when there is nothing to show
 */
function opac_base_home(?string $home, string $db_path, string $lang): ?array
{
    if ($home === null) {
        return null;
    }
    if (substr($home, 0, 6) == "[LINK]") {
        return ['type' => 'link', 'url' => substr($home, 6)];
    }
    if (substr($home, 0, 6) == "[TEXT]") {
        // Only files of opac_conf/<lang>
        $file = $db_path . "opac_conf/" . basename($lang) . "/" . basename(substr($home, 6));
        if (file_exists($file)) {
            return ['type' => 'text', 'lines' => file($file)];
        }
    }
    return null;
}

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
