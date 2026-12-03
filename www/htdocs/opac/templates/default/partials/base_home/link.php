<?php

/**
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/base_home/link.php
 *  Purpose:  External page section of the home page of a database: the
 *            address in a frame.
 *
 *  Variables: $section ['url', 'height'], $base, $charset
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-03 rogercgui Created (OPAC themes, part 9)
 * -------------------------------------------------------------------------
 */
?>
<iframe class="base-home-frame" style="width:100%; height:<?php echo (int) $section['height']; ?>px; border:0;" src="<?php echo htmlspecialchars($section['url'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy"></iframe>
