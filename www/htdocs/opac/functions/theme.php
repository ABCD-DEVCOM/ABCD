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
 *  A theme lives in opac/templates/<theme>/ (themes of the ABCD package) or
 *  in content/opac/themes/<theme>/ (themes installed, changed or created by
 *  the user; a name of the package cannot be used there) and only needs the
 *  files it changes. Missing files are looked up in the parent theme (PARENT in
 *  theme.def), then in "default", then in the legacy path of the OPAC root.
 *
 *  The active theme is set by OPAC_THEME in opac_conf/opac.def. Since each
 *  context (ctx) has its own db_path, each context can use its own theme.
 *  A database can have its own theme (OPAC_THEME in <base>/opac/theme.def):
 *  the pages of that database use it, and in the integrated search each
 *  record is shown with the templates and formats of its database theme.
 *  With THEME_SWITCH=Y the visitor can choose the theme of the OPAC
 *  (?theme=<name>, kept in the session); the theme of a database still wins.
 *  THEMES_DISABLED (names separated by commas) turns themes off: they are
 *  not used by the OPAC, the databases or the visitor selector ("default"
 *  cannot be turned off). A disabled theme still gives its files to themes
 *  that have it as PARENT.
 *  An administrator logged in to Central (CENTRAL_ALL) can preview any
 *  theme with ?preview_theme=<name> (kept in the session; empty ends it).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Created (OPAC themes, part 1: foundation)
 *  2026-12-01 rogercgui RECORD_FORMAT and RECORD_DETAIL_FORMAT: display formats preferred by the theme (OPAC themes, part 7a)
 *  2026-12-01 rogercgui Theme of a database (<base>/opac/theme.def): pages of one database and
 *                       records of the integrated search follow it (OPAC themes, part 7b)
 *  2026-12-02 rogercgui Theme chosen by the visitor (THEME_SWITCH, THEME_SWITCH_LIST in opac.def)
 *  2026-12-03 rogercgui Disabled themes (THEMES_DISABLED in opac.def) and theme preview for
 *                       administrators (?preview_theme=<name>)
 *  2026-12-03 rogercgui Themes of the user in content/opac/themes/ (opac_theme_dir(), opac_theme_url())
 *  2026-12-04 rogercgui opac_user_content_dir(), opac_user_content_url() for any folder of content/opac/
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
 * Returns the absolute path of a folder of the files of the user for the
 * OPAC (content/opac/<sub>/), with trailing slash.
 */
function opac_user_content_dir(string $sub): string
{
    $content = defined('ABCD_CONTENT_PATH') ? (string) ABCD_CONTENT_PATH : dirname(rtrim(opac_templates_dir(), '/\\'), 2) . '/content';
    return rtrim($content, '/\\') . '/opac/' . trim($sub, '/') . '/';
}

/**
 * URL of a folder of the files of the user for the OPAC, with trailing slash.
 * ABCD_CONTENT_URL (config.php) sets the URL of content/; without it the
 * URL comes from OpacHttp ("/opac/" becomes "/content/").
 */
function opac_user_content_url(string $sub, ?string $opac_url = null): string
{
    $sub = trim($sub, '/') . '/';
    if (defined('ABCD_CONTENT_URL')) {
        return rtrim((string) ABCD_CONTENT_URL, '/') . '/opac/' . $sub;
    }
    $opac_url = $opac_url ?? (string) ($GLOBALS['OpacHttp'] ?? '');
    $opac_path = trim((string) ($GLOBALS['opac_path'] ?? 'opac/'), '/');
    $opac_url = rtrim($opac_url, '/');
    if ($opac_path !== '' && substr($opac_url, -strlen($opac_path) - 1) === '/' . $opac_path) {
        return substr($opac_url, 0, -strlen($opac_path)) . 'content/opac/' . $sub;
    }
    return '/content/opac/' . $sub;
}

/**
 * Returns the absolute path of the folder of the themes of the user
 * (content/opac/themes/), with trailing slash.
 */
function opac_user_themes_dir(): string
{
    return opac_user_content_dir('themes');
}

/**
 * URL of the folder of the themes of the user, with trailing slash.
 */
function opac_user_themes_url(?string $opac_url = null): string
{
    return opac_user_content_url('themes', $opac_url);
}

