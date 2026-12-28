<?php

require_once(dirname(__FILE__) . '/Log.php');

$config_file = APPLICATION_PATH . DIRECTORY_SEPARATOR . "oai-config.php";

if (!file_exists($config_file)) {
    die("ERROR: config file does not exist! ($config_file)");
}

// Carrega o array de configuração diretamente do arquivo PHP
require($config_file);

if (!isset($CONFIG['INFORMATION']['MAX_ITEMS_PER_PASS'])) {
    $CONFIG['INFORMATION']['MAX_ITEMS_PER_PASS'] = 20;
}

$logDir = rtrim($CONFIG['ENVIRONMENT']['DATABASE_PATH'], '/\\') . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR;
if (!defined('LOG_DIR')) {
    define('LOG_DIR', $logDir);
}

$log = new Log();
$log->setFileName(date('Ym') . '.log');

/**
 * Host (and optional :port) for the INTERNAL wxis call.
 * Taken from configuration (WXIS_HOST) or the local loopback with this server's own
 * listening port. It is never derived from the request Host header: this is a public,
 * unauthenticated endpoint, so trusting the Host header would allow a full-read SSRF.
 */
function oai_wxis_host()
{
    global $CONFIG;
    $configured = trim((string) ($CONFIG['ENVIRONMENT']['WXIS_HOST'] ?? ''));
    if ($configured !== '') {
        return $configured;
    }
    // SERVER_PORT is the real listening socket, not the attacker-controlled Host header.
    $port = (string) ($_SERVER['SERVER_PORT'] ?? '80');
    return '127.0.0.1' . (($port === '80' || $port === '443' || $port === '') ? '' : ':' . $port);
}

/**
 * Public host name for the response BaseURL. Validated against the configured
 * ALLOWED_HOSTS list; without a list, the server's configured name is used instead
 * of the request Host header.
 */
function oai_public_host()
{
    global $CONFIG;
    $allowed = $CONFIG['ENVIRONMENT']['ALLOWED_HOSTS'] ?? array();
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (is_array($allowed) && count($allowed) > 0) {
        return in_array($host, $allowed, true) ? $host : $allowed[0];
    }
    $configured = trim((string) ($CONFIG['ENVIRONMENT']['WXIS_HOST'] ?? ''));
    if ($configured !== '') {
        return $configured;
    }
    return (string) ($_SERVER['SERVER_NAME'] ?? '127.0.0.1');
}
