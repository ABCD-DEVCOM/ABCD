<?php
/**
* -------------------------------------------------------------------------
* ABCD - OPAC CONFIGURATION FILE (config_opac.php)
* -------------------------------------------------------------------------
* This file controls:
* 1. System paths
* 2. Multi-Context Configuration (Multiple Libraries)
* 3. Loading of global settings
* -------------------------------------------------------------------------
* Changelog:
* 2021-12-24 fho4abcd Read default message file from central, with central processing, lineends
* 2022-08-31 rogercgui Included the variable $opac_path to allow changing the Opac root directory
* 2023-02-23 fho4abcd Check for existence of config.php
* 2025-09-29 rogercgui Improved language selection
* 2025-11-25 rogercgui Added file_exists checks for .def files to prevent errors
* 2025-12-10 rogercgui Major refactor of multi-context logic and path resolution
* 2026-03-04 rogercgui Added critical protections to prevent OPAC settings from breaking Central
* 2026-11-28 rogercgui Include inc_par_path.php (abcd_par_path) for the par folder migration
* 2026-12-03 rogercgui db_path from the request only when it is a configured folder (inc_db_path.php)
* 2026-12-17 rogercgui Crawler check (opac/functions/bot_guard.php) before the session of a new
*                      visitor; no session for crawlers
* 2026-12-18 rogercgui Crawler check and limits only for scripts outside central/ (the OPAC
*                      settings pages include this file too)
* 2026-12-24 rogercgui Filter abcd_db_path also for the db_path asked in the request
* 2026-12-25 rogercgui Contexts in content/opac/config_opac_local.php; filter opac_resolve_context; the OPAC
*                      keeps its folder in its own session keys and never changes the one of Central
* 2026-12-27 rogercgui lang of opac.def read before the language is chosen, first installed language when
*                      there is no English; opac_resolve_context may also return the context;
*                      display_errors left to php.ini
* 
*/


// =========================================================================
//  BLOCK 1: INITIALIZATION
// =========================================================================
// Shown to the visitor or only written to the log: display_errors of php.ini
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);

// Start session if not already active (Essential for context persistence).
// Here only for a visitor that already has one, so that config.php sees it as
// before (db_path of the session). A new visitor gets it after the crawler
// check below: crawlers and blocked requests do not create session files.
if (session_status() == PHP_SESSION_NONE && isset($_COOKIE[session_name()])) {
	session_start();
}

$opac_path = "opac/";

// Load central configurations
// Load central configurations ONLY if not already loaded
$is_central_context = isset($db_path);

// db_path asked in the request: kept aside and checked below, once the
// configured folders are known (see common/inc_db_path.php)
include_once realpath(__DIR__ . '/common/inc_db_path.php');
$abcd_db_path_asked = abcd_db_path_take_request();

if (!$is_central_context) {
	// Só carrega configs centrais se estivermos rodando no OPAC "puro"
	include realpath(__DIR__ . '/../central/config_inc_check.php');
	include realpath(__DIR__ . '/../central/config.php');
}

// Pages of Central (OPAC settings, circulation) include this file too: the
// crawler check and the limits are only for the public pages of the OPAC
$abcd_script = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
$is_central_script = $abcd_script !== false
	&& (PHP_OS_FAMILY === 'Windows'
		? stripos($abcd_script, __DIR__ . DIRECTORY_SEPARATOR) === 0
		: str_starts_with($abcd_script, __DIR__ . DIRECTORY_SEPARATOR));
if (!$is_central_context && !$is_central_script) {
	// Crawlers: 403 for those that must stay out, no session for the others,
	// limits per minute and pages at the same time
	// (opac_conf/bot_guard.json, OPAC settings > Robots and indexing)
	include_once realpath(__DIR__ . '/../' . $opac_path . 'functions/bot_guard.php');
	opac_bot_guard($db_path);
}
if (session_status() == PHP_SESSION_NONE && (!function_exists('opac_session_wanted') || opac_session_wanted())) {
	session_start();
}

if (!$is_central_context) {
	// OPAC pages are UTF-8: search values sent to ANSI databases are converted (see central/common/wxis_llamar.php)
	$wxis_query_from_utf8 = true;
}

// Resolution of the location of the <base>.par files (see abcd_par_path())
include_once realpath(__DIR__ . '/common/inc_par_path.php');
// =========================================================================
//  BLOCK 2: USER CONFIGURATION (EDIT HERE)
// =========================================================================

/*
 * Enable Multi-Context mode (Multiple Libraries/Databases).
 */
$opac_multi_context = false;

/*
 * Strict Mode: Blocks access if no context is defined in the URL.
 */
$opac_strict_mode   = false;

/*
 * CONTEXT MAP
 * 'alias' => 'physical_path'
 */
