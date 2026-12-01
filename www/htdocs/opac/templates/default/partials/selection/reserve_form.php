<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/selection/reserve_form.php
 *  Purpose:  Reservation form of the selected records page (user id of the
 *            reader), followed by the disclaimer of opac_conf/<lang>/disclaimer.txt.
 *
 *  Variables:
 *    $fields       [name => value] of the request, kept as hidden fields
 *    $accion       action of the page (reserve_one shows a "back" button)
 *    $disclaimer   lines of disclaimer.txt
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from reserve_iframe.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */
?>

  <script>

		function EnviarReserva(){
			hayerror=0
			document.enviarreserva.items_por_reservar.value=items_por_reservar;
			if (Trim(document.enviarreserva.usuario.value)==''  ){
      			alert("<?php echo $msgstr["missing"]. " ".$msgstr["front_user_id"]?>")
      			hayerror=1
			}

			if (hayerror==1){
				return false
			}else{
				document.enviarreserva.submit()
  			}
		}
	</script>

<div class="py-3 my-3">
	<h3><?php echo $msgstr["reserve"]?></h3>
</div>

<form name=enviarreserva action=opac_statment_ex.php method=post onSubmit='EnviarReserva();return false' target=_top>
	<input type="hidden" name="mostrar_reserva" value="Y">
	<input type="hidden" name="items_por_reservar">

<?php foreach ($fields as $key => $value) { ?>
<input type=hidden name="<?php echo htmlspecialchars($key) ?>" value="<?php echo htmlspecialchars($value) ?>">
<?php } ?>

<div class="row g-3 py-2">

	<div class="col-auto">
		<label><?php echo $msgstr["front_user_id"]?>: </label>
	</div>

	<div class="col-auto">
		<input class="form-control" type="text" name="usuario" size="30">
	</div>

	<div class="col-auto">
		<input class="btn btn-success" type="submit" value="<?php echo $msgstr["front_send"]?> ">
	</div>
</div>

<?php
if ($accion=="reserve_one"){
	echo "&nbsp; &nbsp; <input type=button value=\" ".$msgstr["front_back"]." \" onclick=document.regresar.submit()>";
}
?>

</form>

<?php foreach ($disclaimer as $value) echo "$value<br>"; ?>
