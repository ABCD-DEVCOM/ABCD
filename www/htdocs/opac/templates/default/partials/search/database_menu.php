<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/search/database_menu.php
 *  Purpose:  Database and collection selector of the search bar.
 *
 *  Variables (opac_database_menu_data()): $hide_global, $selected_text,
 *  $default_active, $show_items, $databases (list of ['key', 'title',
 *  'listed', 'active', 'collections' => [['value', 'label', 'active']]]).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from views/dropdown_db.php (OPAC themes, part 4)
 * -------------------------------------------------------------------------
 */
?>

<button class="btn dropdown-toggle dropdown-db-check"
	type="button"
	data-bs-toggle="dropdown"
	aria-expanded="false"
	title="<?php echo htmlspecialchars($selected_text); ?>"
	style="max-width: 25%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
	<?php echo htmlspecialchars($selected_text); ?>
</button>

<ul class="dropdown-menu">
	<?php
	// 3. Só exibe a opção "Catálogo Geral" se NÃO estivermos restringindo
	if (!$hide_global) { ?>
		<li><a class="dropdown-item dropdown-item-select <?php echo $default_active; ?>" href="#" data-value="" data-text="<?php echo $msgstr['front_catalog']; ?>"><?php echo $msgstr["front_catalog"]; ?></a></li>
		<li>
			<hr class="dropdown-divider">
		</li>
	<?php
	}

	if ($show_items) {

		$num_db_list = count($databases);
		$current_db_index = 0;

		foreach ($databases as $db) {
			if ($db['listed']) {
				echo "<li>";
				echo "<a class='dropdown-item dropdown-item-select fw-bold " . $db['active'] . "' href='#' data-value='" . htmlspecialchars($db['key']) . "' data-text='" . htmlspecialchars($db['title']) . "'>" . $db['title'] . "</a>";
				echo "</li>\n";

				foreach ($db['collections'] as $col) {
					echo "<li>";
					echo "<a class='dropdown-item dropdown-item-select ps-4 " . $col['active'] . "' href='#' data-value='" . htmlspecialchars($col['value']) . "' data-text='" . htmlspecialchars($col['label']) . "'>" . $col['label'] . "</a>";
					echo "</li>\n";
				}
			}

			$current_db_index++;
			if ($current_db_index < $num_db_list) {
				echo "<li><hr class=\"dropdown-divider\"></li>\n";
			}
		}
	}
	?>
</ul>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Seleciona todos os links do menu de bases
		const dropdownItems = document.querySelectorAll('.dropdown-item-select');
		// Seleciona o botão visual
		const dropdownBtn = document.querySelector('.dropdown-db-check');
		// Seleciona o input oculto original do ABCD
		const targetDbInput = document.getElementById('target_db_input');

		dropdownItems.forEach(item => {
			item.addEventListener('click', function(e) {
				e.preventDefault();

				// Captura os dados da base clicada
				const value = this.getAttribute('data-value');
				const text = this.getAttribute('data-text');

				// 1. Atualiza o texto do botão visualmente
				if (dropdownBtn) {
					dropdownBtn.innerHTML = text;
					dropdownBtn.title = text; // Atualiza o tooltip também
				}

				// 2. Atualiza os inputs ocultos para a pesquisa funcionar
				if (targetDbInput) targetDbInput.value = value;

				// Procura o input hidden 'base' ou cria um se não existir
				let baseInput = document.getElementById('base') || document.querySelector('input[name="base"]');
				if (baseInput) {
					baseInput.value = value;
				} else {
					// Se a página carregou sem base ativa, o input não existe. Criamos dinamicamente.
					const form = dropdownBtn.closest('form');
					if (form) {
						baseInput = document.createElement('input');
						baseInput.type = 'hidden';
						baseInput.name = 'base';
						baseInput.id = 'base';
						baseInput.value = value;
						form.appendChild(baseInput);
					}
				}

				// 3. Atualiza o visual "Ativo" dentro da lista (tira o negrito dos outros e põe no atual)
				dropdownItems.forEach(el => el.classList.remove('active', 'fw-bold'));
				this.classList.add('active', 'fw-bold');
			});
		});
	});
</script>