$opac_context_map = array(
	'demo'     => 'C:/xampp/htdocs/ABCD2/www/bases-examples_Windows/',
	'medicina' => 'C:/xampp/htdocs/ABCD2/www/bases-medicina/',
	// Add others here...
);

/*
 * Do not change the three variables above: an update of ABCD replaces this file.
 * Set them in content/opac/config_opac_local.php, which is not part of the package.
 */
if (defined('ABCD_CONTENT_PATH') && is_file(ABCD_CONTENT_PATH . 'opac/config_opac_local.php')) {
	include ABCD_CONTENT_PATH . 'opac/config_opac_local.php';
}

// =========================================================================
//  BLOCK 3: CONTEXT AND PATH RESOLUTION ($db_path)
// =========================================================================

// A db_path asked in the request is used only when it is a configured folder
// (config.php, dbpath.dat or a context of the map); otherwise it is ignored.
// The pages of Central keep the folder in db_path. The OPAC shares the session
// with Central, so it has its own keys: opac_db_path and opac_ctx.
$abcd_is_opac_page = !$is_central_context && !$is_central_script;
$abcd_db_path_central = $db_path ?? '';
if ($abcd_db_path_asked !== null && isset($db_path)) {
	$abcd_db_path_list = abcd_db_path_allowed_list($db_path, $opac_context_map ?? []);
	if ($abcd_is_opac_page && !empty($_SESSION['opac_db_path'])) $abcd_db_path_list[] = $_SESSION['opac_db_path'];
	if (abcd_db_path_is_allowed($abcd_db_path_asked, $abcd_db_path_list)) {
		$abcd_db_path_before = $db_path;
		$db_path = abcd_db_path_filter(abcd_db_path_normalize($abcd_db_path_asked), $abcd_db_path_asked);
		$_REQUEST['db_path'] = $db_path;
		if ($abcd_is_opac_page) {
			$_SESSION['opac_db_path'] = $db_path;
			unset($_SESSION['opac_ctx']);
		} elseif (session_status() == PHP_SESSION_ACTIVE && $db_path !== $abcd_db_path_before) {
			// Same folder: nothing to remember, config.php already did when needed
			$_SESSION['db_path'] = $db_path;
		}
	}
}

if ($abcd_is_opac_page) {
	$db_path_resolved = false;
	$actual_context = "";

	// 0. PLUGINS: another way to know the folder, e.g. by the database (?base=).
	// The answer is the folder, or ['folder' => ..., 'ctx' => ...] to give also the
	// context: the links of the OPAC carry it to the next page
	$abcd_ctx_asked = isset($_REQUEST['ctx']) && is_string($_REQUEST['ctx']) ? $_REQUEST['ctx'] : '';
	$abcd_ctx_folder = null;
	if (function_exists('abcd_run_hook')) {
		$abcd_base_asked = isset($_REQUEST['base']) && is_string($_REQUEST['base']) ? $_REQUEST['base'] : '';
		$abcd_ctx_folder = abcd_run_hook('opac_resolve_context', null, $abcd_base_asked, $abcd_ctx_asked);
	}
	$abcd_ctx_resolved = $abcd_ctx_asked;
	if (is_array($abcd_ctx_folder)) {
		if (isset($abcd_ctx_folder['ctx']) && is_string($abcd_ctx_folder['ctx'])
			&& preg_match('/^[A-Za-z0-9_\-]{1,64}$/D', $abcd_ctx_folder['ctx'])) {
			$abcd_ctx_resolved = $abcd_ctx_folder['ctx'];
		}
		$abcd_ctx_folder = $abcd_ctx_folder['folder'] ?? null;
	}
	if (is_string($abcd_ctx_folder) && trim($abcd_ctx_folder) !== '') {
		$db_path = abcd_db_path_check($abcd_ctx_folder, 'opac_resolve_context');
		$actual_context = $abcd_ctx_resolved;
		if ($abcd_ctx_resolved !== $abcd_ctx_asked) {
			// The forms that repeat the request send the context of the plugin
			$_REQUEST['ctx'] = $_GET['ctx'] = $abcd_ctx_resolved;
		}
		$db_path_resolved = true;
		$_SESSION['opac_ctx'] = $actual_context;
		$_SESSION['opac_db_path'] = $db_path;
	}

	// 1. ATTEMPT VIA URL (?ctx=...)
	if (!$db_path_resolved && $opac_multi_context === true && $abcd_ctx_asked !== '') {
		if (array_key_exists($abcd_ctx_asked, $opac_context_map)) {
			$actual_context = $abcd_ctx_asked;
			$db_path = $opac_context_map[$actual_context];
			$db_path_resolved = true;
			$_SESSION['opac_ctx'] = $actual_context;
			$_SESSION['opac_db_path'] = $db_path;
		}
	}

	// 2. ATTEMPT VIA SESSION
	if (!$db_path_resolved && !empty($_SESSION['opac_db_path'])) {
		$db_path = $_SESSION['opac_db_path'];
		$actual_context = $_SESSION['opac_ctx'] ?? '';
		$db_path_resolved = true;
	}

	// 3. FINAL DECISION
	if (!$db_path_resolved) {
		if ($opac_multi_context === true && $opac_strict_mode === true && !isset($is_opac_admin) && !isset($opac_public_file)) {
			die("<h1>Access Denied</h1><p>It is necessary to specify a library context (e.g., ?ctx=demo).</p>");
		}
	}

	// 4. SANITIZATION
	if (isset($db_path) && !empty($db_path)) {
		$db_path = str_replace('\\', '/', $db_path);
		if (substr($db_path, -1) != '/') {
			$db_path .= '/';
		}
	}

	// A reader is logged in only in the databases folder where the login was made
	if (!isset($_SESSION['user_id'])) {
		unset($_SESSION['opac_user_db_path']);
	} elseif (!isset($_SESSION['opac_user_db_path'])) {
		$_SESSION['opac_user_db_path'] = $db_path;
	} elseif ($_SESSION['opac_user_db_path'] !== $db_path) {
		unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_photo'], $_SESSION['user_type'], $_SESSION['opac_user_db_path']);
	}
}
// Paths that config.php took from its own folder
if (isset($msg_path) && $msg_path === $abcd_db_path_central) $msg_path = $db_path;
if (isset($img_path) && $img_path === $abcd_db_path_central) $img_path = $db_path;

