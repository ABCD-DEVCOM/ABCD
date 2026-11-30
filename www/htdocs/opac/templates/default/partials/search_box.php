<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/search_box.php
 *  Purpose:  Box with the search form. $search_form_file is chosen by
 *            head.php from $search_form (free or detailed).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Created from the two copies in head.php (OPAC themes, part 2)
 * -------------------------------------------------------------------------
 */
?>
<div id="searchBox" class="card bg-white p-4 mb-4 rounded-0 shadow-sm">
    <?php include $search_form_file; ?>
</div>
