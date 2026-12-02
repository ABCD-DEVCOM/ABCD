<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/results.php
 *  Purpose:  Engine side of the search results list: record cards (WXIS
 *            calls, restriction check, related records), results header,
 *            sort options and pagination. These functions return data; the
 *            theme prints it (templates/<theme>/partials/results/).
 *
 *  Moved from templates/default/views/record_card.php, nav_pages.php,
 *  search_header.php and sort_dropdown.php. The old function names are
 *  kept, so existing callers keep working.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Created (OPAC themes, part 3: results list)
 *  2026-12-01 rogercgui Card frame with the theme of the database of the record (OPAC themes, part 7c)
 * -------------------------------------------------------------------------
 */

/**
 * Builds the PFT of a record card: the frame of the card comes from the
 * theme (partials/results/card_pft.php), the record content from the
 * format ($Formato.pft) of the database.
 */
function opac_card_pft($base, $Formato, $num_registro, $pontuacao, $restriction_tag = '')
{
    global $db_path, $lang, $bd_list, $msgstr;

    // Buttons of the card toolbar (PFT expressions)
    $ToolButtons = new ToolButtons([]);
    $AllButtons = $ToolButtons->ShowFromTab($db_path, $base, $lang);

    // PFT with the record content
    $caminho_pft_conteudo = $db_path . $base . "/pfts/" . $lang . "/" . $Formato . ".pft";
    if (!file_exists($caminho_pft_conteudo)) {
        $caminho_pft_conteudo = $db_path . $base . "/pfts/" . $Formato . ".pft";
    }

    // PERFORMANCE: the restriction value comes first, on a marker line, in the same call.
    $pft_restricao = ($restriction_tag !== '') ? "'@@RESTRICTION@@'," . $restriction_tag . ",'@@'/," : "";

    // Frame of the card from the theme of the database of the record, when it has one
    return $pft_restricao . render_record_template($base, 'partials/results/card_pft.php', [
        'num_registro'   => $num_registro,
        'buttons_pft'    => $AllButtons,
        'content_pft'    => $caminho_pft_conteudo,
        'base_label'     => isset($bd_list[$base]['titulo']) ? $bd_list[$base]['titulo'] : $base,
        'pontuacao'      => $pontuacao,
    ], true);
}

/**
 * PERFORMANCE: fetches the cards of several records of one database in a
 * single WXIS call (unique_list.xis), instead of one call per record.
 * The record number and the score are placeholders, replaced when printing.
 *
 * @return array [mfn => output lines], the same lines unique.xis returns for
 *               that record. Records not returned are simply absent.
 */
function opac_prefetch_cards($base, array $mfns, $Formato, $Expresion, $restriction_tag = '')
{
    global $lang, $xWxis;

    $mfns = array_values(array_unique(array_filter(array_map('intval', $mfns))));
    if (empty($mfns)) {
        return [];
    }

    $pft = opac_card_pft($base, $Formato, '{{NUM}}', '{{SCORE}}', $restriction_tag);
    $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Mfns=" . implode(",", $mfns) . "&Expresion=" . urlencode($Expresion) . "&Formato=" . urlencode($pft) . "&lang=" . $lang;
    $resultado = wxisLlamar($base, $query, $xWxis . "opac/unique_list.xis");

    $cards = [];
    $mfn_atual = null;
    if (is_array($resultado)) {
        foreach ($resultado as $linha) {
            if (preg_match('/^@@REC:(\d+)@@$/', trim($linha), $m_rec)) {
                $mfn_atual = (int) $m_rec[1];
                $cards[$mfn_atual] = [];
                continue;
            }
            if ($mfn_atual !== null) {
                $cards[$mfn_atual][] = $linha;
            }
        }
    }
    return $cards;
}

/**
 * Builds one record card: runs the format (or uses the prefetched lines),
 * checks the restriction and resolves the related records ($$REF: lines).
 *
 * @param string $restriction_tag Restriction field as a PFT field ("v44") or "".
 * @param array|null $linhas_prebuscadas Output of opac_prefetch_cards() for this
 *        record; null makes a call to unique.xis for this record only.
 * @return array ['permission' => 'show'|'hidden'|'auth_message',
 *                'lines' => HTML lines of the card ("@@@" marks the place of
 *                the details button), empty unless permission is 'show']
 */
