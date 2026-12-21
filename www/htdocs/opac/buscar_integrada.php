<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/buscar_integrada.php
 *  Purpose:  Integrated search page for OPAC
 *  Author:   Roger C. Guilherme
 *  Author:   Guilda Ascencio
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2022-03-23 rogercgui change the folder /par to the variable $actparfolder
 *  2025-10-16 rogercgui Correção final de relevância, ranking, proximidade e prefixos.
 *  2025-10-10 rogercgui Correção de relevância, ranking e proximidade.
 *  2024-06-12 rogercgui Implementa seleção automática de formato padrão por base de dados.
 *  2024-05-30 rogercgui Implementa verificação de CAPTCHA Cloudflare.
 *  2024-05-15 rogercgui Refatora a função de busca para melhorar a relevância e o ranking dos resultados.
 *  2024-05-01 rogercgui Adiciona prefixo 'v' para campos numéricos na função de construção de PFT de relevância.
 *  2024-04-20 rogercgui Refatora a função SelectFormato para melhorar a seleção do formato padrão.
 *  2025-03-15 rogercgui added hidden input target_db to search_free.php and set its value in dropdown_db.php
 *  2025-03-10 rogercgui changed dropdown db to use data-value and data-text instead of javascript function
 *  2026-04-12 rogercgui Prevents errors if pagination ('from') exceeds the total due to bots
 *  2026-04-10 rogercgui Adds support for multiple values in URL parameters (e.g., facets) when changing format
 *  2026-11-29 rogercgui Performance: restriction read with the card, early session release.
 *  2026-11-29 rogercgui Performance: cards of each database fetched in one call (unique_list.xis).
 *  2026-11-30 rogercgui Results HTML moved to the theme (views/results.php, partials/results/).
 *  2026-12-02 rogercgui Search with no term ("$") only with SHOW_ALL_RECORDS=Y in opac.def.
 *  2026-12-04 rogercgui "Other sources" block of the results (external sources, part 4)
 *  2026-12-21 rogercgui Reserve action goes to the selected records page (the old EmpWeb page myabcd/reserve.php was removed).
 *  2026-06-17 rogercgui Final corrections and code cleanup after testing with various databases and configurations. This includes fixing edge cases in relevance calculation, ensuring proper encoding handling, and improving the robustness of the format selection logic.
 * -------------------------------------------------------------------------
 */

if (!function_exists('str_contains')) {
	function str_contains($haystack, $needle)
	{
		return $needle !== '' && mb_strpos($haystack, $needle) !== false;
	}
}

// --- 1. ESSENTIAL CONFIGURATION ---
if (isset($_REQUEST["db_path"])) $_REQUEST["db_path"] = urldecode($_REQUEST["db_path"]);

// --- 2. USER ACTION CONTROLLER ---
if (isset($_REQUEST['Accion']) && !empty($_REQUEST['Accion'])) {

	$acao = $_REQUEST['Accion'];

	switch ($acao) {
		case 'reserve':
		case 'reserve_one': // Captures both actions (from the card and the modal)

			// 2a. Is the user logged in?
			if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
				// YOU ARE NOT LOGGED IN.
				$url_origem = "buscar_integrada.php?" . $_SERVER['QUERY_STRING']; // Fallback é a própria pág. de busca
				if (isset($_SERVER['HTTP_REFERER'])) {
					$url_origem = $_SERVER['HTTP_REFERER'];
				}

				// Adds error "2" to the login modal
				$separator = (strpos($url_origem, '?') !== false) ? '&' : '?';
				header('Location: ' . $url_origem . $separator . 'login_error=2');
				exit;
			} else {
				// YES, YOU ARE LOGGED IN: the selected records page has the reserve button
				$cookie_data = isset($_REQUEST['cookie']) ? $_REQUEST['cookie'] : '';
				$lang_req = preg_replace('/[^A-Za-z_-]/', '', (string) ($_REQUEST['lang'] ?? ''));
				header('Location: index.php?lang=' . $lang_req . '&cookie=' . urlencode($cookie_data));
				exit;
			}
			break;
	}
}
// --- END OF CONTROLLER ---



include("../central/config_opac.php");
// PERFORMANCE: the search page only reads the session after head.php (see head.php)
$opac_release_session = true;
include($Web_Dir . 'head.php');

