<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/inc_db_path.php
 *  Purpose:  A databases folder (db_path) asked in the request is only used
 *            when it is one of the folders configured for the installation:
 *              - the db_path of config.php (or the one already in the session)
 *              - the folders listed in htdocs/dbpath.dat (login screen)
 *              - the folders of the OPAC contexts ($opac_context_map)
 *            Any other value is ignored, so a request cannot point the OPAC
 *            or its settings to another folder of the server.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-03 rogercgui Created (OPAC settings access fix)
 * -------------------------------------------------------------------------
 */

/**
 * Folder written the same way for comparison: forward slashes, one
 * trailing slash.
 */
function abcd_db_path_normalize($path): string
{
    $path = str_replace('\\', '/', trim((string) $path));
    if ($path !== '' && substr($path, -1) !== '/') {
        $path .= '/';
    }
    return $path;
}

/**
 * Takes db_path out of the request ($_GET, $_POST, $_REQUEST) and returns
 * it (urldecoded, as config.php does), or null when it was not sent.
 * Called before config.php, so config.php does not use it unchecked.
 */
function abcd_db_path_take_request(): ?string
{
    $asked = $_REQUEST['db_path'] ?? ($_POST['db_path'] ?? ($_GET['db_path'] ?? null));
    unset($_REQUEST['db_path'], $_GET['db_path'], $_POST['db_path']);
    if (!is_string($asked) || trim($asked) === '') {
        return null;
    }
    return urldecode($asked);
}

/**
 * Folders accepted for db_path.
 *
 * @param string $current     db_path set by config.php
 * @param array  $context_map $opac_context_map (alias => folder)
 */
function abcd_db_path_allowed_list(string $current, array $context_map = []): array
{
    $list = [abcd_db_path_normalize($current)];
    $dbpath_file = dirname(__DIR__, 2) . '/dbpath.dat';
    if (is_file($dbpath_file)) {
        foreach (file($dbpath_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $parts = explode('|', $line);
            if (trim($parts[0]) !== '') {
                $list[] = abcd_db_path_normalize($parts[0]);
            }
        }
    }
    foreach ($context_map as $folder) {
        if (is_string($folder) && trim($folder) !== '') {
            $list[] = abcd_db_path_normalize($folder);
        }
    }
    return array_values(array_unique($list));
}

/**
 * true when $path is one of the accepted folders.
 */
function abcd_db_path_is_allowed(?string $path, array $allowed): bool
{
    if ($path === null || trim($path) === '') {
        return false;
    }
    return in_array(abcd_db_path_normalize($path), $allowed, true);
}
