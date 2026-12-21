<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/layout.php
 *  Purpose:  Engine side of the page layout. Reads the configuration files
 *            used by the header, top bar and footer and returns plain data,
 *            so the theme templates only print it.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Created (OPAC themes, part 2: page layout)
 *  2026-12-02 rogercgui opac_theme_switch_data(): theme selector of the top bar
 *  2026-12-03 rogercgui opac_theme_preview_data(): bar of the theme preview (administrators)
 *  2026-12-03 rogercgui opac_footer_data(): icons of more social networks
 *  2026-12-21 rogercgui opac_user_first_name(): falls back to the whole name or the user code (the top bar showed "Hello," alone)
 * -------------------------------------------------------------------------
 */

/**
 * Restricted OPAC: sends visitors who are not logged in to login.php.
 * Called by head.php / head-my.php before any output, so the redirect
 * header can always be sent.
 */
function opac_require_login_if_restricted(): void
{
    $restricted_opac = $GLOBALS['restricted_opac'] ?? '';
    if ($restricted_opac !== 'Y') {
        return;
    }

    // The login page itself must stay reachable.
    $current_page = basename($_SERVER['PHP_SELF'] ?? '');
    if ($current_page === 'login.php' || !empty($_SESSION['user_id'])) {
        return;
    }

    $redirect_url = $_SERVER['REQUEST_URI'] ?? '';
    $login_page_url = ($GLOBALS['link_logo'] ?? '') . "/login.php?RedirectUrl=" . urlencode($redirect_url);
    header("Location: " . $login_page_url);
    exit;
}

/**
 * Returns the include path of the search form component chosen by
 * $search_form ("free" or "detailed"; "detalle" and "avanzada" are aliases).
 */
function opac_search_form_component(?string $search_form): string
{
    switch ($search_form) {
        case 'detailed':
        case 'detalle':
        case 'avanzada':
            return 'components/search_detailed.php';
        case 'free':
        default:
            return 'components/search_free.php';
    }
}

/**
 * Query string ("?ctx=...&base=...") of the Home link in the top bar.
 * Keeps the current context and database.
 */
function opac_home_query(): string
{
    $params = [];
    $actual_context = $GLOBALS['actual_context'] ?? '';

    if ($actual_context != "") {
        $params['ctx'] = $actual_context;
    } elseif (isset($_REQUEST['ctx']) && trim($_REQUEST['ctx']) !== '') {
        $params['ctx'] = trim($_REQUEST['ctx']);
    }

    if (isset($_REQUEST['base']) && trim($_REQUEST['base']) !== '') {
        $params['base'] = trim($_REQUEST['base']);
    }

    return empty($params) ? "" : "?" . http_build_query($params);
}

/**
 * Items of the top menu, from opac_conf/<lang>/menu.info.
 * Line format: Label|URL|Y (Y = open in a new window).
 *
 * @return array list of ['label' => string, 'url' => string, 'new_window' => bool]
 */
function opac_menu_items(string $db_path, string $lang): array
{
    $file = $db_path . "opac_conf/" . $lang . "/menu.info";
    if (!file_exists($file)) {
        return [];
    }

    $items = [];
    foreach (file($file) as $value) {
        $value = trim($value);
        if ($value == "") {
            continue;
        }
        $x = explode('|', $value);
        $items[] = [
            'label'      => $x[0],
            'url'        => $x[1] ?? '',
            'new_window' => (isset($x[2]) && $x[2] == "Y"),
        ];
    }
    return $items;
}

/**
 * True when at least one online service (statement, renewal, reservation)
 * is enabled, which is when the login link and the login modal are shown.
 */
function opac_online_services_enabled(): bool
{
    return (($GLOBALS['OnlineStatment'] ?? '') == 'Y')
        || (($GLOBALS['WebRenovation'] ?? '') == 'Y')
        || (($GLOBALS['WebReservation'] ?? '') == 'Y');
}

/**
 * First name of the logged-in user ("Surname, Name" -> "Name"),
 * or "" when nobody is logged in.
 */
function opac_user_first_name(): string
{
    if (empty($_SESSION['user_id'])) {
        return '';
    }
    $user_name = trim((string) ($_SESSION['user_name'] ?? ''));
    $parts = explode(",", $user_name);
    $first = isset($parts[1]) ? trim($parts[1]) : $user_name;
    if ($first === '') $first = trim($parts[0]);
    // No name in the users database: show the user code
    return $first !== '' ? $first : (string) $_SESSION['user_id'];
}

/**
 * Data of the page footer, from opac_conf/<lang>/footer.info and side_bar.info.
 *
 * footer.info lines:
 *   [HTML]text          description (first column)
 *   [COPYRIGHT]text     last line
 *   [NETWORK]name|URL   social network link
 * side_bar.info:
 *   [SECCION]Title      starts a column of links
 *   Label|URL|Y         link (Y = open in a new window)
 *
 * @return array ['description', 'copyright', 'social_links' => [[url, icon, name]],
 *                'sections' => [['title', 'links' => [[label, url, new_window]]]]]
 */