// --- INCLUSÃO DOS MÓDULOS DE BUSCA (FASE 2) ---
require_once $Web_Dir . 'includes/search/expression_builder.php';
require_once $Web_Dir . 'includes/search/wxis_totals.php';
require_once $Web_Dir . 'includes/search/format_selector.php';
require_once $Web_Dir . 'includes/search/relevance_scoring.php';
require_once $Web_Dir . 'includes/search/direct_search.php';
require_once $Web_Dir . 'includes/search/organized_search.php';


// --- CAPTCHA VERIFICATION ---
if (isset($opac_gdef['CAPTCHA']) && $opac_gdef['CAPTCHA'] === 'Y' && isset($opac_gdef['CAPTCHA_SECRET_KEY'])) {
	// Verifica o POST, mas isenta requisições internas de UI (como a troca para a Busca Avançada)
	if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($_POST['search_form'])) {
		if (!validarCaptchaCloudflare($opac_gdef['CAPTCHA_SECRET_KEY'])) {
			echo "<h1>Validation Error</h1><p>The CAPTCHA verification failed. Please try again.</p>";
			echo "<a href='javascript:history.back()'>Back</a>";
			die();
		}
	}
}

if (!function_exists('pc_permute')) {
	function pc_permute($items, $perms = [])
	{
		if (empty($items)) {
			return [$perms];
		} else {
			$return = [];
			for ($i = count($items) - 1; $i >= 0; --$i) {
				$newitems = $items;
				$newperms = $perms;
				list($foo) = array_splice($newitems, $i, 1);
				array_unshift($newperms, $foo);
				$return = array_merge($return, pc_permute($newitems, $newperms));
			}
			return $return;
		}
	}
}


// --- PREPARING THE SEARCH ---
if (!isset($_REQUEST["Opcion"])) die;
if (!isset($_REQUEST["indice_base"])) $_REQUEST["indice_base"] = 0;
if (isset($rec_pag)) $_REQUEST["count"] = $rec_pag;

// CORRECTION: Forces text input and prevents bots from submitting text in the pagination parameters, which could break the script. If 'desde' or 'count' are missing, empty, or not numeric, we set them to default values.
$npages_fallback = isset($npages) ? $npages : 25;

if (!isset($_REQUEST["desde"]) || trim($_REQUEST["desde"]) == "" || !is_numeric($_REQUEST["desde"])) {
	$_REQUEST["desde"] = 1;
}
if (!isset($_REQUEST["count"]) || trim($_REQUEST["count"]) == "" || !is_numeric($_REQUEST["count"])) {
	$_REQUEST["count"] = $npages_fallback;
}

// Forces conversion to an integer (required by the 'array_slice' function in PHP 8+)
$desde = (int)$_REQUEST["desde"];
$count = (int)$_REQUEST["count"];

// Extra protection: prevents negative or zero page numbers (which also break the script)
if ($desde < 1) $desde = 1;
if ($count < 1) $count = 25;

if (!isset($_REQUEST["alcance"]) || $_REQUEST["alcance"] == "") $_REQUEST["alcance"] = "and";

// --- LOG E CONSTRUÇÃO DA EXPRESSÃO ---
$termo_para_log = null;
if (isset($_REQUEST['Opcion']) && $_REQUEST['Opcion'] == 'libre' && isset($_REQUEST['Sub_Expresion']) && trim($_REQUEST['Sub_Expresion']) != "") {
	$termo_para_log = urldecode($_REQUEST['Sub_Expresion']);
} elseif (isset($_REQUEST['Opcion']) && $_REQUEST['Opcion'] == 'directa' && isset($_REQUEST['Expresion']) && trim($_REQUEST['Expresion']) != "") {
	$expressao = urldecode($_REQUEST['Expresion']);
	if (preg_match('/[A-Z]{2,3}_(.*?)\)/', $expressao, $matches)) $termo_para_log = trim($matches[1]);
	else $termo_para_log = str_replace(['(', ')'], '', $expressao);
}
if ($termo_para_log) registrar_log_busca($termo_para_log);

