<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/base_home.php
 *  Purpose:  Home page of a database (inicio_base.php): an address shown in
 *            a frame ([LINK]) or a text file of opac_conf/<lang> ([TEXT]).
 *
 *  Variables:
 *    $home   ['type' => 'link', 'url'] or ['type' => 'text', 'lines'], or null
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from inicio_base.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */

if ($home !== null && $home['type'] == 'link') {
	echo "<iframe frameborder=\"0\" id=idf width=100% height=2000   src=\"" . htmlspecialchars($home['url']) . "\"></iframe>";
}
if ($home !== null && $home['type'] == 'text') {
	foreach ($home['lines'] as $value) {
		echo "$value<br>";
	}
}
?>

<script>
function setIframeHeight(iframe) {
	if (iframe) {
		var iframeWin = iframe.contentWindow || iframe.contentDocument.parentWindow;
		if (iframeWin.document.body) {
			iframe.height = iframeWin.document.documentElement.scrollHeight || iframeWin.document.body.scrollHeight;
		}
	}
};

window.onload = function () {
	setIframeHeight(document.getElementById('idf'));
};
</script>
