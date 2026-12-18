<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/functions/bot_guard.php
 *  Purpose:  First check of every OPAC request, made by config_opac.php
 *            before the session and before any WXIS call:
 *            - crawlers that must stay out (AI crawlers, marketing/SEO
 *              crawlers, headless browsers, empty user agent, lists of the
 *              institution, browsers with a version that does not exist)
 *              get a 403 of a few bytes, without session or theme;
 *            - known crawlers (search engines and others) are served
 *              without a session, so they do not create session files;
 *            - pages that only read the session (JSON answers) do not
 *              create one for a visitor that has none.
 *            Settings in opac_conf/bot_guard.json, edited in
 *            OPAC settings > Robots and indexing. Blocks are written to
 *            opac_conf/logs/bots_YYYY-MM-DD.log (kept for 14 days).
 *            A user agent can be faked: this check removes the crawlers
 *            that say who they are and the clumsy ones. Crawlers that
 *            pretend to be a common browser are held by the limits of
 *            rate_limit.php (requests per minute, pages at the same time).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-17 rogercgui Created (protection against crawlers, part 2)
 *  2026-12-18 rogercgui Limits per address and pages at the same time
 *                       (rate_limit.php, part 3)
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/robots.php';
require_once __DIR__ . '/client_ip.php';
require_once __DIR__ . '/rate_limit.php';

const OPAC_BOT_LOG_DAYS = 14;

/**
 * Settings of the guard, with the defaults for the keys not in the file.
 * The folder of the databases is given on the first call (config_opac.php).
 */
function opac_bot_guard_config(?string $db_path = null): array
{
    static $config = null;
    if ($config !== null && $db_path === null) {
        return $config;
    }
    $config = opac_bot_guard_defaults();
    $db_path = $db_path ?? (string) ($GLOBALS['db_path'] ?? '');
    $file = opac_bot_guard_file($db_path);
    if ($db_path !== '' && is_file($file)) {
        $saved = json_decode((string) file_get_contents($file), true);
        if (is_array($saved)) {
            foreach ($config as $key => $default) {
                if (!array_key_exists($key, $saved)) {
                    continue;
                }
                if (is_array($default)) {
                    $config[$key] = array_values(array_filter(array_map('trim', array_map('strval', (array) $saved[$key])), 'strlen'));
                } elseif (is_int($default)) {
                    $config[$key] = max(0, (int) $saved[$key]);
                } else {
                    $config[$key] = (bool) $saved[$key];
                }
            }
        }
    }
    $config['db_path'] = $db_path;
    return $config;
}

function opac_bot_guard_defaults(): array
{
    return [
        'enabled'             => true,   // answer 403 to the crawlers below
        'block_ai'            => true,   // AI crawlers (opac_robots_ai_crawlers())
        'block_seo'           => true,   // marketing/SEO crawlers (opac_robots_seo_crawlers())
        'block_tools'         => true,   // headless browsers and scraping frameworks
        'block_empty_ua'      => true,   // no user agent at all
        'impossible_browsers' => true,   // Chrome/Firefox newer than any release
        'log'                 => true,   // write the blocks to opac_conf/logs/bots_*.log
        'blocked'             => [],     // more user agents to block (part of the text)
        'allowed'             => [],     // more user agents to serve as crawlers
        'trusted_proxies'     => [],     // proxies in front of the OPAC (see client_ip.php)
        // Limits (rate_limit.php)
        'rate_limit'          => true,   // requests per minute of one address and of its network
        'ip_per_minute'       => 120,    // pages of the OPAC per minute and address (0 = no limit)
        'subnet_per_minute'   => 600,    // the same for the network (IPv4 /24, IPv6 /48)
        'rate_exempt'         => [],     // addresses or networks without limit per minute
        'busy_limit'          => true,   // limit the pages built at the same time
        'slots'               => 0,      // pages at the same time (0 = 4 per processor)
    ];
}

function opac_bot_guard_file(string $db_path): string
{
    return $db_path . 'opac_conf/bot_guard.json';
}

/**
 * Headless browsers and scraping frameworks. Some of them are used for
 * tests: whoever needs them can remove the block (block_tools).
 */
function opac_bot_tool_agents(): array
{
    return ['HeadlessChrome', 'PhantomJS', 'SlimerJS', 'Scrapy', 'Puppeteer', 'Playwright', 'Selenium'];
}

/**
 * Crawlers served without a session: search engines, web archives and
 * the agents that fetch a page because a person asked for it.
 */
function opac_bot_allowed_agents(): array
{
    return [
        'Googlebot', 'Google-InspectionTool', 'Storebot-Google', 'bingbot', 'DuckDuckBot',
        'Applebot', 'YandexBot', 'Qwantbot', 'Baiduspider', 'SeznamBot', 'Yeti',
        'archive.org_bot', 'ia_archiver', 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot',
        'Claude-User', 'Perplexity-User',
    ];
}

/**
 * What to do with a user agent.
 * @return array [verdict, reason]: verdict 'block' | 'crawler' | 'human'
 */
