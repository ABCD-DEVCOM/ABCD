<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/modals/login.php
 *  Purpose:  Login modal. Included by views/footer.php when opac_show_login_modal() is true
 *            (visitor not logged in and an online service is enabled).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from views/footer.php (OPAC themes, part 2: page layout)
 * -------------------------------------------------------------------------
 */
?>
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="loginModalLabel"><?php echo $msgstr["login_form_title"]; ?></h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<form name="loginModalForm" method="post" action="dologin.php">
					<?php if (isset($actual_context) && $actual_context != "") { ?>
						<input type="hidden" name="ctx" value="<?php echo htmlspecialchars($actual_context); ?>">
					<?php } ?>
					<?php $current_url = htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8'); ?>
					<input type="hidden" name="RedirectUrl" value="<?php echo $current_url; ?>">
					<input type="hidden" name="Opcion" value="login">
					<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">

					<?php if (isset($_GET['login_error'])) {
						echo '<div class="alert alert-danger" role="alert">' . $msgstr["err_login_form"] . '</div>';
					} ?>

					<div class="mb-3">
						<label for="modalLogin" class="form-label"><?php echo $msgstr["login_form_slogin"]; ?></label>
						<input type="text" class="form-control" name="login" id="modalLogin" required>
					</div>
					<div class="mb-3">
						<label for="modalPassword" class="form-label"><?php echo $msgstr["login_form_spass"]; ?></label>
						<input type="password" class="form-control" name="password" id="modalPassword" required>
					</div>
					<button type="submit" class="w-100 btn btn-primary">
						<i class="fas fa-sign-in-alt"></i> <?php echo $msgstr["front_entrar"] ?>
					</button>
				</form>
			</div>
		</div>
	</div>
</div>
<?php if (isset($_GET['login_error'])) : ?>
	<script>
		document.addEventListener('DOMContentLoaded', function() {
			var loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
			loginModal.show();
		});
	</script>
<?php endif; ?>
