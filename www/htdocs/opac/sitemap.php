<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/sitemap.php
 *  Purpose:  Sitemap of the OPAC for search engines, so that they reach each
 *            record by its permalink (?base=X&k=KEY) instead of walking the
 *            search results. Only with SITEMAP=Y in opac.def.
 *              sitemap.php                 index of the sitemaps
 *              sitemap.php?home=1          home page and home page of each database
 *              sitemap.php?base=X&page=N   permalinks of a range of records
 *            Records come in pages of OPAC_SITEMAP_PAGE MFNs (one WXIS call
 *            each). A database is listed only when its record toolbar has a
 *            permalink field (record_toolbar.tab) and it has no IP
 *            restriction (VALID_IP in dr_path.def). Hidden and restricted
 *            records (relevance.def [restriction]) are left out. Each answer
 *            is kept in opac/cache for 24 hours.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-17 rogercgui Created (protection against crawlers, part 1)
 *  2026-12-17 rogercgui No new session for a visitor without one (part 2)
 * -------------------------------------------------------------------------
 */

const OPAC_SITEMAP_PAGE = 5000;
const OPAC_SITEMAP_TTL = 86400;

// Blank lines printed by the included files would come before the XML
ob_start();
$opac_session_optional = true; // no new session for a visitor without one
include("../central/config_opac.php");
include("functions.php");
include_once($Web_Dir . 'includes/leer_bases.php');
ob_end_clean();

header('X-Robots-Tag: noindex');

if (!opac_sitemap_enabled()) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Sitemap not enabled (SITEMAP=Y in opac.def).\n";
    exit;
}

$base_req = isset($_GET['base']) && is_string($_GET['base']) ? trim($_GET['base']) : '';
$page = isset($_GET['page']) && is_string($_GET['page']) && ctype_digit($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$home = isset($_GET['home']);

if ($base_req !== '' && !isset(opac_sitemap_bases()[$base_req])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Database not in the sitemap.\n";
    exit;
}

$public_url = opac_public_url();
$cache_file = CACHE_DIR . 'sitemap_' . md5($public_url . '|' . $base_req . '|' . $page . '|' . ($home ? 'home' : '') . '|' . $lang) . '.xml';
if (is_file($cache_file) && (time() - (int) filemtime($cache_file)) < OPAC_SITEMAP_TTL) {
    header('Content-Type: application/xml; charset=UTF-8');
    readfile($cache_file);
    exit;
}

if ($home) {
    $xml = opac_sitemap_urlset(opac_sitemap_home_urls($public_url));
} elseif ($base_req !== '') {
    $last = opac_sitemap_maxmfn($base_req);
    $from = ($page - 1) * OPAC_SITEMAP_PAGE + 1;
    if ($from > max(1, $last)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "Page out of range.\n";
        exit;
    }
    $to = min($last, $from + OPAC_SITEMAP_PAGE - 1);
    $xml = opac_sitemap_urlset(opac_sitemap_record_urls($base_req, opac_sitemap_bases()[$base_req], $from, $to, $public_url));
} else {
    $xml = opac_sitemap_index($public_url);
}

// Written to a temporary file and renamed, so a reader never gets half a file
$tmp = $cache_file . '.' . getmypid() . '.tmp';
if (@file_put_contents($tmp, $xml) !== false) {
    @rename($tmp, $cache_file);
}
header('Content-Type: application/xml; charset=UTF-8');
echo $xml;


/**
 * Databases of the sitemap: those of bases.dat with a permalink field and
 * without an IP restriction. [base => PFT of the permalink key]
 */
function opac_sitemap_bases(): array
{
    global $bd_list, $db_path;
    static $bases = null;
    if ($bases !== null) {
        return $bases;
    }
    $bases = [];
    foreach (array_keys($bd_list ?? []) as $base) {
        $base = (string) $base;
        if (!preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $base)) {
            continue;
        }
        $dr_path = $db_path . $base . "/dr_path.def";
        $def = is_file($dr_path) ? (parse_ini_file($dr_path) ?: []) : [];
        if (isset($def['VALID_IP']) && trim((string) $def['VALID_IP']) !== '' && strtolower(trim((string) $def['VALID_IP'])) !== 'none') {
            continue;
        }
        $field = opac_sitemap_permalink_field($base);
        if ($field !== '') {
            $bases[$base] = $field;
        }
    }
    return $bases;
}

/**
 * PFT of the permalink key of a database (5th column of the "permalink" line
 * of record_toolbar.tab, e.g. v1), or '' when the button is off or has none.
 */