function opac_build_card($base, $mfn, $num_registro, $Formato, $Expresion, $pontuacao, $restriction_tag = '', $linhas_prebuscadas = null)
{
    global $lang, $xWxis;

    if (is_array($linhas_prebuscadas)) {
        $resultado = str_replace(['{{NUM}}', '{{SCORE}}'], [$num_registro, $pontuacao], $linhas_prebuscadas);
    } else {
        $pft_dinamico = opac_card_pft($base, $Formato, $num_registro, $pontuacao, $restriction_tag);
        $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Mfn=" . $mfn . "&Opcion=directa&Expresion=" . urlencode($Expresion) . "&Formato=" . urlencode($pft_dinamico) . "&lang=" . $lang;
        $resultado = wxisLlamar($base, $query, $xWxis . "opac/unique.xis");
    }

    // Restriction check (marker line @@RESTRICTION@@value@@), removed from the output
    if ($restriction_tag !== '') {
        $valor_restricao = "";
        if (is_array($resultado)) {
            foreach ($resultado as $ix_linha => $linha) {
                if (preg_match('/@@RESTRICTION@@(.*?)@@/s', $linha, $m_restricao)) {
                    $valor_restricao = trim($m_restricao[1]);
                    $resto_linha = str_replace($m_restricao[0], '', $linha);
                    if (trim($resto_linha) === '') {
                        unset($resultado[$ix_linha]);
                    } else {
                        $resultado[$ix_linha] = $resto_linha;
                    }
                    break;
                }
            }
        }
        $permissao = opac_check_restriction($valor_restricao);
        if ($permissao !== 'show') {
            return ['permission' => $permissao, 'lines' => []];
        }
    }

    // Card lines, without the [TOTAL:] line; $$REF: lines are replaced by the related records
    $linhas = [];
    if (is_array($resultado)) {
        foreach ($resultado as $linha) {
            if (strpos(trim($linha), '[TOTAL:]') !== false) {
                continue;
            }
            if (substr($linha, 0, 6) == '$$REF:') {
                foreach (opac_related_records(substr($linha, 6)) as $linea_alt) {
                    $linhas[] = $linea_alt;
                }
            } else {
                $linhas[] = $linha;
            }
        }
    }

    return ['permission' => 'show', 'lines' => $linhas];
}

/**
 * Related records of a card. $ref is "base,format,expression[,reverse]"
 * (the part after "$$REF:" printed by the record format).
 *
 * @return array output lines, without the [TOTAL:] line
 */
function opac_related_records($ref)
{
    global $xWxis;

    $f = explode(",", $ref);
    $bd_ref = $f[0];
    $pft_ref = "@" . $f[1] . ".pft";
    $expr_ref = $f[2];
    $query = "&cipar=" . abcd_par_path($bd_ref) . "&Expresion=" . $expr_ref . "&Opcion=buscar&base=" . $bd_ref . "&Formato=$pft_ref&count=100&lang=" . $_REQUEST["lang"];
    if (isset($f[3])) {
        $query .= "&reverse=On";
    }
    $relacion = wxisLlamar($bd_ref, $query, $xWxis . "opac/buscar.xis");

    $linhas = [];
    foreach ($relacion as $linea_alt) {
        if (substr(trim($linea_alt), 0, 8) != "[TOTAL:]") {
            $linhas[] = $linea_alt;
        }
    }
    return $linhas;
}

/**
 * Prints one record card (compatibility wrapper of opac_build_card()).
 *
 * @return string 'show', 'hidden' or 'auth_message' (see opac_check_restriction())
 */
function ApresentarRegistroIndividual($base, $mfn, $num_registro, $Formato, $Expresion, $pontuacao, $restriction_tag = '', $linhas_prebuscadas = null)
{
    $card = opac_build_card($base, $mfn, $num_registro, $Formato, $Expresion, $pontuacao, $restriction_tag, $linhas_prebuscadas);
    if ($card['permission'] === 'show') {
        render_template('partials/results/card.php', ['base' => $base, 'mfn' => $mfn, 'lines' => $card['lines']]);
    }
    return $card['permission'];
}

/**
 * Prints the card shown in place of a restricted record.
 */
function ApresentarRegistroRestrito()
{
    render_template('partials/results/card_restricted.php');
}

/**
 * Data of the results header.
 *
 * @return array ['total', 'term', 'details' => [['name', 'total']]]
 */
