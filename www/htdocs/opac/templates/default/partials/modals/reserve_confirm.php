<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/modals/reserve_confirm.php
 *  Purpose:  Confirmation modal of a reservation.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from views/footer.php (OPAC themes, part 2: page layout)
 * -------------------------------------------------------------------------
 */
?>
<div class="modal fade" id="reserveConfirmModal" tabindex="-1" aria-labelledby="reserveConfirmModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h3 class="modal-title" id="reserveConfirmModalLabel"><?php echo $msgstr["reserve_confirm_title"]; ?></h3>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<div id="reserveModalBodyContent">
					<p><?php echo $msgstr["reserve_confirm_query"]; ?></p>
				</div>
				<div id="reserveModalLoading" style="display: none;" class="text-center">
					<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
					<p>Processing...</p>
				</div>
				<div id="reserveModalFeedback" style="display: none;"></div>
			</div>
			<div class="modal-footer" id="reserveModalFooter">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo $msgstr["front_cancelar"]; ?></button>
				<button type="button" class="btn btn-primary" id="reserveConfirmButton" onclick="executarReserva(this);"><?php echo $msgstr["reserve_confirm_button"]; ?></button>
			</div>
		</div>
	</div>
</div>
