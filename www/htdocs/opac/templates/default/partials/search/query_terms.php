<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/search/query_terms.php
 *  Purpose:  Top of the search sidebar: terms of the current search (each
 *            one can be removed) and the form to add free terms.
 *
 *  Variables (components/facets.php): $terms (list of ['raw', 'display']),
 *  $expresion, $link_logo, $request (base, lang, indice_base; null when absent),
 *  $leave_base (['title', 'url'] of the selected database, or null).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from components/facets.php (OPAC themes, part 4)
 *  2026-12-02 rogercgui Selected database as a removable term
 * -------------------------------------------------------------------------
 */
?>

    <h5 class="mt-4"><?php echo $msgstr["front_su_consulta"]; ?>: </h5>

    <div id="termosAtivos" class="mb-3" data-link-inicial="<?php echo htmlspecialchars($link_logo); ?>">
        <?php
        // Selected database: the link runs the same search in all databases
        if ($leave_base !== null) {
            echo "<a class='btn btn-outline-secondary btn-sm me-1 mb-1 termo-base' href='" . htmlspecialchars($leave_base['url'], ENT_QUOTES, 'UTF-8') . "' title='" . htmlspecialchars($msgstr['front_leave_base'], ENT_QUOTES, 'UTF-8') . "'>";
            echo "<i class='fas fa-database' aria-hidden='true'></i> " . htmlspecialchars($leave_base['title'], ENT_QUOTES, 'UTF-8');
            echo " <span aria-hidden='true'>&times;</span></a>";
        }

        // Each button removes its term (removerTermo() uses the term as it is in the expression)
        foreach ($terms as $term) {
            echo "<button type='button' class='btn btn-outline-primary btn-sm mr-1 mb-1 termo' onclick='removerTermo(\"" . htmlspecialchars($term['raw'], ENT_QUOTES, 'UTF-8') . "\")'>";
            echo $term['display'];
            echo " <span aria-hidden='true'>&times;</span></button>";
        }
        ?>
    </div>

    <h4 class="mt-4"><?php echo $msgstr['front_afinar'] ?></h4>
    <form id="facetasForm" method="GET" class="form-inline mt-3 mb-3" onsubmit="event.preventDefault(); processarTermosLivres();">
        <input type="hidden" name="page" value="startsearch">
        <input type="hidden" name="desde" value="1">
        <input type="hidden" name="pagina" value="1">
        <input type="hidden" name="Expresion" id="Expresion" value="<?php echo htmlspecialchars($expresion); ?>">
        <input type="hidden" name="Opcion" value="directa">
        <?php if ($request['base'] !== null) { ?>
            <input type="hidden" name="base" id="base" value="<?php echo htmlspecialchars($request['base'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php } ?>
        <input type="hidden" name="lang" value="<?php echo htmlspecialchars($request['lang'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <?php if ($request['indice_base'] !== null) { ?>
            <input type="hidden" name="indice_base" value="<?php echo $request['indice_base']; ?>">
        <?php } ?>
        <input type="hidden" name="modo" value="1B">
        <input type="hidden" name="resaltar" value="S">

        <div class="form-group mr-2 mb-2">
            <label for="termosLivres" class="mr-2"><?php echo $msgstr['free_terms'] ?></label>
            <input type="text" class="form-control" name="termosLivres" id="termo-busca" placeholder="<?php echo $msgstr['type_terms'] ?>">
        </div>
        <button type="submit" class="btn btn-primary"><?php echo $msgstr['add_terms'] ?></button>
    </form>

