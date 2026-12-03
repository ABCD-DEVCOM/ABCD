<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automated Library Management System
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/index.php
 *  Purpose:  Main entry point for the OPAC interface
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2022-03-23 rogercgui change the folder /par to the variable $actparfolder
 *  2026-11-30 rogercgui Search URLs ("./?page=startsearch...") are routed here, without .htaccess.
 *  2026-12-03 rogercgui Home page of the selected database (<base>_home.info) in place of the home page of the site.
 *  2026-12-03 rogercgui Home page of the site made of sections (site_home.json), as the one of a database.
 * -------------------------------------------------------------------------
 */


// --- 0. SEARCH ROUTING ---
// The search forms and the result pages link to "./?page=startsearch&...".
// That URL used to be sent to buscar_integrada.php by a rewrite rule in
// .htaccess with "RewriteBase /opac/", which failed (404) when the OPAC is
// the root of the domain. The same parameters are now handled here, so it
// works in any folder and without mod_rewrite.
// Only the folder URL ("/opac/?...", "/?...") is routed, as the old rule did.
$opac_request_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$opac_query = $_SERVER['QUERY_STRING'] ?? '';
if (substr($opac_request_path, -1) === '/' && $opac_query !== '') {
	foreach (['Opcion=', 'Expresion=', 'page=startsearch', 'pagina=', 'desde=', 'integrada='] as $opac_search_key) {
		if (strpos($opac_query, $opac_search_key) !== false) {
			// buscar_integrada.php and head.php identify the search page by PHP_SELF
			$_SERVER['PHP_SELF'] = rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/buscar_integrada.php';
			include __DIR__ . '/buscar_integrada.php';
			exit;
		}
	}
}

// --- 1. CONFIGURAÇÃO E INCLUDES ESSENCIAIS ---
// Define o $contexto_page para o sidebar saber que estamos na busca
$contexto_page = "busca";

include realpath(__DIR__ . '/../central/config_opac.php');

include("head.php");

if (isset($_REQUEST["cookie"])) {
	include("views/view_selection.php");
} elseif (isset($_REQUEST["k"])) {
	include("components/permalink.php");
} elseif ((isset($_REQUEST["indice"])) and  $_REQUEST["indice"] === "yes") {
	$startpage = "N";
	include("views/alfabetico.php");
} else {
	// Home page of the database of the page (<base>_home.json), else the home
	// page of the site (site_home.json), else the older one (site.info)
	$home = opac_base_home_data($actualbase ?? null) ?? opac_site_home_data();
	if ($home !== null) {
		render_template('views/base_home.php', ['home' => $home]);
	} else {
		include get_template_file("views/content_home.php");
	}
}
?>

<?php include get_template_file("views/footer.php"); ?>
