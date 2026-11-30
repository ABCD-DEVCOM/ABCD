<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/card_restricted.php
 *  Purpose:  Card shown in place of a record that needs a login with the right permission.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from views/record_card.php (OPAC themes, part 3: results list)
 * -------------------------------------------------------------------------
 */
?>
<?php $message = $msgstr["front_restricted_record_auth"] ?? "Este registro é restrito. Por favor, autentique-se com o nível de permissão adequado para visualizar."; ?>
<div class="card overflow-auto bg-white my-2">
            <div class="card-body">
                <p class="text-danger m-0">
                    <i class="fas fa-eye-slash"></i> <?php echo $message; ?>

                
             <a class="nav-link text-dark custom-top-link  mx-2" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
            <i class="fas fa-sign-in-alt"></i><?php echo $msgstr["front_login"]; ?>

            </a></p>
            </div>
          </div><?php
