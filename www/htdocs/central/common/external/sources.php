<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/sources.php
 *  Purpose:  External sources an installation may search.
 *
 *            sources.json (this folder, part of the package) describes the
 *            sources known by ABCD. bases/external_sources.json (in the
 *            databases folder, kept by each installation) says which ones
 *            are on, for what, and adds the institution's own sources:
 *
 *            {
 *              "sources": {
 *                "loc": { "enabled": true, "uses": ["catalog", "opac"] },
 *                "bnf": { "enabled": false }
 *              },
 *              "custom": [ { "id": "mylib", "name": "...", "type": "sru",
 *                            "url": "https://...", ... } ]
 *            }
 *
 *            A source that needs a key ("requires_key": true) sends it in
 *            the parameter named by "key_param" (e.g. "wskey").
 *
 *            Only these sources are searched: an address never comes from
 *            the request.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 *  2026-12-04 rogercgui catalog_url, search_url and abcd_ext_source_link() (part 4)
 *  2026-12-05 rogercgui record_url and abcd_ext_record_link() (part 5)
 *  2026-12-05 rogercgui "harvest": OAI-PMH repositories of the replica base (part 7)
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/http.php';

const ABCD_EXT_USES = ['catalog', 'opac'];
const ABCD_EXT_TYPES = ['sru'];

/**
 * Sources of the package (sources.json), by id.
 */
function abcd_ext_catalog(): array
{
    static $catalog = null;
    if ($catalog !== null) return $catalog;
    $catalog = [];
    $data = json_decode((string) @file_get_contents(__DIR__ . '/sources.json'), true);
    foreach (($data['sources'] ?? []) as $source) {
        if (is_array($source) && abcd_ext_source_valid($source)) $catalog[$source['id']] = abcd_ext_source_defaults($source);
    }
    return $catalog;
}

/**
 * File of the installation: bases/external_sources.json.
 */
function abcd_ext_local_file(?string $db_path = null): string
{
    if ($db_path === null) $db_path = (string) ($GLOBALS['db_path'] ?? '');
    if ($db_path === '') return '';
    return rtrim(str_replace('\\', '/', $db_path), '/') . '/external_sources.json';
}

/**
 * Settings of the installation (empty when the file does not exist).
 */
function abcd_ext_local_config(?string $db_path = null): array
{
    $config = ['sources' => [], 'custom' => [], 'harvest' => []];
    $file = abcd_ext_local_file($db_path);
    if ($file === '' || !is_file($file)) return $config;
    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data)) return $config;
    if (isset($data['sources']) && is_array($data['sources'])) $config['sources'] = $data['sources'];
    if (isset($data['custom']) && is_array($data['custom'])) $config['custom'] = $data['custom'];
    if (isset($data['harvest']) && is_array($data['harvest'])) $config['harvest'] = $data['harvest'];
    return $config;
}

/**
 * Is the description of a source complete and safe?
 */
function abcd_ext_source_valid(array $source): bool
{
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', (string) ($source['id'] ?? ''))) return false;
    if (trim((string) ($source['name'] ?? '')) === '') return false;
    if (!in_array($source['type'] ?? '', ABCD_EXT_TYPES, true)) return false;
    if (!abcd_ext_url_allowed((string) ($source['url'] ?? ''))) return false;
    if (isset($source['indexes']) && !is_array($source['indexes'])) return false;
    if (isset($source['schemas']) && !is_array($source['schemas'])) return false;
    foreach (['catalog_url', 'search_url', 'record_url', 'homepage'] as $page) {
        if (($source[$page] ?? '') !== '' && !abcd_ext_url_allowed((string) $source[$page])) return false;
    }
    return true;
}

function abcd_ext_source_defaults(array $source): array
{
    return array_merge([
        'version' => '1.1', 'homepage' => '', 'country' => '', 'marc_format' => 'MARC21',
        'schemas' => [], 'indexes' => [], 'params' => [], 'uses' => ABCD_EXT_USES,
        'requires_key' => false, 'checked' => '', 'notes' => '', 'timeout' => 10,
        'custom' => false, 'catalog_url' => '', 'search_url' => '', 'record_url' => '',
    ], $source);
}

/**
 * All sources (package + those of the installation), each with
 * 'enabled' and 'uses' as set by the installation.
 */
