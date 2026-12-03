<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/theme_preview.php
 *  Purpose:  Bar shown while an administrator previews a theme
 *            (?preview_theme=<name>, from OPAC settings > Themes).
 *
 *  Variables (opac_theme_preview_data()): $name, $label, $enabled, $exit_url.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-03 rogercgui Created
 * -------------------------------------------------------------------------
 */
?>
<div id="theme-preview-bar" class="d-flex flex-wrap align-items-center justify-content-center gap-2 px-3 py-2 small" style="background:#fff3cd; color:#664d03; border-bottom:1px solid #ffda6a;">
	<i class="fas fa-eye" aria-hidden="true"></i>
	<span><?php echo $msgstr['front_theme_preview'] ?? 'Theme preview'; ?>: <strong><?php echo e($label); ?></strong> (<?php echo e($name); ?>)</span>
	<?php if (!$enabled) { ?>
		<span class="badge bg-secondary"><?php echo $msgstr['front_theme_preview_disabled'] ?? 'disabled'; ?></span>
	<?php } ?>
	<a class="btn btn-sm btn-outline-dark py-0" href="<?php echo e($exit_url); ?>"><?php echo $msgstr['front_theme_preview_exit'] ?? 'End preview'; ?></a>
</div>
