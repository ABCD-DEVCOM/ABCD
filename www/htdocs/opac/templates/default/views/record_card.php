<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   record_card.php
 *  Purpose:  Displays individual record cards in the OPAC
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2025-10-22 rogercgui Created
 *  2026-11-29 rogercgui Performance: restriction value read in the same WXIS call as the card
 *  2026-11-29 rogercgui Performance: opac_prefetch_cards() fetches all cards of a database in one call
 * -------------------------------------------------------------------------
 */

/**
 * Builds the PFT of a record card (layout + toolbar + record format).
 */
function opac_card_pft($base, $Formato, $num_registro, $pontuacao, $restriction_tag = '')
{
    global $db_path, $lang, $bd_list, $msgstr;

    // 1. Gera a string de botões a partir da classe (ela contém as expressões PFT)
    $AllButtons = "";
    //if (file_exists("classes/ToolButtons.php")) {
    //	include_once("classes/ToolButtons.php");
    $ToolButtons = new ToolButtons([]);
    $AllButtons = $ToolButtons->ShowFromTab($db_path, $base, $lang);
    //}

    // 2. Constrói o caminho completo para o PFT do conteúdo do registro
    $caminho_pft_conteudo = $db_path . $base . "/pfts/" . $lang . "/" . $Formato . ".pft";
    if (!file_exists($caminho_pft_conteudo)) {
        $caminho_pft_conteudo = $db_path . $base . "/pfts/" . $Formato . ".pft";
    }

    // 3. Monta a "Super String" PFT que une o layout, os botões e o conteúdo
    // PERFORMANCE: the restriction value comes first, on a marker line, in the same call.
    $pft_restricao = ($restriction_tag !== '') ? "'@@RESTRICTION@@'," . $restriction_tag . ",'@@'/," : "";
    $pft_dinamico = $pft_restricao . "
        '
        <div class=\"card-header bg-light p-2\">
            <div class=\"d-flex justify-content-between align-items-center\">
                <div class=\"d-flex align-items-center\">
                <div class=\"form-check me-3\">" . $num_registro . "
                        <input class=\"form-check-input\" type=\"checkbox\" name=\"c_=',mstname,'_='f(mfn,1,0)'\" id=\"c_=',mstname,'_='f(mfn,1,0)'\" onclick=\"javascript:Seleccionar(this)\">
                        <label class=\"form-check-label\" for=\"c_=',mstname,'_='f(mfn,1,0)'\">&nbsp;</label>
                    </div>
                    @@@
                </div>
                <div>
                    <div class=\"btn-group d-none d-md-block\">
                    " . $AllButtons . "
                    </div>
                    <div class=\"btn-group d-block d-md-none\">
                        <button type=\"button\" class=\"btn btn-secondary dropdown-toggle btn-sm\" data-bs-toggle=\"dropdown\" aria-expanded=\"false\"><i class=\"fas fa-ellipsis-v\"></i></button>
                        <ul class=\"dropdown-menu dropdown-menu-end\">" . $AllButtons . "</ul>
                    </div>
                </div>
            </div>
        </div>
        <div class=\"card-body\">'
        ,
        @" . $caminho_pft_conteudo . "
        ,
        '
            <div class=\"card-footer bg-transparent\">
                <div style=\"font-size: 0.6em; color: #666;\">
                " . $msgstr["front_base"] . ": " . (isset($bd_list[$base]['titulo']) ? $bd_list[$base]['titulo'] : $base) . ": MFN'mfn' |  pts: " . $pontuacao . "
                </div>
            </div>
        </div>
        <script>
            var cookie = getCookie(\"ABCD\");
            if (cookie && cookie.indexOf(\"c_',mstname,'_'f(mfn,1,0),'|\")!=-1){
                document.getElementById(\"c_',mstname,'_'f(mfn,1,0)'\").setAttribute(\"checked\", \"checked\");
            }
        </script>
        '
    ";

    return $pft_dinamico;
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
 * Prints one record card.
 *
 * @param string $restriction_tag Restriction field as a PFT field ("v44") or "".
 *        When given, the restriction value is read in the same WXIS call as the
 *        card (it used to be a separate call per record) and the card is only
 *        printed if the record may be shown.
 * @param array|null $linhas_prebuscadas Output of opac_prefetch_cards() for this
 *        record; null makes a call to unique.xis for this record only.
 * @return string 'show', 'hidden' or 'auth_message' (see opac_check_restriction())
 */
function ApresentarRegistroIndividual($base, $mfn, $num_registro, $Formato, $Expresion, $pontuacao, $restriction_tag = '', $linhas_prebuscadas = null)
{
    global $db_path, $lang, $xWxis, $actparfolder, $bd_list, $msgstr;

    if (is_array($linhas_prebuscadas)) {
        $resultado = str_replace(['{{NUM}}', '{{SCORE}}'], [$num_registro, $pontuacao], $linhas_prebuscadas);
    } else {
        $pft_dinamico = opac_card_pft($base, $Formato, $num_registro, $pontuacao, $restriction_tag);

        // 4. Executa a chamada ao WXIS usando o seu `unique.xis`
        $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Mfn=" . $mfn . "&Opcion=directa&Expresion=" . urlencode($Expresion) . "&Formato=" . urlencode($pft_dinamico) . "&lang=" . $lang;
        $resultado = wxisLlamar($base, $query, $xWxis . "opac/unique.xis");
    }

    // 5. Gera o HTML do botão "Ver Detalhes"
    $detailButtonHtml = '
        <button 
            type="button" 
            class="btn btn-sm btn-outline-primary me-2 open-detail-modal" 
            data-base="' . htmlspecialchars($base) . '" 
            data-mfn="' . htmlspecialchars($mfn) . '" 
            data-bs-toggle="modal" 
            data-bs-target="#recordDetailModal"
            title="' . $msgstr["front_ver_detalhes"] . '">
            <i class="fas fa-search-plus"></i> ' . $msgstr["front_ver_detalhes"] . ' 
        </button>';



    // 5b. Restriction check (marker line @@RESTRICTION@@value@@), removed from the output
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
            return $permissao;
        }
    }

    // 6. Imprime o card completo, FILTRANDO a linha [TOTAL:]
    echo "<div class='registro-item card mb-4'>";
    if (is_array($resultado)) {
        foreach ($resultado as $linha) {
            // Se a linha não contiver '[TOTAL:]', então ela será impressa.
            if (strpos(trim($linha), '[TOTAL:]') === false) {
                $linha = str_replace("@@@", $detailButtonHtml, $linha);

                if (substr($linha, 0, 6) == '$$REF:') {
                    $ref = substr($linha, 6);
                    $f = explode(",", $ref);
                    $bd_ref = $f[0];
                    $pft_ref = $f[1];
                    $a = $pft_ref;
                    $pft_ref = "@" . $a . ".pft";
                    $expr_ref = $f[2];
                    $reverse = "";
                    if (isset($f[3]))
                        $reverse = "ON";
                    $IsisScript = $xWxis . "opac/buscar.xis";
                    $query = "&cipar=" . abcd_par_path($bd_ref) . "&Expresion=" . $expr_ref . "&Opcion=buscar&base=" . $bd_ref . "&Formato=$pft_ref&count=100&lang=" . $_REQUEST["lang"];
                    if ($reverse != "") {
                        $query .= "&reverse=On";
                    }
                    $relacion = wxisLlamar($bd_ref, $query, $IsisScript);
                    foreach ($relacion as $linea_alt) {
                        if (substr(trim($linea_alt), 0, 8) != "[TOTAL:]") echo $linea_alt . "\n";
                    }
                } else {
                    echo $linha . "\n";
                }
            }
        }
    }
    echo "</div>";
    return 'show';
}


/**
 * Exibe um card genérico para registros restritos.
 */
function ApresentarRegistroRestrito()
{
    global $msgstr;
    $message = $msgstr["front_restricted_record_auth"] ?? "Este registro é restrito. Por favor, autentique-se com o nível de permissão adequado para visualizar.";

    echo '<div class="card overflow-auto bg-white my-2">
            <div class="card-body">
                <p class="text-danger m-0">
                    <i class="fas fa-eye-slash"></i> ' . $message . '
                
             <a class="nav-link text-dark custom-top-link  mx-2" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
            <i class="fas fa-sign-in-alt"></i>'.$msgstr["front_login"]. '
            </a></p>
            </div>
          </div>';
}
