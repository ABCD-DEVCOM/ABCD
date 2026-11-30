<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/search/detailed.php
 *  Purpose:  Detailed search: title, the form of avanzada.tab and the
 *            expert search box.
 *
 *  Variables (components/search_detailed.php): $print_title, $collection
 *  (name or null), $form (variables of partials/search/detailed_form.php),
 *  $request (parameters sent again in the "back" form).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from components/search_detailed.php (OPAC themes, part 4)
 * -------------------------------------------------------------------------
 */

echo "<div class='titulo-base-container mb-3'>";
if ($collection !== null) {
	echo " <small class='text-muted'>(<strong><i>" . htmlspecialchars($collection, ENT_QUOTES, 'UTF-8') . "</i></strong>)</small>";
}
echo "</div>";
?>

<h4 class="mb-3"><?php echo $msgstr["buscar_d"]." (".$print_title.")"; ?></h4>

<?php
// Detailed search form
render_template('partials/search/detailed_form.php', $form);
?>

<form name="back" method="post" action="./" onSubmit="Javascript:return false">
	<input type="hidden" name="page" value="startsearch">
	<?php
	// Every parameter of the request is sent again (arrays as name[])
	foreach ($request as $var => $value) {
		if (is_array($value)) {
			// Se for array (ex: camp[]), cria um input para cada item
			foreach ($value as $item) {
				if (is_string($item)) {
					echo "<input type='hidden' name='" . htmlspecialchars($var) . "[]' value=\"" . urlencode(trim($item)) . "\">\n";
				}
			}
		} else {
			// Se for string, processa normalmente
			// Verifica se é string para evitar erro em outros tipos
			if (is_string($value)) {
				echo "<input type='hidden' name='" . htmlspecialchars($var) . "' value=\"";
				if (trim($value) != '""') echo urlencode($value);
				echo "\">\n";
			}
		}
	}
	?>
</form>

<hr class="my-5">

<h5 class="mb-3 text-secondary"><i class="fas fa-terminal"></i> <?php echo $msgstr["buscar_a"]; ?></h5>
<div class="row bg-light p-3 border rounded mx-0">
	<div class="col-12 mb-2 p-0">
		<label class="form-label text-muted small"><?php echo $msgstr["buscar_a_h"]; ?></label>
		<textarea id="expert_search_query" class="form-control font-monospace" rows="3" placeholder='(TN_DECRETO) and (RE_JUNTA DEPARTAMENTAL)'></textarea>
	</div>
	<div class="col-12 col-md-4 px-0 mt-2">
		<button type="button" class="btn btn-dark w-100" onclick="PrepararExpresionExperta()">
			<i class="fas fa-search"></i> <?php echo $msgstr["buscar_a_exec"]; ?>
		</button>
	</div>
</div>