// Define derived path variables
$actualScript = basename($_SERVER['PHP_SELF']);
$CentralPath = $ABCD_scripts_path . $app_path . "/";
$CentralHttp = $server_url;
$Web_Dir = $ABCD_scripts_path . $opac_path;
$NovedadesDir = "";

// =========================================================================
//  BLOCK 4: MODE LOGIC
// =========================================================================

// Integrated mode/specific base logic should only run on OPAC
if (!$is_central_context) {
	if (isset($_REQUEST['base']) && $_REQUEST['base'] != "") {
		if (isset($_REQUEST['modo']) && $_REQUEST['modo'] == 'integrado') {
			unset($_REQUEST['modo']);
		}
		$actualbase = $_REQUEST["base"];
	} else {
		// NEW LOCK: If strict mode is enabled and there is no base, it blocks access (iAH style)
		if (isset($opac_strict_mode) && $opac_strict_mode === true && !isset($is_opac_admin) && !isset($opac_public_file)) {
			die("<h1>Access Denied</h1><p>It is strictly necessary to specify a database parameter (e.g., ?base=your_db).</p>");
		}

		if (!isset($_REQUEST['modo'])) {
			$_REQUEST["modo"] = "integrado";
		}
		$actualbase = "";
	}
}

// =========================================================================
//  BLOCK 5: LANGUAGE DETECTION 
// =========================================================================

// opac.def of the databases folder: its lang is the default language
$opac_global_def = $db_path . "opac_conf/opac.def";
$opac_gdef = carregar_def_seguro($opac_global_def);

