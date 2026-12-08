<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/dataentry/inc_sru.php
 *  Purpose:  Functions shared by sru.php and sru_results.php (import of
 *            records by SRU) and the Z39.50 / SRU switch of z3950.php.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 2)
 * -------------------------------------------------------------------------
 */

/**
 * Database of the request, only when it is a folder of the databases.
 */
function sru_request_base(): string
{
    global $arrHttp, $db_path;
    $base = trim((string) ($arrHttp["base"] ?? ""));
    if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $base) || !is_dir($db_path . $base)) return "";
    return $base;
}

/**
 * Charset of a database (dr_path.def UNICODE, else abcd.def).
 */
function sru_base_charset(string $base): string
{
    global $db_path, $def;
    $unicode = $def["UNICODE"] ?? 0;
    $file = $db_path . $base . "/dr_path.def";
    if ($base !== "" && is_file($file)) {
        $dr = @parse_ini_file($file);
        if (isset($dr["UNICODE"])) $unicode = $dr["UNICODE"];
    }
    return ($unicode === "ansi" || $unicode === "0" || $unicode === 0 || $unicode === "") ? "ISO-8859-1" : "UTF-8";
}

/**
 * UTF-8 text (from the sources) in the charset of the page.
 */
function sru_text(string $text): string
{
    global $charset;
    return strtoupper((string) $charset) === "UTF-8" ? $text : abcd_ext_to_latin1($text);
}

/**
 * Text of the page as a JavaScript string.
 */
function sru_js(string $text): string
{
    global $charset;
    $text = html_entity_decode($text, ENT_QUOTES, $charset);
    if (strtoupper((string) $charset) !== "UTF-8") $text = mb_convert_encoding($text, "UTF-8", "ISO-8859-1");
    return (string) json_encode($text);
}

/**
 * Tables listed in def/z3950.cnv or def/z3950_ignfld.cnv of a database:
 * [file => title]. Only plain file names are kept.
 */
function sru_def_tables(string $base, string $list): array
{
    global $db_path;
    $tables = [];
    $file = $db_path . $base . "/def/" . $list;
    if ($base === "" || !is_file($file)) return $tables;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $parts = explode("|", $line);
        $name = trim($parts[0]);
        if ($name === "" || $name !== basename($name)) continue;
        $tables[$name] = trim($parts[1] ?? $name);
    }
    return $tables;
}

/**
 * Search indexes offered in the form.
 */
function sru_index_labels(): array
{
    global $msgstr;
    return [
        "any" => $msgstr["z3950_all"],
        "title" => $msgstr["z3950_title"],
        "author" => $msgstr["z3950_auth"],
        "subject" => $msgstr["sru_subject"],
        "isbn" => $msgstr["z3950_isbn"],
        "issn" => $msgstr["z3950_issn"],
    ];
}

/**
 * Z39.50 | SRU switch at the top of z3950.php and sru.php. Keeps the
 * parameters of the page (database, record, return page).
 */
function sru_protocol_switch(string $current): void
{
    global $arrHttp, $msgstr, $charset;
    $keep = [];
    foreach (["base", "cipar", "Mfn", "Opcion", "test", "inframe", "backtoscript"] as $name) {
        if (isset($arrHttp[$name]) && $arrHttp[$name] !== "") $keep[$name] = $arrHttp[$name];
    }
    $query = http_build_query($keep);
    $items = ["z3950" => ["z3950.php", "Z39.50"], "sru" => ["sru.php", "SRU"]];
    echo '<nav class="sru-switch" aria-label="' . htmlspecialchars($msgstr["sru_protocol"], ENT_QUOTES, $charset) . '">';
    echo '<span>' . $msgstr["sru_protocol"] . ':</span> ';
    foreach ($items as $key => [$page, $label]) {
        if ($key === $current) {
            echo '<strong aria-current="page">' . $label . '</strong> ';
        } else {
            echo '<a href="' . htmlspecialchars($page . ($query !== "" ? "?" . $query : ""), ENT_QUOTES, $charset) . '">' . $label . '</a> ';
        }
    }
    echo '</nav>';
    echo '<style>.sru-switch{margin:0 0 .75rem}.sru-switch a,.sru-switch strong{display:inline-block;padding:.2rem .7rem;border:1px solid #9ca3af;border-radius:1rem;margin-left:.25rem;text-decoration:none}.sru-switch strong{background:#e5e7eb}</style>';
}
