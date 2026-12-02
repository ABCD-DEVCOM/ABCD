<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/search_forms.php
 *  Purpose:  Engine side of the search forms: reads indice.ix, libre.tab,
 *            avanzada.tab and colecciones.tab and returns the data that the
 *            theme prints (templates/<theme>/partials/search/).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Created (OPAC themes, part 4: search forms)
 *  2026-12-02 rogercgui opac_leave_base_data(): link to leave the selected database
 * -------------------------------------------------------------------------
 */

/**
 * Title shown above the free search form.
 *
 * @return array ['mode' => 'integrated'|'base'|'missing'|'', 'title', 'collection']
 */
function opac_search_title_data(string $base, array $bd_list): array
{
    if (isset($_REQUEST["modo"]) && $_REQUEST["modo"] == "integrado") {
        return ['mode' => 'integrated', 'title' => '', 'collection' => null];
    }
    if ($base == "") {
        return ['mode' => '', 'title' => '', 'collection' => null];
    }
    if (!isset($bd_list[$base])) {
        return ['mode' => 'missing', 'title' => '', 'collection' => null];
    }

    $collection = null;
    if (isset($_REQUEST["coleccion"]) && $_REQUEST["coleccion"] != "") {
        $cc = explode('|', urldecode($_REQUEST["coleccion"]));
        if (isset($cc[1])) {
            $collection = $cc[1];
        }
    }
    return ['mode' => 'base', 'title' => $bd_list[$base]["titulo"], 'collection' => $collection];
}

/**
 * Link that leaves the selected database and goes back to all of them.
 *
 * Not offered when $opac_strict_mode is on (the institution keeps each
 * database apart) or when the OPAC has only one database. ctx and lang are
 * kept. On the results page the same search runs again in all databases;
 * on the other pages the link goes to the home page.
 *
 * @return array|null ['title' => database title, 'url'] or null
 */
function opac_leave_base_data(string $base): ?array
{
    global $bd_list, $opac_strict_mode, $actualScript, $actual_context;

    if ($base == "" || !is_array($bd_list) || count($bd_list) < 2) {
        return null;
    }
    if (isset($opac_strict_mode) && $opac_strict_mode == true) {
        return null;
    }

    // Database of a collection (col:C[marc])
    $key = $base;
    if (strpos($base, 'col:') === 0 && preg_match('/\[(.*?)\]/', $base, $match) == 1) {
        $key = $match[1];
    }
    if (!isset($bd_list[$key])) {
        return null;
    }

    $keep = [];
    if (($actualScript ?? '') == 'buscar_integrada.php') {
        // Same search, without what ties it to the database or to a page of results
        $drop = ['base', 'coleccion', 'indice_base', 'Formato', 'modo', 'desde', 'pagina', 'count',
                 'Mfn', 'mfn', 'cipar', 'db_path', 'target_db', 'existencias', 'ctx', 'lang'];
        foreach (array_merge($_GET, $_POST) as $name => $value) {
            if (!in_array($name, $drop, true)) {
                $keep[$name] = $value;
            }
        }
    }

    $params = [];
    if (isset($_REQUEST['lang']) && $_REQUEST['lang'] != "") {
        $params['lang'] = $_REQUEST['lang'];
    }
    if (isset($actual_context) && $actual_context != "") {
        $params['ctx'] = $actual_context;
    }
    $params['modo'] = 'integrado';

    return [
        'title' => $bd_list[$key]['titulo'],
        'url'   => './?' . http_build_query($params + $keep),
    ];
}

/**
 * Index (indice.ix / <base>.ix) and search prefix (libre.tab) used by the
 * free search form.
 *
 * @return array ['show_button' => bool, 'button_url' => URL or "" (opens the
 *         index on the home page) , 'links' => [[label, prefix]], 'prefijo']
 */