function opac_footer_data(string $db_path, string $lang): array
{
    $data = [
        'description'  => "",
        'copyright'    => "&copy; " . date("Y") . " ABCD System.",
        'social_links' => [],
        'sections'     => [],
    ];

    $icons = [
        'facebook'  => "fab fa-facebook-f",
        'instagram' => "fab fa-instagram",
        'twitter'   => "fab fa-twitter",
        'linkedin'  => "fab fa-linkedin-in",
        'youtube'   => "fab fa-youtube",
        'whatsapp'  => "fab fa-whatsapp",
        'tiktok'    => "fab fa-tiktok",
        'threads'   => "fab fa-threads",
        'bluesky'   => "fab fa-bluesky",
        'mastodon'  => "fab fa-mastodon",
        'telegram'  => "fab fa-telegram",
        'pinterest' => "fab fa-pinterest",
        'flickr'    => "fab fa-flickr",
        'github'    => "fab fa-github",
    ];

    $footer_file = $db_path . "opac_conf/" . $lang . "/footer.info";
    if (file_exists($footer_file)) {
        foreach (file($footer_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);

            if (strpos($line, '[HTML]') === 0) {
                $data['description'] = substr($line, 6);
            }

            if (strpos($line, '[COPYRIGHT]') === 0) {
                $data['copyright'] = substr($line, 11);
            }

            if (strpos($line, '[NETWORK]') === 0) {
                $parts = explode('|', substr($line, 9));
                if (count($parts) >= 2) {
                    $provider = strtolower(trim($parts[0]));
                    $data['social_links'][] = [
                        'url'  => trim($parts[1]),
                        'icon' => $icons[$provider] ?? "fas fa-link",
                        'name' => ucfirst($provider),
                    ];
                }
            }
        }
    }

    $sidebar_file = $db_path . "opac_conf/" . $lang . "/side_bar.info";
    if (file_exists($sidebar_file)) {
        $current = null;
        foreach (file($sidebar_file) as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }
            if (strpos($line, '[SECCION]') === 0) {
                if ($current !== null) {
                    $data['sections'][] = $current;
                }
                $current = ['title' => substr($line, 9), 'links' => []];
            } elseif ($current !== null) {
                $parts = explode('|', $line);
                if (count($parts) >= 2) {
                    $current['links'][] = [
                        'label'      => $parts[0],
                        'url'        => $parts[1],
                        'new_window' => (isset($parts[2]) && trim($parts[2]) == "Y"),
                    ];
                }
            }
        }
        if ($current !== null) {
            $data['sections'][] = $current;
        }
    }

    return $data;
}

/**
 * True when the visitor is not logged in and an online service needs the
 * login modal.
 */
function opac_show_login_modal(): bool
{
    return empty($_SESSION['user_id']) && opac_online_services_enabled();
}

/**
 * True when the Cloudflare Turnstile CAPTCHA is enabled in opac.def.
 */
function opac_turnstile_enabled(): bool
{
    $gdef = $GLOBALS['opac_gdef'] ?? [];
    return isset($gdef['CAPTCHA']) && $gdef['CAPTCHA'] === 'Y' && isset($gdef['CAPTCHA_SITE_KEY']);
}

/**
 * Theme selector of the top bar (THEME_SWITCH=Y in opac.def).
 * Not shown on pages of a database with a theme of its own, where the
 * choice would change nothing.
 *
 * @return array|null ['current' => theme name, 'themes' => [['name', 'label',
 *         'url', 'active']]] or null when there is nothing to choose
 */
function opac_theme_switch_data(): ?array
{
    $themes = opac_visitor_themes();
    if (empty($themes) || opac_page_base_theme() !== null || opac_preview_theme() !== null) {
        return null;
    }

    // Same page, same parameters, other theme
    $params = [];
    foreach ($_GET as $name => $value) {
        if ($name !== 'theme') {
            $params[$name] = $value;
        }
    }
    $current = opac_active_theme();
    $list = [];
    foreach ($themes as $name => $label) {
        $list[] = [
            'name'   => $name,
            'label'  => $label,
            'url'    => '?' . http_build_query($params + ['theme' => $name]),
            'active' => ($name === $current),
        ];
    }
    return ['current' => $current, 'themes' => $list];
}

/**
 * Bar shown while an administrator previews a theme (?preview_theme=<name>).
 *
 * @return array|null ['name', 'label', 'enabled', 'exit_url'] or null without preview
 */
function opac_theme_preview_data(): ?array
{
    $theme = opac_preview_theme();
    if ($theme === null) {
        return null;
    }
    $params = [];
    foreach ($_GET as $name => $value) {
        if ($name !== 'preview_theme') {
            $params[$name] = $value;
        }
    }
    $info = opac_theme_info($theme);
    return [
        'name'     => $theme,
        'label'    => ($info['NAME'] ?? '') !== '' ? $info['NAME'] : $theme,
        'enabled'  => opac_theme_enabled($theme),
        'exit_url' => '?' . http_build_query($params + ['preview_theme' => '']),
    ];
}
