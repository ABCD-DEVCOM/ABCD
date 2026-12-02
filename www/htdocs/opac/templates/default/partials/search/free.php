<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/search/free.php
 *  Purpose:  Free search form: search bar, database selector, "all/any
 *            words", index and advanced search buttons, index menu.
 *
 *  Variables (components/search_free.php):
 *    $title          null (page has its own title) or opac_search_title_data()
 *    $base           current database ("" for all)
 *    $leave_base     ['title', 'url'] of the link back to all databases, or null
 *    $show_form      false when the page hides the free search
 *    $ctx            context (ctx) or ""
 *    $request        db_path, Formato, indice_base, modo, coleccion, base (null when absent)
 *    $term           searched text or null
 *    $alcance        "and" or "or"
 *    $database_menu  data of partials/search/database_menu.php, or null when hidden
 *    $show_submenu   false when the URL has submenu=N
 *    $index          opac_search_index_data(): show_button, button_url, links, prefijo
 *    $submenu_display "block" or "none" (open_index=Y opens the index)
 *    $advanced       true when the advanced search has fields
 *    $captcha_site_key  Turnstile site key, or null
 *    $captcha_check  true when CAPTCHA=Y (adds the validation script)
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from components/search_free.php (OPAC themes, part 4)
 *  2026-12-02 rogercgui Link to leave the selected database
 * -------------------------------------------------------------------------
 */

// Title
if ($title !== null) {
	if ($title['mode'] == 'integrated') {
?>
		<h6 class="text-dark"><?php echo $msgstr["front_todos_c"]; ?></h6>
		<input type="hidden" name="modo" value="integrado">
	<?php
	} else {
		if ($base != "") {
			if ($title['mode'] == 'base') {
				echo "<h6 class=\"text-dark\">" . $title['title'];
				if ($title['collection'] !== null) {
					echo " > <i>" . htmlspecialchars($title['collection'], ENT_QUOTES, 'UTF-8') . "</i>";
				}
				if ($leave_base !== null) {
					echo " <a class=\"opac-leave-base small text-decoration-none ms-2\" href=\"" . htmlspecialchars($leave_base['url'], ENT_QUOTES, 'UTF-8') . "\">";
					echo "<i class=\"fas fa-times\" aria-hidden=\"true\"></i> " . $msgstr["front_leave_base"] . "</a>";
				}
				echo "</h6>";
			} else {
				// Se a base não existe no array, exibe uma mensagem de erro
				echo "<h6 class=\"text-danger\">Database '" . htmlspecialchars($base) . "' not available.</h6>";
			}
		}
	}
}

