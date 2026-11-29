<?php

/**
 * -------------------------------------------------------------------------\
 * ABCD - Automação de Bibliotecas e Centros de Documentação
 * https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------\
 * Script:   www/htdocs/opac/logout.php
 * Purpose:  Logout page for OPAC users
 * Author:   Roger C. Guilherme
 *
 * Changelog:
 * -----------------------------------------------------------------------
 * 2025-10-22 rogercgui Initial version
 * 2026-11-29 rogercgui Logout clears only OPAC user data (session is shared with Central)
 * -------------------------------------------------------------------------
 */


// --- 1. Start configuration and session ---
include("../central/config_opac.php");

// SUBSTITUÍDO: session_start() por include_once("functions.php")
// Isso garante que iniciamos a sessão com o nome correto (OPAC_SESSION_ID)
include_once("functions.php");

// --- 2. Clears the OPAC user data only ---
// The PHP session is shared with ABCD Central (config_opac.php starts it),
// so destroying it here also logged the librarian out of Central.
// $opac_session_keys comes from functions.php.
foreach ($opac_session_keys as $key) {
    unset($_SESSION[$key]);
}
unset($_SESSION['OPAC_LAST_ACTIVITY']);

// --- 4. Redirects to the home page ---
$lang = isset($_REQUEST['lang']) ? $_REQUEST['lang'] : "pt";
$url = "index.php?lang=" . $lang;

if (isset($_REQUEST['ctx']) && !empty($_REQUEST['ctx'])) {
    $url .= "&ctx=" . $_REQUEST['ctx'];
}

header("Location: " . $url);
exit();