/**
 * Folder of a theme (without trailing slash) or null when the theme is not
 * installed. Themes of the package (opac/templates/) come first, so a theme
 * of the user cannot replace one of them.
 */
function opac_theme_dir(string $theme): ?string
{
    static $cache = [];
    if (array_key_exists($theme, $cache)) {
        return $cache[$theme];
    }
    if (!preg_match('/^[a-z0-9_-]{1,64}$/', $theme)) {
        return null;
    }
    foreach ([opac_templates_dir(), opac_user_themes_dir()] as $root) {
        if (is_dir($root . $theme)) {
            return $cache[$theme] = $root . $theme;
        }
    }
    return $cache[$theme] = null;
}

/**
 * true when the theme comes with the ABCD package (opac/templates/).
 */
function opac_theme_is_core(string $theme): bool
{
    return preg_match('/^[a-z0-9_-]{1,64}$/', $theme) && is_dir(opac_templates_dir() . $theme);
}

/**
 * URL of the folder of a theme, with trailing slash ("" when not installed).
 *
 * @param string|null $opac_url URL of the OPAC (default: OpacHttp)
 */
function opac_theme_url(string $theme, ?string $opac_url = null): string
{
    if (opac_theme_dir($theme) === null) {
        return '';
    }
    if (opac_theme_is_core($theme)) {
        return ($opac_url ?? (string) ($GLOBALS['OpacHttp'] ?? '')) . 'templates/' . $theme . '/';
    }
    return opac_user_themes_url($opac_url) . $theme . '/';
}

/**
 * Validates a theme name: only a-z, 0-9, "_" and "-", and the folder must exist.
 */
function opac_theme_is_valid($theme): bool
{
    return is_string($theme) && opac_theme_dir($theme) !== null;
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
    $file = opac_theme_dir($theme) . '/theme.def';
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
 * Themes turned off in opac.def (THEMES_DISABLED, names separated by
 * commas). "default" is never in the list.
 *
 * @param array|null $gdef settings of opac.def (null: $GLOBALS['opac_gdef'])
 */
function opac_disabled_themes(?array $gdef = null): array
{
    $gdef = $gdef ?? ($GLOBALS['opac_gdef'] ?? []);
    $list = [];
    foreach (explode(',', (string) ($gdef['THEMES_DISABLED'] ?? '')) as $name) {
        $name = strtolower(trim($name));
        if ($name !== '' && $name !== OPAC_DEFAULT_THEME && preg_match('/^[a-z0-9_-]{1,64}$/', $name)) {
            $list[$name] = $name;
        }
    }
    return array_values($list);
}

/**
 * true when a theme is not turned off (THEMES_DISABLED in opac.def).
 */
function opac_theme_enabled(string $theme, ?array $gdef = null): bool
{
    return !in_array($theme, opac_disabled_themes($gdef), true);
}

/**
 * Theme being previewed by an administrator, or null.
 * ?preview_theme=<name> starts the preview (kept in the session, so the
 * links of the OPAC keep it), ?preview_theme= (empty) ends it. Only for
 * users logged in to Central with CENTRAL_ALL (the OPAC shares the session
 * with Central). Disabled themes can be previewed too.
 */
function opac_preview_theme(): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['permiso']['CENTRAL_ALL'])) {
        return null;
    }
    if (isset($_GET['preview_theme']) && is_string($_GET['preview_theme'])) {
        $choice = strtolower(trim($_GET['preview_theme']));
        if ($choice !== '' && opac_theme_is_valid($choice)) {
            $_SESSION['opac_theme_preview'] = $choice;
        } elseif ($choice === '') {
            unset($_SESSION['opac_theme_preview']);
        }
    }
    $theme = $_SESSION['opac_theme_preview'] ?? null;
    return (is_string($theme) && opac_theme_is_valid($theme)) ? $theme : null;
}

/**
 * Returns the active theme name.
 * Order: theme of a record being rendered (render_record_template()) >
 * $active_theme already set by code > theme previewed by an administrator >
 * theme of the database of the page (<base>/opac/theme.def) > theme chosen
 * by the visitor > OPAC_THEME in opac.def > "default".
 * Disabled themes (THEMES_DISABLED) are skipped, except in the preview.
 */
