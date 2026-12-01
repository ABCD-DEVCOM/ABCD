<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/record/toolbar.php
 *  Purpose:  Action buttons of the record detail (print, e-mail, reserve,
 *            permalink...). Sent to the modal inside the JSON of
 *            get_record_details.php, so the buttons are printed on one line.
 *
 *  Variables:
 *    $buttons  list of ['action', 'kind' => 'send'|'reserve'|'permalink', 'icon', 'label',
 *              'base', 'mfn', 'selection_id', 'permalink_id'] (see opac_record_toolbar_data())
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from classes/ToolButtons.php (OPAC themes, part 5)
 * -------------------------------------------------------------------------
 */

foreach ($buttons as $button) {
    $title_attr = 'title="' . htmlspecialchars($button['label']) . '"';
    $icon_html = !empty($button['icon']) ? '<i class="fas fa-' . htmlspecialchars($button['icon']) . '"></i>' : htmlspecialchars($button['label']);

    if ($button['kind'] === 'send') {
        echo ' <a href="javascript:SendTo(\'' . htmlspecialchars($button['action']) . '\', \'' . htmlspecialchars($button['selection_id']) . '\')" class="btn btn-sm btn-light me-1 mb-1" ' . $title_attr . '>' . $icon_html . '</a> ';
    } elseif ($button['kind'] === 'reserve') {
        echo ' <button class="btn btn-sm btn-light me-1 mb-1" ' . $title_attr . ' type="button" onclick="abrirModalReserva(\'' . htmlspecialchars($button['base']) . '\', \'' . htmlspecialchars($button['mfn']) . '\')">' . $icon_html . '</button> ';
    } elseif ($button['kind'] === 'permalink') {
        echo ' <button class="btn btn-sm btn-light me-1 mb-1" ' . $title_attr . ' type="button" data-base="' . htmlspecialchars($button['base']) . '" data-k="' . htmlspecialchars($button['permalink_id']) . '" onclick="showPermalinkModal(this)">' . $icon_html . '</button> ';
    }
}