// --- START OF DISPLAY CORRECTION (Russian/Polish) ---
// Decodes entities retrieved from the dictionary to display the raw term on the screen
if (isset($_REQUEST['Sub_Expresion'])) {
	$Expresion = mb_decode_numericentity(htmlspecialchars_decode($_REQUEST['Sub_Expresion']), [0x80, 0xffff, 0, 0xffff], 'UTF-8');
}
if (isset($_REQUEST['Expresion'])) {
	$Expresion = mb_decode_numericentity(htmlspecialchars_decode($_REQUEST['Expresion']), [0x80, 0xffff, 0, 0xffff], 'UTF-8');
}
// --- END OF CORRECTION ---

$Expresion = construir_expresion();
$_REQUEST["Expresion"] = $Expresion;

$expr_coleccion = null;
if (isset($_REQUEST["coleccion"]) and $_REQUEST["coleccion"] != "") {
	$coleccion = explode('|', urldecode($_REQUEST["coleccion"]));
	// CORRECTION: Array key protection
	$expr_coleccion = isset($coleccion[1]) ? htmlspecialchars($coleccion[1]) : 'Coleção';
}

// --- EXECUTION OF THE SEARCH ---
$termo_livre = isset($_REQUEST["Sub_Expresion"]) ? urldecode($_REQUEST["Sub_Expresion"]) : "";
$Expr_facetas = isset($_REQUEST["facetas"]) && $_REQUEST["facetas"] != "" ? urldecode($_REQUEST["facetas"]) : "";


// A variável $bd_list foi carregada em head.php (via leer_bases.php) e contém TODAS as bases.
// Verificamos se o JavaScript enviou um parâmetro 'base' (Caso 2 da nossa lógica JS).

$lista_para_busca = $bd_list; // Por padrão, busca em todas

if (isset($_REQUEST['base']) && !empty($_REQUEST['base'])) {
	$base_selecionada = $_REQUEST['base'];

	// Verificamos se a base selecionada (vinda da URL) realmente existe na lista de bases válidas
	if (isset($bd_list[$base_selecionada])) {

		// Se existe, criamos uma nova lista SÓ com ela.
		$lista_para_busca = [];
		$lista_para_busca[$base_selecionada] = $bd_list[$base_selecionada];
	}
}

// 1. Executa a busca e obtém APENAS os registros pontuados
//    (Modificado para usar a $lista_para_busca em vez de $bd_list)
//$resultados_ordenados = searchAndOrganizeResults($lista_para_busca, $db_path, $Expresion, $termo_livre, $Expr_facetas);
//
// =========================================================
// DECISÃO DO TIPO DE BUSCA (RELEVÂNCIA vs DIRETA)
// =========================================================

// Verifica se existe truncagem ($) no termo livre
$tem_truncagem = (strpos($termo_livre, '$') !== false);

//error_log("<!-- Truncagem detectada: " . ($tem_truncagem ? "SIM" : "NÃO") . " -->\n");

// Search with no term ("$", empty): lists every record. Off unless SHOW_ALL_RECORDS=Y in opac.def.
$busca_sem_termo = opac_show_all_blocked();

if ($busca_sem_termo) {
	$resultados_ordenados = [];
	$GLOBALS['REAL_TOTAL_GERAL'] = 0;
	$GLOBALS['REAL_TOTAL_BASE'] = [];
} elseif ($tem_truncagem) {
	// SE TEM TRUNCAGEM ($): Executa Busca Direta (Tradicional)
	// Ignora algoritmos de pontuação e traz tudo que o WXIS retornar.
	$resultados_ordenados = searchDirect($lista_para_busca, $db_path, $Expresion, $termo_livre, $Expr_facetas);
	//error_log("<!-- Busca Direta executada devido à truncagem -->\n");
} else {
	// SE NÃO TEM TRUNCAGEM: Executa Busca por Relevância (Google-like)
	// Limpa termos, pontua ocorrências e ordena os melhores resultados.
	$resultados_ordenados = searchAndOrganizeResults($lista_para_busca, $db_path, $Expresion, $termo_livre, $Expr_facetas);
	//error_log("<!-- Busca por Relevância executada -->\n");
}


// 2. O total de registros é a contagem real vinda do WXIS (Etapa 1)
$total_registros = isset($GLOBALS['REAL_TOTAL_GERAL']) ? $GLOBALS['REAL_TOTAL_GERAL'] : count($resultados_ordenados);
$contador = $total_registros;

