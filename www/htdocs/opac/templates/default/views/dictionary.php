<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/dictionary.php
 *  Purpose:  Dictionary of terms (diccionario_integrado.php), opened in a
 *            modal or popup from the search forms. Hides the page layout and
 *            shows the list of terms of the chosen field.
 *
 *  Variables:
 *    $context      current context (ctx), or ""
 *    $request      campo, Opcion, alcance, LastKey, Seleccionados, llamado_desde,
 *                  criterios (null when absent)
 *    $mobile       true on mobile devices (partials/browse/dictionary_mobile.php)
 *    $dictionary   terms, last_key, delimiter (see opac_dictionary_terms())
 *    $wxis_output  messages printed by WXIS while reading the terms (errors)
 *    $preserved    [name => value] of the search that opened the dictionary
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from diccionario_integrado.php (OPAC themes, part 6a)
 * -------------------------------------------------------------------------
 */
?>
<style>
	/* Esconde elementos estruturais do OPAC principal */
	#header,
	/* Topo com logo */
	#searchBox,
	/* Caixa de busca "Em todos os catálogos" */
	#sidebar,
	/* Barra lateral de facetas */
	.custom-sidebar,
	footer,
	/* Rodapé */
	.navbar,
	.breadcrumb,
	#cookie_div,
	.d-md-none,
	/* Botão "Show filters" */
	button[data-bs-target="#sidebar"] {
		display: none !important;
	}

	/* Ajusta o container para ocupar a tela do popup */
	body {
		background-color: #fff !important;
		padding: 10px !important;
		overflow-x: hidden;
	}

	/* Reseta margens que o layout principal possa ter colocado */
	#page {
		margin: 0 !important;
		padding: 0 !important;
		width: 100% !important;
		max-width: 100% !important;
	}

	/* Estilo do container do dicionário */
	#diccionario_content {
		background: #fff;
	}
</style>

<script>
	document.onkeypress = function(evt) {
		var c = document.layers ? evt.which :
			document.all ? event.keyCode :
			evt.keyCode;
		if (c == 13) NavegarDiccionario(this, 3)
		return true;
	};
</script>

<div id="page" class="container-fluid">
	<div class="row">
		<div class="col-12">
			<h4>
				<?php if ($request["campo"] !== null) echo htmlspecialchars($request["campo"]); ?>
			</h4>
		</div>
	</div>

	<form name="diccionario" method="post" action="diccionario_integrado.php">
		<?php if ($context != "") { ?>
			<input type="hidden" name="ctx" value="<?php echo htmlspecialchars($context); ?>">
		<?php } ?>

		<input type="hidden" name="page" value="startsearch">

		<?php
		if ($request["Opcion"] == "libre") {
		?>
			<label><?php echo $msgstr["front_unir_con"] ?></label>
			<div class="form-check form-check-inline">
				<input class="form-check-input" type="radio" value="and" name="alcance" id="and" <?php if ($request["alcance"] == "and") echo "checked" ?>>
				<label class="form-check-label" for="and"><?php echo $msgstr["front_and"] ?></label>
			</div>
			<div class="form-check form-check-inline">
				<input class="form-check-input" type="radio" value="or" name="alcance" id="or" <?php if ($request["alcance"] == "or") echo "checked" ?>>
				<label class="form-check-label" for="or"><?php echo $msgstr["front_or"] ?></label>
			</div>
		<?php
		} else {
			echo "<input type=hidden name=alcance>\n";
		}

		echo $wxis_output;
		if ($mobile) {
			echo "<div class='alert alert-info py-1'><small>" . ($msgstr["front_clic_sobre"] ?? $msgstr["clic_sobre"] ?? "") . " <input type=checkbox> " . ($msgstr["front_para_sel"] ?? $msgstr["para_sel"] ?? "") . " | <i class='fas fa-times'></i> " . ($msgstr["front_remover_sel"] ?? $msgstr["remover_sel"] ?? "") . "</small></div>";
			render_template('partials/browse/dictionary_mobile.php', $dictionary + ['request' => $request]);
		} else {
			echo "<div class='alert alert-info py-1'><small>" . $msgstr["front_dbl_clic"] . "</small></div>";
			render_template('partials/browse/dictionary_desktop.php', $dictionary + ['request' => $request]);
		}
		?>

		<?php
		// Values kept from the search that opened the dictionary
		foreach ($preserved as $campo => $valor) {
			echo "<input type='hidden' name='$campo' value=\"" . htmlspecialchars($valor) . "\">\n";
		}
		?>

		<input type="hidden" name="Navegacion" value="">
		<input type="hidden" name="LastKey" value="<?php echo htmlspecialchars((string) $request['LastKey']); ?>">
		<input type="hidden" name="Seleccionados" value="<?php echo htmlspecialchars((string) $request['Seleccionados']); ?>">

	</form>

	<div class="row m-3">
		<div class="col text-center">
			<button class="btn btn-secondary" type="button" onclick="if(window.parent && window.frameElement){ var m=window.parent.bootstrap.Modal.getInstance(window.parent.document.getElementById('diccionarioModal')); if(m) m.hide(); } else { window.close(); }">
				<i class="fas fa-times"></i> <?php echo $msgstr["close"] ?? "Fechar"; ?>
			</button>
		</div>
	</div>
	
</div>

<script>
	Opcion = '<?php echo htmlspecialchars((string) $request["Opcion"]); ?>';
</script>

</body>

</html>