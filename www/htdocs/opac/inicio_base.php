<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/inicio_base.php
 *  Purpose:  Entry point for OPAC with home page configuration
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2022-03-23 rogercgui change the folder /par to the variable $actparfolder
 *  2026-12-01 rogercgui HTML moved to the theme (views/base_home.php) (OPAC themes, part 6c)
 *  2026-12-03 rogercgui Home page read from opac_conf/<lang>/<base>_home.info (the "home" parameter is no longer used)
 * -------------------------------------------------------------------------
 */


$inicio_base = "Y";

include("head.php");

// Home page of the database (<base>_home.info), shown by the theme (views/base_home.php)
render_template('views/base_home.php', ['home' => opac_base_home_data($_REQUEST["base"] ?? null)]);

include get_template_file("views/footer.php");
