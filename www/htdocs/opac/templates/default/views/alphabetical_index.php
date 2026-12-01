<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/alphabetical_index.php
 *  Purpose:  Alphabetical index (index.php?indice=yes): alphabets, letters,
 *            "go to" box and the page of terms with their number of records.
 *            The pages of terms are reloaded by JavaScript (fetch of index.php),
 *            which reads #termos-container and the script with "ultimo =".
 *
 *  Variables:
 *    $first_alphabet     first alphabet ("" when there is none)
 *    $context            current context (ctx), or ""
 *    $request            titulo, db_path, lang, prefijoindice, base, modo (null when absent)
 *    $wxis_output        messages printed by WXIS while reading the index (errors)
 *    $alphabets          alphabets of the index
 *    $selected_alphabet  ALPHABET of opac.def, or null
 *    $alfa               "alfa" of the URL (keeps the selected alphabet open), or null
 *    $letters            [alphabet => list of letters, or null when the .tab file is missing]
 *    $has_keys           true when the index returned keys for this page
 *    $terms              terms of the page (see opac_index_entries())
 *    $primero, $ultimo   first and last key of the page, without the prefix (urlencoded)
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2016-01-01 gascencio Created (views/alfabetico.php)
 *  2026-12-01 rogercgui Moved to the theme (OPAC themes, part 6a)
 * -------------------------------------------------------------------------
 */

render_template('partials/browse/index_script.php', ['first_alphabet' => $first_alphabet]);
?>

<form name="iraFrm" onSubmit="IrA();return false" method="post">
	<?php if ($context != "") { ?>
		<input type="hidden" name="ctx" value="<?php echo htmlspecialchars($context); ?>">
	<?php } ?>
	<input type="hidden" name="titulo" value="<?php echo htmlspecialchars((string) $request["titulo"]) ?>">
	<input type="hidden" name="page" value="startsearch">
	<input type="hidden" name="Expresion" value="">
	<input type="hidden" name="coleccion">
	<?php
	foreach (['db_path', 'lang', 'prefijoindice', 'base', 'modo'] as $key) {
		if ($request[$key] !== null) echo "<input type=hidden name=$key value=\"" . htmlspecialchars($request[$key]) . "\">\n";
	}
	echo $wxis_output;
	?>

	<div id="indices">
		<h6 class="text-dark"><?php echo htmlspecialchars((string) $request["titulo"]) ?></h6>

		<div class="container">

			<?php if (count($alphabets) > 1) { ?>

				<select class="form-select" name="alfabeto" onchange="CambiarAlfabeto()" id="floatingSelect">
					<?php
					foreach ($alphabets as $alfabeto) {
						$alfabeto = trim($alfabeto);
						if (empty($alfabeto)) continue;
						$selected = ($selected_alphabet == $alfabeto) ? " selected" : "";
						echo "<option value=\"$alfabeto\" $selected>$alfabeto</option>\n";
					}
					?>
				</select>
				<label for="floatingSelect"><?php echo $msgstr["front_ira"]; ?></label>

		</div>

	<?php  } ?>

	<div id="collation" name="collation" style="position:relative;" class="row py-3">

		<?php
		// One block of letters per alphabet; CambiarAlfabeto() shows the chosen one
		$ixndiv = -1;
		foreach ($alphabets as $alfabeto) {
			$alfabeto = trim($alfabeto);
			if (empty($alfabeto)) continue;

			$ixndiv = $ixndiv + 1;
			$display = ($alfa !== null and $selected_alphabet == $alfabeto) ? "block" : "none";

			echo "<div id=$ixndiv style=\"margin-top:10px;display:$display;\">";
			if ($letters[$alfabeto] !== null) {
				foreach ($letters[$alfabeto] as $l_ix) {
					echo "<a class=\"btn btn-outline-primary btn-sm m-1\" href=\"javascript:Indice('$l_ix')\">$l_ix</a> ";
					echo "  ";
				}
				echo "</div>";
			}
		}
		if (count($alphabets) == 0) {
			foreach (["0-9", "A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z"] as $l_ix) {
				echo "<a href=\"javascript:Indice('$l_ix')\">$l_ix</a> ";
				echo "  ";
			}
		}
		?>
	</div>


	<div class="row py-3">
		<div class="col-md-8">
			<input class="form-control" type="text" name="ira" size="15">
		</div>

		<div class="col-md-4">
			<a class="btn btn-success" href="javascript:IrA()">
				<i class="fas fa-search"></i> <?php echo $msgstr["front_search"] ?>
			</a>
		</div>
	</div>

	<div class="row py-3">
		<div class="col-12">

<div id="termos-container">
    <?php
    if ($has_keys) {
        echo '<div class="index-container">';
        echo '<ul class="list-group">';

        foreach ($terms as $term) {
            $js_base = addslashes($term['base']);
            $js_expr_tr = htmlspecialchars(addslashes($term['expression']));
            $js_exist = addslashes($term['postings']);

            echo "<li class=\"list-group-item list-group-item-action bg-light\">";
            echo "<a href=\"javascript:BuscarTermoIndice('$js_base', '$js_expr_tr', '$js_exist')\">";
            echo $term['display'];
            echo " (" . htmlspecialchars($term['postings']) . ") ";
            echo "</a>";
            echo "</li>\n";
        }
        echo '</ul>';
        echo '</div>';
?>			<div class="index-footer">
				<a class="btn btn-outline-primary" href="javascript:VoltarIndice()">
					<i class="fas fa-angle-double-left"></i>
				</a>
				<a class="btn btn-outline-primary" href=javascript:ContinuarIndice()>
					<i class="fas fa-angle-double-right"></i>
				</a>

			</div>
			<script>
				ultimo = "<?php echo $ultimo; ?>";
				primero = "<?php echo $primero; ?>";
			</script>

		<?php }
		?>
		</div>
	</div>
	</div>
	</div>
</form> 

<script>
	ultimo = "<?php echo $ultimo; ?>";
	primero = "<?php echo $primero; ?>";
	// "Semeia" o histórico com a primeira página carregada
	if (indiceHistory.length === 0) {
		indiceHistory.push(primero);
	}
</script>

<?php if ($alfa === null or $alfa == "") { ?>

	<script>
		// Corrige: Verifica se o elemento "0" existe antes de manipulá-lo
		var firstAlphaCtrl = document.getElementById("0");
		if (firstAlphaCtrl) {
			firstAlphaCtrl.style.display = "block";
		}

		var collationCtrl = document.getElementById("collation");
		if (collationCtrl) {
			collationCtrl.style.display = "block";
		}
	</script>

<?php } ?>
