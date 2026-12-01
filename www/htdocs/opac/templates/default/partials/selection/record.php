<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/selection/record.php
 *  Purpose:  One selected record in the consolidated format of its database.
 *
 *  Variables:
 *    $content         output of the format (HTML made by the PFT)
 *    $cannot_reserve  true when opac_reserve.pft says the record cannot be reserved
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from PresentarRegistrosSelected() in includes/inc_selection.php (OPAC themes, part 5)
 * -------------------------------------------------------------------------
 */

echo "\n<div align=left style='margin-top:0px'>\n ";
if ($cannot_reserve) {
	echo "<strong><font color=red>" . ($msgstr["front_cannot_be_reserved"] ?? $msgstr["cannot_be_reserved"] ?? "") . "</font></strong><br>";
}
echo $content;
echo "<p></div>\n";
