<?php
/**
 * Access to a database by the IP address of the visitor: parameter VALID_IP
 * of <base>/dr_path.def (Central > database settings).
 *
 *   VALID_IP not set or empty   everyone
 *   VALID_IP=None               only the server itself and link-local addresses
 *   VALID_IP=a,b,c              these addresses, and the local ones above. Each
 *                               one is an address, a pattern (192.168.1.*) or a
 *                               network (192.168.1.0/24)
 *
 * leer_bases.php takes the databases the visitor cannot use out of $bd_list;
 * wxisLlamar(), json.php, show_image.php and get_record_details.php check too.
 *
 * 2026-12-17 rogercgui Only the address of the connection (REMOTE_ADDR) is used:
 *                      X-Forwarded-For is written by the client, so anyone could
 *                      send an allowed address and pass the check.
 * 2026-12-17 rogercgui opac_client_ip(): X-Forwarded-For only from trusted proxies (bot_guard.json)
 * 2026-12-22 rogercgui The check is applied by the OPAC: opac_base_ip_allowed() replaces
 *                      opac_check_database_ip(). Networks, None and local addresses
 */

include_once __DIR__ . '/client_ip.php';

/**
 * VALID_IP of a database, or '' when it has no restriction.
 */
function opac_base_valid_ip(string $base): string
{
    global $db_path;
    static $values = [];
    $file = $db_path . $base . "/dr_path.def";
    if (!isset($values[$file])) {
        // INI_SCANNER_RAW: the default mode reads None as an empty value
        $def = is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW) ?: []) : [];
        $values[$file] = trim((string) ($def["VALID_IP"] ?? ""));
    }
    return $values[$file];
}

/**
 * true when the visitor may use the database.
 */
function opac_base_ip_allowed(string $base): bool
{
    $valid = opac_base_valid_ip($base);
    if ($valid === "") {
        return true;
    }
    $ip = opac_client_ip();
    if ($ip === "") {
        return false;
    }
    if (opac_ip_in_list($ip, ["127.0.0.0/8", "::1", "169.254.0.0/16", "fe80::/10"])) {
        // A proxy on this server that is not in trusted_proxies: every visitor
        // would look local, and the real address is not known
        return !isset($_SERVER["HTTP_X_FORWARDED_FOR"]);
    }
    foreach (explode(",", $valid) as $entry) {
        $entry = trim($entry);
        if ($entry === "") {
            continue;
        }
        if (strpos($entry, "*") !== false) {
            $pattern = str_replace('\*', '[0-9a-f.:]*', preg_quote($entry, '/'));
            if (preg_match('/^' . $pattern . '$/i', $ip)) {
                return true;
            }
        } elseif (opac_ip_in_list($ip, [$entry])) {
            return true;
        }
    }
    return false;
}

/**
 * Databases of a WXIS query the visitor may not use? The databases of the user
 * account and of the loans are read by the OPAC itself (login, My account), so
 * VALID_IP does not apply to them here.
 */
function opac_query_ip_allowed(string $base, string $query): bool
{
    $internal = ["acces", "users", "trans", "reserve", "suspml", "copies", "loanobjects", "logtrans"];
    $bases = [$base];
    if (preg_match_all('/(?:^|&)base=([^&]*)/i', $query, $found)) {
        $bases = array_merge($bases, array_map('urldecode', $found[1]));
    }
    foreach (array_unique($bases) as $name) {
        $name = trim($name);
        if (!in_array(strtolower($name), $internal, true) && !opac_base_ip_allowed($name)) {
            return false;
        }
    }
    return true;
}

/**
 * Message for a visitor whose address is not accepted (plain text).
 */
function opac_ip_denied_message(): string
{
    global $msgstr;
    $text = $msgstr["front_ip_not_allowed"] ?? 'Restricted access: Your IP address ($client_ip) is not permitted to access this database.';
    return str_replace('$client_ip', opac_client_ip(), $text);
}
