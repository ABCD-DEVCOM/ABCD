<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/record/restricted.php
 *  Purpose:  Content of the record detail when the record needs a login
 *            with a higher permission level.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from get_record_details.php (OPAC themes, part 5)
 * -------------------------------------------------------------------------
 */

echo '<div class="alert alert-danger m-3"><i class="fas fa-eye-slash"></i> ' . ($msgstr["front_restricted_record_auth"] ?? "Este registro é restrito. Por favor, autentique-se com o nível de permissão adequado para visualizar.") . '</div>';