function opac_bot_classify(string $ua, array $config, ?int $now = null): array
{
    $ua = trim($ua);
    if ($ua === '') {
        return $config['block_empty_ua'] ? ['block', 'empty'] : ['crawler', 'empty'];
    }

    foreach ($config['blocked'] as $agent) {
        if (stripos($ua, $agent) !== false) {
            return ['block', 'list:' . $agent];
        }
    }
    foreach ($config['allowed'] as $agent) {
        if (stripos($ua, $agent) !== false) {
            return ['crawler', 'allowed:' . $agent];
        }
    }
    $groups = [
        'ai'    => $config['block_ai'] ? opac_robots_ai_crawlers() : [],
        'seo'   => $config['block_seo'] ? opac_robots_seo_crawlers() : [],
        'tools' => $config['block_tools'] ? opac_bot_tool_agents() : [],
    ];
    foreach ($groups as $group => $agents) {
        foreach ($agents as $agent) {
            if (stripos($ua, $agent) !== false) {
                return ['block', $group . ':' . $agent];
            }
        }
    }
    foreach (opac_bot_allowed_agents() as $agent) {
        if (stripos($ua, $agent) !== false) {
            return ['crawler', 'allowed:' . $agent];
        }
    }
    if ($config['impossible_browsers']) {
        $impossible = opac_bot_impossible_browser($ua, $now ?? time());
        if ($impossible !== '') {
            return ['block', 'impossible:' . $impossible];
        }
    }
    // Other programs that say they are not a browser
    if (preg_match('~bot\b|bot/|crawl|spider|slurp|curl/|wget/|python|java/|go-http|libwww|httpclient|okhttp|axios/|node-fetch~i', $ua)) {
        return ['crawler', 'generic'];
    }
    return ['human', ''];
}

/**
 * "Chrome/NNN" or "Firefox/NNN" with a version newer than any release on
 * this date, or '' when the version is possible. The newest possible
 * version is estimated with one release every 14 days from a known release
 * (Chrome 160 on 2026-12-09, Firefox 146 on 2025-12-09), plus a margin for
 * the beta, dev and nightly channels. Both browsers release less often than
 * that, so the estimate stays ahead of the real versions as time goes by:
 * the rule never blocks a real browser, only invented versions.
 */
function opac_bot_impossible_browser(string $ua, int $now): string
{
    $known = [
        'Chrome'  => [160, gmmktime(0, 0, 0, 12, 9, 2026)],
        'Firefox' => [146, gmmktime(0, 0, 0, 12, 9, 2025)],
    ];
    $margin = 4;
    foreach ($known as $browser => [$version, $date]) {
        if (!preg_match('~\b' . $browser . '/(\d+)~', $ua, $m)) {
            continue;
        }
        $newest = $version + max(0, intdiv($now - $date, 14 * 86400)) + $margin;
        if ((int) $m[1] > $newest) {
            return $browser . '/' . $m[1];
        }
    }
    return '';
}

/**
 * The check itself (config_opac.php, OPAC requests only). Answers 403 and
 * stops when the user agent must stay out; otherwise tells whether the
 * visitor is a crawler ($opac_is_crawler).
 */
function opac_bot_guard(string $db_path): void
{
    $config = opac_bot_guard_config($db_path);
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    [$verdict, $reason] = opac_bot_classify($ua, $config);

    if ($verdict === 'block' && $config['enabled']) {
        if ($config['log']) {
            opac_bot_log($db_path, $reason, $ua);
        }
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        echo "403 Forbidden\n";
        exit;
    }
    $GLOBALS['opac_is_crawler'] = ($verdict !== 'human');
    opac_rate_guard($config, $GLOBALS['opac_is_crawler']);
}

/**
 * true when this request may start a session: not for crawlers, and not
 * for pages that only read the session ($opac_session_optional = true
 * before config_opac.php) when the visitor has none yet.
 */
function opac_session_wanted(): bool
{
    if (!empty($GLOBALS['opac_is_crawler'])) {
        return false;
    }
    if (!empty($GLOBALS['opac_session_optional']) && !isset($_COOKIE[session_name()])) {
        return false;
    }
    return true;
}

/**
 * One line per block: time|ip|reason|user agent. One file per day; files
 * older than OPAC_BOT_LOG_DAYS are removed when a new day starts.
 */
function opac_bot_log(string $db_path, string $reason, string $ua): void
{
    $dir = $db_path . 'opac_conf/logs';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return;
    }
    if (!is_writable($dir)) {
        return;
    }
    $file = $dir . '/bots_' . date('Y-m-d') . '.log';
    if (!is_file($file)) {
        $limit = time() - OPAC_BOT_LOG_DAYS * 86400;
        foreach (glob($dir . '/bots_*.log') ?: [] as $old) {
            if ((int) @filemtime($old) < $limit) {
                @unlink($old);
            }
        }
    }
    $clean = static fn(string $s, int $len): string => substr(str_replace(['|', "\r", "\n"], ['/', ' ', ' '], $s), 0, $len);
    $line = date('H:i:s') . '|' . opac_client_ip() . '|' . $clean($reason, 80) . '|' . $clean($ua, 300) . "\n";
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}

/**
 * Summary of the blocks of a day (OPAC settings): total, and the most
 * frequent reasons, user agents and addresses.
 */
function opac_bot_log_summary(string $db_path, ?string $day = null, int $top = 5): array
{
    $summary = ['total' => 0, 'reasons' => [], 'agents' => [], 'ips' => []];
    $file = $db_path . 'opac_conf/logs/bots_' . ($day ?? date('Y-m-d')) . '.log';
    $fp = is_file($file) ? @fopen($file, 'r') : false;
    if ($fp === false) {
        return $summary;
    }
    while (($line = fgets($fp)) !== false) {
        $p = explode('|', rtrim($line, "\n"), 4);
        if (count($p) < 4) {
            continue;
        }
        $summary['total']++;
        $reason = explode(':', $p[2], 2)[0];
        $summary['reasons'][$reason] = ($summary['reasons'][$reason] ?? 0) + 1;
        $summary['agents'][$p[3]] = ($summary['agents'][$p[3]] ?? 0) + 1;
        $summary['ips'][$p[1]] = ($summary['ips'][$p[1]] ?? 0) + 1;
    }
    fclose($fp);
    foreach (['reasons', 'agents', 'ips'] as $key) {
        arsort($summary[$key]);
        $summary[$key] = array_slice($summary[$key], 0, $top, true);
    }
    return $summary;
}
