<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/card_pft.php
 *  Purpose:  Frame of a result card, written in the ISIS formatting
 *            language (PFT). WXIS runs it for each record, so HTML goes
 *            inside quotes ('...') and mfn, mstname, f(mfn,1,0) are PFT.
 *
 *  Variables (from opac_card_pft()):
 *    $num_registro  position of the record in the results (text)
 *    $buttons_pft   PFT of the toolbar buttons (record_toolbar.tab)
 *    $content_pft   path of the record format; included with @
 *    $base_label    name of the database
 *    $pontuacao     relevance score
 *  "@@@" is replaced by the details button (partials/results/detail_button.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from views/record_card.php (OPAC themes, part 3)
 * -------------------------------------------------------------------------
 */
?>

        '
        <div class="card-header bg-light p-2">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                <div class="form-check me-3"><?php echo $num_registro; ?>

                        <input class="form-check-input" type="checkbox" name="c_=',mstname,'_='f(mfn,1,0)'" id="c_=',mstname,'_='f(mfn,1,0)'" onclick="javascript:Seleccionar(this)">
                        <label class="form-check-label" for="c_=',mstname,'_='f(mfn,1,0)'">&nbsp;</label>
                    </div>
                    @@@
                </div>
                <div>
                    <div class="btn-group d-none d-md-block">
                    <?php echo $buttons_pft; ?>

                    </div>
                    <div class="btn-group d-block d-md-none">
                        <button type="button" class="btn btn-secondary dropdown-toggle btn-sm" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-ellipsis-v"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end"><?php echo $buttons_pft; ?></ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">'
        ,
        @<?php echo $content_pft; ?>

        ,
        '
            <div class="card-footer bg-transparent">
                <div style="font-size: 0.6em; color: #666;">
                <?php echo $msgstr["front_base"]; ?>: <?php echo $base_label; ?>: MFN'mfn' |  pts: <?php echo $pontuacao; ?>

                </div>
            </div>
        </div>
        <script>
            var cookie = getCookie("ABCD");
            if (cookie && cookie.indexOf("c_',mstname,'_'f(mfn,1,0),'|")!=-1){
                document.getElementById("c_',mstname,'_'f(mfn,1,0)'").setAttribute("checked", "checked");
            }
        </script>
        '
    