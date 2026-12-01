<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/selection/mail_form.php
 *  Purpose:  E-mail form of the selected records page, sent to
 *            controllers/control_mail.php (EnviarCorreo() checks it).
 *
 *  Variables:
 *    $fields   [name => value] of the request, kept as hidden fields
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from components/mail_form.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */
?>
<form name="correo" action="controllers/control_mail.php" method="post" onSubmit='EnviarCorreo();return false'>
<?php foreach ($fields as $var => $value) { ?>
<input type='hidden' name='<?php echo htmlspecialchars($var, ENT_QUOTES, 'UTF-8') ?>' value='<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>'>
<?php } ?>

	<div class="g-3 py-2">
		<label><?php echo $msgstr["front_name"]?></label>
		<input class="form-control" type="text" name="nombre" size="55">
	</div>

	<div class="g-3 py-2">
		<label><?php echo $msgstr["front_to_mail"]?></label>
		<input class="form-control" type="email" name="email" size="55">
	</div>

	<div class="g-3 py-2">
		<label><?php echo $msgstr["front_comments"]?></label>
		<textarea  class="form-control" rows="3" cols="60" name="comentario"></textarea>
	</div>

	<div class="g-2 py-2">
		<div class="col-auto">
			<input class="btn btn-success" type="submit" value="<?php echo $msgstr["front_send"]?> ">
		</div>

	</div>
</form>
