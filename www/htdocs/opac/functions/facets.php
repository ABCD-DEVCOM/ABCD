<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/facets.php
 *  Purpose:  Engine side of the search sidebar: facet counts (one WXIS call
 *            per database, cached) and the terms of the current search.
 *            The theme prints them (partials/search/facets.php, query_terms.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from components/facets.php (OPAC themes, part 4)
 *  2026-12-02 rogercgui No facets for a search with no term (SHOW_ALL_RECORDS)
 * -------------------------------------------------------------------------
 */

/**
 * Facets of the current search, per database.
 *
 * @return array list of ['base', 'title', 'output' => text printed by WXIS (errors),
 *         'show' => bool (has occurrences),
 *         'facets' => [['id', 'title', 'terms' => [['label', 'count', 'active',
 *         'js_facet', 'js_expr', 'js_base']]]], 'hook' => HTML of opac_sidebar_facets]
 */
function opac_facets_data()
{
    global $db_path, $lang, $msgstr, $actparfolder, $xWxis, $busqueda, $Expresion, $primera_base, $ABCD_scripts_path, $IsisScript, $expresion, $base, $Web_Dir;

    $facetas = "S";
    $resultado = [];

    include($Web_Dir . "includes/leer_bases.php");

    if (isset($facetas) and $facetas == "S") {

        if (isset($_REQUEST['base']) && $_REQUEST['base'] != "") {
            $bases_para_processar = [$_REQUEST['base']];
        } else {
            $bases_para_processar = array_keys($bd_list);
        }

        // Retrieves the active facets from the URL (if any)
        $Expr_facetas = isset($_REQUEST["facetas"]) && $_REQUEST["facetas"] != "" ? urldecode($_REQUEST["facetas"]) : "";

        // Construct the expression using the Single Source of Truth
        require_once $Web_Dir . 'includes/search/expression_builder.php';
        // Search with no term ("$") not allowed: no facets either
        if (opac_show_all_blocked()) {
            return [];
        }
        $expresionOriginal = montarExpressaoBusca(construir_expresion(), $Expr_facetas);

        $termo_livre = isset($_REQUEST["Sub_Expresion"]) ? urldecode($_REQUEST["Sub_Expresion"]) : "";
        $tem_truncagem = (strpos($termo_livre, '$') !== false);

        $expresionSemAcento = removeacentos($expresionOriginal);

        $expresionClean = str_replace(['(', ')', '+and+'], ['', '', ') and ('], $expresionSemAcento);

        foreach ($bases_para_processar as $base_atual) {
            $db_facetas = $db_path . $base_atual . "/opac/" . $_REQUEST["lang"] . "/" . $base_atual . "_facetas.dat";

            if (!file_exists($db_facetas)) continue;

            $conteudo = file($db_facetas, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            if (empty($conteudo)) continue;

            // Messages printed while counting (e.g. WXIS errors) are kept with the database
            ob_start();

            $facet_counter = 0;
            // Facets of this database that have terms
            $facetas_base = [];
            $total_ocorrencias_base = 0;

            // PERFORMANCE: one WXIS call per database for all its facets
            // (it used to be one call per facet, the slowest part of the search page).
            // Each facet format is preceded by a marker line @@FACET:n@@; the lines
            // after a marker belong to facet n, exactly as the separate calls returned them.
            // facetas.xis appends "#" (new line) after the format, closing the last facet.
            $formatos_combinados = [];
            foreach ($conteudo as $ix_faceta => $linha_formato) {
                list(, $formato_faceta) = array_pad(explode("|", $linha_formato), 4, 'Q');
                $formato_faceta = trim($formato_faceta);
                if ($formato_faceta === '') continue;
                $formatos_combinados[] = "'@@FACET:" . ($ix_faceta + 1) . "@@'#," . $formato_faceta;
            }

            $ocorrencias_por_faceta = [];
            if (!empty($formatos_combinados)) {
                $arrHttp["base"] = $base_atual;
                $arrHttp["cipar"] = $base_atual . ".par";
                $arrHttp["Opcion"] = "buscar";

                $expr_final = $expresionSemAcento;
                if ($tem_truncagem && substr($expr_final, -1) != '$') {
                    $expr_final .= '$';
                }

                $query_param = "&cipar=" . abcd_par_path($arrHttp["cipar"]);
                $query_param .= "&Expresion=" . $expr_final;
                $query_param .= "&Opcion=" . $arrHttp["Opcion"];
                $query_param .= "&base=" . $base_atual;
                $query_param .= "&from=1";
                $query_param .= "&Formato=" . urlencode(implode("#,", $formatos_combinados));

                // PERFORMANCE: the facets of a search do not change when the user moves
                // between result pages, so they are cached like the search results
                // (RELEVANCE_CACHE_ENABLED / RELEVANCE_CACHE_TTL in opac.def).
                $opac_gdef_f = $GLOBALS['opac_gdef'] ?? [];
                $cache_facetas_on = strtoupper(trim($opac_gdef_f['RELEVANCE_CACHE_ENABLED'] ?? 'Y')) === 'Y' && function_exists('opac_cache_get');
                $cache_facetas_ttl = (int) ($opac_gdef_f['RELEVANCE_CACHE_TTL'] ?? 300);
                $cache_facetas_key = 'facetas_' . md5($db_path . '|' . $base_atual . '|' . $lang . '|' . $query_param);

                $contenido = false;
                if ($cache_facetas_on) {
                    $cache_facetas = opac_cache_get($cache_facetas_key);
                    if ($cache_facetas !== false) {
                        $contenido = unserialize($cache_facetas);
                    }
                }
                if (!is_array($contenido)) {
                    $IsisScript = $xWxis . "opac/facetas.xis";
                    $query = $query_param;

                    include($ABCD_scripts_path . "central/common/wxis_llamar.php");

                    if ($cache_facetas_on && is_array($contenido) && empty($err_wxis)) {
                        opac_cache_set($cache_facetas_key, serialize($contenido), $cache_facetas_ttl);
                    }
                }

                $faceta_corrente = 0;
                foreach ($contenido as $value) {
                    $value_tratado = trim($value);
                    if (preg_match('/^@@FACET:(\d+)@@$/', $value_tratado, $m_faceta)) {
                        $faceta_corrente = (int) $m_faceta[1];
                        continue;
                    }
                    if ($faceta_corrente > 0 && !empty($value_tratado)) {
                        $ocorrencias_por_faceta[$faceta_corrente][$value_tratado] = ($ocorrencias_por_faceta[$faceta_corrente][$value_tratado] ?? 0) + 1;
                    }
                }
            }

            foreach ($conteudo as $linha) {
                $facet_counter++;
                list($cabecalho, $formato, $pref, $ordem) = array_pad(explode("|", $linha), 4, 'Q');

                $ocorrencias = $ocorrencias_por_faceta[$facet_counter] ?? [];
                $total_ocorrencias_base += array_sum($ocorrencias); // Incrementa o total geral da base

                if (!empty($ocorrencias)) {
                    if (strtoupper(trim($ordem)) === 'A') {
                        ksort($ocorrencias);
                    } else {
                        arsort($ocorrencias);
                    }

                    $termos = [];
                    foreach ($ocorrencias as $termo => $quantidade) {
                        $faceta_atual = $pref . removeacentos($termo);
                        $termos[] = [
                            'label'  => trim(preg_replace(['/^[^_]*_/', '/[:\/.]/'], '', $termo), " )("),
                            'count'  => $quantidade,
                            'active' => (stripos($expresionClean, $faceta_atual) !== false),
                            // Escaped for the JavaScript onclick (quotes and apostrophes)
                            'js_facet' => htmlspecialchars(addslashes($faceta_atual), ENT_QUOTES, 'UTF-8'),
                            'js_expr'  => htmlspecialchars(addslashes($expresionClean), ENT_QUOTES, 'UTF-8'),
                            'js_base'  => htmlspecialchars(addslashes($base_atual), ENT_QUOTES, 'UTF-8'),
                        ];
                    }

                    $facetas_base[] = [
                        'id'    => "collapseFacet_" . $base_atual . "_" . $facet_counter,
                        'title' => trim($cabecalho),
                        'terms' => $termos,
                    ];
                }
            }

            $hook_html = function_exists('abcd_run_hook') ? abcd_run_hook('opac_sidebar_facets', '', $expresionOriginal) : '';

            // The database is only shown if there is at least one valid occurrence
            $resultado[] = [
                'output' => ob_get_clean(),
                'base'   => $base_atual,
                'title'  => $bd_list[$base_atual]['descripcion'] ?? '',
                'show'   => ($total_ocorrencias_base > 0),
                'facets' => $facetas_base,
                'hook'   => $hook_html,
            ];
        }
    }
    return $resultado;
}

/**
 * Prints the facets (compatibility wrapper).
 */
function facetas()
{
    render_template('partials/search/facets.php', ['databases' => opac_facets_data()]);
}

/**
 * Terms of the current search, shown as buttons that remove them.
 *
 * @return array ['terms' => [['raw' => term in the expression, 'display']],
 *                'expresion' => expression for the refine form]
 */
function opac_query_terms_data(): array
{
    $expBruta = construir_expresion();
    $termosBrutos = preg_split('/\s+and\s+/i', str_replace('"', '', $expBruta));

    // A truncated search ("maria$") keeps the $ on its term
    $termo_livre_req = isset($_REQUEST["Sub_Expresion"]) ? urldecode($_REQUEST["Sub_Expresion"]) : "";
    $tem_truncagem_req = (strpos($termo_livre_req, '$') !== false);
    $termo_raiz_req = $tem_truncagem_req ? str_replace('$', '', strtolower($termo_livre_req)) : '';

    $terms = [];
    foreach ($termosBrutos as $termo) {
        $termoRaw = trim($termo);
        if (empty($termoRaw)) continue;

        // Without the prefix (TW_), the parentheses and : / .
        $termoDisplay = strtolower(trim(preg_replace('/^[^_]*_/', '', $termoRaw), " )("));
        $termoDisplay = str_replace([':', '/', '.'], '', $termoDisplay);
        if ($tem_truncagem_req && removeacentos($termoDisplay) == removeacentos($termo_raiz_req)) {
            $termoDisplay .= '$';
        }
        $terms[] = ['raw' => $termoRaw, 'display' => $termoDisplay];
    }

    $expresion = construir_expresion();
    if ($tem_truncagem_req && strpos($expresion, '$') === false) {
        $expresion .= '$';
    }

    return ['terms' => $terms, 'expresion' => $expresion];
}
