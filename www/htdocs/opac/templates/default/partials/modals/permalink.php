<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/modals/permalink.php
 *  Purpose:  Modal with the permanent link of a record.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from views/footer.php (OPAC themes, part 2: page layout)
 * -------------------------------------------------------------------------
 */
?>
<div class="modal fade" id="permalinkModal" tabindex="-1" aria-labelledby="permalinkModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="permalinkModalLabel"><?php echo $msgstr["share_link"]; ?></h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<p><?php echo $msgstr["copy_share_link"]; ?></p>
				<div class="input-group">
					<input type="text" id="permalinkInput" class="form-control" value="" readonly>
					<button class="btn btn-primary" type="button" id="copyPermalinkButton" onclick="copyPermalink()">Copy</button>
				</div>
			</div>
		</div>
	</div>
</div>
