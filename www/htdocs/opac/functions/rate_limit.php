<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/functions/rate_limit.php
 *  Purpose:  Limits of the OPAC, checked by bot_guard.php right after the
 *            user agent:
 *            - requests per minute of one address and of its network
 *              (IPv4 /24, IPv6 /48): above the limit the answer is a 429
 *              of a few bytes with Retry-After;
 *            - pages built at the same time (each one runs WXIS): when all
 *              the slots are taken, a request waits a little and then gets
 *              a 503 with Retry-After. Visitors with a session wait longer
 *              than new visitors, and crawlers do not wait at all, so the
 *              people already using the OPAC keep it when the server is
 *              under pressure.
 * 
 *            Only the PHP pages of the OPAC are counted (not images, CSS or
 *            scripts). The counters use APCu when it is on, otherwise small
 *            files in the temporary folder of the server. The slots use file
 *            locks, freed by PHP at the end of each request.
 *            Settings in opac_conf/bot_guard.json (see bot_guard.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-18 rogercgui Created
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/client_ip.php';

/** Seconds a request waits for a free slot: with a session, without one */
const OPAC_RATE_WAIT_SESSION = 5.0;
const OPAC_RATE_WAIT_NEW = 1.5;

/** Seconds suggested in Retry-After when the server is busy */
const OPAC_RATE_RETRY_BUSY = 10;

/**
 * Checks the limits for this request. Answers 429 or 503 and stops when a
 * limit is reached. $is_crawler: known crawler (search engine...), which
 * never waits for a slot.
 */
function opac_rate_guard(array $config, bool $is_crawler): void
{
    $ip = opac_client_ip();
    $exempt = $ip !== '' && opac_ip_in_list($ip, $config['rate_exempt']);

    if ($config['rate_limit'] && !$exempt && $ip !== '') {
        $window = 60;
        $now = time();
        $retry = $window - ($now % $window);
        $limits = [
            'ip'     => [$ip, $config['ip_per_minute']],
            'subnet' => [opac_rate_subnet($ip), $config['subnet_per_minute']],
        ];
        foreach ($limits as $kind => [$key, $limit]) {
            if ($limit <= 0 || $key === '') {
                continue;
            }
            $count = opac_rate_hit($config['db_path'], $kind . ':' . $key, $window, $now);
            if ($count > $limit) {
                // One line in the log per address and minute, not one per request
                if ($config['log'] && $count === $limit + 1) {
                    opac_bot_log($config['db_path'], 'rate:' . $kind . ' ' . $key, (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
                }
                opac_rate_answer(429, 'Too Many Requests', $retry);
            }
        }
    }

    if ($config['busy_limit']) {
        $slots = opac_rate_slots($config);
        $wait = $is_crawler ? 0.0 : (isset($_COOKIE[session_name()]) ? OPAC_RATE_WAIT_SESSION : OPAC_RATE_WAIT_NEW);
        if (!opac_rate_slot_acquire($config['db_path'], $slots, $wait)) {
            if ($config['log'] && opac_rate_hit($config['db_path'], 'busylog:' . $ip, 60, time()) === 1) {
                opac_bot_log($config['db_path'], 'busy:' . $slots, (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
            }
            opac_rate_answer(503, 'Service Unavailable', OPAC_RATE_RETRY_BUSY);
        }
    }
}

/** Short answer without session or theme, then stop */
function opac_rate_answer(int $code, string $text, int $retry): never
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('Retry-After: ' . max(1, $retry));
    echo $code . ' ' . $text . "\n";
    exit;
}

/** Network of an address: IPv4 /24, IPv6 /48. '' when it is not an IP. */
function opac_rate_subnet(string $ip): string
{
    $bin = @inet_pton($ip);
    if ($bin === false) {
        return '';
    }
    if (strlen($bin) === 4) {
        return inet_ntop(substr($bin, 0, 3) . "\0") . '/24';
    }
    return inet_ntop(substr($bin, 0, 6) . str_repeat("\0", 10)) . '/48';
}

/** Folder of the counters and slots of this OPAC (temporary folder) */
function opac_rate_dir(string $db_path): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'abcd_opac_' . substr(md5($db_path), 0, 10);
}

/**
 * Adds one to the counter $key of the current window and returns the new
 * value. On any failure it returns 0, so a problem in the counters never
 * blocks the OPAC.
 */
function opac_rate_hit(string $db_path, string $key, int $window, int $now): int
{
    $slot = intdiv($now, $window);
    if (function_exists('apcu_enabled') && apcu_enabled()) {
        $name = 'abcd_opac_rate:' . md5($db_path . '|' . $key . '|' . $window . '|' . $slot);
        apcu_add($name, 0, $window * 2);
        $value = apcu_inc($name);
        return is_int($value) ? $value : 0;
    }

    $base = opac_rate_dir($db_path) . DIRECTORY_SEPARATOR . 'w' . $window;
    $dir = $base . DIRECTORY_SEPARATOR . $slot;
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return 0;
        }
        opac_rate_cleanup($base, $slot);
    }
    $fp = @fopen($dir . DIRECTORY_SEPARATOR . md5($key), 'c+');
    if ($fp === false) {
        return 0;
    }
    $value = 0;
    if (flock($fp, LOCK_EX)) {
        $value = (int) stream_get_contents($fp) + 1;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string) $value);
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    return $value;
}

