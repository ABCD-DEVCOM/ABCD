<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/functions/client_ip.php
 *  Purpose:  IP address of the visitor. The address of the connection
 *            (REMOTE_ADDR) is used, unless it belongs to a proxy listed in
 *            "trusted_proxies" of opac_conf/bot_guard.json (load balancer,
 *            Cloudflare, Nginx in front of Apache...). Only then
 *            X-Forwarded-For is read, from the right, skipping the trusted
 *            proxies. Headers sent by the visitor are never trusted by
 *            themselves: anyone can write them.
 *            Loaded by config_opac.php before the session (bot_guard.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-17 rogercgui Created (protection against crawlers, part 2)
 * -------------------------------------------------------------------------
 */

/**
 * IP address of the visitor, or '' when unknown.
 */
function opac_client_ip(): string
{
    $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if (filter_var($remote, FILTER_VALIDATE_IP) === false) {
        return '';
    }
    $proxies = opac_trusted_proxies();
    if (empty($proxies) || !opac_ip_in_list($remote, $proxies)) {
        return $remote;
    }

    // Each proxy appends the address it received the request from: the last
    // address that is not one of our proxies is the visitor.
    $forwarded = array_map('trim', explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));
    for ($i = count($forwarded) - 1; $i >= 0; $i--) {
        $ip = $forwarded[$i];
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            break;
        }
        if (!opac_ip_in_list($ip, $proxies)) {
            return $ip;
        }
    }
    return $remote;
}

/**
 * Addresses and networks of the trusted proxies (bot_guard.json).
 */
function opac_trusted_proxies(): array
{
    $config = function_exists('opac_bot_guard_config') ? opac_bot_guard_config() : [];
    return (array) ($config['trusted_proxies'] ?? []);
}

/**
 * true when $ip is one of the addresses or networks (CIDR) of the list.
 * IPv4 and IPv6, e.g. ["10.0.0.0/8", "192.168.1.7", "2001:db8::/32"].
 */
function opac_ip_in_list(string $ip, array $list): bool
{
    $bin = @inet_pton($ip);
    if ($bin === false) {
        return false;
    }
    foreach ($list as $entry) {
        [$net, $bits] = array_pad(explode('/', trim((string) $entry), 2), 2, null);
        $net_bin = @inet_pton(trim((string) $net));
        if ($net_bin === false || strlen($net_bin) !== strlen($bin)) {
            continue;
        }
        $max = strlen($bin) * 8;
        $bits = ($bits === null || $bits === '') ? $max : (int) $bits;
        if ($bits < 0 || $bits > $max) {
            continue;
        }
        $bytes = intdiv($bits, 8);
        if (substr($bin, 0, $bytes) !== substr($net_bin, 0, $bytes)) {
            continue;
        }
        $rest = $bits % 8;
        if ($rest === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $rest)) & 0xFF;
        if ((ord($bin[$bytes]) & $mask) === (ord($net_bin[$bytes]) & $mask)) {
            return true;
        }
    }
    return false;
}
