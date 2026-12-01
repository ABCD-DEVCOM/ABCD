<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/advanced.php
 *  Purpose:  Advanced search page (avanzada.php): name of the database (or
 *            "all catalogs") and of the collection. The search form itself
 *            comes from the layout (head.php).
 *
 *  Variables:
 *    $title        name of the database, or "all catalogs"
 *    $collection   name of the collection, or null
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from avanzada.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */
?>
<span class=tituloBase><?php echo $title ?></span><?php if ($collection !== null) echo " (<strong><i>" . $collection . "<i></strong>)"; ?>

</p>