if ($show_form) {
	?>
	<div id="search">
		<form method="get" action="./" name="libre">
			<?php if ($ctx != "") { ?>
				<input type="hidden" name="ctx" value="<?php echo htmlspecialchars($ctx); ?>">
			<?php } ?>
			<input type="hidden" name="page" value="startsearch">
			<input type="hidden" name="target_db" id="target_db_input" value="">
			<?php
			if (isset($request["db_path"])) echo "<input type=hidden name=db_path value=\"" . htmlspecialchars($request["db_path"], ENT_QUOTES, 'UTF-8') . "\">\n";
			if (isset($lang)) echo "<input type=hidden name=lang value=\"" . htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') . "\">\n";
			if (isset($request["Formato"])) echo "<input type=hidden name=indice_base value=\"" . htmlspecialchars($request["Formato"], ENT_QUOTES, 'UTF-8') . "\">\n";
			if (isset($request["indice_base"])) echo "<input type=hidden name=indice_base value=\"" . htmlspecialchars($request["indice_base"], ENT_QUOTES, 'UTF-8') . "\">\n";
			if ($base != "") echo "<input id=base type=hidden name=base value=\"" . htmlspecialchars($base, ENT_QUOTES, 'UTF-8') . "\">\n";
			if (isset($request["modo"])) echo "<input type=hidden name=modo value=\"" . htmlspecialchars($request["modo"], ENT_QUOTES, 'UTF-8') . "\">\n";
			?>

			<div class="input-group input-group-lg abcd-search-bar shadow-sm mb-3">

				<input class="form-control px-4"
					type="text"
					name="Sub_Expresion"
					id="termo-busca"
					value="<?php if (isset($term)) echo htmlspecialchars($term, ENT_QUOTES, 'UTF-8'); ?>"
					placeholder="<?php echo $msgstr["front_search"] ?>  ..."
					autocomplete="off">

				<?php if ($database_menu !== null) { ?>
					<?php render_template('partials/search/database_menu.php', $database_menu); ?>
				<?php } ?>

				<button id="submit-busca-livre" type="submit" class="btn btn-submit btn-search-abcd">
					<i class="fa fa-search"></i> <?php echo $msgstr["front_search"] ?>
				</button>
			</div>
			<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-3">

				<div class="d-flex flex-column flex-sm-row gap-2 gap-md-3 align-items-start align-items-sm-center w-100">
					<label class="text-secondary mb-0 fw-bold small"><?php echo $msgstr["front_resultados_inc"] ?>:</label>

					<div class="d-flex gap-3">
						<div class="form-check mb-0">
							<input type="radio" value="and" name="alcance" id="and" class="form-check-input" <?php if ($alcance === 'and') echo 'checked'; ?>>
							<label class="form-check-label text-secondary small" for="and"><?php echo $msgstr["front_todas_p"] ?> </label>
						</div>
						<div class="form-check mb-0">
							<input type="radio" value="or" name="alcance" id="or" class="form-check-input" <?php if ($alcance === 'or') echo 'checked'; ?>>
							<label class="form-check-label text-secondary small" for="or"><?php echo $msgstr["front_algunas_p"] ?></label>
						</div>
					</div>
				</div>

				<div class="d-flex gap-2 w-100 w-md-auto justify-content-between justify-content-md-end mt-2 mt-md-0">
					<?php
					// Index button
					if ($show_submenu && $index['show_button']) {
						// On the results page the button goes back to the home page, which opens the index
						if ($index['button_url'] != "") {
					?>
								<button type="button" class="btn btn-outline-secondary btn-sm flex-grow-1 flex-md-grow-0" onclick="window.location.href='<?php echo $index['button_url']; ?>'">
									<i class="fas fa-list"></i> <?php echo $msgstr["front_indice_alfa"]; ?>
								</button>
							<?php } else { ?>
								<button type="button" class="btn btn-outline-secondary btn-sm flex-grow-1 flex-md-grow-0" onclick="showhide('sub_menu')">
									<i class="fas fa-list"></i> <?php echo $msgstr["front_indice_alfa"]; ?>
								</button>
					<?php }
					} ?>

					<?php
					if ($advanced) { ?>
						<button type="button" class="btn btn-outline-secondary btn-sm flex-grow-1 flex-md-grow-0" onclick="javascript:document.detailed.submit();">
							<i class="fas fa-sliders-h"></i> <?php echo $msgstr["buscar_a"] ?>
						</button>
					<?php } ?>
				</div>
			</div>

			<?php if ($show_submenu) { ?>
				<div style="clear:both;"></div>
				<div id="sub_menu" style="display: <?php echo $submenu_display; ?>;" class="mt-2 p-3 bg-light border rounded">
					<?php
					if (isset($Home))
						echo "<a href='$Home' class='btn btn-outline-primary btn-sm m-1'>Home</a>\n";

					foreach ($index['links'] as [$label, $prefix]) {
						echo "<a href='Javascript:ActivarIndice(\"" . str_replace("'", "", $label) . "\",\"inicio\",90,1,\"" . $prefix . "\",\"" . "$base\")'  class=\"btn btn-outline-primary btn-sm m-1\" >" . $label . "</a>\n";
					}
					?>
					<input type="hidden" name="Opcion" value="libre">
					<input type="hidden" name="prefijo" value="<?php echo $index['prefijo']; ?>">
					<input type="hidden" name="resaltar" value="S">
					<?php if (isset($request["coleccion"])) echo "<input type=hidden name=coleccion value=\"" . $request["coleccion"] . "\">\n"; ?>
				</div><?php } ?>

			<?php
			if ($captcha_site_key !== null) {
			?>
				<div class="row g-3 justify-content-center py-2 mt-2">
					<div class="col-auto">
						<div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars($captcha_site_key); ?>"></div>
					</div>
				</div>
			<?php
			}
			?>
		</form>
	</div>
	<form method="post" name="detailed">
		<input type="hidden" name="search_form" value="detailed">
		<input type="hidden" name="lang" value="<?php echo $lang; ?>">
		<?php
		// Injeta a Base se existir
		if (isset($request["base"]) && $request["base"] != "") {
			echo '<input type="hidden" name="base" value="' . htmlspecialchars($request["base"]) . '">';
		}
		// Injeta o Contexto se existir
		if ($ctx != "") {
			echo '<input type="hidden" name="ctx" value="' . htmlspecialchars($ctx) . '">';
		}
		// Injeta o Modo (se não for base específica)
		if (isset($request["modo"])) {
			echo '<input type="hidden" name="modo" value="' . htmlspecialchars($request["modo"]) . '">';
		}
		?>

	</form>


	<?php
	// Add the AJAX validation script only if CAPTCHA is enabled
	if ($captcha_check) {
	?>
		<script>
			document.addEventListener('DOMContentLoaded', function() {
				const form = document.getElementById('form-busca-livre');
				const submitButton = document.getElementById('submit-busca-livre');

				if (form && submitButton) {
					submitButton.addEventListener('click', function(event) {
						event.preventDefault();

						const captchaTokenInput = form.querySelector('[name="cf-turnstile-response"]');
						if (!captchaTokenInput || !captchaTokenInput.value) {
							alert('Por favor, resolva o desafio de segurança antes de continuar.');
							return;
						}

						const validationData = new FormData();
						validationData.append('cf-turnstile-response', captchaTokenInput.value);

						const originalButtonText = submitButton.innerHTML;
						submitButton.innerHTML = 'Verificando...';
						submitButton.disabled = true;

						fetch('valid_captcha.php', {
								method: 'POST',
								body: validationData
							})
							.then(response => response.json())
							.then(data => {
								if (data.success) {
									const formData = new FormData(form);
									const params = new URLSearchParams();
									for (const pair of formData) {
										if (pair[0] !== 'cf-turnstile-response') {
											params.append(pair[0], pair[1]);
										}
									}
									window.location.href = form.action + '?' + params.toString();
								} else {
									alert('The security check has failed. Please try again.');
									// O erro "turnstile is not defined" foi resolvido na versão anterior
									submitButton.innerHTML = originalButtonText;
									submitButton.disabled = false;
								}
							})
							.catch(error => {
								console.error('Erro na validação do CAPTCHA:', error);
								alert('Ocorreu um erro ao verificar a segurança. Tente novamente.');
								submitButton.innerHTML = originalButtonText;
								submitButton.disabled = false;
							});
					});
				}
			});
		</script>
	<?php
	}
	?>


<?php

}
