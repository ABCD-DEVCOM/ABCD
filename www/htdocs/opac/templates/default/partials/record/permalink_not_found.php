<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/record/permalink_not_found.php
 *  Purpose:  Permalink page when no record has the key.
 *            Variables: $key (key of the URL), $expression (search made).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from components/permalink.php (OPAC themes, part 5)
 * -------------------------------------------------------------------------
 */

echo "<div class=\"container mt-4\">";
echo "<div class='alert alert-danger'>Registro não encontrado (Chave: " . htmlspecialchars($key) . ", Expressão: " . htmlspecialchars($expression) . ").</div>";
echo "</div>";