function opac_sitemap_permalink_field(string $base): string
{
    global $db_path, $lang;
    foreach ([$db_path . $base . "/opac/" . $lang . "/record_toolbar.tab", $db_path . $base . "/opac/record_toolbar.tab"] as $file) {
        if (!is_file($file)) {
            continue;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (($parts[0] ?? '') === 'permalink') {
                return (strtoupper($parts[1] ?? '') === 'Y') ? ($parts[4] ?? '') : '';
            }
        }
        return '';
    }
    return '';
}

/**
 * Last MFN of a database (status.xis).
 */
function opac_sitemap_maxmfn(string $base): int
{
    global $xWxis, $lang;
    $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&lang=" . $lang;
    foreach ((array) wxisLlamar($base, $query, $xWxis . "opac/status.xis") as $line) {
        if (preg_match('/MAXMFN:(\d+)/', (string) $line, $m)) {
            return (int) $m[1];
        }
    }
    return 0;
}

/**
 * Permalinks of the records $from..$to of a database that anyone can see.
 */
function opac_sitemap_record_urls(string $base, string $field_pft, int $from, int $to, string $public_url): array
{
    global $xWxis, $lang, $db_path;

    $GLOBALS['base'] = $base;
    opac_load_restriction_settings();
    $restriction = $GLOBALS['OPAC_RESTRICTION'] ?? [];
    $restriction_tag = trim((string) ($restriction['restriction_field'] ?? ''));
    $restriction_value = trim((string) ($restriction['restriction_value'] ?? ''));
    $restriction_pft = ($restriction_tag !== '' && $restriction_value !== '') ? ",v" . ltrim($restriction_tag, 'vV') : "";

    $pft = "'@@K@@'," . $field_pft . ",'@@R@@'" . $restriction_pft . ",'@@E@@'/";
    $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&from=" . $from . "&to=" . $to
        . "&Formato=" . urlencode($pft) . "&lang=" . $lang;
    $output = implode("\n", (array) wxisLlamar($base, $query, $xWxis . "opac/sitemap.xis"));

    $dr_path = $db_path . $base . "/dr_path.def";
    $def = is_file($dr_path) ? (parse_ini_file($dr_path) ?: []) : [];
    $ansi = !isset($def['UNICODE']) || (string) $def['UNICODE'] !== '1';

    $urls = [];
    preg_match_all('/@@K@@(.*?)@@R@@(.*?)@@E@@/s', $output, $records, PREG_SET_ORDER);
    foreach ($records as $record) {
        if ($restriction_pft !== '' && trim($record[2]) === $restriction_value) {
            continue; // hidden, or only for some users
        }
        $key = trim(preg_replace('/\s+/', ' ', strip_tags($record[1])));
        if ($key === '') {
            continue;
        }
        if ($ansi && !mb_check_encoding($key, 'UTF-8')) {
            $key = mb_convert_encoding($key, 'UTF-8', 'ISO-8859-1');
        }
        $urls[$public_url . '?base=' . rawurlencode($base) . '&k=' . rawurlencode($key)] = true;
    }
    return array_keys($urls);
}

/**
 * Home page of the OPAC and of each database of bases.dat.
 */
function opac_sitemap_home_urls(string $public_url): array
{
    global $bd_list;
    $urls = [$public_url];
    foreach (array_keys($bd_list ?? []) as $base) {
        if (preg_match('/^[A-Za-z0-9_.-]{1,64}$/', (string) $base)) {
            $urls[] = $public_url . '?base=' . rawurlencode((string) $base);
        }
    }
    return $urls;
}

/**
 * Index of the sitemaps: the home pages and the pages of each database.
 */
function opac_sitemap_index(string $public_url): string
{
    $self = $public_url . 'sitemap.php';
    $maps = [$self . '?home=1'];
    foreach (array_keys(opac_sitemap_bases()) as $base) {
        $pages = (int) ceil(opac_sitemap_maxmfn($base) / OPAC_SITEMAP_PAGE);
        for ($p = 1; $p <= $pages; $p++) {
            $maps[] = $self . '?base=' . rawurlencode($base) . '&page=' . $p;
        }
    }
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($maps as $map) {
        $xml .= '  <sitemap><loc>' . htmlspecialchars($map, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></sitemap>' . "\n";
    }
    return $xml . '</sitemapindex>' . "\n";
}

/**
 * <urlset> with the addresses given.
 */
function opac_sitemap_urlset(array $urls): string
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $url) {
        $xml .= '  <url><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></url>' . "\n";
    }
    return $xml . '</urlset>' . "\n";
}
