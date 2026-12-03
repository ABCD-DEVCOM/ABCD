<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/theme_switch.php
 *  Purpose:  Theme selector of the top bar (THEME_SWITCH=Y in opac.def).
 *
 *  Variables (opac_theme_switch_data()): $current (active theme),
 *  $themes (list of ['name', 'label', 'url', 'active']).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-02 rogercgui Created
 * -------------------------------------------------------------------------
 */
?>
<div class="dropdown" id="theme-selector-wrapper">
	<button class="btn dropdown-toggle d-flex align-items-center gap-2 px-2" type="button" id="themeDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="<?php echo htmlspecialchars($msgstr['front_theme'], ENT_QUOTES, 'UTF-8'); ?>" style="color: inherit; border: none; background: transparent; box-shadow: none;">
		<i class="fas fa-palette" aria-hidden="true"></i>
		<span class="visually-hidden"><?php echo htmlspecialchars($msgstr['front_theme'], ENT_QUOTES, 'UTF-8'); ?></span>
	</button>
	<ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="themeDropdown" style="min-width: 150px; border-radius: 8px; overflow: hidden;">
		<li><h6 class="dropdown-header"><?php echo $msgstr['front_theme']; ?></h6></li>
		<?php foreach ($themes as $theme) { ?>
			<li>
				<a class="dropdown-item py-2<?php if ($theme['active']) echo ' active'; ?>" href="<?php echo htmlspecialchars($theme['url'], ENT_QUOTES, 'UTF-8'); ?>"<?php if ($theme['active']) echo ' aria-current="true"'; ?>>
					<?php echo htmlspecialchars($theme['label'], ENT_QUOTES, 'UTF-8'); ?>
				</a>
			</li>
		<?php } ?>
	</ul>
</div>
