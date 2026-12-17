<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/functions/robots.php
 *  Purpose:  What crawlers may index in the OPAC:
 *            - the robots meta tag of each page (search results, facets,
 *              browsing and the selection are "noindex"; the home pages and
 *              the permalink of a record can be indexed);
 *            - the canonical address of the home pages and permalinks;
 *            - the robots.txt text written by OPAC settings > Robots and indexing;
 *            - the switches of opac.def: ROBOTS_INDEX (N = nothing is indexed),
 *              SITEMAP (Y = opac/sitemap.php answers) and OPAC_URL (public
 *              address of the OPAC, used in the sitemap and canonical links).
 *            No function here calls WXIS: they run on every page.
 *            Central (settings/opac/robots.php) includes this file too.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-17 rogercgui Created (protection against crawlers, part 1)
 * -------------------------------------------------------------------------
 */

/**
 * Crawlers that collect pages to train AI models or build AI datasets.
 * They are blocked by the recommended robots.txt. Crawlers that fetch a page
 * because a person asked for it (ChatGPT-User, Claude-User, Perplexity-User)
 * are not in the list: they bring readers to the collection.
 * Larger lists: https://github.com/ai-robots-txt/ai.robots.txt
 */
function opac_robots_ai_crawlers(): array
{
    return [
        'GPTBot', 'ClaudeBot', 'anthropic-ai', 'CCBot', 'Google-Extended', 'GoogleOther',
        'Applebot-Extended', 'Bytespider', 'meta-externalagent', 'FacebookBot', 'Amazonbot',
        'PerplexityBot', 'cohere-ai', 'cohere-training-data-crawler', 'Diffbot', 'AI2Bot',
        'Ai2Bot-Dolma', 'DeepSeekBot', 'ChatGLM-Spider', 'DoubaoBot', 'PanguBot', 'Kangaroo Bot',
        'img2dataset', 'ImagesiftBot', 'Omgilibot', 'Timpibot', 'YouBot', 'Webzio-Extended',
        'TikTokSpider', 'SBIntuitionsBot',
    ];
}

/**
 * Marketing and SEO crawlers: they read every page of a site to sell link
 * reports and bring no readers to a library. Optional in the robots.txt.
 */
function opac_robots_seo_crawlers(): array
{
    return [
        'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'BLEXBot', 'DataForSeoBot',
        'PetalBot', 'serpstatbot', 'Barkrowler', 'SeekportBot',
    ];
}

/**
 * Pages and parameters of the OPAC that crawlers should not follow: each
 * search, facet or page of results is a new address, so a crawler that
 * follows them never ends and keeps WXIS busy. The permalink of a record
 * (?base=X&k=KEY) and get_record_details.php (used by the permalink page)
 * stay open to search engines.
 */
function opac_robots_disallowed(string $opac_path): array
{
    $p = rtrim($opac_path, '/') . '/';
    $rules = [
        $p . 'buscar_integrada.php',
        $p . 'avanzada.php',
        $p . 'diccionario_integrado.php',
        $p . 'external_count.php',
        $p . 'json.php',
        $p . 'login.php',
        $p . 'myabcd/',
    ];
    foreach (['Expresion=', 'Opcion=', 'page=startsearch', 'pagina=', 'desde=', 'integrada=', 'indice=', 'cookie=', 'facetas=', 'Formato=', 'lista_bases='] as $param) {
        $rules[] = $p . '*' . $param;
    }
    return $rules;
}

/**
 * Text of a robots.txt.
 *
 * @param array $opt
 *   mode          'recommended' | 'allow_all' | 'block_all'
 *   opac_path     path of the OPAC in the site ("/opac/", "/" ...)
 *   central_path  path of Central in the site ("/central/")
 *   block_ai      block the AI crawlers (recommended mode)
 *   block_seo     block the SEO crawlers (recommended mode)
 *   crawl_delay   seconds between requests asked to the other crawlers (0 = none)
 *   sitemap       absolute address of the sitemap, or ''
 */
function opac_robots_txt(array $opt): string
{
    $mode = (string) ($opt['mode'] ?? 'recommended');
    $opac_path = opac_robots_path((string) ($opt['opac_path'] ?? '/opac/'));
    $central_path = opac_robots_path((string) ($opt['central_path'] ?? '/central/'));
    $sitemap = (string) ($opt['sitemap'] ?? '');
    $root = rtrim($central_path, '/');
    $root = substr($root, 0, (int) strrpos($root, '/')) . '/';

    $out = ["# robots.txt of ABCD (OPAC settings > Robots and indexing)", ""];

    if ($mode === 'block_all') {
        $out[] = "User-agent: *";
        $out[] = "Disallow: /";
        return implode("\n", $out) . "\n";
    }

    if ($mode === 'recommended') {
        if (!empty($opt['block_ai'])) {
            $out[] = "# Crawlers that collect pages to train AI models";
            foreach (opac_robots_ai_crawlers() as $bot) {
                $out[] = "User-agent: " . $bot;
            }
            $out[] = "Disallow: /";
            $out[] = "";
        }
        if (!empty($opt['block_seo'])) {
            $out[] = "# Marketing and SEO crawlers";
            foreach (opac_robots_seo_crawlers() as $bot) {
                $out[] = "User-agent: " . $bot;
            }
            $out[] = "Disallow: /";
            $out[] = "";
        }
    }

    $out[] = "# Search engines and other crawlers";
    $out[] = "User-agent: *";
    $out[] = "Disallow: " . $central_path;
    $out[] = "Disallow: " . $root . "upgrade/";
    $out[] = "Disallow: " . $root . "update_manager.php";
    if ($mode === 'recommended') {
        foreach (opac_robots_disallowed($opac_path) as $rule) {
            $out[] = "Disallow: " . $rule;
        }
        $delay = (int) ($opt['crawl_delay'] ?? 0);
        if ($delay > 0) {
            $out[] = "Crawl-delay: " . min($delay, 60);
        }
    }

    if ($sitemap !== '') {
        $out[] = "";
        $out[] = "Sitemap: " . $sitemap;
    }
    return implode("\n", $out) . "\n";
}

