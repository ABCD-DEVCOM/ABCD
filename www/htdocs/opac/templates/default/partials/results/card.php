<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/card.php
 *  Purpose:  One result card. $lines are the HTML lines produced by
 *            card_pft.php and the record format; "@@@" marks the place of
 *            the details button. Variables: $base, $mfn, $lines.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from views/record_card.php (OPAC themes, part 3: results list)
 * -------------------------------------------------------------------------
 */
?>
<?php
$detail_button = render_template('partials/results/detail_button.php', ['base' => $base, 'mfn' => $mfn], true);
echo "<div class='registro-item card mb-4'>";
foreach ($lines as $line) {
    echo str_replace("@@@", $detail_button, $line) . "\n";
}
echo "</div>";