function opac_search_index_data(string $base): array
{
    global $db_path, $lang, $actualScript, $actual_context;

    $integrado = (isset($_REQUEST["modo"]) && $_REQUEST["modo"] == "integrado");

    // Button: shown when the index file has at least one field with columns
    $archivo_ix = "";
    if ($integrado) {
        $archivo_ix = $db_path . "opac_conf/" . $lang . "/indice.ix";
    } elseif ($base != "") {
        $archivo_ix = $db_path . $base . "/opac/" . $lang . "/" . $base . ".ix";
    }

    $show_button = false;
    if ($archivo_ix != "" && file_exists($archivo_ix)) {
        foreach (file($archivo_ix) as $value_check) {
            $val_check = trim($value_check);
            if ($val_check != "") {
                $v_check = explode('|', $val_check);
                if (isset($v_check[2]) && is_numeric($v_check[2]) && (int) $v_check[2] >= 1) {
                    $show_button = true;
                    break;
                }
            }
        }
    }

    // On the results page the button goes back to the home page and opens the index there
    $button_url = "";
    if ($show_button && isset($actualScript) && $actualScript == "buscar_integrada.php") {
        $params = array();
        if ($base != "") $params['base'] = $base;
        if (isset($actual_context) && $actual_context != "") $params['ctx'] = $actual_context;
        $params['open_index'] = 'Y';
        $button_url = "index.php?" . http_build_query($params);
    }

    // Index links (fields with columns), for the collection when there is one
    if ($integrado) {
        $file_ix = $db_path . "opac_conf/" . $lang . "/indice.ix";
    } else {
        if (isset($_REQUEST["coleccion"]) && $_REQUEST["coleccion"] != "") {
            $col = explode("|", $_REQUEST["coleccion"]);
            $archivo = $base . '_' . $col[0] . ".ix";
        } else {
            $archivo = $base . ".ix";
        }
        $file_ix = $db_path . $base . "/opac/" . $lang . "/" . $archivo;
    }

    $links = [];
    if (file_exists($file_ix)) {
        foreach (file($file_ix) as $value) {
            $val = trim($value);
            if ($val != "") {
                $v = explode('|', $val);
                if (isset($v[2]) && $v[2] >= 1) {
                    $links[] = [$v[0], $v[1]];
                }
            }
        }
    }

    // Prefix of the free search: first line of libre.tab, TW_ by default
    $archivo = ($base != "") ? $base . "_libre.tab" : "libre.tab";
    $caminho_tab = $db_path . $base . "/opac/" . $lang . "/$archivo";
    $prefijo = null;
    if (!file_exists($caminho_tab)) {
        $prefijo = "TW_";
    } else {
        foreach (file($caminho_tab) as $linea) {
            $linea = trim($linea);
            if ($linea != "") {
                $x = explode('|', $linea);
                $prefijo = $x[1] ?? "TW_";
                break;
            }
        }
    }

    return [
        'show_button' => $show_button,
        'button_url'  => $button_url,
        'links'       => $links,
        'prefijo'     => $prefijo,
    ];
}

/**
 * True when the advanced search has fields (avanzada.tab or <base>_avanzada.tab).
 */
function opac_advanced_search_available(string $base): bool
{
    global $db_path, $lang;

    if (isset($_REQUEST["modo"]) && $_REQUEST["modo"] == "integrado") {
        $file_av = $db_path . "opac_conf/" . $lang . "/avanzada.tab";
    } elseif ($base != "") {
        $file_av = $db_path . $base . "/opac/" . $lang . "/" . $base . "_avanzada.tab";
    } else {
        $file_av = $db_path . "opac_conf/" . $lang . "/avanzada.tab";
    }

    if (file_exists($file_av)) {
        foreach (file($file_av) as $line_av) {
            if (trim($line_av) != "") {
                return true;
            }
        }
    }
    return false;
}

/**
 * Databases and collections of the database selector of the search bar.
 *
 * Strict mode ($opac_strict_mode with a base in the URL) keeps only that
 * database: the filtered list is returned in 'bd_list' and the caller must
 * use it from then on, as the old dropdown_db.php did.
 *
 * @return array ['bd_list', 'hide_global' => bool, 'selected_text',
 *         'default_active' => "active"|"", 'show_items' => bool,
 *         'databases' => [['key', 'title', 'listed' => bool, 'active' => "active"|"",
 *                          'collections' => [['value', 'label', 'active']]]]]
 */
