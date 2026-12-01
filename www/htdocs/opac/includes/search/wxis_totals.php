<?php
/**
 * -------------------------------------------------------------------------
 * Helper: Contagem de Totais WXIS (Etapa 1)
 * Author: Roger C. Guilherme
 * Date: 2026-07-28
 * -------------------------------------------------------------------------
 */

function get_wxis_totals($bd_list, $db_path, $busqueda, $sufixo_truncagem = '') {
    global $actparfolder, $lang, $xWxis, $meta_encoding;
    $total_base = [];
    $busqueda_decode_arr = [];

    foreach ($bd_list as $base => $value) {
        $cipar = $base;
        
        // ANSI databases: the UTF-8 values are converted to ISO-8859-1 by wxisLlamar()
        // (central/common/wxis_llamar.php). Numeric entities (&#186;) never matched the index.
        $busqueda_decode = $busqueda;
        $busqueda_decode_arr[$base] = $busqueda_decode;

        $query = "&base=" . $base . "&cipar=" . abcd_par_path($cipar) . "&Expresion=" . urlencode($busqueda_decode) . $sufixo_truncagem . "&from=1&count=1&Opcion=buscar&lang=" . $lang;
        $resultado = wxisLlamar($base, $query, $xWxis . "opac/buscar.xis");

        if (is_array($resultado)) {
            foreach ($resultado as $value_res) {
                if (substr(trim($value_res), 0, 8) == '[TOTAL:]') {
                    $total = trim(substr($value_res, 8));
                    if ($total > 0) $total_base[$base] = $total;
                }
            }
        }
    }
    return [
        'total_base' => $total_base,
        'busqueda_decode_arr' => $busqueda_decode_arr
    ];
}