function opac_active_theme(): string
{
    // Each candidate is only worked out when the ones before it gave nothing
    $override = $GLOBALS['opac_theme_override'] ?? [];
    $candidates = [
        fn() => empty($override) ? null : end($override),
        fn() => $GLOBALS['active_theme'] ?? null,
        'opac_preview_theme',
        'opac_page_base_theme',
        'opac_visitor_theme',
        fn() => $GLOBALS['opac_gdef']['OPAC_THEME'] ?? null,
    ];
    foreach ($candidates as $i => $candidate) {
        $theme = $candidate();
        if (is_string($theme)) {
            $theme = strtolower(trim($theme));
            // The first three were already chosen (records, code, preview)
            if ($theme !== '' && opac_theme_is_valid($theme) && ($i < 3 || opac_theme_enabled($theme))) {
                return $theme;
            }
        }
    }
    return OPAC_DEFAULT_THEME;
}

/**
 * true when a database can show its records with a theme: the theme (and
 * its parents) prefers no format, or the database has one of the formats
 * it prefers (RECORD_FORMAT) in <base>_formatos.dat.
 */
function opac_theme_fits_base(string $theme, string $base): bool
{
    static $cache = [];
    $key = $theme . '|' . $base;
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $GLOBALS['opac_theme_override'][] = $theme;
    try {
        $wanted = opac_theme_record_formats('RECORD_FORMAT');
    } finally {
        array_pop($GLOBALS['opac_theme_override']);
    }
    if (empty($wanted)) {
        return $cache[$key] = true;
    }

    $lang = (string) ($GLOBALS['lang'] ?? ($_REQUEST['lang'] ?? ''));
    $available = array_column(opac_record_formats((string) ($GLOBALS['db_path'] ?? ''), $base, $lang)['formats'], 'name');
    return $cache[$key] = (count(array_intersect($wanted, $available)) > 0);
}

/**
 * Databases whose records the page shows: the database of the page, or
 * every database of the OPAC (integrated search).
 */
function opac_page_bases(): array
{
    $base = opac_page_base();
    if ($base !== null) {
        // Collection of a database: col:C[marc]
        if (strpos($base, 'col:') === 0 && preg_match('/\[(.*?)\]/', $base, $match) == 1) {
            $base = $match[1];
        }
        return [$base];
    }
    return array_map('strval', array_keys($GLOBALS['bd_list'] ?? []));
}

/**
 * Themes the visitor can choose: only with THEME_SWITCH=Y in opac.def.
 * THEME_SWITCH_LIST limits them (theme names separated by commas; empty =
 * every installed theme). The theme of the OPAC (OPAC_THEME) is always one
 * of them. A theme is only offered when a database of the page can show
 * its records with it (opac_theme_fits_base()): on the pages of a database
 * without album formats, for example, the album theme is not offered.
 *
 * @return array name => label (NAME of theme.def); [] when the visitor
 *         cannot choose (switch off or fewer than two themes)
 */
function opac_visitor_themes(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $gdef = $GLOBALS['opac_gdef'] ?? [];
    if (strtoupper(trim($gdef['THEME_SWITCH'] ?? 'N')) !== 'Y') {
        return $cache = [];
    }

    $wanted = [];
    foreach (explode(',', $gdef['THEME_SWITCH_LIST'] ?? '') as $name) {
        $name = strtolower(trim($name));
        if ($name !== '') {
            $wanted[] = $name;
        }
    }
    $site_theme = strtolower(trim($gdef['OPAC_THEME'] ?? ''));
    if ($site_theme === '' || !opac_theme_is_valid($site_theme)) {
        $site_theme = OPAC_DEFAULT_THEME;
    }

    if (!opac_theme_enabled($site_theme)) {
        $site_theme = OPAC_DEFAULT_THEME;
    }

    $page_bases = opac_page_bases();
    $themes = [];
    foreach (opac_list_themes() as $name => $info) {
        if ($name !== $site_theme) {
            if (!opac_theme_enabled($name)) {
                continue;
            }
            if (!empty($wanted) && !in_array($name, $wanted, true)) {
                continue;
            }
            $fits = false;
            foreach ($page_bases as $base) {
                if (opac_theme_fits_base($name, $base)) {
                    $fits = true;
                    break;
                }
            }
            if (!$fits) {
                continue;
            }
        }
        $themes[$name] = ($info['NAME'] ?? '') !== '' ? $info['NAME'] : $name;
    }
    // The theme of the OPAC first, the others in alphabetical order
    if (isset($themes[$site_theme])) {
        $themes = [$site_theme => $themes[$site_theme]] + $themes;
    }
    return $cache = (count($themes) > 1) ? $themes : [];
}