function opac_database_menu_data(array $bd_list, string $base): array
{
    global $db_path, $lang, $msgstr, $opac_strict_mode;

    // 1. Strict mode: only the requested database (or the database of a collection, col:C[marc])
    $hide_global = false;
    if (isset($opac_strict_mode) && $opac_strict_mode == true && isset($_REQUEST['base']) && $_REQUEST['base'] != "") {
        $requested_base = $_REQUEST['base'];
        $base_key_filter = $requested_base;
        if (strpos($requested_base, 'col:') === 0 && strpos($requested_base, '[') !== false) {
            if (preg_match('/\[(.*?)\]/', $requested_base, $match) == 1) {
                $base_key_filter = $match[1];
            }
        }
        if (isset($bd_list[$base_key_filter])) {
            $bd_list = [$base_key_filter => $bd_list[$base_key_filter]];
            $hide_global = true;
        }
    }

    // 2. Text of the button (current selection)
    $selected_text = $msgstr["front_catalog"];
    $default_active = "active";
    if ($hide_global && !empty($bd_list)) {
        $first_db = reset($bd_list);
        $selected_text = $first_db["titulo"];
        $default_active = "";
    }

    $current = $base;
    $collections_of = function ($key) use ($db_path, $lang) {
        $list = [];
        $archivo = $db_path . $key . "/opac/" . $lang . "/" . $key . "_colecciones.tab";
        if (file_exists($archivo)) {
            foreach (file($archivo) as $colec) {
                $colec = trim($colec);
                if ($colec != "") {
                    $v = explode('|', $colec);
                    $list[] = $v;
                }
            }
        }
        return $list;
    };

    if ($current != "") {
        if (isset($bd_list[$current])) {
            $selected_text = $bd_list[$current]["titulo"];
            $default_active = "";
        } elseif (strpos($current, 'col:') === 0) {
            foreach ($bd_list as $key_db => $value_db) {
                foreach ($collections_of($key_db) as $v_col) {
                    $col_val_check = "col:" . (isset($v_col[2]) ? $v_col[2] . $v_col[0] : $v_col[0]);
                    if ($col_val_check == $current) {
                        $selected_text = $v_col[1];
                        $default_active = "";
                        break 2;
                    }
                }
            }
        }
    }

    // 3. Databases and their collections
    $databases = [];
    foreach ($bd_list as $key => $value) {
        $collections = [];
        foreach ($collections_of($key) as $v) {
            if ($v[0] != '<>') {
                $col_value = "col:" . (isset($v[2]) ? $v[2] . $v[0] : $v[0]);
                $collections[] = [
                    'value'  => $col_value,
                    'label'  => $v[1],
                    'active' => ($current == $col_value) ? 'active' : '',
                ];
            }
        }
        $databases[] = [
            'key'         => $key,
            'title'       => $value["titulo"],
            'listed'      => (trim($value["nombre"]) != ""),
            'active'      => ($current == $key) ? 'active' : '',
            'collections' => $collections,
        ];
    }

    return [
        'bd_list'        => $bd_list,
        'hide_global'    => $hide_global,
        'selected_text'  => $selected_text,
        'default_active' => $default_active,
        'show_items'     => (!isset($_REQUEST["existencias"]) || trim($_REQUEST["existencias"]) == ""),
        'databases'      => $databases,
    ];
}

/**
 * Data of the detailed (advanced) search form: fields of avanzada.tab and
 * the values of a previous search. Also normalises $_REQUEST (Sub_Expresion,
 * Campos, prefijo) as DibujarFormaBusqueda() did.
 *
 * @return array ['missing_file' => path or null, 'missing_message', 'fields' => lines
 *         of avanzada.tab, 'expressions', 'fields_selected', 'operators', 'rows' (last row index)]
 */
