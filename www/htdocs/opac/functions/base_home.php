<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/base_home.php
 *  Purpose:  Home page of a database, made of sections in the order chosen
 *            in Central (OPAC settings > database > Home page):
 *              text     HTML written with the editor
 *              hours    opening hours (rows "days | hours") and a note
 *              records  records of the database in a grid or a carousel:
 *                       the latest ones, the result of a search expression
 *                       or a range of MFNs
 *              link     an address shown in a frame
 *
 *  Saved in <db_path><base>/opac/<lang>/<base>_home.json, inside the folder
 *  of the database, so it travels with it. The older
 *  opac_conf/<lang>/<base>_home.info ([LINK], [TEXT] or [MFN]) is still
 *  read when there is no .json.
 *
 *  The home page of the site (index.php with no database) uses the same
 *  sections, saved in <db_path>opac_conf/<lang>/site_home.json; there a
 *  records section names its database ("base"). Without that file the OPAC
 *  shows the older home page (site.info, views/content_home.php).
 *
 *  The functions that read and write the configuration are also used by
 *  Central (settings/opac/presentacion_base.php and pagina_inicio.php); the
 *  others need the OPAC.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-03 rogercgui Created (OPAC themes, part 9: home page of a database)
 *  2026-12-03 rogercgui Home page of the site with the same sections (site_home.json)
 *  2026-12-04 rogercgui Featured slides section ("slides": image, heading, text, link)
 *                       (opac_home_image_url(): images sent in the editor are in content/opac/uploads/home/)
 *  2026-12-18 rogercgui Cards of the records sections cached for 10 minutes
 * -------------------------------------------------------------------------
 */

if (!defined('OPAC_HOME_CARDS_TTL')) {
    define('OPAC_HOME_CARDS_TTL', 600); // seconds
}
if (!defined('OPAC_BASE_HOME_TYPES')) {
    define('OPAC_BASE_HOME_TYPES', ['text', 'hours', 'records', 'link', 'slides']);
}

/**
 * Database and language names that can be part of a file name.
 */
function opac_base_home_valid_name($name): bool
{
    return is_string($name) && preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $name) && $name !== '.' && $name !== '..';
}

/**
 * File of the home page of a database: <db_path><base>/opac/<lang>/<base>_home.json
 */
function opac_base_home_file(string $db_path, string $base, string $lang): string
{
    return $db_path . $base . "/opac/" . $lang . "/" . $base . "_home.json";
}

/**
 * Cleans the sections (from the .json or from the Central form): known
 * types only, numbers within limits, text fields as strings.
 *
 * @return array list of sections
 */
function opac_base_home_normalize(array $sections): array
{
    $clean = [];
    foreach ($sections as $s) {
        if (!is_array($s) || !in_array($s['type'] ?? '', OPAC_BASE_HOME_TYPES, true)) {
            continue;
        }
        $type = $s['type'];
        $item = [
            'type'    => $type,
            'enabled' => !empty($s['enabled']) && $s['enabled'] !== 'N',
            'title'   => trim((string) ($s['title'] ?? '')),
        ];
        switch ($type) {
            case 'text':
                $item['html'] = (string) ($s['html'] ?? '');
                break;
            case 'hours':
                $rows = [];
                foreach ((array) ($s['rows'] ?? []) as $row) {
                    $days = trim((string) ($row[0] ?? ($row['days'] ?? '')));
                    $hours = trim((string) ($row[1] ?? ($row['hours'] ?? '')));
                    if ($days !== '' || $hours !== '') {
                        $rows[] = [$days, $hours];
                    }
                }
                $item['rows'] = $rows;
                $item['note'] = trim((string) ($s['note'] ?? ''));
                break;
            case 'records':
                $source = $s['source'] ?? 'latest';
                $item['source'] = in_array($source, ['latest', 'search', 'range'], true) ? $source : 'latest';
                $item['expression'] = trim((string) ($s['expression'] ?? ''));
                $item['from'] = max(0, (int) ($s['from'] ?? 0));
                $item['to'] = max(0, (int) ($s['to'] ?? 0));
                $item['count'] = min(50, max(1, (int) ($s['count'] ?? 12)));
                $item['display'] = (($s['display'] ?? 'grid') === 'carousel') ? 'carousel' : 'grid';
                // Database of the records (home page of the site only)
                $rbase = trim((string) ($s['base'] ?? ''));
                $item['base'] = opac_base_home_valid_name($rbase) ? $rbase : '';
                break;
            case 'slides':
                $slides = [];
                foreach ((array) ($s['rows'] ?? []) as $row) {
                    if (!is_array($row)) continue;
                    $image = opac_home_safe_url((string) ($row['image'] ?? ''));
                    if ($image === '') continue;
                    $slides[] = [
                        'image'   => $image,
                        'heading' => trim((string) ($row['heading'] ?? '')),
                        'text'    => trim((string) ($row['text'] ?? '')),
                        'link'    => opac_home_safe_url((string) ($row['link'] ?? '')),
                    ];
                }
                $item['rows'] = $slides;
                $item['interval'] = min(30, max(0, (int) ($s['interval'] ?? 6)));
                $item['height'] = min(800, max(150, (int) ($s['height'] ?? 380)));
                break;
            case 'link':
                $url = trim((string) ($s['url'] ?? ''));
                // Web addresses only (no javascript: and the like)
                $item['url'] = opac_home_safe_url($url);
                $item['height'] = min(5000, max(100, (int) ($s['height'] ?? 800)));
                break;
        }
        $clean[] = $item;
    }
    return $clean;
}