// 3. Calculamos o total por base usando os valores reais do WXIS
if (isset($GLOBALS['REAL_TOTAL_BASE']) && !empty($GLOBALS['REAL_TOTAL_BASE'])) {
	$total_por_base = $GLOBALS['REAL_TOTAL_BASE'];
} else {
	// Fallback de segurança se as variáveis globais não existirem
	$total_por_base = [];
	foreach ($resultados_ordenados as $registro) {
		$base_do_registro = $registro['base'];
		if (!isset($total_por_base[$base_do_registro])) {
			$total_por_base[$base_do_registro] = 0;
		}
		$total_por_base[$base_do_registro]++;
	}
}

// 4. Prepara a paginação
$resultados_pagina_atual = array_slice($resultados_ordenados, $desde - 1, $count);


// Isso atualiza a variável global $bd_list com as 'descripcions'
include_once($Web_Dir . 'includes/leer_bases.php'); //

// --- PREPARAR TERMO PARA CABEÇALHO ---
// Chama PresentarExpresion AQUI, depois das facetas terem usado a expressão bruta
// Usa a $base principal ou a primeira base encontrada
$base_para_apresentar = isset($base) ? $base : (isset($resultados_pagina_atual[0]['base']) ? $resultados_pagina_atual[0]['base'] : key($bd_list));
$termo_pesquisado_limpo = PresentarExpresion($base_para_apresentar); // Guarda a string limpa
// --- FIM DA PREPARAÇÃO ---

// --- DATA FOR THE RESULTS VIEW (templates/<theme>/views/results.php) ---
$header_resultados = ($total_registros > 0) ? opac_results_header_data($total_registros, $total_por_base, $bd_list, $termo_pesquisado_limpo) : null;
$formato_solicitado = isset($_REQUEST["Formato"]) ? $_REQUEST["Formato"] : null;
$aviso_teto = null;
$saida_wxis = '';
$cards = [];
$registros_exibidos_na_pagina = 0;
$registros_ocultados_na_pagina = 0;

if ($total_registros > 0) {

	// Prevents errors if pagination (‘from’) exceeds the total due to bots
	if (isset($resultados_pagina_atual[0]['base'])) {
		$base_para_formato = $resultados_pagina_atual[0]['base'];
	} else {
		// Fallback seguro caso a página atual esteja vazia
		$base_para_formato = isset($base) && $base != "" ? $base : key($bd_list);
	}

	list($select_formato, $Formato) = SelectFormato($base_para_formato, $db_path, $msgstr);

	if (isset($GLOBALS['RELEVANCE_GATE_TRIGGERED']) && $GLOBALS['RELEVANCE_GATE_TRIGGERED'] > 0) {
		$numero_formatado = number_format($GLOBALS['RELEVANCE_GATE_TRIGGERED'], 0, ',', '.');
		$aviso_teto = isset($msgstr["front_relevance_gate_warning"])
			? sprintf($msgstr["front_relevance_gate_warning"], $numero_formatado)
			: sprintf("Results sorted by MFN/Date due to high volume (%s records). Refine your search with keywords to enable relevance ranking.", $numero_formatado);
	}

	// PERFORMANCE: the cards of each database are fetched in a single WXIS call
	// (unique_list.xis), together with the restriction value of each record.
	// It used to be two calls per record (restriction check + card).
	$cards_config = [];      // base => [format, restriction tag]
	$cards_mfns = [];        // base => [mfn, ...] in page order
	foreach ($resultados_pagina_atual as $registro) {
		$base_atual = $registro['base'];
		if (!isset($cards_config[$base_atual])) {
			$GLOBALS['base'] = $base_atual;
			opac_load_restriction_settings();
			$restricao = $GLOBALS['OPAC_RESTRICTION'] ?? [];
			$cards_config[$base_atual] = [
				'formato' => ($formato_solicitado !== null) ? $formato_solicitado : getDefaultFormatForBase($base_atual, $db_path, $lang),
				'restriction_tag' => (!empty($restricao['restriction_field']) && !empty($restricao['restriction_value'])) ? "v" . trim($restricao['restriction_field']) : "",
			];
		}
		$cards_mfns[$base_atual][] = $registro['mfn'];
	}
	// Messages printed by WXIS (e.g. format errors) are kept and shown where they used to appear
	ob_start();
	$cards_prebuscados = [];  // base => [mfn => lines]
	foreach ($cards_mfns as $base_atual => $mfns_base) {
		$cards_prebuscados[$base_atual] = opac_prefetch_cards($base_atual, $mfns_base, $cards_config[$base_atual]['formato'], $Expresion, $cards_config[$base_atual]['restriction_tag']);
	}
	$saida_wxis = ob_get_clean();

	// ---- RESTRICTION LOGIC: each record is shown, replaced by a "restricted" card or hidden ----
	foreach ($resultados_pagina_atual as $ix => $registro) {

		$GLOBALS['base'] = $registro['base'];

		opac_load_restriction_settings();

		$base_atual = $registro['base'];
		// null (record missing from the batch) falls back to one call for this record
		$linhas_card = $cards_prebuscados[$base_atual][(int) $registro['mfn']] ?? null;
		ob_start();
		$card = opac_build_card($registro['base'], $registro['mfn'], $desde + $ix, $cards_config[$base_atual]['formato'], $Expresion, $registro['pontuacao'], $cards_config[$base_atual]['restriction_tag'], $linhas_card);
		$card['output'] = ob_get_clean();

		if ($card['permission'] == 'show') {
			$cards[] = ['type' => 'card', 'base' => $registro['base'], 'mfn' => $registro['mfn'], 'lines' => $card['lines'], 'output' => $card['output']];
			$registros_exibidos_na_pagina++;
		} elseif ($card['permission'] == 'auth_message') {
			$cards[] = ['type' => 'restricted', 'base' => $registro['base'], 'mfn' => $registro['mfn'], 'lines' => [], 'output' => $card['output']];
			$registros_exibidos_na_pagina++;
		} elseif ($card['permission'] == 'hidden') {
			// Not shown and not counted
			$registros_ocultados_na_pagina++;
		}
	}
} else {
	$base_para_formato = !empty($bd_list) ? key($bd_list) : "";
	list($select_formato, $Formato) = SelectFormato($base_para_formato, $db_path, $msgstr);
}

