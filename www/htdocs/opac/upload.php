<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/upload.php
 *  Purpose:  Sends an image of opac_conf/uploads/ of the databases folder of
 *            the visitor (logo, icon, slides). See functions/uploads.php.
 *            upload.php?f=opac_logo.png&v=<version>[&ctx=...][&base=...]
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-25 rogercgui Created
 * -------------------------------------------------------------------------
 */

// Blank lines printed by the included files would come before the image
ob_start();
$opac_session_optional = true; // no new session for a visitor without one
$opac_public_file = true;      // also without base or ctx in strict mode (login page)
include("../central/config_opac.php");
include_once("functions/uploads.php");
// Other requests of the visitor do not wait for this one
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

opac_upload_send((string) (is_string($_GET['f'] ?? null) ? $_GET['f'] : ''), (string) (is_string($_GET['v'] ?? null) ? $_GET['v'] : ''), $db_path);
