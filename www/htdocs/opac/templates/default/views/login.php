<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/login.php
 *  Purpose:  Login form of the OPAC users (login.php), sent to dologin.php.
 *
 *  Variables:
 *    $context        current context (ctx), or ""
 *    $request_lang   lang of the request, or null
 *    $redirect_url   page to open after the login (RedirectUrl), or null
 *    $login_error    error of the last attempt, or null
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from login.php (OPAC themes, part 6b)
 * -------------------------------------------------------------------------
 */
?>

<script>
	function Enviar() {
		document.login.submit();
	}
</script>

<section>
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-md-7 col-lg-5 col-xl-4">

				<h1 class="h3 mb-4 fw-normal text-center mt-5"><?php echo $msgstr["login_form_title"] ?></h1>

				<main class="form-signin">

					<form name="login" method="post" action="dologin.php">

						<?php if (!empty($context)) { ?>
							<input type="hidden" name="ctx" value="<?php echo htmlspecialchars($context); ?>">
						<?php } ?>

						<input type="hidden" name="Opcion" value="login">

						<?php if ($request_lang !== null) { ?>
							<input type="hidden" name="lang" value="<?php echo htmlspecialchars($request_lang); ?>">
						<?php } ?>

						<?php if ($redirect_url !== null) { ?>
							<input type="hidden" name="RedirectUrl" value="<?php echo htmlspecialchars($redirect_url); ?>">
						<?php } ?>

						<?php if ($login_error !== null) { ?>
							<div class="alert alert-danger" role="alert"><?php echo $login_error; ?></div>
						<?php } ?>

						<div class="mb-3">
							<label for="login" class="form-label"><?php echo $msgstr["login_form_slogin"]; ?></label>
							<input type="text" class="form-control form-control-lg" name="login" id="login" required autofocus>
						</div>

						<div class="mb-3">
							<label for="password" class="form-label"><?php echo $msgstr["login_form_spass"]; ?></label>
							<input type="password" class="form-control form-control-lg" name="password" id="password" required>
						</div>

						<button type="submit" class="w-100 btn btn-primary btn-lg mb-2">
							<i class="fas fa-sign-in-alt"></i> <?php echo $msgstr["front_login"] ?>
						</button>

						<a href="javascript:history.back()" class="w-100 btn btn-secondary">
							<?php echo $msgstr["front_cancelar"] ?>
						</a>

					</form>
				</main>
			</div>
		</div>
	</div>
</section>
<div class="spacer">&#160;</div>