/**
 * Theme chosen by the visitor, or null. ?theme=<name> chooses one of
 * opac_visitor_themes() and keeps it in the session (one choice per
 * db_path, so each context keeps its own); ?theme= (empty) goes back to
 * the theme of the OPAC. The choice is kept but not used on pages where
 * the theme is not offered (see opac_visitor_themes()).
 */
function opac_visitor_theme(): ?string
{
    $themes = opac_visitor_themes();
    if (empty($themes) || session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }

    $key = 'opac_theme_' . md5((string) ($GLOBALS['db_path'] ?? ''));
    if (isset($_REQUEST['theme']) && is_string($_REQUEST['theme'])) {
        $choice = strtolower(trim($_REQUEST['theme']));
        if (isset($themes[$choice])) {
            $_SESSION[$key] = $choice;
        } elseif ($choice === '') {
            unset($_SESSION[$key]);
        }
    }

    $theme = $_SESSION[$key] ?? null;
    return (is_string($theme) && isset($themes[$theme])) ? $theme : null;
}

/**
 * Theme of a database: OPAC_THEME in <db_path><base>/opac/theme.def,
 * or null when the database has no theme of its own or its theme is
 * disabled (it uses the theme of the OPAC).
 */
function opac_base_theme(?string $base): ?string
{
    static $cache = [];

    $base = ($base === null) ? '' : trim($base);
    if ($base === '' || !preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $base) || $base === '.' || $base === '..') {
        return null;
    }
    $db_path = $GLOBALS['db_path'] ?? '';
    $key = $db_path . $base;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $theme = null;
    $file = $db_path . $base . '/opac/theme.def';
    if ($db_path !== '' && is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || $line[0] === ';' || strpos($line, '=') === false) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            if (trim($name) === 'OPAC_THEME') {
                $value = strtolower(trim($value));
                if ($value !== '' && opac_theme_is_valid($value) && opac_theme_enabled($value)) {
                    $theme = $value;
                }
            }
        }
    }
    return $cache[$key] = $theme;
}

/**
 * Database of the page: $_REQUEST["base"] when the page shows only one
 * database (not the integrated search, modo=integrado), or null.
 */
function opac_page_base(): ?string
{
    if (isset($_REQUEST['modo']) && $_REQUEST['modo'] === 'integrado') {
        return null;
    }
    $base = $_REQUEST['base'] ?? '';
    return (is_string($base) && trim($base) !== '') ? trim($base) : null;
}

/**
 * Theme of the database of the page, or null.
 */
function opac_page_base_theme(): ?string
{
    return opac_base_theme(opac_page_base());
}

/**
 * Runs $callback with the theme of a database as the active theme (when
 * the database has one), and returns its result. Used for the records of
 * the integrated search, where each record follows the theme of its database.
 */
function opac_with_base_theme(?string $base, callable $callback)
{
    $theme = opac_base_theme($base);
    if ($theme === null) {
        return $callback();
    }
    $GLOBALS['opac_theme_override'][] = $theme;
    try {
        return $callback();
    } finally {
        array_pop($GLOBALS['opac_theme_override']);
    }
}

/**
 * render_template() with the theme of the database of a record: the
 * template is looked up in that theme (then its parents and default).
 * Without a theme of the database it is the same as render_template().
 */
function render_record_template(?string $base, string $view, array $vars = [], bool $return = false)
{
    return opac_with_base_theme($base, function () use ($view, $vars, $return) {
        return render_template($view, $vars, $return);
    });
}

/**
 * Stylesheets of the records of databases with a theme of their own
 * (assets/css/records.css of those themes), for pages that show records of
 * several databases (not on pages of one database). The theme of the page
 * is left out (theme.css has it).
 *
 * @return array list of URLs
 */
