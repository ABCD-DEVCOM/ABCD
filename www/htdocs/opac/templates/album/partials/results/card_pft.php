<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/album/partials/results/card_pft.php
 *  Purpose:  Frame of a result card of the album theme, written in the ISIS
 *            formatting language (PFT): the record format (the image and the
 *            caption) first, then a small bar with the selection checkbox,
 *            the details button and the toolbar buttons in a menu.
 *            See templates/default/partials/results/card_pft.php.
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
 *  2026-12-01 rogercgui Created (OPAC themes, part 7c: album theme)
 * -------------------------------------------------------------------------
 */
?>

        '
        <div class="card-body album-body">'
        ,
        @<?php echo $content_pft; ?>

        ,
        '
        </div>
        <div class="card-footer album-bar">
            <div class="form-check m-0" title="<?php echo $base_label; ?> - MFN 'mfn'"><span class="album-num"><?php echo $num_registro; ?></span>
                <input class="form-check-input" type="checkbox" name="c_=',mstname,'_='f(mfn,1,0)'" id="c_=',mstname,'_='f(mfn,1,0)'" onclick="javascript:Seleccionar(this)">
                <label class="form-check-label" for="c_=',mstname,'_='f(mfn,1,0)'">&nbsp;</label>
            </div>
            @@@
            <div class="btn-group">
                <button type="button" class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-ellipsis-v"></i></button>
                <ul class="dropdown-menu dropdown-menu-end"><?php echo $buttons_pft; ?></ul>
            </div>
        </div>
        <script>
            var cookie = getCookie("ABCD");
            if (cookie && cookie.indexOf("c_',mstname,'_'f(mfn,1,0),'|")!=-1){
                document.getElementById("c_',mstname,'_'f(mfn,1,0)'").setAttribute("checked", "checked");
            }
        </script>
        '
