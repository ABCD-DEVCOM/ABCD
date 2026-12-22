<?php
/**
 * -------------------------------------------------------------------------
 * ABCD - Automação de Bibliotecas e Centros de Documentação
 * https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 * Script:   www/htdocs/opac/get_record_details.php
 * Purpose:  Endpoint AJAX to fetch record details for the modal.
 * Author:   Roger C. Guilherme
 *
 * Changelog:
 * -----------------------------------------------------------------------
 * 2025-10-22 rogercgui Initial version
 * 2025-11-09 rogercgui Added detailed logging for debugging
 * 2025-11-11 rogercgui Fixed cache key to include requested format
 * 2026-12-01 rogercgui Cache key includes the theme (RECORD_DETAIL_FORMAT, OPAC themes part 7)
 * 2026-12-01 rogercgui Response includes activeFormat (OPAC themes part 7c)
 * 2026-09-29 rogercgui Added a hook for additional action buttons if the function exists.
 * 2026-12-01 rogercgui Formats, content and toolbar moved to functions/record_details.php;
 *                      HTML moved to templates/default/partials/record/* (OPAC themes, part 5)
 * 2026-12-17 rogercgui X-Robots-Tag: noindex (the answer is part of the permalink page, not a page)
 * 2026-12-17 rogercgui Only records anyone can see are cached: a restricted record opened
 *                      by an authorised user was cached and then served to every visitor
 * 2026-12-17 rogercgui No new session for a visitor without one (crawlers, part 2)
 * 2026-12-22 rogercgui VALID_IP of the database checked before the cache
 * -------------------------------------------------------------------------
 */


// --- Essential Configuration and Includes ---

// Search engines may read this answer to show the permalink page, but must not list it
header('X-Robots-Tag: noindex');

// The session is only read here (restricted records): no new session for a visitor without one
$opac_session_optional = true;
include("../central/config_opac.php");
include("functions.php");

// --- Validation and Parameter Acquisition ---
$base = isset($_REQUEST['base']) ? trim(strip_tags($_REQUEST['base'])) : null;
$mfn  = isset($_REQUEST['mfn'])  ? trim(strip_tags($_REQUEST['mfn']))  : null;
$lang = isset($_REQUEST['lang']) ? trim(strip_tags($_REQUEST['lang'])) : $lang;
$requested_format = isset($_REQUEST['Formato']) ? trim(strip_tags($_REQUEST['Formato'])) : null;

// --- ADDRESS OF THE VISITOR (VALID_IP of dr_path.def): before the cache ---
if (!empty($base) && !opac_base_ip_allowed($base)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['recordHtml' => '', 'availableFormats' => [], 'actionButtonsHtml' => '', 'error' => opac_ip_denied_message()]);
    exit;
}

// --- START: CACHE CHECK ---
// The theme is part of the key: without Formato, the format depends on the theme (RECORD_DETAIL_FORMAT)
// The cache only holds records that are not restricted (see the end of the script),
// so it can be read before the restriction check.
$cache_key = "record_details_" . $base . "_" . $mfn . "_" . ($requested_format ?? 'full') . "_" . $lang . "_" . opac_active_theme();
$cached_json = opac_cache_get($cache_key);

if ($cached_json !== false) {
    // Enviamos o JSON cacheado e encerramos o script.
    header('Content-Type: application/json; charset=UTF-8');
    echo $cached_json;
    exit;
}

// --- END: CACHE CHECK ---

$response = [
    'recordHtml' => '',
    'availableFormats' => [],
    'actionButtonsHtml' => '',
    'error' => null
];

// --- SECURITY CHECK: AUTHORISED BASE ---
if (empty($base)) {
    $response['error'] = "Parâmetro 'base' não fornecido.";
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($response);
    exit;
}

// Includes the script that reads opac_conf/bases.dat and populates $bd_list
include_once($Web_Dir . 'includes/leer_bases.php'); //

// Checks whether the requested database exists in the list of permitted databases ($bd_list)

