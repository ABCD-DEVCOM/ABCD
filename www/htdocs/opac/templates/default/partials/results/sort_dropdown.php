<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/sort_dropdown.php
 *  Purpose:  Sort selector of the results. Changing it submits the form
 *            again with the same search parameters.
 *
 *  Variables (opac_sort_data()): $current, $options (value => label),
 *  $hidden (list of [name, value] of the current search).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from views/sort_dropdown.php (OPAC themes, part 3)
 * -------------------------------------------------------------------------
 */

echo '<div class="sort-dropdown-container d-flex align-items-center">';
echo '<label for="sort_select" class="form-label me-2 mb-0 text-nowrap">' . ($msgstr["front_sort_by"] ?? "Ordenar por") . ':</label>';
echo '<form id="sort_form" method="get" action="./" class="mb-0">';
foreach ($hidden as [$name, $value]) {
    echo '<input type="hidden" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '">';
}
echo '<select name="sort" id="sort_select" class="form-select form-select-sm" onchange="this.form.submit()">';
foreach ($options as $key => $label) {
    $selected = ($key == $current) ? 'selected' : '';
    echo '<option value="' . $key . '" ' . $selected . '>' . $label . '</option>';
}
echo '</select>';
echo '</form>';
echo '</div>';
