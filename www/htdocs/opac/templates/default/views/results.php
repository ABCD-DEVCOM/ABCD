<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/results.php
 *  Purpose:  Search results page (content area). The search, the record
 *            cards and the restriction checks are done by buscar_integrada.php;
 *            this view only prints them.
 *
 *  Variables:
 *    $collection_title  title of the collection being browsed, or null
 *    $total             number of records found
 *    $header            data of partials/results/header.php, or null when $total is 0
 *    $gate_warning      text of the "too many results for relevance" notice, or null
 *    $cards             list of ['type' => 'card'|'restricted', 'base', 'mfn', 'lines',
 *                       'output' => messages printed by WXIS for this record (errors)]
 *    $wxis_output       messages printed by WXIS while fetching the cards (errors)
 *    $hidden_records    records of this page hidden by the restriction settings
 *    $shown_records     records of this page that were printed
 *    $sort              data of partials/results/sort_dropdown.php
 *    $pagination_top, $pagination_bottom  data of partials/results/pagination.php
 *    $count, $desde     records per page and first record of this page
 *    $select_formato    HTML of the format selector
 *    $form              values of the "continuar" form (see buscar_integrada.php)
 *    $switching_mode    true when the visitor just switched to the advanced search
 *    $no_term           true when the search had no term ("$") and SHOW_ALL_RECORDS is not Y
 *    $external          data of partials/results/external_sources.php, or null
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from buscar_integrada.php (OPAC themes, part 3: results list)
 *  2026-12-01 rogercgui Each card with the theme of its database (OPAC themes, part 7b)
 *  2026-12-02 rogercgui Notice for a search with no term
 *  2026-12-04 rogercgui "Other sources" block (external sources, part 4)
 * -------------------------------------------------------------------------
 */

if ($collection_title !== null) {
	echo "<div style='margin-top:30px;display: block;width:100%;font-size:12px;'><h3>$collection_title</h3></div>";
}

if ($header !== null) {
	echo render_template('partials/results/header.php', $header, true);
}

// Search with no term ("$") and SHOW_ALL_RECORDS not Y: nothing was searched
if (!empty($no_term)) {
	echo '<div class="alert alert-info mt-2" role="alert"><i class="fas fa-info-circle"></i> ' . ($msgstr["front_type_search_term"] ?? "Type one or more words to search.") . '</div>';
}
?>

<!-- INÍCIO DO COLLAPSE DOS RESULTADOS -->
<div class="collapse show" id="collapseSearchResults">

	<div class="d-flex flex-wrap justify-content-between align-items-center">

		<div class="col-8 col-md-auto mb-2 mb-md-0">
			<?php echo render_template('partials/results/sort_dropdown.php', $sort, true); ?>
		</div>

		<div class="col-12 col-md-auto">
			<?php render_template('partials/results/pagination.php', $pagination_top); ?>
		</div>
	</div> <!--align-items-center-->


	<form name="continuar" action="./" method="get">

		<input type="hidden" name="page" value="startsearch">
		<input type="hidden" name="integrada" value="">
		<input type="hidden" name="existencias">
		<input type="hidden" name="Campos" value="<?php echo htmlspecialchars($form['Campos']); ?>">
		<input type="hidden" name="Operadores" value="<?php echo htmlspecialchars($form['Operadores']); ?>">
		<?php

		if ($form['ctx'] != "") { ?>
			<input type="hidden" name="ctx" value="<?php echo htmlspecialchars($form['ctx']); ?>">
		<?php }

		if ($form['Sub_Expresion'] !== null) echo '<input type="hidden" name="Sub_Expresion" value="' . htmlspecialchars($form['Sub_Expresion']) . '">';
		if ($form['facetas'] !== null) echo '<input type="hidden" name="facetas" value="' . htmlspecialchars($form['facetas']) . '">';
		echo '<input type="hidden" name="Expresion" value="' . htmlspecialchars($form['Expresion']) . '">';

		if ($total > 0) {

			if ($gate_warning !== null) {
				echo '<div class="alert alert-info mt-2" role="alert"><small><i class="fas fa-info-circle"></i> ' . $gate_warning . '</small></div>';
			}

			echo '<div class="results-container" id="results">';
			echo $wxis_output;

			foreach ($cards as $card) {
				echo $card['output'];
				if ($card['type'] === 'restricted') {
					render_template('partials/results/card_restricted.php');
				} else {
					// Each record with the theme of its database, when it has one
					render_record_template($card['base'], 'partials/results/card.php', ['base' => $card['base'], 'mfn' => $card['mfn'], 'lines' => $card['lines']]);
				}
			}

			echo '</div>'; // End of #results

			if ($hidden_records > 0) {
				$mensagem_rodape = $msgstr["front_restricted_hidden_info"] ?? "Some records may not be visible on this page due to restriction settings.";
				echo '<div class="alert alert-info" role="alert"><small>' . $mensagem_rodape . '</small></div>';
			}

			// The whole page was hidden by the restriction settings
			if ($shown_records == 0 && $hidden_records > 0) {
				echo '<p class="text-center">' . ($msgstr["front_no_visible_records_page"] ?? "There are no records to display on this page.") . '</p>';
			}
		} else {
			// No results: open the search form
			echo "<script>
						document.addEventListener('DOMContentLoaded', function() {
							var sf = document.getElementById('collapseSearchForm');
							if(sf) sf.classList.add('show');
						});
					</script>";
		}

		render_template('partials/results/pagination.php', $pagination_bottom);
		?>
	</form>

	<?php
	// Other sources (EXTERNAL_SOURCES=Y in opac.def), below the records
	if (!empty($external) && $total > 0) render_template('partials/results/external_sources.php', $external);
	?>

</div> <!-- FIM DO COLLAPSE DOS RESULTADOS -->

<?php
// Nothing found here: the other sources are shown next to the search form
if (!empty($external) && $total == 0) render_template('partials/results/external_sources.php', $external);
?>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		var totalRegistros = <?php echo $total; ?>;
		var formEl = document.getElementById('collapseSearchForm');
		var resultsEl = document.getElementById('collapseSearchResults');

		// Detecta se o usuário clicou no botão "Búsqueda avanzada" (que dispara um POST na troca de forms)
		var isSwitchingMode = <?php echo $switching_mode ? 'true' : 'false'; ?>;

		// Se a busca deu 0 ou o usuário acabou de trocar para a busca avançada, exibe o form e oculta os resultados
		if (totalRegistros === 0 || isSwitchingMode) {
			if (formEl) formEl.classList.add('show');
			if (resultsEl) resultsEl.classList.remove('show');
		}
	});

	// Função que alterna perfeitamente entre exibir o Formulário ou exibir os Resultados
	function toggleSearchPanels() {
		var formEl = document.getElementById('collapseSearchForm');
		var resultsEl = document.getElementById('collapseSearchResults');

		if (!formEl || !resultsEl) return;

		var isFormOpen = formEl.classList.contains('show');

		if (isFormOpen) {
			// Se o Form está aberto, esconde o Form e mostra os Resultados
			new bootstrap.Collapse(formEl, {
				toggle: false
			}).hide();
			new bootstrap.Collapse(resultsEl, {
				toggle: false
			}).show();
		} else {
			// Se o Form está fechado, mostra o Form e esconde os Resultados
			new bootstrap.Collapse(formEl, {
				toggle: false
			}).show();
			new bootstrap.Collapse(resultsEl, {
				toggle: false
			}).hide();
		}
	}
</script>

