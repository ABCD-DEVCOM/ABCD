<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/base_home.php
 *  Purpose:  Home page of a database (index.php?base=, inicio_base.php)
 *            or of the site (index.php, site_home.json): its sections in
 *            the order set in Central. Each type has its
 *            partial in partials/base_home/ (text, hours, records, link).
 *
 *  Variables (opac_base_home_data()):
 *    $home   ['base' ('' on the home page of the site), 'charset', 'sections' => [['id', 'type', 'title', ...]]] or null
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from inicio_base.php (OPAC themes, part 6c)
 *  2026-12-03 rogercgui Sections (text, opening hours, records, external page)
 *  2026-12-03 rogercgui Also the home page of the site
 * -------------------------------------------------------------------------
 */

if ($home === null) {
	return;
}
?>
<style>
	.base-home-section { margin-bottom: 2rem; }
	.base-home-section > h4 { margin-bottom: 1rem; }
	.base-home-carousel { position: relative; }
	.base-home-carousel .base-home-track.results-container { display: flex !important; gap: 1rem; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; padding-bottom: .5rem; }
	.base-home-carousel .base-home-track > .registro-item { flex: 0 0 320px; max-width: 320px; scroll-snap-align: start; margin-bottom: 0 !important; }
	.base-home-carousel .base-home-nav { position: absolute; top: 40%; z-index: 2; border-radius: 50%; width: 2.5rem; height: 2.5rem; padding: 0; opacity: .85; }
	.base-home-carousel .base-home-prev { left: -.75rem; }
	.base-home-carousel .base-home-next { right: -.75rem; }
	.base-home-carousel.no-overflow .base-home-nav { display: none; }
	.base-home-hours th { font-weight: 600; padding-right: 1.5rem; white-space: nowrap; }
</style>
<div class="base-home<?php if ($home['base'] === '') echo ' site-home'; ?>" data-base="<?php echo htmlspecialchars($home['base'], ENT_QUOTES, 'UTF-8'); ?>">
	<?php
	foreach ($home['sections'] as $section) {
		echo '<section class="base-home-section base-home-' . $section['type'] . '" id="' . htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8') . '">';
		if ($section['title'] !== '') {
			echo '<h4>' . htmlspecialchars($section['title'], ENT_QUOTES, $home['charset']) . '</h4>';
		}
		render_template('partials/base_home/' . $section['type'] . '.php', ['section' => $section, 'base' => $home['base'], 'charset' => $home['charset']]);
		echo '</section>';
	}
	?>
</div>
<script>
	// Carousels: the arrows only when the cards do not fit
	document.addEventListener('DOMContentLoaded', function() {
		document.querySelectorAll('.base-home-carousel').forEach(function(carousel) {
			var track = carousel.querySelector('.base-home-track');
			var check = function() {
				carousel.classList.toggle('no-overflow', track.scrollWidth <= track.clientWidth + 1);
			};
			check();
			window.addEventListener('resize', check);
		});
	});
</script>