if (!$is_central_context) {

	$installed_languages = [];
	$caminho_conf = $db_path . "opac_conf/";

	// Dynamic scan of the folder
	if (is_dir($caminho_conf)) {
		$diretorios = @scandir($caminho_conf);
		if ($diretorios !== false) {
			foreach ($diretorios as $dir) {
				if ($dir !== '.' && $dir !== '..' && is_dir($caminho_conf . $dir) && file_exists($caminho_conf . $dir . "/lang.tab")) {
					$installed_languages[] = strtolower($dir);
				}
			}
		}
	}

	// Safety fallback: if the scan fails due to server permissions, the default settings are used
	if (empty($installed_languages)) {
		$installed_languages = ['pt', 'en', 'es', 'fr'];
	}

	$lang_default_sistema = isset($opac_gdef['lang']) ? strtolower($opac_gdef['lang']) : 'en';
	$lang_final = null;

	// 1. TOP PRIORITY: The user has just clicked on a banner (URL)
	if (isset($_REQUEST['lang']) && in_array(strtolower(substr($_REQUEST['lang'], 0, 2)), $installed_languages)) {
		$lang_final = strtolower(substr($_REQUEST['lang'], 0, 2));
		$_SESSION['opac_lang'] = $lang_final;
		setcookie('opac_lang', $lang_final, time() + (86400 * 30), "/");
	}

	// 2. SECOND PRIORITY: The user had already clicked on a banner during this visit (opac_lang)
	elseif (isset($_SESSION['opac_lang']) && in_array($_SESSION['opac_lang'], $installed_languages)) {
		$lang_final = $_SESSION['opac_lang'];
	} elseif (isset($_COOKIE['opac_lang']) && in_array($_COOKIE['opac_lang'], $installed_languages)) {
		$lang_final = $_COOKIE['opac_lang'];
	}

	// 3. THIRD PRIORITY: Browser language (This now overrides the generic setting in the Control Centre!)
	elseif (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
		$langs_browser = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);
		foreach ($langs_browser as $l) {
			$clean_l = strtolower(substr(trim($l), 0, 2));
			if (in_array($clean_l, $installed_languages)) {
				// Double-check whether the file actually exists
				if (file_exists($caminho_conf . $clean_l . "/lang.tab")) {
					$lang_final = $clean_l;
					break;
				}
			}
		}
	}

	// 4. FOURTH PRIORITY: Global session for Central ABCD (fallback if the browser does not provide any information)
	if (!$lang_final && isset($_SESSION['lang']) && in_array($_SESSION['lang'], $installed_languages)) {
		$lang_final = $_SESSION['lang'];
	}

	// 5. ABSOLUTE FALLBACK: Setting for opac.def, English or the first installed language
	if (!$lang_final) {
		if (in_array($lang_default_sistema, $installed_languages)) {
			$lang_final = $lang_default_sistema;
		} elseif (in_array('en', $installed_languages)) {
			$lang_final = 'en';
		} else {
			$lang_final = $installed_languages[0];
		}
	}

	// FINAL LANGUAGE
	$lang = $lang_final;
	$_SESSION['lang'] = $lang; // Synchronise the Central session
	$_REQUEST['lang'] = $lang; // Synchronise for the following links

	// Translation includes. OPAC pages use the charset of opac.def (UTF-8 by default),
	// not the one of Central, so the messages are converted to it
	$abcd_msg_charset = strtoupper(trim((string) ($opac_gdef["charset"] ?? ""))) ?: "UTF-8";
	if (file_exists($CentralPath . "/lang/opac.php")) include($CentralPath . "/lang/opac.php");
	if (file_exists($CentralPath . "/lang/admin.php")) include($CentralPath . "/lang/admin.php");
}

// =========================================================================
//  BLOCK 6: VISUAL AND FUNCTIONAL SETTINGS
// =========================================================================

function carregar_def_seguro($arquivo)
{
	$config = array();
	if (file_exists($arquivo)) {
		$linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		foreach ($linhas as $linha) {
			$linha = trim($linha);
			if (empty($linha) || $linha[0] == ';') continue;
			$partes = explode('=', $linha, 2);
			if (count($partes) == 2) {
				$chave = trim($partes[0]);
				$valor = trim($partes[1]);
				$valor = trim($valor, '"\'');
				$config[$chave] = $valor;
			}
		}
	}
	return $config;
}

if (isset($opac_gdef['RESTRICTED_OPAC'])) {
	$restricted_opac = $opac_gdef['RESTRICTED_OPAC'];
} else {
	$restricted_opac = "N";
}

// Check whether the base has been selected AND whether it is not empty
$baseActual = "";
if (isset($_REQUEST['base']) && trim($_REQUEST['base']) !== '') {
	$baseActual = trim($_REQUEST['base']);
}

// Sets the base URL (from opac.def or the default path)
if (isset($opac_gdef['link_logo']) && trim($opac_gdef['link_logo']) !== '') {
	$link_logo = trim($opac_gdef['link_logo']);
} else {
	$link_logo = "/" . $opac_path;
}

// Adjusts the base setting intelligently and safely
if ($baseActual !== "") {
	// Check whether the URL already contains a “?”; if it does, use “&”; if not, use '?'
	$separador = (strpos($link_logo, '?') !== false) ? '&' : '?';
	$link_logo .= $separador . "base=" . urlencode($baseActual);
}


// --- CRITICAL PROTECTION FOR CHARSET ---
if (isset($opac_gdef['charset'])) {
	$opac_charset_config = $opac_gdef['charset'];
} else {
	$opac_charset_config = "UTF-8";
}

if (!isset($charset)) {
	$charset = $opac_charset_config;
}
// ------------------------------------

$galeria = "N";
$facetas = "Y";
$multiplesBases = "Y";
$afinarBusqueda = "Y";
$IndicePorColeccion = "Y";


if (isset($_REQUEST["search_form"])) {
	$search_form = $_REQUEST["search_form"];
} else {
	$search_form = "free";
}

$opac_global_style_def = $db_path . "opac_conf/global_style.def";
$opac_gstyle = carregar_def_seguro($opac_global_style_def);

if (isset($opac_gdef['hideFILTER'])) {
	$restricted_opac = $opac_gdef['hideFILTER'];
}

if (isset($opac_gdef['shortIcon'])) {
	$shortIcon = $opac_gdef['shortIcon'];
} else {
	$shortIcon = "";
}
?>