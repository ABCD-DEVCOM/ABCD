<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   functions.php
 *  Purpose:  Centralized functions for OPAC, including session management and CAPTCHA validation
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2023-05-07 rogercgui Creation of this script to automatically read functions inserted 
 *                    into the Opac system. To create a new function, create a PHP script 
 *                    with a function and save it in the /inc/ directory.
 *  2025-10-06 rogercgui Added Cloudflare Turnstile CAPTCHA validation function
 *  2025-11-18 rogercgui Added session management with inactivity timeout
 * -------------------------------------------------------------------------
 */


// Sets the inactivity time to 20 minutes (1200 seconds)
$session_timeout = 1200;

// Only executes settings if the session is NOT yet active
if (session_status() !== PHP_SESSION_ACTIVE) {

    // Unique name of the OPAC session
    session_name("OPAC_SESSION_ID");

    // Settings that can only be changed before the session starts
    ini_set('session.gc_maxlifetime', $session_timeout);
    session_set_cookie_params($session_timeout);

    // Start the session.
    if (!headers_sent()) {
        session_start();
    }
}

// The PHP session is shared with ABCD Central (config_opac.php starts it
// before session_name() above can take effect), so on timeout only the OPAC
// user data is removed. Destroying the whole session here logged the
// librarian out of Central when returning from the OPAC.
// OPAC_LAST_ACTIVITY is OPAC-only: Central does not update it.
$opac_session_keys = ['user_id', 'user_name', 'user_photo', 'user_type', 'captcha_validated'];

if (isset($_SESSION['OPAC_LAST_ACTIVITY'])) {

    // Checks whether the inactivity time has passed $session_timeout
    if ((time() - $_SESSION['OPAC_LAST_ACTIVITY']) > $session_timeout) {
        // Logs out the OPAC user (visitor again), keeping Central data intact
        foreach ($opac_session_keys as $key) {
            unset($_SESSION[$key]);
        }
    }
}

// Updates the OPAC 'last activity' timestamp to the CURRENT time.
// This happens on EVERY page load, resetting the timer.
$_SESSION['OPAC_LAST_ACTIVITY'] = time();

foreach (glob($Web_Dir."classes/*.php") as $filename) {
    include $filename;
}

spl_autoload_register(function ($className) {
    $className = str_replace('\\', '/', $className);
    require_once $Web_Dir. '/classes/' . $className . '.php';
});

foreach (glob($Web_Dir."includes/*.php") as $filename) {
    include $filename;
}

foreach (glob($Web_Dir."functions/*.php") as $filename) {
    include $filename;
}


/**
 * Validates the response from Cloudflare Turnstile.
 *
 * @param string $secretKey A chave secreta do Cloudflare.
 * @return bool Retorna true se a validação for bem-sucedida, false caso contrário.
 */
function validarCaptchaCloudflare($secretKey)
{
    // A validação AJAX sempre chega via POST, então checamos e lemos de $_POST.
    if (!isset($_POST['cf-turnstile-response'])) {
        return false;
    }

    $token = $_POST['cf-turnstile-response'];
    $ip = $_SERVER['REMOTE_ADDR'];

    $postData = [
        'secret' => $secretKey,
        'response' => $token,
        'remoteip' => $ip,
    ];

    $ch = curl_init('https://challenges.cloudflare.com/api/siteverify');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response === false) {
        return false;
    }

    $responseData = json_decode($response, true);

    return isset($responseData['success']) && $responseData['success'] === true;
}

/**
 * Generates an OPAC URL preserving the context (ctx), language (lang) and base (if any).
 * @param string $script Script name (e.g. “index.php”, “buscar_integrada.php”)
 * @param array $params_extra Associative array with additional parameters (e.g. [“inicio” => “S”])
 * @return string Complete URL
 */
function MontarUrlOpac($script = "index.php", $params_extra = array())
{
    global $lang, $actual_context;

    // 1. Recupera valores globais ou do Request
    $current_lang = isset($lang) ? $lang : (isset($_REQUEST['lang']) ? $_REQUEST['lang'] : 'pt');
    $current_ctx  = isset($actual_context) ? $actual_context : (isset($_REQUEST['ctx']) ? $_REQUEST['ctx'] : '');
    $current_base = isset($_REQUEST['base']) ? $_REQUEST['base'] : '';

    // 2. Monta o array de parâmetros base
    $query = array();
    $query['lang'] = $current_lang;

    if ($current_ctx != "") {
        $query['ctx'] = $current_ctx;
    }

    if ($current_base != "") {
        $query['base'] = $current_base;
    }

    // 3. Mescla com os parâmetros extras passados para a função
    // (Os extras têm prioridade e podem sobrescrever os padrões se necessário)
    if (!empty($params_extra)) {
        $query = array_merge($query, $params_extra);
    }

    // 4. Constrói a URL final
    // http_build_query cuida automaticamente do urlencode
    return $script . "?" . http_build_query($query);
}


/**
 * Resolves the file path whilst respecting the theme hierarchy.
 * Enables a gradual migration from the old layout to the /templates/ folder.
 */

// In future, this will be managed via the admin panel or the .def file, but for now we set it here as a global variable.
$active_theme = 'default';


function get_template_file($file_path)
{
    global $active_theme, $Web_Dir;

    // Se nenhum tema foi configurado, assume o 'default'
    $theme = $active_theme ?? 'default';

    // Garante que temos o diretório base do sistema
    $base_dir = $Web_Dir ?? '';

    // 1. Tenta achar o arquivo no Tema Ativo
    $theme_file = "templates/" . $theme . "/" . $file_path;
    if (file_exists($base_dir . $theme_file)) {
        return $base_dir . $theme_file;
    }

    // 2. Tenta achar no Tema Padrão (Fallback)
    $default_file = "templates/default/" . $file_path;
    if (file_exists($base_dir . $default_file)) {
        return $base_dir . $default_file;
    }

    // 3. Fallback Final: Retorna o caminho original antigo absoluto
    // Assim, se o arquivo ainda estiver na raiz, nada quebra.
    return $base_dir . $file_path;
}