/**
 * A web address or a path of the OPAC; "" for anything else (javascript:,
 * data: and the like).
 */
function opac_home_safe_url(string $url): string
{
    $url = trim($url);
    return ($url !== '' && preg_match('#^(https?:)?//|^[^:/?\#]*([/?\#]|$)#i', $url)) ? $url : '';
}

/**
 * Address of an image of a home page. Images sent in the editor are kept as
 * "uploads/home/<file>", in content/opac/uploads/home/ (files of the user,
 * outside the package); other relative paths are paths of the OPAC.
 */
function opac_home_image_url(string $image, ?string $opac_url = null): string
{
    $image = trim($image);
    if ($image === '' || preg_match('#^(https?:)?//#i', $image) || $image[0] === '/') {
        return $image;
    }
    if (strpos($image, 'uploads/') === 0) {
        return opac_user_content_url('uploads', $opac_url) . substr($image, 8);
    }
    return rtrim($opac_url ?? (string) ($GLOBALS['OpacHttp'] ?? ''), '/') . '/' . $image;
}

/**
 * Sections of the home page of a database.
 *
 * @return array ['sections' => list, 'origin' => 'json' | 'info' | 'none']
 *         'info' when converted from the older <base>_home.info
 */
function opac_base_home_read(string $db_path, string $base, string $lang): array
{
    if (!opac_base_home_valid_name($base) || !opac_base_home_valid_name($lang)) {
        return ['sections' => [], 'origin' => 'none'];
    }

    $file = opac_base_home_file($db_path, $base, $lang);
    if (is_file($file)) {
        $data = json_decode((string) file_get_contents($file), true);
        $sections = is_array($data) ? ($data['sections'] ?? []) : [];
        return ['sections' => opac_base_home_normalize((array) $sections), 'origin' => 'json'];
    }

    // Older format: one line [LINK]url[|||height], [TEXT]file or [MFN]Y
    $info = $db_path . "opac_conf/" . $lang . "/" . $base . "_home.info";
    if (is_file($info)) {
        foreach (file($info, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            $section = null;
            if (substr($line, 0, 6) == "[LINK]") {
                $parts = explode('|||', substr($line, 6));
                $section = ['type' => 'link', 'enabled' => true, 'url' => $parts[0], 'height' => $parts[1] ?? 800];
            } elseif (substr($line, 0, 6) == "[TEXT]") {
                $text_file = $db_path . "opac_conf/" . $lang . "/" . basename(trim(substr($line, 6)));
                if (is_file($text_file)) {
                    $section = ['type' => 'text', 'enabled' => true, 'html' => opac_home_utf8(file_get_contents($text_file))];
                }
            } elseif (substr($line, 0, 5) == "[MFN]" && strtoupper(trim(substr($line, 5))) == "Y") {
                $section = ['type' => 'records', 'enabled' => true, 'source' => 'latest', 'count' => 12, 'display' => 'grid'];
            }
            if ($section !== null) {
                return ['sections' => opac_base_home_normalize([$section]), 'origin' => 'info'];
            }
        }
    }
    return ['sections' => [], 'origin' => 'none'];
}

/**
 * Saves the sections in <base>/opac/<lang>/<base>_home.json (UTF-8).
 */
function opac_base_home_write(string $db_path, string $base, string $lang, array $sections): bool
{
    if (!opac_base_home_valid_name($base) || !opac_base_home_valid_name($lang) || !is_dir($db_path . $base)) {
        return false;
    }
    return opac_home_write_file(opac_base_home_file($db_path, $base, $lang), $sections);
}

/**
 * Writes the sections in a .json file (UTF-8), creating its folder.
 */
function opac_home_write_file(string $file, array $sections): bool
{
    $dir = dirname($file);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return false;
    }
    $json = json_encode(
        ['version' => 1, 'sections' => opac_base_home_normalize($sections)],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    return $json !== false && file_put_contents($file, $json . "\n") !== false;
}

/**
 * Text of the older files (UTF-8 or ISO-8859-1) in UTF-8, as in the .json.
 */
function opac_home_utf8(string $text): string
{
    if (mb_check_encoding($text, 'UTF-8')) {
        return $text;
    }
    return mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
}

/**
 * File of the home page of the site: <db_path>opac_conf/<lang>/site_home.json
 */
function opac_site_home_file(string $db_path, string $lang): string
{
    return $db_path . "opac_conf/" . $lang . "/site_home.json";
}

/**
 * Sections of the home page of the site.
 *
 * @return array ['sections' => list, 'origin' => 'json' | 'info' | 'none']
 *         'info' when converted from the older site.info (for the editor;
 *         the OPAC keeps showing site.info until the .json is saved)
 */
function opac_site_home_read(string $db_path, string $lang): array
{
    if (!opac_base_home_valid_name($lang)) {
        return ['sections' => [], 'origin' => 'none'];
    }

    $file = opac_site_home_file($db_path, $lang);
    if (is_file($file)) {
        $data = json_decode((string) file_get_contents($file), true);
        $sections = is_array($data) ? ($data['sections'] ?? []) : [];
        return ['sections' => opac_base_home_normalize((array) $sections), 'origin' => 'json'];
    }

    // Older format: [LINK]url[|||height], [TEXT]file, or the HTML itself
    $info = $db_path . "opac_conf/" . $lang . "/site.info";
    if (is_file($info)) {
        $content = (string) file_get_contents($info);
        $first_line = trim((string) strtok($content, "\n"));
        $section = null;
        if (substr($first_line, 0, 6) == "[LINK]") {
            $parts = explode('|||', substr($first_line, 6));
            $section = ['type' => 'link', 'enabled' => true, 'url' => $parts[0], 'height' => $parts[1] ?? 800];
        } elseif (substr($first_line, 0, 6) == "[TEXT]") {
            $text_file = $db_path . "opac_conf/" . $lang . "/" . basename(trim(substr($first_line, 6)));
            if (is_file($text_file)) {
                $section = ['type' => 'text', 'enabled' => true, 'html' => opac_home_utf8(file_get_contents($text_file))];
            }
        } elseif (trim($content) !== '') {
            $section = ['type' => 'text', 'enabled' => true, 'html' => opac_home_utf8($content)];
        }
        if ($section !== null) {
            return ['sections' => opac_base_home_normalize([$section]), 'origin' => 'info'];
        }
    }
    return ['sections' => [], 'origin' => 'none'];
}

/**
 * Saves the sections of the home page of the site.
 */
function opac_site_home_write(string $db_path, string $lang, array $sections): bool
{
    if (!opac_base_home_valid_name($lang) || !is_dir($db_path . "opac_conf")) {
        return false;
    }
    return opac_home_write_file(opac_site_home_file($db_path, $lang), $sections);
}

/**
 * Text saved in the .json (UTF-8) in the charset of the OPAC pages.
 */
function opac_base_home_text(string $text): string
{
    $charset = strtoupper((string) ($GLOBALS['meta_encoding'] ?? 'UTF-8'));
    if ($charset !== 'UTF-8' && $charset !== '' && function_exists('mb_convert_encoding')) {
        return mb_convert_encoding($text, $charset, 'UTF-8');
    }
    return $text;
}

/**
 * Home page of a database for the theme (views/base_home.php): the enabled
 * sections, with the records of the "records" sections already built.
 *
 * @return array|null ['base', 'charset' (of the OPAC pages), 'sections' => list] or null when the database
 *         has no home page (the page shows the home page of the site)
 */
function opac_base_home_data(?string $base): ?array
{
    global $db_path, $lang;

    $base = trim((string) $base);
    if (!opac_base_home_valid_name($base) || !opac_base_home_valid_name((string) $lang)) {
        return null;
    }

    $config = opac_base_home_read($db_path, $base, $lang);
    return opac_home_build($config['sections'], $base);
}

/**
 * Home page of the site (index.php with no database, or a database without
 * a home page of its own), when opac_conf/<lang>/site_home.json exists.
 *
 * @return array|null as opac_base_home_data(), with 'base' empty; null
 *         when there is no site_home.json or nothing to show (the page then
 *         shows the older home page, views/content_home.php)
 */
function opac_site_home_data(): ?array
{
    global $db_path, $lang;

    if (!opac_base_home_valid_name((string) $lang)) {
        return null;
    }
    $config = opac_site_home_read($db_path, $lang);
    if ($config['origin'] !== 'json') {
        return null;
    }
    return opac_home_build($config['sections'], '');
}

/**
 * Enabled sections ready for views/base_home.php.
 *
 * @param string $base database of the page; '' for the home page of the
 *                     site, where each records section names its database
 */
function opac_home_build(array $config_sections, string $base): ?array
{
    $sections = [];
    foreach ($config_sections as $ix => $s) {
        if (!$s['enabled']) {
            continue;
        }
        $s['id'] = ($base === '' ? 'sh-' : 'bh-' . $base . '-') . $ix;
        $s['title'] = opac_base_home_text($s['title']);
        switch ($s['type']) {
            case 'text':
                $s['html'] = opac_base_home_text($s['html']);
                if (trim(strip_tags($s['html'], '<img><iframe><video><audio><object>')) === '') {
                    continue 2;
                }
                break;
            case 'hours':
                foreach ($s['rows'] as $r => $row) {
                    $s['rows'][$r] = [opac_base_home_text($row[0]), opac_base_home_text($row[1])];
                }
                $s['note'] = opac_base_home_text($s['note']);
                if (empty($s['rows']) && $s['note'] === '') {
                    continue 2;
                }
                break;
            case 'records':
                $records_base = ($base !== '') ? $base : $s['base'];
                // Only databases of the OPAC (bases.dat)
                if ($records_base === '' || ($base === '' && !isset($GLOBALS['bd_list'][$records_base]))) {
                    continue 2;
                }
                $s['cards'] = opac_base_home_cards($records_base, $s);
                if (empty($s['cards'])) {
                    continue 2;
                }
                break;
            case 'link':
                if ($s['url'] === '') {
                    continue 2;
                }
                break;
            case 'slides':
                if (empty($s['rows'])) {
                    continue 2;
                }
                foreach ($s['rows'] as $r => $slide) {
                    $s['rows'][$r]['heading'] = opac_base_home_text($slide['heading']);
                    $s['rows'][$r]['text'] = opac_base_home_text($slide['text']);
                    $s['rows'][$r]['image'] = opac_home_image_url($slide['image']);
                }
                break;
        }
        $sections[] = $s;
    }
    return empty($sections) ? null : [
        'base'     => $base,
        'charset'  => (string) ($GLOBALS['meta_encoding'] ?? 'UTF-8'),
        'sections' => $sections,
    ];
}

/**
 * MFNs of a "records" section, in the order they are shown.
 *   latest  the highest MFNs (status.xis gives the last one)
 *   search  the records of the expression, newest first (buscar.xis)
 *   range   from "from" to "to"
 * A few more than "count" are returned, for deleted or hidden records.
 */
function opac_base_home_mfns(string $base, array $section): array
{
    global $xWxis, $lang;

    $want = $section['count'] * 2;
    $cipar = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&lang=" . $lang;

    if ($section['source'] === 'range') {
        $from = max(1, $section['from']);
        $to = $section['to'] > 0 ? $section['to'] : $from + $want - 1;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        return range($from, min($to, $from + 999));
    }

    if ($section['source'] === 'search') {
        if ($section['expression'] === '') {
            return [];
        }
        $query = $cipar . "&Expresion=" . urlencode($section['expression']) . "&Opcion=buscar&from=1&count=1000&Formato=" . urlencode("mfn/");
        $mfns = [];
        foreach ((array) wxisLlamar($base, $query, $xWxis . "opac/buscar.xis") as $line) {
            $line = trim($line);
            if (ctype_digit($line)) {
                $mfns[] = (int) $line;
            }
        }
        // Newest first
        return array_slice(array_reverse(array_unique($mfns)), 0, $want);
    }

    // latest
    $maxmfn = 0;
    foreach ((array) wxisLlamar($base, $cipar, $xWxis . "opac/status.xis") as $line) {
        if (preg_match('/MAXMFN:(\d+)/', $line, $m)) {
            $maxmfn = (int) $m[1];
        }
    }
    return $maxmfn > 0 ? range($maxmfn, max(1, $maxmfn - $want + 1)) : [];
}

/**
 * Cards of the records of a "records" section: list format and restriction
 * settings of the results list, all cards in one WXIS call.
 *
 * @return array list of ['base', 'mfn', 'lines']
 */
function opac_base_home_cards(string $base, array $section): array
{
    global $db_path, $lang, $Web_Dir;

    // Cached for a few minutes: every view of a home page used to run WXIS.
    // The type of user is in the key, because restricted records may be
    // shown to some users only.
    $cache_key = 'home_cards|' . $base . '|' . md5(serialize([$section['source'], $section['count'], $section['expression'] ?? '', $section['from'] ?? 0, $section['to'] ?? 0]))
        . '|' . $lang . '|' . (function_exists('opac_active_theme') ? opac_active_theme() : '') . '|' . ($_SESSION['user_type'] ?? 'public');
    $cached = function_exists('opac_cache_get') ? opac_cache_get($cache_key) : false;
    if ($cached !== false) {
        $cards = @unserialize($cached, ['allowed_classes' => false]);
        if (is_array($cards)) {
            return $cards;
        }
    }
    $cards = opac_base_home_cards_build($base, $section);
    if (function_exists('opac_cache_set')) {
        opac_cache_set($cache_key, serialize($cards), OPAC_HOME_CARDS_TTL);
    }
    return $cards;
}

function opac_base_home_cards_build(string $base, array $section): array
{
    global $db_path, $lang, $Web_Dir;

    require_once $Web_Dir . 'includes/search/format_selector.php';

    ob_start(); // WXIS messages are not shown on the home page
    $mfns = opac_base_home_mfns($base, $section);
    if (empty($mfns)) {
        ob_end_clean();
        return [];
    }

    $GLOBALS['base'] = $base;
    opac_load_restriction_settings();
    $restricao = $GLOBALS['OPAC_RESTRICTION'] ?? [];
    $restriction_tag = (!empty($restricao['restriction_field']) && !empty($restricao['restriction_value'])) ? "v" . trim($restricao['restriction_field']) : "";
    $formato = getDefaultFormatForBase($base, $db_path, $lang);

    $prefetched = opac_prefetch_cards($base, $mfns, $formato, '', $restriction_tag);
    ob_end_clean();

    $cards = [];
    foreach ($mfns as $mfn) {
        if (!isset($prefetched[$mfn])) {
            continue; // deleted record
        }
        $card = opac_build_card($base, $mfn, count($cards) + 1, $formato, '', '', $restriction_tag, $prefetched[$mfn]);
        if ($card['permission'] === 'show' && !empty($card['lines'])) {
            $cards[] = ['base' => $base, 'mfn' => $mfn, 'lines' => $card['lines']];
            if (count($cards) >= $section['count']) {
                break;
            }
        }
    }
    return $cards;
}
