<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/highlight.php
 *  Purpose:  Highlights the searched terms in the results (highlight.js).
 *            Variable: $terms (searched terms, without quotes).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from buscar_integrada.php (OPAC themes, part 3)
 * -------------------------------------------------------------------------
 */
?>
	<script language="JavaScript">
		// 3. Passamos os termos limpos para a função JS
		highlightSearchTerms("<?php echo addslashes($terms); ?>");
	</script>
