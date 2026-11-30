<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/detail_button.php
 *  Purpose:  Button that opens the record details modal. Variables: $base, $mfn.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from views/record_card.php (OPAC themes, part 3: results list)
 * -------------------------------------------------------------------------
 */
?>

        <button 
            type="button" 
            class="btn btn-sm btn-outline-primary me-2 open-detail-modal" 
            data-base="<?php echo htmlspecialchars($base); ?>" 
            data-mfn="<?php echo htmlspecialchars($mfn); ?>" 
            data-bs-toggle="modal" 
            data-bs-target="#recordDetailModal"
            title="<?php echo $msgstr["front_ver_detalhes"]; ?>">
            <i class="fas fa-search-plus"></i> <?php echo $msgstr["front_ver_detalhes"]; ?> 
        </button><?php
