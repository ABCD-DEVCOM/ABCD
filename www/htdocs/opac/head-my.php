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
 * 2026-11-29 rogercgui HTML moved to the theme (layout/html_head.php), shared with head.php.
 * 2026-12-17 rogercgui The user area is never indexed (robots meta tag noindex, nofollow).
 * -------------------------------------------------------------------------
 */

include_once(realpath(__DIR__ . '/../central/config_opac.php'));
include_once(realpath(__DIR__ . '/functions.php'));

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

$actual_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/";
$ActualDir = getcwd();


//foreach ($_REQUEST as $var => $value) echo "$var=>$value<br>";

// Restricted OPAC: redirect to login.php before any output.
opac_require_login_if_restricted();

// The user area is personal: never indexed, links not followed (functions/robots.php)
$opac_robots = 'noindex, nofollow';

// Page markup: <head> (with the Turnstile script when CAPTCHA is on) and the top bar.
include get_template_file("layout/html_head.php");
?>
    <?php include get_template_file("views/topbar.php"); ?>