function abcd_ext_sources_all(?string $db_path = null): array
{
    $local = abcd_ext_local_config($db_path);
    $all = abcd_ext_catalog();
    foreach ($local['custom'] as $source) {
        if (!is_array($source) || !abcd_ext_source_valid($source) || isset($all[$source['id']])) continue;
        $source['custom'] = true;
        $all[$source['id']] = abcd_ext_source_defaults($source);
    }
    foreach ($all as $id => $source) {
        $setting = $local['sources'][$id] ?? [];
        $enabled = !empty($setting['enabled']);
        $uses = $source['uses'];
        if (isset($setting['uses']) && is_array($setting['uses'])) {
            $uses = array_values(array_intersect($source['uses'], $setting['uses']));
        }
        // A source that needs a key is off until the key is given
        if (!empty($source['requires_key']) && trim((string) ($setting['key'] ?? '')) === '') $enabled = false;
        $all[$id]['enabled'] = $enabled;
        $all[$id]['uses'] = $uses;
        $all[$id]['key'] = (string) ($setting['key'] ?? '');
    }
    return $all;
}

/**
 * Sources that are on, optionally only those for one use ('catalog' or
 * 'opac').
 */
function abcd_ext_sources_enabled(?string $use = null, ?string $db_path = null): array
{
    $list = [];
    foreach (abcd_ext_sources_all($db_path) as $id => $source) {
        if (!$source['enabled']) continue;
        if ($use !== null && !in_array($use, $source['uses'], true)) continue;
        $list[$id] = $source;
    }
    return $list;
}

/**
 * One source that is on, by id (null when unknown or off).
 */
function abcd_ext_source(string $id, ?string $use = null, ?string $db_path = null): ?array
{
    $enabled = abcd_ext_sources_enabled($use, $db_path);
    return $enabled[$id] ?? null;
}

/**
 * Page of the source where a visitor sees the records found for $term:
 * its search page ('search_url' with {term}), or its catalogue, or its
 * home page.
 */
function abcd_ext_source_link(array $source, string $term = ''): string
{
    $search = (string) ($source['search_url'] ?? '');
    if ($search !== '' && trim($term) !== '' && strpos($search, '{term}') !== false) {
        return str_replace('{term}', rawurlencode(trim($term)), $search);
    }
    foreach (['catalog_url', 'homepage'] as $page) {
        if (($source[$page] ?? '') !== '') return (string) $source[$page];
    }
    return '';
}

/**
 * Page of one record in the source: 'record_url' with {id}, or the link
 * the record itself gives (856, dc:identifier), or ''.
 */
function abcd_ext_record_link(array $source, array $record): string
{
    $pattern = (string) ($source['record_url'] ?? '');
    $id = trim((string) ($record['id'] ?? ''));
    if ($pattern !== '' && $id !== '' && strpos($pattern, '{id}') !== false) {
        return str_replace('{id}', rawurlencode($id), $pattern);
    }
    $link = (string) ($record['link'] ?? '');
    return abcd_ext_url_allowed($link) ? $link : '';
}

/**
 * Writes bases/external_sources.json. Only the settings of known sources
 * and valid custom sources are kept.
 */
function abcd_ext_local_save(array $config, ?string $db_path = null): bool
{
    $file = abcd_ext_local_file($db_path);
    if ($file === '') return false;
    $data = ['sources' => [], 'custom' => []];
    // OAI-PMH repositories harvested into the replica base (see harvest.php)
    $harvest = [];
    foreach (($config['harvest'] ?? []) as $entry) {
        if (is_array($entry) && function_exists('abcd_ext_harvest_valid') && abcd_ext_harvest_valid($entry)) $harvest[] = $entry;
        elseif (is_array($entry) && !function_exists('abcd_ext_harvest_valid')) $harvest[] = $entry;
    }
    if ($harvest) $data['harvest'] = $harvest;
    foreach (($config['custom'] ?? []) as $source) {
        if (!is_array($source) || !abcd_ext_source_valid($source)) continue;
        unset($source['enabled'], $source['key'], $source['custom']);
        $data['custom'][] = $source;
    }
    $known = abcd_ext_catalog();
    foreach ($data['custom'] as $source) $known[$source['id']] = $source;
    foreach (($config['sources'] ?? []) as $id => $setting) {
        if (!isset($known[$id]) || !is_array($setting)) continue;
        $entry = ['enabled' => !empty($setting['enabled'])];
        if (isset($setting['uses']) && is_array($setting['uses'])) {
            $entry['uses'] = array_values(array_intersect(ABCD_EXT_USES, $setting['uses']));
        }
        $key = trim((string) ($setting['key'] ?? ''));
        if ($key !== '') $entry['key'] = $key;
        $data['sources'][$id] = $entry;
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $json !== false && file_put_contents($file, $json . "\n", LOCK_EX) !== false;
}

/** Country name for a code (ISO 3166 alpha-2, or INT for international), in the interface language. */
function abcd_ext_country_name(string $code, string $lang): string
{
    if ($code === '') return '';
    if ($code === 'INT') return ['pt' => 'Internacional', 'es' => 'Internacional', 'fr' => 'International'][$lang] ?? 'International';
    if (class_exists('Locale')) {
        $name = Locale::getDisplayRegion('-' . $code, $lang);
        if ($name !== '' && $name !== $code) return $name;
    }
    return $code;
}
