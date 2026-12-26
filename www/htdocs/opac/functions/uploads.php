<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/functions/uploads.php
 *  Purpose:  Images sent in the OPAC settings (logo, icon, slides of the
 *            home pages). They are kept with the databases folder, in
 *            opac_conf/uploads/, so each folder has its own logo, and are
 *            sent by opac/upload.php (OPAC) or settings/opac/upload_view.php
 *            (Central).
 *            In opac.def and in the .json of the home pages they are written
 *            as "uploads/<file>" or "uploads/home/<file>". Files sent before
 *            are still found in opac/uploads/ and content/opac/uploads/.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-25 rogercgui Created
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/theme.php';

const OPAC_UPLOAD_TYPES = [
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
    'ico'  => 'image/x-icon',
];

/** Folder of the images of a databases folder, with trailing slash. */
function opac_uploads_dir(string $db_path): string
{
    return rtrim($db_path, '/\\') . '/opac_conf/uploads/';
}

/**
 * File of "uploads/<file>" or "uploads/home/<file>" in the databases folder,
 * or null when it is not there or is not a picture.
 */
function opac_upload_file(string $path, string $db_path): ?string
{
    if (!preg_match('#^uploads/((?:home/)?[A-Za-z0-9_-][A-Za-z0-9._-]*\.([A-Za-z]+))$#D', $path, $m)) {
        return null;
    }
    if (!isset(OPAC_UPLOAD_TYPES[strtolower($m[2])])) {
        return null;
    }
    $file = opac_uploads_dir($db_path) . $m[1];
    return is_file($file) ? $file : null;
}

/** Changes with the databases folder and with the file: old copies of the browser are not used. */
function opac_upload_version(string $file): string
{
    return substr(md5($file . '|' . (int) @filemtime($file) . '|' . (int) @filesize($file)), 0, 12);
}

/**
 * Address of an image of the OPAC: complete addresses do not change, files
 * sent in the settings are looked for in the databases folder and then in the
 * older places, other paths are paths of the OPAC.
 *
 * @param bool $central true for the previews in Central
 */
function opac_image_url(string $image, ?string $opac_url = null, bool $central = false): string
{
    global $db_path;
    $image = trim($image);
    if ($image === '' || $image[0] === '/' || preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $image)) {
        return $image;
    }
    $opac_url = rtrim($opac_url ?? (string) ($GLOBALS['OpacHttp'] ?? ''), '/') . '/';
    $file = opac_upload_file($image, (string) $db_path);
    if ($file !== null) {
        $query = ['f' => substr($image, 8), 'v' => opac_upload_version($file)];
        if ($central) {
            return '/central/settings/opac/upload_view.php?' . http_build_query($query);
        }
        // Visitors without session (crawlers): the address tells the context
        if (!empty($GLOBALS['actual_context'])) {
            $query['ctx'] = $GLOBALS['actual_context'];
        }
        if (isset($_REQUEST['base']) && is_string($_REQUEST['base']) && $_REQUEST['base'] !== '') {
            $query['base'] = $_REQUEST['base'];
        }
        return $opac_url . 'upload.php?' . http_build_query($query);
    }
    if (strpos($image, 'uploads/') === 0 && !is_file(dirname(__DIR__) . '/' . $image)) {
        return opac_user_content_url('uploads', $opac_url) . substr($image, 8);
    }
    return $opac_url . $image;
}

/**
 * Sends an image of the databases folder, or 404.
 */
function opac_upload_send(string $name, string $version, string $db_path): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $file = opac_upload_file('uploads/' . $name, $db_path);
    header('X-Content-Type-Options: nosniff');
    if ($file === null) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        echo "Not found\n";
        exit;
    }
    header('Content-Type: ' . OPAC_UPLOAD_TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))]);
    header('Content-Length: ' . filesize($file));
    header_remove('Pragma');
    header_remove('Expires');
    // The same address always has the same picture; without the version it may change
    header('Cache-Control: ' . ($version === opac_upload_version($file) ? 'private, max-age=604800' : 'no-store'));
    readfile($file);
    exit;
}
