<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/modals/processing.php
 *  Purpose:  Generic modal (#abcdModal) used by the scripts for progress and feedback.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from views/footer.php (OPAC themes, part 2: page layout)
 * -------------------------------------------------------------------------
 */
?>
<div class="modal fade" id="abcdModal" tabindex="-1" aria-labelledby="abcdModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h3 class="modal-title" id="abcdModalLabel">Processing...</h3>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<div class="modal-loading-spinner text-center" style="display: none;">
					<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
					<p class="mt-2">Please wait...</p>
				</div>
				<div class="modal-feedback-area" style="display: none;"></div>
			</div>
			<div class="modal-footer" style="display: none;"></div>
		</div>
	</div>
</div>
