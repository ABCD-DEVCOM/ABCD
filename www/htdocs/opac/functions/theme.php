<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/theme.php
 *  Purpose:  OPAC theme engine: theme selection, template and asset lookup
 *            with parent/default fallback, isolated template rendering.
 *
 *  A theme lives in opac/templates/<theme>/ and only needs the files it
 *  changes. Missing files are looked up in the parent theme (PARENT in
 *  theme.def), then in "default", then in the legacy path of the OPAC root.
 *
 *  The active theme is set by OPAC_THEME in opac_conf/opac.def. Since each
 *  context (ctx) has its own db_path, each context can use its own theme.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Created (OPAC themes, part 1: foundation)
 * -------------------------------------------------------------------------
 */

if (!defined('OPAC_DEFAULT_THEME')) {
    define('OPAC_DEFAULT_THEME', 'default');
}

/**
 * Returns the absolute path of the templates folder, with trailing slash.
 */
function opac_templates_dir(): string
{
    $web_dir = $GLOBALS['Web_Dir'] ?? (dirname(__DIR__) . '/');
    return rtrim($web_dir, '/\\') . '/templates/';
}

/**
 * Validates a theme name: only a-z, 0-9, "_" and "-", and the folder must exist.
 */
function opac_theme_is_valid($theme): bool
{
    if (!is_string($theme) || !preg_match('/^[a-z0-9_-]{1,64}$/', $theme)) {
        return false;
    }
    return is_dir(opac_templates_dir() . $theme);
}

/**
 * Reads templates/<theme>/theme.def (KEY=VALUE lines). Returns [] if absent.
 */
function opac_theme_info(string $theme): array
{
    static $cache = [];
    if (isset($cache[$theme])) {
        return $cache[$theme];
    }

    $info = [];
    $file = opac_templates_dir() . $theme . '/theme.def';
    if (opac_theme_is_valid($theme) && is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || $line[0] === ';' || strpos($line, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $info[trim($key)] = trim($value);
        }
    }
    return $cache[$theme] = $info;
}

/**
 * Returns the active theme name.
 * Order: $active_theme already set by code > OPAC_THEME in opac.def > "default".
 */
function opac_active_theme(): string
{
    $candidates = [
        $GLOBALS['active_theme'] ?? null,
        $GLOBALS['opac_gdef']['OPAC_THEME'] ?? null,
    ];
    foreach ($candidates as $theme) {
        if (is_string($theme)) {
            $theme = strtolower(trim($theme));
            if ($theme !== '' && opac_theme_is_valid($theme)) {
                return $theme;
            }
        }
    }
    return OPAC_DEFAULT_THEME;
}

/**
 * Returns the lookup chain: active theme, its parents, and "default" last.
 * Example: ["photo-album", "museum", "default"].
 */
function opac_theme_chain(): array
{
    $chain = [];
    $theme = opac_active_theme();

    // Follows PARENT up to 5 levels, ignoring loops and invalid names.
    for ($i = 0; $i < 5 && $theme !== '' && !in_array($theme, $chain, true); $i++) {
        $chain[] = $theme;
        $info = opac_theme_info($theme);
        $parent = strtolower(trim($info['PARENT'] ?? ''));
        $theme = opac_theme_is_valid($parent) ? $parent : '';
    }

    if (!in_array(OPAC_DEFAULT_THEME, $chain, true)) {
        $chain[] = OPAC_DEFAULT_THEME;
    }
    return $chain;
}

/**
 * Normalizes a relative path inside a theme and rejects path traversal.
 * Returns null if the path is not acceptable.
 */
function opac_theme_clean_path($file_path): ?string
{
    if (!is_string($file_path)) {
        return null;
    }
    $file_path = ltrim(str_replace('\\', '/', $file_path), '/');
    if ($file_path === '' || strpos($file_path, "\0") !== false) {
        return null;
    }
    foreach (explode('/', $file_path) as $part) {
        if ($part === '..') {
            return null;
        }
    }
    return $file_path;
}

/**
 * Finds a file in the theme chain. Returns the theme folder name and the
 * absolute path, or null if no theme has the file.
 */