function opac_record_theme_stylesheets(): array
{
    // A page of one database only shows records of that database
    if (opac_page_base() !== null) {
        return [];
    }
    $page_theme = opac_active_theme();
    $urls = [];
    foreach (array_keys($GLOBALS['bd_list'] ?? []) as $base) {
        $theme = opac_base_theme((string) $base);
        if ($theme === null || $theme === $page_theme) {
            continue;
        }
        $url = opac_with_base_theme((string) $base, function () {
            return theme_asset_url('assets/css/records.css');
        });
        if ($url !== '') {
            $urls[$url] = $url;
        }
    }
    return array_values($urls);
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
    foreach (opac_theme_chain() as $theme) {
        $candidate = opac_theme_dir($theme) . '/' . $clean;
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
    $url = opac_theme_url($found['theme']) . str_replace('%2F', '/', rawurlencode($found['relative']));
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
 * Lists the installed themes (folders with a theme.def in opac/templates/,
 * then in content/opac/themes/; a theme of the user with the name of a theme
 * of the package is ignored). Used by the theme selectors and the theme
 * manager of the administration panel.
 * Each info also has "_source" (core or user) and "_dir" (folder).
 *
 * @param string|null $templates_dir folder of the themes of the package (default: opac_templates_dir())
 * @return array [name => info from theme.def]
 */
function opac_list_themes(?string $templates_dir = null): array
{
    $roots = [
        'core' => rtrim($templates_dir ?? opac_templates_dir(), '/\\') . '/',
        'user' => opac_user_themes_dir(),
    ];
    $themes = [];
    foreach ($roots as $source => $root) {
        foreach (glob($root . '*/theme.def') ?: [] as $def) {
            $name = basename(dirname($def));
            if (!preg_match('/^[a-z0-9_-]{1,64}$/', $name) || isset($themes[$name])) {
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
            $info['_source'] = $source;
            $info['_dir'] = $root . $name;
            $themes[$name] = $info;
        }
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

    foreach (array_reverse(opac_theme_chain()) as $theme) {
        $file = opac_theme_dir($theme) . '/functions.php';
        if (is_file($file)) {
            include_once $file;
        }
    }
}

/**
 * Display formats preferred by the active theme (names of formats of
 * <base>_formatos.dat, separated by commas, in order of preference):
 *   RECORD_FORMAT          results list (3rd column of _formatos.dat)
 *   RECORD_DETAIL_FORMAT   record details (4th column of _formatos.dat)
 * The first theme of the chain that sets the key wins.
 *
 * Example: RECORD_FORMAT=album_list,mrclte
 *          RECORD_DETAIL_FORMAT=album
 *
 * @param string $key RECORD_FORMAT or RECORD_DETAIL_FORMAT
 * @return array list of format names (without ".pft"), [] when the theme has none
 */
function opac_theme_record_formats(string $key = 'RECORD_FORMAT'): array
{
    foreach (opac_theme_chain() as $theme) {
        $info = opac_theme_info($theme);
        if (!isset($info[$key]) || trim($info[$key]) === '') {
            continue;
        }
        $formats = [];
        foreach (explode(',', $info[$key]) as $name) {
            $name = trim($name);
            if (substr($name, -4) == ".pft") $name = substr($name, 0, -4);
            if ($name !== '') {
                $formats[] = $name;
            }
        }
        return $formats;
    }
    return [];
}

/**
 * The first format preferred by the theme that the database has, or null.
 * Used where the display format is chosen, before the default format of the
 * database (Y in <base>_formatos.dat). A format asked in the request
 * (Formato) is still used first.
 *
 * @param array       $available names of the formats of the database
 * @param string      $key       RECORD_FORMAT (results list) or RECORD_DETAIL_FORMAT (record details)
 * @param string|null $base      database of the record: its theme (<base>/opac/theme.def) is used when it has one
 */
function opac_theme_pick_format(array $available, string $key = 'RECORD_FORMAT', ?string $base = null): ?string
{
    // The theme of the database of the record, when it has one
    $formats = opac_with_base_theme($base, function () use ($key) {
        return opac_theme_record_formats($key);
    });
    foreach ($formats as $name) {
        if (in_array($name, $available, true)) {
            return $name;
        }
    }
    return null;
}