if (!isset($bd_list[$base])) {
    // If the base is not in the list, returns an unauthorised access error
    $response['error'] = "Unauthorised access to the requested database.";
    // You may wish to log this unauthorised access attempt here.
    // error_log(‘Attempted unauthorised access to database “$base” via get_record_details.php’);
    header('Content-Type: application/json; charset=UTF-8');
    // Consider sending an HTTP 403 Forbidden status as well:
    // header('HTTP/1.1 403 Forbidden');
    echo json_encode($response);
    exit;
}

// --- START: LOAD RESTRICTION FUNCTIONS ---
// $base is already defined in this script.
opac_load_restriction_settings(); // Load restriction settings
global $OPAC_RESTRICTION, $msgstr;
// --- END: LOAD RESTRICTION FUNCTIONS ---

// Basic validation
if (empty($base) || empty($mfn) || !ctype_digit($mfn)) {
    $response['error'] = "Parâmetros 'base' ou 'mfn' inválidos.";
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($response);
    exit;
}


// ==================================================================
// START: RESTRICTION CHECK (PRE-CHECK)
// ==================================================================

// $base and $mfn are already defined in this script.

// 1. Sets the global $base and loads the settings
$GLOBALS['base'] = $base;
opac_load_restriction_settings();
global $OPAC_RESTRICTION, $msgstr;

// 2. Value of the restriction field of the record and permission of this visitor
$restriction_value = opac_record_restriction_value($base, $mfn);
$record_restricted = opac_record_is_restricted($restriction_value);
$permission = opac_check_restriction($restriction_value);

// 3. Applies the decision
if ($permission === 'hidden') {
    $response['error'] = $msgstr["front_restricted_record_hidden"] ?? "Registro não encontrado.";
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($response);
    exit;
}



if ($permission === 'auth_message') {
    $response['error'] = $msgstr["front_restricted_record_auth_title"] ?? "Registro Restrito";
    $response['recordHtml'] = render_template('partials/record/restricted.php', [], true);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($response);
    exit;
}

// ==================================================================
// END: RESTRICTION CHECK
// ==================================================================

try {
    // 1. Display formats of the database and the one to show
    $formats = opac_record_formats($db_path, $base, $lang);
    $response['availableFormats'] = $formats['formats'];
    $active_format = opac_record_active_format($formats, $requested_format, $base);
    $response['activeFormat'] = $active_format; // the format shown (buttons of the modal and of the permalink)

    // 2. Content of the record in that format
    $record = opac_record_content($base, $mfn, $active_format, $lang);
    $response['error'] = $record['error'];
    $response['recordHtml'] = render_template('partials/record/content.php', ['content' => $record['content'], 'xml' => $record['xml']], true);

    // 3. Action buttons (plugins can change them with the opac_record_toolbar hook)
    $botoes_nativos = render_template('partials/record/toolbar.php', ['buttons' => opac_record_toolbar_data($db_path, $base, $lang, $mfn)], true);

    if (function_exists('abcd_run_hook')) {
        $response['actionButtonsHtml'] = abcd_run_hook('opac_record_toolbar', $botoes_nativos);
    } else {
        $response['actionButtonsHtml'] = $botoes_nativos;
    }

} catch (Exception $e) {
    $response['error'] = "Erro interno no servidor: " . $e->getMessage();
}

// --- LOG FINAL ANTES DA SAÍDA JSON ---
//error_log("get_record_details: Response FINAL ANTES de enviar: " . print_r($response, true));
// ------------------------------------

// --- Saída JSON ---
header('Content-Type: application/json; charset=UTF-8');
// --- INÍCIO: GRAVAÇÃO EM CACHE ---

// Converte o array de resposta em JSON
$json_response = json_encode($response);

// Not cached: errors ("Restricted access", "Record not found") and restricted
// records, which this visitor may see but others may not
if (!isset($response['error']) && !$record_restricted) {
    // Usa a mesma $cache_key definida no topo do script
    opac_cache_set($cache_key, $json_response);
    //error_log("get_record_details: SUCESSO. Gravando no cache com a chave: $cache_key");
}

// Envia o JSON para o usuário
echo $json_response;

// --- FIM: GRAVAÇÃO EM CACHE ---
exit;