function opac_theme_locate(string $file_path): ?array
{
    $clean = opac_theme_clean_path($file_path);
    if ($clean === null) {
        return null;
    }
    $templates_dir = opac_templates_dir();
    foreach (opac_theme_chain() as $theme) {
        $candidate = $templates_dir . $theme . '/' . $clean;
        if (is_file($candidate)) {
            return ['theme' => $theme, 'path' => $candidate, 'relative' => $clean];
        }
    }
    return null;
}

/**
 * Resolves the file path whilst respecting the theme hierarchy.
 * Enables a gradual migration from the old layout to the /templates/ folder.
 *
 * Order: active theme > parent theme(s) > default > legacy path in the OPAC root.
 * The name and signature are kept from the previous version (functions.php).
 */
function get_template_file($file_path)
{
    $found = opac_theme_locate((string) $file_path);
    if ($found !== null) {
        return $found['path'];
    }

    // Final fallback: legacy path, so files not yet moved keep working.
    $base_dir = $GLOBALS['Web_Dir'] ?? '';
    $clean = opac_theme_clean_path($file_path);
    return $base_dir . ($clean ?? '');
}

/**
 * Returns the URL of a theme asset (css, js, images), following the same
 * chain as get_template_file(). Returns "" if no theme has the file, so the
 * caller can decide not to print the tag.
 *
 * Example: theme_asset_url('assets/css/theme.css')
 */
function theme_asset_url(string $file_path, bool $cache_bust = true): string
{
    $found = opac_theme_locate($file_path);
    if ($found === null) {
        return '';
    }
    $base_url = $GLOBALS['OpacHttp'] ?? '';
    $url = $base_url . 'templates/' . $found['theme'] . '/' . str_replace('%2F', '/', rawurlencode($found['relative']));
    if ($cache_bust) {
        $url .= '?v=' . filemtime($found['path']);
    }
    return $url;
}

/**
 * Renders a template in an isolated scope. The template only sees the
 * variables passed in $vars (plus $msgstr and $lang, used for labels).
 * This is the contract between engine and theme: the engine prepares the
 * data, the template only prints it.
 *
 * @param string $view   Path relative to the theme, e.g. "views/record_card.php"
 * @param array  $vars   Variables made available to the template
 * @param bool   $return true returns the HTML instead of printing it
 */
function render_template(string $view, array $vars = [], bool $return = false)
{
    $found = opac_theme_locate($view);
    if ($found === null) {
        trigger_error('OPAC theme: template not found: ' . $view, E_USER_WARNING);
        return $return ? '' : null;
    }

    $vars += [
        'msgstr' => $GLOBALS['msgstr'] ?? [],
        'lang'   => $GLOBALS['lang'] ?? '',
    ];

    $__render = static function (string $__file, array $__vars) {
        extract($__vars, EXTR_SKIP);
        include $__file;
    };

    if ($return) {
        ob_start();
        try {
            $__render($found['path'], $vars);
        } finally {
            $html = ob_get_clean();
        }
        return $html;
    }

    $__render($found['path'], $vars);
    return null;
}

if (!function_exists('e')) {
    /**
     * Escapes a value for HTML output (text and attributes).
     */
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Lists the installed themes (folders in templates/ with a theme.def).
 * Used by the theme selector in the administration panel.
 *
 * @return array [name => info from theme.def]
 */
function opac_list_themes(?string $templates_dir = null): array
{
    $templates_dir = $templates_dir ?? opac_templates_dir();
    $themes = [];
    foreach (glob(rtrim($templates_dir, '/\\') . '/*/theme.def') ?: [] as $def) {
        $name = basename(dirname($def));
        if (!preg_match('/^[a-z0-9_-]{1,64}$/', $name)) {
            continue;
        }
        $info = [];
        foreach (file($def, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || $line[0] === ';' || strpos($line, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $info[trim($key)] = trim($value);
        }
        $themes[$name] = $info;
    }
    ksort($themes);
    return $themes;
}

/**
 * Loads functions.php of every theme in the chain (default first), so a
 * theme can register hooks with abcd_add_hook() or add helpers.
 */
function opac_theme_bootstrap(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $GLOBALS['active_theme'] = opac_active_theme();

    $templates_dir = opac_templates_dir();
    foreach (array_reverse(opac_theme_chain()) as $theme) {
        $file = $templates_dir . $theme . '/functions.php';
        if (is_file($file)) {
            include_once $file;
        }
    }
}
