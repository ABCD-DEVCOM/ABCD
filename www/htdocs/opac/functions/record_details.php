<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/record_details.php
 *  Purpose:  Engine of the record detail (modal and permalink). Reads the
 *            display formats, runs the PFT and returns plain data; the HTML
 *            around it is in the theme templates (partials/record/*).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from get_record_details.php and ToolButtons.php
 *                       (OPAC themes, part 5: record detail and selection)
 *  2026-12-21 rogercgui Reserve button only with WEBRESERVATION=Y.
 * -------------------------------------------------------------------------
 */

/**
 * Display formats of a database, from opac/<lang>/<base>_formatos.dat
 * (name|label|...|Y = default), plus the XML formats when their PFT exists.
 *
 * @return array ['formats' => [['name', 'label', 'is_default']], 'default' => ?string, 'first' => ?string]
 */
function opac_record_formats(string $db_path, string $base, string $lang): array
{
    $result = ['formats' => [], 'default' => null, 'first' => null];

    $formatos_file = $db_path . $base . "/opac/" . $lang . "/" . $base . "_formatos.dat";
    if (!file_exists($formatos_file)) {
        $formatos_file = $db_path . $base . "/opac/" . $base . "_formatos.dat";
    }

    if (file_exists($formatos_file)) {
        $lines = file($formatos_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $parts = explode('|', $line);
            $format_name = trim($parts[0]);
            if (substr($format_name, -4) == ".pft") $format_name = substr($format_name, 0, -4);

            $label = isset($parts[1]) && trim($parts[1]) != "" ? trim($parts[1]) : $format_name;
            $is_default = isset($parts[3]) && strtoupper(trim($parts[3])) === 'Y';
            $result['formats'][] = ['name' => $format_name, 'label' => $label, 'is_default' => $is_default];

            if ($is_default) {
                $result['default'] = $format_name;
            }
            if ($result['first'] === null) {
                $result['first'] = $format_name;
            }
        }
    } else {
        $result['formats'][] = ['name' => $base, 'label' => $base]; // Fallback
        $result['first'] = $base;
    }

    if (file_exists($db_path . $base . "/pfts/dcxml.pft")) {
        $result['formats'][] = ['name' => 'xml_dc', 'label' => 'XML (DC)', 'is_default' => false];
    } else {
        error_log("get_record_details: PFT dcxml.pft não encontrado para base '$base'");
    }

    $pft_path_marcxml = $db_path . $base . "/pfts/" . $lang . "/marcxml.pft";
    if (!file_exists($pft_path_marcxml)) $pft_path_marcxml = $db_path . $base . "/pfts/marcxml.pft";
    if (file_exists($pft_path_marcxml)) {
        $result['formats'][] = ['name' => 'xml_marc', 'label' => 'XML (MARC)', 'is_default' => false];
    } else {
        error_log("get_record_details: PFT marcxml.pft não encontrado para base '$base'");
    }

    return $result;
}

/**
 * Format to show: the requested one when it exists, else the one preferred
 * by the theme (RECORD_DETAIL_FORMAT), else the default (Y in the 4th
 * column of _formatos.dat), else the first one, else the database name.
 */
function opac_record_active_format(array $formats, ?string $requested, string $base): string
{
    if ($requested !== null) {
        foreach ($formats['formats'] as $fmt) {
            if ($fmt['name'] == $requested) {
                return $requested;
            }
        }
    }
    // A format preferred by the theme (RECORD_DETAIL_FORMAT in theme.def) comes before the default
    $theme_format = opac_theme_pick_format(array_column($formats['formats'], 'name'), 'RECORD_DETAIL_FORMAT', $base);
    if ($theme_format !== null) {
        return $theme_format;
    }
    return $formats['default'] ?? $formats['first'] ?? $base;
}

/**
 * Runs a format on a record (opac/unique.xis), following the $$REF: lines
 * (records of other databases related to this one), and converts the
 * result of ANSI databases to UTF-8.
 *
 * @return array ['content' => string, 'xml' => bool, 'error' => ?string]
 */
function opac_record_content(string $base, string $mfn, string $active_format, string $lang): array
{
    global $db_path, $xWxis;

    $result = ['content' => '', 'xml' => false, 'error' => null];

    if ($active_format == 'xml_dc') {
        $pft_path = $db_path . $base . "/pfts/" . $lang . "/dublincore.pft";
        if (!file_exists($pft_path)) $pft_path = $db_path . $base . "/pfts/dublincore.pft";
        $missing = "Formato XML (DC) indisponível.";
        $result['xml'] = true;
    } elseif ($active_format == 'xml_marc') {
        $pft_path = $db_path . $base . "/pfts/" . $lang . "/marcxml.pft";
        if (!file_exists($pft_path)) $pft_path = $db_path . $base . "/pfts/marcxml.pft";
        $missing = "Formato XML (MARC) indisponível.";
        $result['xml'] = true;
    } else {
        $pft_path = $db_path . $base . "/pfts/" . $lang . "/" . $active_format . ".pft";
        if (!file_exists($pft_path)) $pft_path = $db_path . $base . "/pfts/" . $active_format . ".pft";
        $missing = "Formato '$active_format' indisponível.";
    }

    $raw = "";
    if (!file_exists($pft_path)) {
        $result['error'] = $missing;
    } else {
        $query = "&base=$base&cipar=" . abcd_par_path($base) . "&Mfn=$mfn&Formato=" . urlencode("@" . $pft_path) . "&lang=" . $lang;
        $resultado = wxisLlamar($base, $query, $xWxis . "opac/unique.xis");

        if (is_array($resultado)) {
            foreach ($resultado as $line) {
                if (substr(trim($line), 0, 8) == '[TOTAL:]') {
                    continue;
                }
                if (substr($line, 0, 6) == '$$REF:') {
                    foreach (opac_record_related($line) as $linea_alt) {
                        if (substr(trim($linea_alt), 0, 8) != "[TOTAL:]") $raw .= $linea_alt . "\n";
                    }
                } else {
                    $raw .= $line . "\n";
                }
            }
        } else {
            $result['error'] = "Erro ao buscar registro ($base/$mfn) com formato $active_format.";
        }
    }

    // ANSI databases: the output is ISO-8859-1 unless wxisLlamar already converted it
    $dr_path = $db_path . $base . "/dr_path.def";
    $def_db = file_exists($dr_path) ? parse_ini_file($dr_path) : [];
    $cset_db = (!isset($def_db['UNICODE']) || $def_db['UNICODE'] != "1") ? "ANSI" : "UTF-8";
    if ($cset_db == "ANSI" && mb_detect_encoding($raw, 'UTF-8', true) === false) {
        $raw = mb_convert_encoding($raw, "UTF-8", "ISO-8859-1");
    }

    if ($result['xml'] && strpos(trim($raw), '<?xml') !== 0) {
        $raw = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $raw;
    }

    $result['content'] = $raw;
    return $result;
}

/**
 * Lines of a "$$REF:base,pft,expression[,reverse]" line of a PFT:
 * the records of another database shown inside this record.
 */
function opac_record_related(string $line): array
{
    global $xWxis;

    $f = explode(",", substr($line, 6));
    $bd_ref = $f[0];
    $pft_ref = "@" . $f[1] . ".pft";
    $expr_ref = $f[2];

    $query = "&cipar=" . abcd_par_path($bd_ref) . "&Expresion=" . $expr_ref . "&Opcion=buscar&base=" . $bd_ref . "&Formato=$pft_ref&count=90000&lang=" . $_REQUEST["lang"];
    if (isset($f[3])) {
        $query .= "&reverse=On";
    }
    $relacion = wxisLlamar($bd_ref, $query, $xWxis . "opac/buscar.xis");
    return is_array($relacion) ? $relacion : [];
}

/**
 * Buttons of the record toolbar, from opac/<lang>/record_toolbar.tab
 * (action|Y|icon|label|data). Only enabled and known actions are returned.
 *
 * @return array list of ['action', 'kind' => 'send'|'reserve'|'permalink', 'icon', 'label',
 *                        'base', 'mfn', 'selection_id', 'permalink_id']
 */
function opac_record_toolbar_data(string $db_path, string $base, string $lang, $mfn): array
{
    $tool_tab_file = $db_path . $base . "/opac/" . $lang . "/record_toolbar.tab";
    if (!file_exists($tool_tab_file)) {
        $tool_tab_file = $db_path . $base . "/opac/record_toolbar.tab"; // Fallback
        if (!file_exists($tool_tab_file)) {
            return [];
        }
    }

    $fp = file($tool_tab_file);
    if ($fp === false) {
        return [];
    }

    $mfn_sem_zeros = (string)(int)$mfn;
    $buttons = [];

    foreach ($fp as $line) {
        $line = trim($line);
        if (empty($line) || substr($line, 0, 2) == '//') {
            continue;
        }

        $parts = explode('|', $line);
        if (count($parts) < 4) {
            continue;
        }

        $action_id = trim($parts[0]);
        $action_data = isset($parts[4]) ? trim($parts[4]) : ''; // Ex: v1, v14
        if (strtoupper(trim($parts[1])) !== 'Y') {
            continue;
        }

        switch ($action_id) {
            case 'print':
            case 'iso':
            case 'word':
            case 'email':
            case 'bookmark':
            case 'copy':
            case 'download_xml':
                $kind = 'send';
                break;
            case 'reserve':
            case 'reserve_one':
                // Only when the web reservations are on (opac.def WEBRESERVATION=Y)
                if (strtoupper(trim((string) ($GLOBALS['opac_gdef']['WEBRESERVATION'] ?? ''))) !== 'Y') {
                    continue 2;
                }
                $kind = 'reserve';
                break;
            case 'permalink':
                $kind = 'permalink';
                break;
            default:
                continue 2;
        }

        $buttons[] = [
            'action'       => $action_id,
            'kind'         => $kind,
            'icon'         => trim($parts[2]),
            'label'        => trim($parts[3]),
            'base'         => $base,
            'mfn'          => $mfn_sem_zeros,
            'selection_id' => "c_=" . $base . "_=" . $mfn_sem_zeros,
            'permalink_id' => ($kind === 'permalink') ? opac_record_permalink_id($base, $mfn_sem_zeros, $action_data) : '',
        ];
    }

    return $buttons;
}

/**
 * Key of the permalink of a record: the content of the configured field
 * (e.g. v1), or the MFN when no field is configured or it is empty.
 */
function opac_record_permalink_id(string $base, string $mfn, string $field_pft): string
{
    global $xWxis;

    if ($field_pft === '' || !function_exists('wxisLlamar') || !isset($xWxis)) {
        return $mfn;
    }

    $query_fetch = "&base=" . $base .
        "&cipar=" . abcd_par_path($base) .
        "&Expresion=Mfn=" . $mfn .
        "&from=1&count=1" .
        "&Formato=" . urlencode($field_pft) .
        "&Opcion=buscar";
    $resultado_fetch = wxisLlamar($base, $query_fetch, $xWxis . "opac/unique.xis");

    if (!empty($resultado_fetch) && is_array($resultado_fetch)) {
        $conteudo_limpo = trim(strip_tags(implode("", $resultado_fetch)));
        if (!empty($conteudo_limpo)) {
            return $conteudo_limpo;
        }
    }
    return $mfn;
}

/**
 * MFN of the record of a permalink (index.php?k=KEY&base=BASE). The key is
 * searched with the prefix of [permalink] prefix in opac/relevance.def (CN_).
 *
 * @return array ['mfn' => ?string, 'expression' => string]
 */
function opac_permalink_record(string $base, string $key): array
{
    global $db_path, $xWxis, $lang;

    $prefix = "CN_";
    $config_file_path = $db_path . $base . "/opac/relevance.def";
    if (file_exists($config_file_path)) {
        $config_ini = parse_ini_file($config_file_path, true);
        if (isset($config_ini['permalink']['prefix']) && !empty($config_ini['permalink']['prefix'])) {
            $prefix = $config_ini['permalink']['prefix'];
        }
    }
    $key_expr = $prefix . $key;

    $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Expresion=" . urlencode($key_expr) . "&count=1&Formato=mfn/&lang=" . $lang;
    $resultado = wxisLlamar($base, $query, $xWxis . "opac/buscar.xis");

    $mfn = null;
    foreach ($resultado as $linea) {
        if (trim($linea) != "" && strpos($linea, '[TOTAL:]') === false) {
            $mfn = trim($linea);
            break;
        }
    }

    return ['mfn' => $mfn, 'expression' => $key_expr];
}
