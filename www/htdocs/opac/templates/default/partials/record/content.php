<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/record/content.php
 *  Purpose:  Content of the record detail: the output of the display format
 *            (PFT), or the XML formats shown as code.
 *
 *  Variables:
 *    $content  output of the format (HTML made by the PFT, or XML)
 *    $xml      true for the XML formats (xml_dc, xml_marc)
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from get_record_details.php (OPAC themes, part 5)
 * -------------------------------------------------------------------------
 */

if ($xml) {
    echo '<pre><code class="language-xml">' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '</code></pre>';
} else {
    echo $content;
}
