<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/browse.php
 *  Purpose:  Engine of the browse pages: the alphabetical index
 *            (index.php?indice=yes) and the dictionary of terms
 *            (diccionario_integrado.php). Reads the index files and the
 *            inverted files and returns plain data for the theme templates
 *            (views/alphabetical_index.php, views/dictionary.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from views/alfabetico.php, views/mostrar_indice.php
 *                       and presentar_diccionario_inc.php (OPAC themes, part 6a: browse)
 * -------------------------------------------------------------------------
 */

/**
 * Alphabets of the index: the ones listed in opac/<lang>/<base>.lang of the
 * database (or of all databases when there is no database), else all the
 * alphabets of opac_conf/alpha/<charset>.
 */
function opac_index_alphabets(string $db_path, string $lang, ?string $base, string $meta_encoding): array
{
    $databases = [];
    if ($base !== null && $base != "") {
        if (is_dir($db_path . $base)) {
            $databases[] = $base;
        }
    } elseif (is_dir($db_path)) {
        $databases = scandir($db_path);
    }

    $alphabets = [];
    foreach ($databases as $base_name) {
        if ($base_name === '.' || $base_name === '..') continue;
        $file_lang = $db_path . $base_name . "/opac/" . $lang . "/" . $base_name . ".lang";
        if (is_dir($db_path . $base_name) && file_exists($file_lang)) {
            foreach (file($file_lang, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $lang_val) {
                foreach (explode('|', $lang_val) as $alphabet) {
                    $alphabet = trim($alphabet);
                    if ($alphabet != "") {
                        $alphabets[] = $alphabet;
                    }
                }
            }
        }
    }

    if (!empty($alphabets)) {
        $alphabets = array_unique($alphabets);
        sort($alphabets);
        return $alphabets;
    }

    // No .lang file: every alphabet of opac_conf/alpha/<charset>
    $dir = $db_path . "opac_conf/alpha/$meta_encoding";
    if (is_dir($dir)) {
        $handle = opendir($dir);
        while (false !== ($entry = readdir($handle))) {
            if (!is_file("$dir/$entry")) continue;
            if (pathinfo($entry, PATHINFO_EXTENSION) != 'tab') continue;
            $alphabets[] = basename($entry, ".tab");
        }
        closedir($handle);
        sort($alphabets);
    }
    return $alphabets;
}

/**
 * Letters of an alphabet (opac_conf/alpha/<charset>/<alphabet>.tab),
 * or null when the file does not exist.
 */
function opac_index_letters(string $db_path, string $meta_encoding, string $alphabet): ?array
{
    $file = $db_path . "opac_conf/alpha/" . $meta_encoding . "/" . $alphabet . ".tab";
    if (!file_exists($file)) {
        return null;
    }
    $letters = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $letter) {
        $letter = trim($letter);
        if (!empty($letter)) {
            $letters[] = $letter;
        }
    }
    return $letters;
}

/**
 * Keys of the inverted file from $_REQUEST["letra"] on (opac/alfabetico.xis),
 * 100 per database. In the integrated mode (modo=integrado) the keys of all
 * databases are merged and cut at the smallest last key, so the pages follow
 * the alphabetical order.
 *
 * @return array [key => line of alfabetico.xis] ("base@@@line" in the integrated mode), sorted
 */
function opac_index_keys(string $prefix): array
{
    global $bd_list, $xWxis;

    if (!isset($_REQUEST["letra"])) $_REQUEST["letra"] = "";
    $integrated = (isset($_REQUEST["modo"]) and $_REQUEST["modo"] == "integrado");
    $request_prefix = $_REQUEST["prefijo"];
    $posting = $_REQUEST["posting"] ?? "";

    $index_query = function (string $base, string $letra) use ($prefix, $posting) {
        $cipar = (isset($_REQUEST["cipar"]) and $_REQUEST["cipar"] != "") ? $_REQUEST["cipar"] : $base;
        $query = "&base=" . $base . "&cipar=" . abcd_par_path($cipar) . "&Opcion=" . $_REQUEST["Opcion"] . "&prefijo=$prefix" . "&letra=" . urlencode(substr($letra, 0, 50)) . "&posting=" . $posting;
        return $query . "&count=100";
    };

    // Integrated mode: the smallest last key of the databases ends the page
    $last = "";
    if ($integrated) {
        $lastkey = [];
        foreach ($bd_list as $base => $value) {
            $contenido = wxisLLamar($base, $index_query($base, $_REQUEST["letra"]), $xWxis . "opac/alfabetico.xis");
            foreach ($contenido as $t) {
                if (substr($t, 0, 6) == '$$Last') continue;
                $tx = explode('|$$$|', $t);
                if (!isset($tx[1])) $tx[1] = $tx[0];
                if (substr($tx[1], 0, strlen($request_prefix)) != $request_prefix) {
                    break;
                }
                $lastkey[$base] = $tx[1];
            }
        }
        foreach ($lastkey as $value) {
            if ($last == "" or $value < $last) $last = $value;
        }
    }

    $keys_rec = [];
    foreach ($bd_list as $base => $value) {
        if (!$integrated && isset($_REQUEST["base"]) && $_REQUEST["base"] != "" && $base != $_REQUEST["base"]) {
            continue;
        }

        $resultado = wxisLLamar($base, $index_query($base, $_REQUEST["letra"]), $xWxis . "opac/alfabetico.xis");
        foreach ($resultado as $t) {
            if (trim($t) == "" || substr($t, 0, 7) == '$$Last=') continue;
            $tx = explode('|$$|', $t);
            if (!isset($tx[1])) continue;
            $key = explode('$$$', $tx[1]);
            if (substr($key[1], 0, strlen($request_prefix)) != $request_prefix) {
                continue;
            }
            if ($integrated) {
                if ($last == "" or $key[1] < $last) {
                    $keys_rec[$key[1]] = $base . "@@@" . $t;
                }
            } else {
                $keys_rec[$key[1]] = $t;
            }
        }
    }

    ksort($keys_rec);
    return $keys_rec;
}

/**
 * Terms of a page of the index, from the lines of opac_index_keys().
 *
 * @return array ['terms' => [['base', 'expression' (key with prefix), 'display' (without
 *               the prefix), 'postings']], 'first' => first key, 'last' => last key]
 */
function opac_index_entries(array $keys, string $prefix): array
{
    $data = ['terms' => [], 'first' => "", 'last' => ""];
    $first = true;

    foreach ($keys as $linea) {
        $linea = trim($linea);

        // Integrated mode: "base@@@|$$|postings$$$KEY"; one database: "|$$|postings$$$KEY"
        if (strpos($linea, '@@@') !== false) {
            $partes_base = explode('@@@', $linea, 2);
            $base_db = trim($partes_base[0]);
            $resto = trim($partes_base[1]);
        } else {
            $base_db = isset($_REQUEST['base']) ? $_REQUEST['base'] : "";
            $resto = $linea;
        }

        $partes_termo = explode('$$$', str_replace('|$$|', '', $resto), 2);
        if (count($partes_termo) < 2) {
            continue;
        }
        $postings = trim($partes_termo[0]);
        $expression = trim($partes_termo[1]);

        if ($first) {
            $data['first'] = $expression;
            $first = false;
        }
        $data['last'] = $expression;

        if ($expression != "") {
            $display = $expression;
            if (strpos($expression, $prefix) === 0) {
                $display = substr($expression, strlen($prefix));
            }
            $data['terms'][] = [
                'base'       => $base_db,
                'expression' => $expression,
                'display'    => $display,
                'postings'   => $postings,
            ];
        }
    }

    return $data;
}

/**
 * Terms of the dictionary (opac/ifp.xis): the keys with the prefix of the
 * field ($_REQUEST["prefijo"]), from LastKey on, of the database or of all
 * databases (modo=integrado). "Navegacion" moves the list: "mas terminos"
 * (next page) or "ir a" (go to IR_A, which becomes the new LastKey).
 *
 * @return array ['terms' => sorted unique terms, 'last_key' => key for the next page,
 *                'delimiter' => '"' around the terms in the advanced search, '' in the free search]
 */
function opac_dictionary_terms(): array
{
    global $bd_list, $xWxis;

    $prefix = $_REQUEST["prefijo"];

    if (isset($_REQUEST["Navegacion"]) and $_REQUEST["Navegacion"] == "ir a" and isset($_REQUEST["IR_A"])) {
        $_REQUEST["LastKey"] = $_REQUEST["IR_A"];
    }
    $last_key = isset($_REQUEST["LastKey"]) ? $_REQUEST["LastKey"] : "";

    $terminos = [];
    $modo = isset($_REQUEST["modo"]) ? $_REQUEST["modo"] : "";
    foreach ($bd_list as $bd => $value) {
        if (trim($bd) == "") continue;
        $bd = strtolower(trim($bd));
        if (isset($_REQUEST["base"]) and $_REQUEST["base"] != "" and $_REQUEST["base"] != $bd and $modo != "integrado") continue;

        $hasta = ($last_key != "") ? "LastKey=" . $prefix . $last_key : "count=100";
        $query = "&base=$bd&cipar=" . abcd_par_path($bd) . "&Formato=opac.pft&Opcion=diccionario&prefijo=$prefix&campo=Palabras&Diccio=&$hasta";
        foreach (wxisLlamar($bd, $query, $xWxis . "opac/ifp.xis") as $t) {
            $linea = explode('|', $t)[0];
            if (trim(substr($linea, 0, strlen($prefix))) == $prefix) {
                $terminos[] = substr($linea, strlen($prefix));
            }
        }
    }
    sort($terminos);
    $terms = array_unique($terminos);

    // The next page starts at the last term shown
    if (count($terms) > 0) {
        $last_key = end($terms);
    }

    return [
        'terms'     => $terms,
        'last_key'  => $last_key,
        'delimiter' => ($_REQUEST["Opcion"] == "libre") ? "" : '"',
    ];
}