$pagination_top = opac_pagination_data($contador, $count, $desde);
$pagination_top['select_formato'] = "";
$pagination_bottom = opac_pagination_data($contador, $count, $desde + 1);
$pagination_bottom['select_formato'] = $select_formato;

render_template('views/results.php', [
	'collection_title'  => $expr_coleccion,
	'total'             => $total_registros,
	'header'            => $header_resultados,
	'sort'              => opac_sort_data($msgstr),
	'pagination_top'    => $pagination_top,
	'pagination_bottom' => $pagination_bottom,
	'gate_warning'      => $aviso_teto,
	'cards'             => $cards,
	'wxis_output'       => $saida_wxis,
	'shown_records'     => $registros_exibidos_na_pagina,
	'hidden_records'    => $registros_ocultados_na_pagina,
	'count'             => $count,
	'desde'             => $desde,
	'select_formato'    => $select_formato,
	'external'          => opac_external_block_data(),
	'form'              => [
		'Campos'        => isset($_REQUEST["Campos"]) ? urldecode($_REQUEST["Campos"]) : '',
		'Operadores'    => isset($_REQUEST["Operadores"]) ? urldecode($_REQUEST["Operadores"]) : '',
		'ctx'           => (isset($actual_context) && $actual_context != "") ? $actual_context : '',
		'Sub_Expresion' => isset($_REQUEST["Sub_Expresion"]) ? urldecode($_REQUEST["Sub_Expresion"]) : null,
		'facetas'       => isset($_REQUEST["facetas"]) ? urldecode($_REQUEST["facetas"]) : null,
		'Expresion'     => $Expresion,
	],
	'switching_mode'    => ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_form'])),
	'no_term'           => $busca_sem_termo,
]);

include_once 'components/total_bases_footer.php';

// Chama o módulo procedural de Sugestões de Busca ("Você quis dizer")
include $Web_Dir . 'includes/search/suggestions.php';

// --- HIGHLIGHT.JS ---
if ((!isset($_REQUEST["resaltar"]) or $_REQUEST["resaltar"] == "S") && isset($Expresion) && $Expresion != '$') {
	// PresentarExpresion turns "(TW_maria) and (PA_...)" into "maria and Rio de Janeiro"; quotes would break the JS string
	render_template('partials/results/highlight.php', ['terms' => str_replace('"', '', PresentarExpresion($base))]);
}

render_template("partials/selection/float_bar.php");
include get_template_file("views/footer.php");
