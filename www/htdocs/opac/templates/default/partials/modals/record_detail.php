<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/modals/record_detail.php
 *  Purpose:  Full-screen modal that shows the record details.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from views/footer.php (OPAC themes, part 2: page layout)
 * -------------------------------------------------------------------------
 */
?>
<div class="modal fade" id="recordDetailModal" tabindex="-1" aria-labelledby="recordDetailModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-fullscreen">
		<div class="modal-content">
			<div class="modal-header">
				<h3 class="modal-title" id="recordDetailModalLabel"><?php echo $msgstr["front_detalhes_registro"]; ?></h3>
				<div id="modalFormatSelectorContainer" class="ms-auto me-3" style="min-width: 200px;"></div>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<div id="modalLoadingIndicator" class="text-center my-5" style="display: none;">
					<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
					<p class="mt-2"><?php echo $msgstr["loading"]; ?></p>
				</div>
				<div id="modalRecordContent"></div>
			</div>
			<div class="modal-footer d-flex justify-content-between">
				<div id="modalActionButtons" class="d-flex flex-wrap"></div>
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo $msgstr["close"]; ?></button>
			</div>
		</div>
	</div>
</div>
