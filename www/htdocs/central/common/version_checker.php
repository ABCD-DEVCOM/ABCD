<?php
/*
** 20250903 rogercgui Created
** 20251008 fho4abcd  Moved json file to upgrade folder, corrected github repository after rename
** 20251010 rogercgui Added robust check for directory permissions to prevent warnings
** 20261215 rogercgui 3 s timeout, failed checks cached for 1 hour, cache in the temp folder when upgrade/ is not writable
*/

/**
 * Check if there is a new version of ABCD available on Github.
 * Use a cache to avoid excessive checks in the API.
 *
 * @param string $local_version A versão atual instalada (ex: "v2.3.0").
 * @return array An array with 'update_available' (bool) and 'new_version' (string).
 */
function checkForABCDUpdate($local_version)
{
    global $ABCD_scripts_path;
    // Repository for production.
    $repo_url = 'https://api.github.com/repos/ABCD-DEVCOM/ABCD/releases';

    $cache_lifetime = 43200;   // 12 hours after a successful check
    $retry_lifetime = 3600;    // 1 hour after a failed check (no network, rate limit)

    // Cache file in the upgrade folder or, when the web server cannot write
    // there, in the system temporary folder. Without a cache every Central
    // page would call GitHub.
    $cache_file = '';
    $upgrade_dir = $ABCD_scripts_path . 'upgrade';
    if (!is_dir($upgrade_dir)) {
        @mkdir($upgrade_dir, 0775, true);
    }
    if (is_dir($upgrade_dir) && is_writable($upgrade_dir)) {
        $cache_file = $upgrade_dir . '/version_cache.json';
    } elseif (is_writable(sys_get_temp_dir())) {
        $cache_file = rtrim(sys_get_temp_dir(), '/\\') . '/abcd_version_cache_' . md5($ABCD_scripts_path) . '.json';
    }

    // Try to read the cache first
    if ($cache_file !== '' && is_file($cache_file)) {
        $cached_data = json_decode((string) @file_get_contents($cache_file), true);
        if (is_array($cached_data) && isset($cached_data['tag_name'])) {
            $age = time() - filemtime($cache_file);
            $lifetime = ($cached_data['tag_name'] === '') ? $retry_lifetime : $cache_lifetime;
            if ($age < $lifetime) {
                $remote_version = $cached_data['tag_name'];
            }
        }
    }

    // If there is no cache or it has expired, ask the API (short timeout: the
    // server may have no access to the internet)
    if (!isset($remote_version)) {
        $options = [
            'http' => [
                'method'  => 'GET',
                'timeout' => 3,
                'header'  => "User-Agent: ABCD-Version-Checker\r\n" .
                    "Accept: application/vnd.github.v3+json\r\n"
            ]
        ];
        $context = stream_context_create($options);
        $response = @file_get_contents($repo_url, false, $context);

        $remote_version = '';
        if ($response) {
            $data = json_decode($response, true);
            // The latest version is the first item on the list.
            if ($data && is_array($data) && isset($data[0]['tag_name'])) {
                $remote_version = (string) $data[0]['tag_name'];
            }
        }
        // Failures are cached too (empty tag_name), so they are retried only after $retry_lifetime
        if ($cache_file !== '') {
            @file_put_contents($cache_file, json_encode(['tag_name' => $remote_version]));
        }
    }

    // If, after everything, you can't get the remote version, it ends.
    if ($remote_version === '') {
        return ['update_available' => false, 'new_version' => ''];
    }

    // Compares the versions
    $update_available = version_compare($remote_version, $local_version, '>');

    return [
        'update_available' => $update_available,
        'new_version'      => $remote_version
    ];
}