function opac_results_header_data($total_registros, $total_por_base, $bd_list, $termo_pesquisado_limpo)
{
    $detalhes = [];
    if (isset($total_por_base) && is_array($total_por_base)) {
        foreach ($total_por_base as $base_key => $total) {
            if ($total > 0) {
                $detalhes[] = [
                    'name'  => isset($bd_list[$base_key]['titulo']) ? $bd_list[$base_key]['titulo'] : $base_key,
                    'total' => $total,
                ];
            }
        }
    }
    return [
        'total'   => $total_registros,
        'term'    => $termo_pesquisado_limpo,
        'details' => $detalhes,
    ];
}

/**
 * Returns the HTML of the results header (compatibility wrapper).
 */
function renderSearchResultsHeader($total_registros, $total_por_base, $bd_list, $msgstr, $termo_pesquisado_limpo)
{
    return render_template('partials/results/header.php', opac_results_header_data($total_registros, $total_por_base, $bd_list, $termo_pesquisado_limpo), true);
}

/**
 * Data of the sort selector: options, current value and the parameters of
 * the current search, to be sent again as hidden fields.
 *
 * @return array ['current', 'options' => [value => label], 'hidden' => [[name, value]]]
 */
function opac_sort_data($msgstr)
{
    $options = [
        "relevance"   => $msgstr["front_relevance"] ?? "Relevância",
        "title_asc"   => $msgstr["front_title_asc"] ?? "Título (A-Z)",
        "title_desc"  => $msgstr["front_title_desc"] ?? "Título (Z-A)",
        "author_asc"  => $msgstr["front_author_asc"] ?? "Autor (A-Z)",
        "author_desc" => $msgstr["front_author_desc"] ?? "Autor (Z-A)",
        "mfn_desc"    => $msgstr["front_date_desc"] ?? "Mais recente",
        "mfn_asc"     => $msgstr["front_date_asc"] ?? "Mais antigo",
    ];

    $parametros = $_GET;
    unset($parametros['sort']);

    // Arrays (e.g. camp[] of the detailed search) become one field per item
    $hidden = [];
    foreach ($parametros as $key => $value) {
        if (is_array($value)) {
            foreach ($value as $item) {
                $hidden[] = [$key . '[]', $item];
            }
        } else {
            $hidden[] = [$key, $value];
        }
    }

    return [
        'current' => isset($_REQUEST["sort"]) ? $_REQUEST["sort"] : "relevance",
        'options' => $options,
        'hidden'  => $hidden,
    ];
}

/**
 * Returns the HTML of the sort selector (compatibility wrapper).
 */
function renderSortDropdown($msgstr)
{
    return render_template('partials/results/sort_dropdown.php', opac_sort_data($msgstr), true);
}

/**
 * Data of the pagination bar.
 *
 * @param int $desde first record of the NEXT page (the callers pass it so)
 * @return array ['total_records', 'per_page', 'current_page', 'total_pages',
 *                'base_url', 'query_string', 'ctx_path', 'desde', 'desde_atual']
 */
function opac_pagination_data($total_registros, $por_pagina, $desde)
{
    $desde_atual = (int) $desde;
    if ($desde_atual <= 0) {
        $desde_atual = 1;
    }

    // Current URL parameters, without the old paging ones
    $parametros = $_GET;
    unset($parametros['desde'], $parametros['pagina']);

    return [
        'total_records' => $total_registros,
        'per_page'      => $por_pagina,
        'desde'         => $desde,
        'desde_atual'   => $desde_atual,
        'current_page'  => floor(($desde_atual - 1) / $por_pagina) + 1,
        'total_pages'   => ($total_registros > 0) ? ceil($total_registros / $por_pagina) : 0,
        'base_url'      => "./?",
        'query_string'  => http_build_query($parametros),
        'ctx_path'      => $GLOBALS['ctx_path'] ?? null,
    ];
}

/**
 * Prints the pagination bar. $select_formato (HTML of the format selector)
 * is printed beside it when given.
 */
function NavegarPaginas($total_registros, $por_pagina, $desde, $select_formato = "")
{
    $vars = opac_pagination_data($total_registros, $por_pagina, $desde);
    $vars['select_formato'] = $select_formato;
    render_template('partials/results/pagination.php', $vars);
}
