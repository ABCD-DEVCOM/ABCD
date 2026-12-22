<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/head.php
 *  Purpose:  Custom <head> section for OPAC interface
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 * 2025-09-14 rogercgui Added cache improvements to Dark Mode.
 * 2025-11-28 rogercgui Added Open Graph, Twitter and LinkedIn meta tags for better social media sharing.
 * 2025-06-10 rogercgui Added Cloudflare Turnstile script inclusion if CAPTCHA is enabled in OPAC.DEF.
 * 2025-05-20 rogercgui Added nonce generation for Content Security Policy
 * 2025-02-15 rogercgui Added favicon support.
 * 2025-09-05 rogercgui Improved meta tags for SEO.
 * 2025-09-22 rogercgui Added cache control headers to prevent caching issues.
 * 2025-10-01 rogercgui Added Dark Mode class to body based on cookie.
 * 2026-09-29 rogercgui Added a hook for additional head content if the function exists.
 * 2026-11-29 rogercgui Loads the active theme stylesheet (theme_asset_url).
 * 2026-11-29 rogercgui HTML moved to the theme (layout/html_head.php, layout/page_start.php).
 * 2026-12-17 rogercgui Permalink looked up before the <head>: 404 and noindex when not found or restricted.
 * 2026-12-22 rogercgui Database the address of the visitor may not use (VALID_IP): 403 and a message.
 * -------------------------------------------------------------------------
 */

include_once(dirname(__FILE__) . "/../central/config_opac.php");
include $Web_Dir . 'functions.php';
validate_inputs($_REQUEST);

// PERFORMANCE: pages that set $opac_release_session = true before including
// head.php only read the session from here on. Releasing the lock now lets
// other requests of the same visitor (autocomplete, modal, next search) run
// in parallel instead of waiting for this page to finish.
if (!empty($opac_release_session) && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// Definition of safety headers
$nonce = base64_encode(random_bytes(16));
header("X-XSS-Protection: 1; mode=block");
header("Content-Type: text/html; charset=$meta_encoding");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
header("Pragma: no-cache");
header("Cache-Control: no-cache, no-store, must-revalidate"); // ou header("Cache-Control: no-store");
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Data no passado para invalidar o cache
header("Pragma: no-cache"); // Para HTTP/1.0

//include ("get_ip_address.php");
//session_cache_limiter("private_no_expire");

// FIX: Provide a fallback for HTTP_HOST to prevent undefined key warnings
$http_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$actual_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://{$http_host}/";
$ActualDir = getcwd();

//foreach ($_REQUEST as $var => $value) echo "$var=>$value<br>";

// Restricted OPAC: redirect to login.php before any output.
opac_require_login_if_restricted();

// Database that the address of the visitor may not use (VALID_IP of dr_path.def):
// the page is shown without the database, with a message instead of its content.
$opac_ip_denied = !empty($actualbase) && (!is_string($actualbase) || !opac_base_ip_allowed(trim($actualbase)));
if ($opac_ip_denied) {
    http_response_code(403);
    $opac_robots = 'noindex, follow';
    $actualbase = '';
    unset($_REQUEST['base'], $_REQUEST['k'], $_GET['base'], $GLOBALS['base']);
}

// Permalink (index.php?base=X&k=KEY): the record is looked up here, before the
// <head>, so that a key that does not exist answers 404 and a hidden or
// restricted record is not indexed. components/permalink.php uses the result.
$opac_permalink = null;
if (basename($_SERVER['PHP_SELF']) === 'index.php' && !isset($_REQUEST['cookie']) && isset($_REQUEST['k'], $_REQUEST['base'])
    && is_string($_REQUEST['k']) && is_string($_REQUEST['base'])) {
    $opac_permalink = opac_permalink_record(trim($_REQUEST['base']), trim($_REQUEST['k']));
    if (empty($opac_permalink['mfn'])) {
        http_response_code(404);
        $opac_robots = 'noindex, follow';
    } else {
        $GLOBALS['base'] = trim($_REQUEST['base']);
        opac_load_restriction_settings();
        if (opac_precheck_record($GLOBALS['base'], $opac_permalink['mfn']) !== 'show') {
            $opac_robots = 'noindex, follow';
        }
    }
}

// Layout data used by the theme (templates/<theme>/layout/page_start.php).
// The sidebar holds the facets/filters, so it is only shown on the search page.
$is_search_page = (strpos($_SERVER['PHP_SELF'], 'buscar_integrada.php') !== false);
$show_sidebar = ($sidebar === 'Y' || $sidebar === 'SL') && $is_search_page;
$search_form_file = $Web_Dir . opac_search_form_component($search_form ?? null);

// Page markup: <head>, top bar, containers, sidebar and search box.
include get_template_file("layout/html_head.php");
include get_template_file("layout/page_start.php");

if ($opac_ip_denied) {
    render_template('partials/record/ip_denied.php', ['message' => opac_ip_denied_message(), 'home' => $OpacHttp]);
    include get_template_file("views/footer.php");
    exit;
}

$_REQUEST["base"] = $actualbase ?? '';
?>