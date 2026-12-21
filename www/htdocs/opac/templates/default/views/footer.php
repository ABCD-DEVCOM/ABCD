<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   footer.php
 *  Purpose:  Controls the footer of the pages in the OPAC
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2023-03-12 rogercgui Created
 *  2026-02-11 rogercgui Added support for social media links in the footer.
 *  2026-02-15 rogercgui Added support for a customizable HTML description in the footer.
 *  2026-09-29 rogercgui Added a hook for additional footer content if the function exists.
 *  2026-11-29 rogercgui footer.info/side_bar.info read by the engine (opac_footer_data()); modals and scripts moved to partials.
 *  2026-12-21 rogercgui Unused reserve confirmation modal removed (reserves use #abcdModal).
 * -------------------------------------------------------------------------
 */
?>

</div>
</div>
</div>
</main>
</div>

<?php
// Footer content (opac_conf/<lang>/footer.info and side_bar.info), read by the engine.
$footer = opac_footer_data($db_path, $lang);
?>

<footer class="py-5 mt-5 border-top bg-light custom-footer" id="footer">
	<div class="<?php echo "container" . (isset($container) ? $container : ""); ?>">

		<div class="row">

			<div class="col-md-3 mb-4">
				<div class="mb-3">
					<?php echo $footer['description']; ?>
				</div>
			</div>

			<?php foreach ($footer['sections'] as $section) {
				echo '<div class="col-md-3 mb-4">';
				echo '<h5 class="fw-bold text-uppercase">' . $section['title'] . '</h5>';
				echo '<ul class="nav flex-column">';
				foreach ($section['links'] as $link) {
					$target = $link['new_window'] ? 'target="_blank"' : '';
					echo '<li class="nav-item mb-2"><a href="' . $link['url'] . '" class="nav-link p-0 text-muted" ' . $target . '><i class="fas fa-angle-right me-2 small"></i>' . $link['label'] . '</a></li>';
				}
				echo '</ul></div>';
			} ?>
		</div>

		<div class="d-flex flex-column flex-sm-row justify-content-between py-4 my-4 border-top align-items-center">

			<div class="small text-muted mb-2 mb-sm-0 custom-footer">
				<?php echo $footer['copyright']; ?>
			</div>

			<?php if (!empty($footer['social_links'])) : ?>
				<ul class="list-unstyled d-flex mb-0">
					<?php foreach ($footer['social_links'] as $net) : ?>
						<li class="ms-3">
							<a class="link-dark fs-5" href="<?php echo $net['url']; ?>" target="_blank" title="<?php echo $net['name']; ?>">
								<i class="<?php echo $net['icon']; ?>"></i>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php toTop(); ?>
<?php include($Web_Dir . "forms.php"); ?>

<?php
// Modals used by the results, record details, reservations and login.
include get_template_file("partials/modals/record_detail.php");
include get_template_file("partials/modals/processing.php");
include get_template_file("partials/modals/permalink.php");
if (opac_show_login_modal()) {
	include get_template_file("partials/modals/login.php");
}

// Scripts, footer hook and the end of the document.
include get_template_file("layout/page_end.php");