function opac_detailed_form_data(): array
{
    global $db_path, $msgstr;

    $mensaje = "";
    if (isset($_REQUEST["modo"]) and $_REQUEST["modo"] == "integrado") {
        $mensaje = $msgstr["front_metasearch"];
        $archivo = $db_path . "opac_conf/" . $_REQUEST["lang"] . "/avanzada.tab";
    } elseif (isset($_REQUEST["base"]) and $_REQUEST["base"] != "") {
        $base_dir = $db_path . $_REQUEST["base"] . "/opac/" . $_REQUEST["lang"] . "/" . $_REQUEST["base"];
        if (isset($_REQUEST["coleccion"]) and $_REQUEST["coleccion"] != "") {
            $c = explode('|', $_REQUEST["coleccion"]);
            $archivo = file_exists($base_dir . "_avanzada_" . $c[0] . ".tab") ? $base_dir . "_avanzada_" . $c[0] . ".tab" : $base_dir . "_avanzada_col.tab";
        } else {
            $archivo = $base_dir . "_avanzada.tab";
        }
    } else {
        $mensaje = $msgstr["front_metasearch"];
        $archivo = $db_path . "opac_conf/" . $_REQUEST["lang"] . "/avanzada.tab";
    }

    $camposbusqueda = array();
    $missing = null;
    if (!file_exists($archivo)) {
        $missing = $archivo;
    } else {
        foreach (file($archivo) as $linea) {
            if (trim($linea) != "") {
                $camposbusqueda[] = rtrim($linea);
            }
        }
    }

    // Values of a previous search
    $EX = array();
    $CA = array();
    $OP = array();
    $expb = "";
    $camb = "";
    if (isset($_REQUEST["prefijo"]) and isset($_REQUEST["Campos"]) and $_REQUEST["prefijo"] == $_REQUEST["Campos"]) unset($_REQUEST["Campos"]);
    if (isset($_REQUEST["prefijoindice"]) and !isset($_REQUEST["prefijo"])) {
        $_REQUEST["prefijo"] = $_REQUEST["prefijoindice"];
        unset($_REQUEST["Campos"]);
    }
    if (!isset($_REQUEST["Campos"]) and isset($_REQUEST["Sub_Expresion"])) {
        foreach ($camposbusqueda as $linea) {
            $x = explode('|', $linea);
            if ($x[1] == $_REQUEST["prefijo"]) {
                if (substr(urldecode($_REQUEST["Sub_Expresion"]), 0, 1) == '"')
                    $expb = $expb . $_REQUEST["Sub_Expresion"] . " ~~~";
                else
                    $expb = $expb . '"' . $_REQUEST["Sub_Expresion"] . "\" ~~~";
                $camb = $camb . $_REQUEST["prefijo"] . " ~~~";
            } else {
                if ($expb == "") {
                    $expb = "~~~";
                    $camb = $x[1] . " ~~~";
                } else {
                    $expb = $expb . " ~~~";
                    $camb = $camb . $x[1] . " ~~~";
                }
            }
        }
        $_REQUEST["Sub_Expresion"] = $expb;
        $_REQUEST["Campos"] = $camb;
    }
    if (isset($_REQUEST["Sub_Expresion"]) and $_REQUEST["Sub_Expresion"] != "") {
        if (isset($_REQUEST["prefijoindice"]))
            $_REQUEST["Sub_Expresion"] = str_replace($_REQUEST["prefijoindice"], "", $_REQUEST["Sub_Expresion"]);
        $EX = explode('~~~', urldecode($_REQUEST["Sub_Expresion"]));
        $CA = explode('~~~', $_REQUEST["Campos"]);
        if (isset($_REQUEST["Operadores"])) {
            $OP = explode('~~~', $_REQUEST["Operadores"]);
        }
    }

    $rows = count($camposbusqueda) - 1;
    for ($jx = 0; $jx <= $rows; $jx++) {
        if (isset($EX[$jx])) $EX[$jx] = trim($EX[$jx]);
        if (isset($OP[$jx])) $OP[$jx] = trim($OP[$jx]);
        if (isset($CA[$jx])) $CA[$jx] = trim($CA[$jx]);
    }

    return [
        'missing_file'    => $missing,
        'missing_message' => $mensaje,
        'fields'          => $camposbusqueda,
        'expressions'     => $EX,
        'operators'       => $OP,
        'rows'            => $rows,
    ];
}
