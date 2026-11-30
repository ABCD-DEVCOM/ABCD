<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/search/detailed_form.php
 *  Purpose:  Detailed (advanced) search form: one row per field of
 *            avanzada.tab, with the dictionary button and the operator.
 *
 *  Variables (opac_detailed_form_data() and DibujarFormaBusqueda()):
 *    $missing_file, $missing_message  avanzada.tab not found (path, message)
 *    $fields       lines of avanzada.tab ("Label|PREFIX|...")
 *    $expressions, $operators  values of a previous search, by row
 *    $rows         index of the last row
 *    $db_path, $ctx, $request  values sent again in hidden fields
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from functions/form_search_detailed.php (OPAC themes, part 4)
 * -------------------------------------------------------------------------
 */

$camposbusqueda = $fields;
$EX = $expressions;
$OP = $operators;
$Tope = $rows;

if ($missing_file !== null) {
	echo "<br><br><font color=red><h4>";
	if ($missing_message != "")
		echo $missing_message . "<br>";
	echo "No existe $missing_file</font></h4>";
}

echo "<script>\n";
echo "var dt= new Array()\n";
foreach ($camposbusqueda as $ix => $linea) {
	echo "dt[" . $ix . "]=\"" . rtrim($linea) . "\"\n";
}
?>

	</script>

	<p><?php echo $msgstr["front_mensajeb"]; ?></p>

	<form name="diccio" method="post" action="diccionario_integrado.php">
		<input type="hidden" name="base" value="<?php echo isset($request["base"]) ? $request["base"] : ""; ?>">
		<input type="hidden" name="cipar" value="<?php echo isset($request["base"]) ? $request["base"] . ".par" : ""; ?>">
		<input type="hidden" name="Opcion" value="diccionario">
		<input type="hidden" name="prefijo" value="">
		<input type="hidden" name="campo" value="">
		<input type="hidden" name="id" value="">
		<input type="hidden" name="Diccio" value="">
		<input type="hidden" name="Sub_Expresion" value="">
		<input type="hidden" name="Campos" value="">
		<input type="hidden" name="Operadores" value="">

		<input type="hidden" name="db_path" value="<?php echo isset($db_path) ? $db_path : ""; ?>">

		<input type="hidden" name="lang" value="<?php echo isset($request["lang"]) ? $request["lang"] : ""; ?>">

		<?php if ($ctx != "") { ?>
			<input type="hidden" name="ctx" value="<?php echo htmlspecialchars($ctx); ?>">
		<?php } ?>
	</form>
	<div id="registro">

		<form method="GET" name="forma1" action="buscar_integrada.php" onSubmit="Javascript:return false">
			<?php
			if (isset($request["db_path"]))     echo "<input type=hidden name=db_path value=" . $request["db_path"] . ">\n";
			if (isset($request["lang"]))     echo "<input type=hidden name=lang value=" . $request["lang"] . ">\n";
			if (isset($request["modo"]))     echo "<input type=hidden name=modo value=" . $request["modo"] . ">\n";
			if (isset($request["base"]))     echo "<input type=hidden name=base value=" . $request['base'] . ">\n";
			if (isset($request["coleccion"])) echo "<input type=hidden name=coleccion value=\"" . $request["coleccion"] . "\">";
			if (isset($request["indice_base"]))     echo "<input type=hidden name=base value=" . $request['indice_base'] . ">\n";
			if (isset($request["Formato"])) echo "<input type=hidden name=Formato value=\"" . $request["Formato"] . "\">\n";
			if (isset($request['ctx'])) {
				echo '<input type="hidden" name="ctx" value="' . htmlspecialchars($request['ctx']) . '">';
			}
			?>

			<input type="hidden" name="page" value="startsearch">
			<input type="hidden" name="Opcion" value="directa">
			<input type="hidden" name="resaltar" value=S>
			<input type="hidden" name="Campos" value="">
			<input type="hidden" name="Operadores" value="">
			<input type="hidden" name="Expresion" value="">
			<input type="hidden" name="llamado_desde" value="avanzada.php">

			<div class="row">
				<div class="col-4"><?php echo $msgstr["front_campo"]; ?></div>
				<div class="col-6"><?php echo $msgstr["front_expr_b"]; ?></div>
			</div>

			<?php
			for ($jx = 0; $jx <= $Tope; $jx++) {
			?>
				<div class="row">
					<div class="col-10 col-sm-3 px-1 my-2">
						<select name="camp[]" class="form-select form-select-sm">

							<?php
							$asel = "";
							for ($i = 0; $i < count($camposbusqueda); $i++) {
								$asel = "";
								$c = explode('|', $camposbusqueda[$i]);
								if ($i == $jx) $asel = " selected";
								echo "<option value=\"" . $c[1] . "\" $asel>" . $c[0] . "</option>\n";
							}
							?>
						</select>
					</div>

					<div class="col-2 col-sm-1 px-1 my-2">
						<a class="btn btn-secondary btn-sm" href="javascript:Diccionario(<?php echo $jx; ?>)">
							<i class="fas fa-book" alt="<?php echo $msgstr["front_indice"]; ?>" title="<?php echo $msgstr["front_indice"]; ?>"></i>
						</a>
					</div>

					<div class="col-12 col-sm-6 px-1 my-2">
						<?php echo '<input class="form-control form-control-sm" type="text" size="80" name="Sub_Expresiones[]"';
						echo "value='";
						if (isset($request["Seleccionados"])) {
							if ($request["Diccio"] == $jx) {
								if ($request["Seleccionados"] != '""') echo $request["Seleccionados"];
							} else {
								if (isset($EX[$jx])) {
									if ($EX[$jx] != '""') echo $EX[$jx];
								}
							}
						} else {
							if (isset($EX[$jx])) {
								if ($EX[$jx] != '""') echo $EX[$jx];
							}
						}
						echo "' >";
						?>
					</div>

					<?php if ($jx < $Tope) { ?>
						<div class="col-12 col-sm-2 px-1 my-2">
							<select name="oper[]" id="oper_<?php echo $jx; ?>" size="1" class="form-select form-select-sm">
								<option value="and" <?php if (!isset($OP[$jx]) or $OP[$jx] == "and" or $OP[$jx] == "") echo " selected"; ?>>AND</option>
								<option value="or" <?php if (isset($OP[$jx]) and $OP[$jx] == "or") echo " selected"; ?>>OR</option>
							</select>
						<?php } else { ?>
							<input type="hidden" name="oper[]" id="oper_<?php echo $jx; ?>">
						<?php } ?>
						</div>
				</div><?php } ?>
			<div class="row g-3 py-2">
				<div class="col-md-4 col-xs-12 d-grid gap-2 d-xs-block">
					<input class="btn btn-secondary" type="button" id="search-submit" value="<?php echo $msgstr["front_back"] ?>" onclick="javascript:history.back()">
				</div>
				<div class="col-md-4 col-xs-12 d-grid gap-2 d-xs-block">
					<input class="btn btn-light" type="button" onclick="javascript:LimpiarBusqueda()" value="<?php echo $msgstr["front_limpiar"]; ?>">
				</div>
				<div class="col-md-4 col-xs-12 d-grid gap-2 d-xs-block">
					<input class="btn btn-success" type="button" onclick="javascript:PrepararExpresion()" value="<?php echo $msgstr["front_search"]; ?>">
				</div>
			</div>
		</form>

	</div>

	<div style='overflow: hidden;text-align:left; float:right;display:block;' id='mensajes'></div>

	<div class="modal fade" id="diccionarioModal" tabindex="-1" aria-labelledby="diccionarioModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header bg-light">
					<h5 class="modal-title" id="diccionarioModalLabel">
						<i class="fas fa-book"></i> <?php echo $msgstr["front_diccio"] ?? "Dicionário"; ?>
					</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body p-0">
					<iframe name="diccionarioIframe" id="diccionarioIframe" style="width:100%; height:500px; border:none;" src="about:blank"></iframe>
				</div>
			</div>
		</div>
	</div>

