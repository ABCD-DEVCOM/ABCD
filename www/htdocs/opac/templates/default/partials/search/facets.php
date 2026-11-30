<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/search/facets.php
 *  Purpose:  Facets of the search, per database, with the number of records
 *            of each term. Clicking a term refines the search (RefinF()).
 *
 *  Variables: $databases (opac_facets_data()): list of ['base', 'title',
 *  'output', 'show', 'facets' => [['id', 'title', 'terms' => [['label',
 *  'count', 'active', 'js_facet', 'js_expr', 'js_base']]]], 'hook'].
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from components/facets.php (OPAC themes, part 4)
 * -------------------------------------------------------------------------
 */

foreach ($databases as $db) {
    echo $db['output'];

    if ($db['show']) {
        // Database header
        echo "<h6 class='mt-4 mb-2 p-2 bg-light border rounded text-dark fw-bold text-uppercase' style='font-size: 0.85rem; letter-spacing: 0.5px;'>";
        echo "<i class='fas fa-database me-2 text-secondary'></i>" . $db['title'];
        echo "</h6>";

        foreach ($db['facets'] as $facet) {
            echo "<div class='faceta-box mb-2'>";

            // Title on the left, number of terms and arrow on the right
            echo "<a class='d-flex justify-content-between align-items-center text-decoration-none pb-2 pt-2 border-bottom facet-toggle text-secondary' data-bs-toggle='collapse' href='#" . $facet['id'] . "' role='button' aria-expanded='true' aria-controls='" . $facet['id'] . "' style='font-size: 0.9rem;'>";
            echo "<span class='fw-bold text-truncate pe-2'>" . $facet['title'] . "</span>";
            echo "<div class='d-flex align-items-center gap-2'>";
            echo "<span class='badge bg-secondary text-white rounded-pill' style='font-size: 0.7rem; font-weight: normal;'>" . count($facet['terms']) . "</span>";
            echo "<i class='fas fa-chevron-down transition-icon' style='font-size: 0.8rem;'></i>";
            echo "</div>";
            echo "</a>";

            echo "<div class='collapse show' id='" . $facet['id'] . "'>";
            echo '<ul class="list-group list-group-flush facet-scroll-list pt-1">';

            foreach ($facet['terms'] as $term) {
                $negrito = $term['active'] ? 'fw-bold text-primary' : 'text-body';
                echo '<li class="list-group-item p-0" style="border: none; border-bottom: 1px dashed #f0f0f0;">';
                echo '<a href="javascript:RefinF(\'' . $term['js_facet'] . '\', \'' . $term['js_expr'] . '\',\'' . $term['js_base'] . '\')" class="d-flex justify-content-between align-items-center py-2 px-1 text-decoration-none faceta-link ' . $negrito . '">';
                echo '<span class="text-truncate pe-2" style="font-size: 0.9rem;">' . htmlspecialchars($term['label']) . '</span>';
                echo '<span class="badge bg-light text-secondary rounded-pill border" style="font-weight: 500;">' . $term['count'] . '</span>';
                echo '</a>';
                echo '</li>';
            }

            echo '</ul>';
            echo "</div>"; // /.collapse
            echo "</div>"; // /.faceta-box
        }
    }

    echo $db['hook'];
}
