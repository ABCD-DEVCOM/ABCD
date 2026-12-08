<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/http.php
 *  Purpose:  Reads an address of an external source (http or https) with a
 *            time limit and a size limit. Uses curl when PHP has it, else
 *            the PHP streams (allow_url_fopen). Certificates are always
 *            checked.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 * -------------------------------------------------------------------------
 */

/** Largest answer read from a source (bytes). */
const ABCD_EXT_MAX_BYTES = 5242880;

/**
 * Only http and https addresses with a host name are read.
 */
function abcd_ext_url_allowed(string $url): bool
{
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host'])) return false;
    $scheme = strtolower($parts['scheme'] ?? '');
    if ($scheme !== 'http' && $scheme !== 'https') return false;
    if (isset($parts['user']) || isset($parts['pass'])) return false;
    return true;
}

function abcd_ext_user_agent(): string
{
    $version = defined('ABCD_VERSION') ? ABCD_VERSION : '';
    return trim('ABCD ' . $version) . ' (external sources)';
}

/**
 * GET an address.
 *
 * @return array ['ok' => bool, 'status' => int, 'body' => string,
 *                'type' => content type, 'error' => string, 'time' => seconds]
 */
function abcd_ext_http_get(string $url, int $timeout = 10, int $max_bytes = ABCD_EXT_MAX_BYTES): array
{
    $result = ['ok' => false, 'status' => 0, 'body' => '', 'type' => '', 'error' => '', 'time' => 0.0];
    if (!abcd_ext_url_allowed($url)) {
        $result['error'] = 'Address not allowed';
        return $result;
    }
    $timeout = max(1, min($timeout, 60));
    $started = microtime(true);

    if (function_exists('curl_init')) {
        $body = '';
        $too_big = false;
        $ch = curl_init($url);
        $options = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => min($timeout, 5),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => abcd_ext_user_agent(),
            CURLOPT_HTTPHEADER => ['Accept: application/xml, text/xml, application/json;q=0.9, */*;q=0.5'],
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, &$too_big, $max_bytes) {
                if (strlen($body) + strlen($chunk) > $max_bytes) {
                    $too_big = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ];
        // Redirections only to http/https
        if (defined('CURLOPT_PROTOCOLS_STR')) {
            $options[CURLOPT_PROTOCOLS_STR] = 'http,https';
            $options[CURLOPT_REDIR_PROTOCOLS_STR] = 'http,https';
        } else {
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            $options[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }
        curl_setopt_array($ch, $options);
        $done = curl_exec($ch);
        $result['status'] = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $result['type'] = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        if ($too_big) {
            $result['error'] = 'Answer larger than ' . round($max_bytes / 1048576, 1) . ' MB';
        } elseif ($done === false) {
            $result['error'] = curl_error($ch);
            if (curl_errno($ch) === 60 || curl_errno($ch) === 77) {
                $result['error'] .= ' (PHP cannot check the certificate: set curl.cainfo in php.ini)';
            }
        }
        curl_close($ch);
        $result['body'] = $body;
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeout,
                'follow_location' => 1,
                'max_redirects' => 3,
                'ignore_errors' => true,
                'user_agent' => abcd_ext_user_agent(),
                'header' => "Accept: application/xml, text/xml, application/json;q=0.9, */*;q=0.5\r\n",
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $handle = @fopen($url, 'rb', false, $context);
        if ($handle === false) {
            $error = error_get_last();
            $result['error'] = $error['message'] ?? 'Could not open the address';
        } else {
            stream_set_timeout($handle, $timeout);
            $body = '';
            while (!feof($handle)) {
                $chunk = fread($handle, 65536);
                if ($chunk === false) break;
                $body .= $chunk;
                if (strlen($body) > $max_bytes) {
                    $result['error'] = 'Answer larger than ' . round($max_bytes / 1048576, 1) . ' MB';
                    $body = '';
                    break;
                }
                if (microtime(true) - $started > $timeout) {
                    $result['error'] = 'Time limit reached';
                    break;
                }
            }
            $meta = stream_get_meta_data($handle);
            fclose($handle);
            // The last status line wins (after redirections)
            foreach ($meta['wrapper_data'] ?? [] as $line) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $result['status'] = (int) $m[1];
                elseif (stripos($line, 'Content-Type:') === 0) $result['type'] = trim(substr($line, 13));
            }
            $result['body'] = $body;
        }
    } else {
        $result['error'] = 'PHP has neither curl nor allow_url_fopen';
    }

    $result['time'] = round(microtime(true) - $started, 3);
    if ($result['error'] === '' && ($result['status'] < 200 || $result['status'] >= 300)) {
        $result['error'] = 'HTTP ' . $result['status'];
    }
    $result['ok'] = ($result['error'] === '');
    return $result;
}
