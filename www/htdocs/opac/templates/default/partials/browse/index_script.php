<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/browse/index_script.php
 *  Purpose:  JavaScript of the alphabetical index: change of alphabet,
 *            "go to", pages of terms loaded with fetch() and the search
 *            of a term. Variable: $first_alphabet (first alphabet, or "").
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from views/alfabetico.php (OPAC themes, part 6a)
 * -------------------------------------------------------------------------
 */
?>
<script language="JavaScript">
	let indiceHistory = [];
	let isPaginatingBack = false;
	primer_indice = "<?php echo $first_alphabet ?>"

	function CambiarAlfabeto() {
		ilen = document.iraFrm.alfabeto.options.length
		for (ix = 0; ix < ilen; ix++) {
			Ctrl = document.getElementById(ix)
			Ctrl.style.display = "none"

		}
		ix = document.iraFrm.alfabeto.selectedIndex
		alpha_sel = document.iraFrm.alfabeto.options[ix].value
		Ctrl = document.getElementById(ix)
		Ctrl.style.display = "block"
	}

	function IrA() {
		const formIra = document.iraFrm;
		if (!formIra) {
			console.error("Form 'iraFrm' não encontrado.");
			return;
		}

		// A sua lógica original chamava Indice()
		const letra = formIra.ira.value; // Pega o valor do input 'ira'
		Indice(letra); // Chama a função Indice corrigida
	}

	function AbrirVentana(Nombre) { // Esta função parece OK
		// ... (código original) ...
	}

	function ContinuarIndice() {
		// 'ultimo' é definido no final do PHP
		if (typeof ultimo !== 'undefined') {
			Indice(ultimo); // Chama a função Indice corrigida
		} else {
			console.error("'ultimo' não está definido.");
		}
	}

	function Indice(Letra) {
		const form = document.iraFrm;
		if (!form) {
			console.error("Formulário 'iraFrm' não encontrado.");
			return; // Verificação de erro (correta)
		}

		if (!isPaginatingBack) {
			indiceHistory.push(Letra); // Adiciona a nova página ao histórico
		}
		isPaginatingBack = false; // Reseta a flag

		// Mostra um feedback de carregamento
		const container = document.getElementById("termos-container");
		if (container) {
			container.innerHTML = '<div class="alert alert-info">Carregando termos...</div>';
		}

		// Adiciona/Atualiza o campo 'letra'
		if (!form.letra) {
			let inputLetra = document.createElement('input');
			inputLetra.type = 'hidden';
			inputLetra.name = 'letra';
			form.appendChild(inputLetra);
		}
		form.letra.value = Letra;

		// Adiciona/Atualiza o campo 'indice'
		if (!form.indice) {
			let inputIndice = document.createElement('input');
			inputIndice.type = 'hidden';
			inputIndice.name = 'indice';
			form.appendChild(inputIndice);
		}
		form.indice.value = 'yes';

		// Garante que o parâmetro de posting seja enviado
		if (!form.posting) {
			let inputPosting = document.createElement('input');
			inputPosting.type = 'hidden';
			inputPosting.name = 'posting';
			form.appendChild(inputPosting);
		}
		form.posting.value = '1'; // Envia '1' para ativar a contagem no mostrar_indice.php

		// Usa FormData para enviar todos os campos do formulário via POST
		const formData = new FormData(form);

		// Envia a requisição AJAX para o index.php (para manter o layout)
		fetch('index.php', {
				method: 'POST',
				body: formData
			})
			.then(response => response.text())
			.then(html => {
				// Converte a resposta HTML em um documento para extrair o conteúdo
				const parser = new DOMParser();
				const doc = parser.parseFromString(html, 'text/html');

				// Pega o *novo* conteúdo do container da resposta
				const newContainer = doc.getElementById('termos-container');
				const oldContainer = document.getElementById('termos-container');

				if (newContainer && oldContainer) {

					// 1. Pega o HTML da *nova* lista
					let newContentHTML = newContainer.innerHTML;

					// 2. Procura o script que atualiza as variáveis 'ultimo' e 'primero'
					let newScriptContent = "";
					const scripts = doc.querySelectorAll('script');
					scripts.forEach(script => {
						if (script.textContent.includes('ultimo =')) {
							newScriptContent = script.textContent;
						}
					});

					// 3. Substitui o HTML antigo pelo novo
					oldContainer.innerHTML = newContentHTML;

					// 4. EXECUTA o novo script para atualizar as variáveis globais
					if (newScriptContent) {
						try {
							// new Function() é uma forma mais segura de executar o script
							new Function(newScriptContent)();
						} catch (e) {
							console.error("Erro ao executar script de paginação:", e);
						}
					}

				} else {
					// Fallback em caso de erro
					oldContainer.innerHTML = '<div class="alert alert-danger">Erro ao carregar termos.</div>';
					console.error("Não foi possível encontrar #termos-container na resposta AJAX.");
				}
			})
			.catch(error => {
				const container = document.getElementById('termos-container');
				if (container) {
					container.innerHTML = '<div class="alert alert-danger">Erro de rede.</div>';
				}
				console.error('Erro na requisição fetch:', error);
			});
	}

	function BuscarTermoIndice(base, expressao, existencias) {

		// Tenta encontrar o formulário 'continuar' (do footer) ou 'buscar' (da home)
		let form = document.iraFrm;

		if (!form) {
			console.error("Formulário 'continuar' ou 'buscar' não encontrado.");
			alert("Erro: Formulário de busca principal não encontrado.");
			return;
		}

		form.action = "buscar_integrada.php";
		form.method = "GET"; // Facetas geralmente usam GET

		// 1. The search expression
		if (form.Expresion) {
			form.Expresion.value = expressao;
		} else {
			let input = document.createElement('input');
			input.type = 'hidden';
			input.name = 'Expresion';
			input.value = expressao;
			form.appendChild(input);
		}

		// 2. The Database
		if (form.base) {
			form.base.value = base;
		} else {
			let input = document.createElement('input');
			input.type = 'hidden';
			input.name = 'base';
			input.value = base;
			form.appendChild(input);
		}

		// 3. Opcion
		if (form.Opcion) {
			form.Opcion.value = "directa";
		} else {
			let input = document.createElement('input');
			input.type = 'hidden';
			input.name = 'Opcion';
			input.value = "directa";
			form.appendChild(input);
		}

		// 4. Existencias (optional, but good to have)
		if (!form.existencias) {
			let input = document.createElement('input');
			input.type = 'hidden';
			input.name = 'existencias';
			form.appendChild(input);
		}
		form.existencias.value = existencias;


		// --- Clears conflicting fields ---
		if (form.Sub_Expresion) form.Sub_Expresion.value = "";
		if (form.letra) form.letra.value = "";
		if (form.indice) form.indice.value = "";

		// --- Pagination ---
		if (form.desde) form.desde.value = "1";
		if (form.pagina) form.pagina.value = "1";

		form.submit();
	}


	function VoltarIndice() {
		if (indiceHistory.length > 1) {
			// 1. Remove a página ATUAL do histórico
			indiceHistory.pop();

			// 2. Pega o termo de início da página ANTERIOR
			let paginaAnterior = indiceHistory[indiceHistory.length - 1];

			// 3. Seta uma flag para o Indice() não adicionar ao histórico
			isPaginatingBack = true;

			// 4. Chama o Indice() com o termo da página anterior
			Indice(paginaAnterior);
		} else {
			// Se não houver histórico (estamos na primeira página), 
			// não faz nada.
			console.log("Já está na primeira página do índice.");
			return false;
		}
	}
</script>