/** Removes the folders of the windows that ended */
function opac_rate_cleanup(string $base, int $current): void
{
    foreach (glob($base . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $old) {
        if ((int) basename($old) >= $current - 1) {
            continue;
        }
        foreach (glob($old . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($old);
    }
}

/**
 * Number of pages built at the same time. 0 in the settings means
 * automatic: 4 per processor, between 4 and 64.
 */
function opac_rate_slots(array $config): int
{
    if ($config['slots'] > 0) {
        return min(1000, $config['slots']);
    }
    return min(64, max(4, 4 * opac_rate_cpus()));
}

/**
 * Number of processors of the server (1 when it cannot be known). The
 * environment variable NUMBER_OF_PROCESSORS (set by Windows; in Apache
 * "SetEnv NUMBER_OF_PROCESSORS 2") avoids reading /proc and /sys, which
 * open_basedir may not allow.
 */
function opac_rate_cpus(): int
{
    static $cpus = null;
    if ($cpus !== null) {
        return $cpus;
    }
    $cpus = (int) getenv('NUMBER_OF_PROCESSORS');
    if ($cpus <= 0 && @is_readable('/proc/cpuinfo')) {
        $cpus = preg_match_all('/^processor\s*:/m', (string) @file_get_contents('/proc/cpuinfo'));
    }
    if ($cpus <= 0 && @is_readable('/sys/devices/system/cpu/online')) {
        // Format "0-3" or "0,2-5"
        foreach (explode(',', trim((string) @file_get_contents('/sys/devices/system/cpu/online'))) as $range) {
            $ends = explode('-', $range);
            $cpus += (int) end($ends) - (int) $ends[0] + 1;
        }
    }
    return $cpus = max(1, $cpus);
}

/**
 * Takes one of $slots lock files and keeps it until the end of the
 * request (PHP closes the file and frees the lock). Tries for $wait
 * seconds. true also when the slots cannot be used (no temporary folder).
 */
function opac_rate_slot_acquire(string $db_path, int $slots, float $wait): bool
{
    if (!empty($GLOBALS['opac_rate_slot'])) {
        return true;
    }
    $dir = opac_rate_dir($db_path) . DIRECTORY_SEPARATOR . 'slots';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return true;
    }
    $deadline = microtime(true) + $wait;
    $order = range(0, $slots - 1);
    do {
        shuffle($order);
        foreach ($order as $n) {
            $fp = @fopen($dir . DIRECTORY_SEPARATOR . 'slot_' . $n . '.lock', 'c');
            if ($fp === false) {
                return true;
            }
            if (flock($fp, LOCK_EX | LOCK_NB)) {
                $GLOBALS['opac_rate_slot'] = $fp;
                return true;
            }
            fclose($fp);
        }
        if (microtime(true) >= $deadline) {
            return false;
        }
        usleep(100000);
    } while (true);
}

/**
 * Slots taken right now, for the settings page and the diagnostics.
 * [taken, total]
 */
function opac_rate_slots_in_use(array $config): array
{
    $slots = opac_rate_slots($config);
    $dir = opac_rate_dir($config['db_path']) . DIRECTORY_SEPARATOR . 'slots';
    $taken = 0;
    for ($n = 0; $n < $slots; $n++) {
        $file = $dir . DIRECTORY_SEPARATOR . 'slot_' . $n . '.lock';
        if (!is_file($file)) {
            continue;
        }
        $fp = @fopen($file, 'c');
        if ($fp === false) {
            continue;
        }
        if (flock($fp, LOCK_EX | LOCK_NB)) {
            flock($fp, LOCK_UN);
        } else {
            $taken++;
        }
        fclose($fp);
    }
    return [$taken, $slots];
}
