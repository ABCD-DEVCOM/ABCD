<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/selection/toolbar.php
 *  Purpose:  Toolbar of the selected records page (print, ISO, Word,
 *            e-mail, reserve). The reserve button opens the login modal
 *            when nobody is logged in.
 *
 *  Variables:
 *    $buttons  list of ['action', 'icon', 'label', 'login_required'], or null when
 *              there is no record_toolbar.tab (see opac_selection_toolbar_data())
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from classes/SelectionButtons.php (OPAC themes, part 5)
 *  2026-12-21 rogercgui Reserve button: ReserveSelection() of the selected titles.
 * -------------------------------------------------------------------------
 */

if ($buttons === null) {
    return;
}

$actions = [
    'print'   => 'SendToPrint()',
    'iso'     => 'SendToISO()',
    'word'    => 'SendToWord()',
    'email'   => 'ShowHide(\'myMail\')',
    'reserve' => 'ReserveSelection(OpacSelectionItems)'
];

echo '<div class="btn-group me-2" role="group">';
foreach ($buttons as $button) {
    if ($button['login_required']) {
        // Back to the selection after the login
        echo ' <a href="#" class="btn btn-light" title="' . htmlspecialchars($button['label']) . '" ' .
            ' data-bs-toggle="modal" data-bs-target="#loginModal" ' .
            ' data-redirect-url="view_selection.php" ' .
            ' onclick="setLoginRedirect(this)">' .
            ' <i class="fas fa-' . htmlspecialchars($button['icon']) . '"></i></a>';
    } else {
        echo '<a href="javascript:void(0)" onclick="' . $actions[$button['action']] . '" class="btn btn-light" title="' . htmlspecialchars($button['label']) . '"><i class="fas fa-' . htmlspecialchars($button['icon']) . '"></i></a>';
    }
}
echo '</div>';
