<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/mail_sent.php
 *  Purpose:  Page shown after the selected records are sent by e-mail
 *            (controllers/control_mail.php): the message sent and a button
 *            back to the search.
 *
 *  Variables:
 *    $date          date and time of the sending
 *    $body          HTML of the message
 *    $send_output   messages printed while sending (errors)
 *    $fields        [name => value] of the request, kept in the "back" form
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from controllers/control_mail.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */
?>
<h3><?php echo $msgstr["front_mail_sent"] . " " . $date ?></h3>
<?php echo $body; ?>
<?php echo $send_output; ?>

<form name="regresar" action="../buscar_integrada.php" method="post">
	<?php foreach ($fields as $key => $value) { ?>
		<input type=hidden name="<?php echo htmlspecialchars($key) ?>" value="<?php echo htmlspecialchars($value) ?>">
	<?php } ?>
	<input type="submit" name="regresar_btn" class="btn btn-primary" value="<?php echo $msgstr["back"]; ?>">
</form>

