<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/export_word.php
 *  Purpose:  Selected records as a Word document (components/sendtoword.php):
 *            simple HTML downloaded as .doc.
 *
 *  Variables:
 *    $charset   charset of the document
 *    $groups    records by database: base, title, content, has_format
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from components/sendtoword.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */

echo "<html>";
echo "<meta http-equiv=\"Content-Type\" content='text/html;' charset='$charset'>";
echo "<body>";

foreach ($groups as $group) {
	echo "<hr style=\"border: 5px solid #cccccc;border-radius: 5px;\">";
	echo "<h3>" . $group['title'] . " (" . $group['base'] . ")</h3><br><br>";
	if (!$group['has_format']) {
		echo "Formato não encontrado para a base " . $group['base'] . ".";
		continue;
	}
	echo $group['content'];
	echo "<br><br>";
}

echo "</body>";
echo "</html>";
