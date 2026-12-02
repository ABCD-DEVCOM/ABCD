<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/album/partials/results/card.php
 *  Purpose:  One result card of the album theme. $lines are the HTML lines
 *            produced by card_pft.php and the record format; "@@@" marks the
 *            place of the details button. Variables: $base, $mfn, $lines.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Created (OPAC themes, part 7c: album theme)
 * -------------------------------------------------------------------------
 */

$detail_button = render_template('partials/results/detail_button.php', ['base' => $base, 'mfn' => $mfn], true);
echo "<div class='registro-item card album-card'>";
foreach ($lines as $line) {
    echo str_replace("@@@", $detail_button, $line) . "\n";
}
echo "</div>";