/**
 * Path of an address or a path, with a slash at both ends ("/opac/").
 */
function opac_robots_path(string $url): string
{
    $path = (string) (parse_url(trim($url), PHP_URL_PATH) ?? '');
    $path = '/' . trim(str_replace('\\', '/', $path), '/') . '/';
    return $path === '//' ? '/' : $path;
}

/**
 * Value of a key of opac.def (already read by config_opac.php into $opac_gdef).
 */
function opac_robots_def(string $key, string $default = ''): string
{
    $def = $GLOBALS['opac_gdef'] ?? [];
    return is_array($def) && isset($def[$key]) ? trim((string) $def[$key]) : $default;
}

/**
 * true when the OPAC must not be indexed at all: ROBOTS_INDEX=N in opac.def,
 * or an OPAC that asks for a login (RESTRICTED_OPAC=Y).
 */
function opac_robots_index_disabled(): bool
{
    return strtoupper(opac_robots_def('ROBOTS_INDEX', 'Y')) === 'N'
        || strtoupper(opac_robots_def('RESTRICTED_OPAC', 'N')) === 'Y';
}

/**
 * true when opac/sitemap.php answers (SITEMAP=Y and the OPAC can be indexed).
 */
function opac_sitemap_enabled(): bool
{
    return strtoupper(opac_robots_def('SITEMAP', 'N')) === 'Y' && !opac_robots_index_disabled();
}

/**
 * Public address of the OPAC, ending in "/": OPAC_URL of opac.def when given
 * (e.g. https://library.example.org/opac/), else the address of this request
 * with OpacHttp. The host of the request is only used when it looks like a
 * host name, so a forged Host header cannot put any text in the links.
 */
function opac_public_url(): string
{
    $url = opac_robots_def('OPAC_URL');
    if (preg_match('#^https?://[^\s/?\#]+(/[^\s?\#]*)?$#i', $url)) {
        return rtrim($url, '/') . '/';
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (!preg_match('/^(\[[0-9a-f:.]+\]|[a-z0-9]([a-z0-9.-]{0,252}[a-z0-9])?)(:\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    $path = opac_robots_path(opac_robots_def('OpacHttp', '/opac/'));
    return ($https ? 'https' : 'http') . '://' . $host . $path;
}

/**
 * Content of the robots meta tag of the page being built.
 *   - user area, OPAC that asks for a login, ROBOTS_INDEX=N: noindex, nofollow
 *   - home page of the site or of a database, permalink: index, follow
 *   - results, facets, browsing, selection and the other pages: noindex, follow
 * A page can decide by itself by setting $opac_robots before head.php.
 */
function opac_robots_meta(): string
{
    if (!empty($GLOBALS['opac_robots']) && is_string($GLOBALS['opac_robots'])) {
        return $GLOBALS['opac_robots'];
    }
    if (opac_robots_index_disabled()) {
        return 'noindex, nofollow';
    }
    return opac_robots_indexable_page() ? 'index, follow' : 'noindex, follow';
}

/**
 * true on the pages a search engine may index: index.php without a search,
 * a selection or the alphabetical index (that is, the home pages and the
 * permalinks).
 */
function opac_robots_indexable_page(): bool
{
    if (basename((string) ($_SERVER['PHP_SELF'] ?? '')) !== 'index.php') {
        return false;
    }
    foreach (['cookie', 'indice', 'Expresion', 'Opcion', 'pagina', 'desde', 'facetas'] as $param) {
        if (isset($_REQUEST[$param])) {
            return false;
        }
    }
    return true;
}

/**
 * Canonical address of an indexable page (home page, home page of a
 * database, permalink), or '' for the other pages. The language and the
 * other parameters of the request are left out, so search engines see one
 * address for each record.
 */
function opac_canonical_url(): string
{
    if (!opac_robots_indexable_page() || strpos(opac_robots_meta(), 'noindex') !== false) {
        return '';
    }
    $query = [];
    $base = trim((string) ($_REQUEST['base'] ?? ''));
    if ($base !== '' && preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $base)) {
        $query['base'] = $base;
        $key = trim((string) ($_REQUEST['k'] ?? ''));
        if ($key !== '') {
            $query['k'] = $key;
        }
    }
    return opac_public_url() . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}
