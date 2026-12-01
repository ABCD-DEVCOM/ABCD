<?php

/**
 * -------------------------------------------------------------------------
 * ABCD - Automação de Bibliotecas e Centros de Documentação
 * https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 * Script:   www/htdocs/opac/login.php
 * Purpose:  Login page for OPAC users
 * Author:   Roger C. Guilherme
 *
 * Changelog:
 * -----------------------------------------------------------------------
 * 2025-10-22 rogercgui Initial version
 * 2025-10-22 rogercgui Final review and testing
 * 2026-12-01 rogercgui HTML moved to the theme (views/login.php)
 * -------------------------------------------------------------------------
 */

// 1. Carrega configuração e contexto
include realpath(__DIR__ . '/../central/config_opac.php');

include("../$app_path/common/get_post.php");
foreach ($arrHttp as $var => $value)

	if (isset($_SESSION["lang"])) {
		$arrHttp["lang"] = $_SESSION["lang"];
	} else {
		$arrHttp["lang"] = $lang;
		$_SESSION["lang"] = $lang;
	}
include("../$app_path/lang/opac.php");
include("../$app_path/lang/lang.php");

// Recupera o contexto atual para garantir que o formulário o envie
$actual_context = isset($_REQUEST['ctx']) ? $_REQUEST['ctx'] : (isset($_SESSION['current_ctx_name']) ? $_SESSION['current_ctx_name'] : '');

// Login error of the last attempt (dologin.php), shown once
$login_error = isset($_SESSION['login_error']) ? $_SESSION['login_error'] : null;
unset($_SESSION['login_error']);

include("head-my.php");

render_template('views/login.php', [
	'context'      => $actual_context,
	'request_lang' => isset($_REQUEST["lang"]) ? $_REQUEST["lang"] : null,
	'redirect_url' => isset($_REQUEST["RedirectUrl"]) ? $_REQUEST["RedirectUrl"] : null,
	'login_error'  => $login_error,
]);

include get_template_file("views/footer.php");
