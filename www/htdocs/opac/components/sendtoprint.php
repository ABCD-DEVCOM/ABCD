<?php

/**************** Modifications ****************
2022-03-23 rogercgui change the folder /par to the variable $actparfolder
2026-12-01 rogercgui HTML moved to the theme (views/print_selection.php), records
                     read by functions/send.php (OPAC themes, part 6c)
 ***********************************************/
session_start();
$mostrar_menu = "N";
include("../../central/config_opac.php");
header('Content-Type: text/html; charset=' . $meta_encoding);
//foreach ($_REQUEST as $key=>$value) echo "$key=$value<br>";//DIE;

$desde = 1;
$count = "";

include $Web_Dir . 'functions.php';

if (isset($_REQUEST["sendto"]) and trim($_REQUEST["sendto"]) != "")
	$_REQUEST["cookie"] = $_REQUEST["sendto"];

include("../includes/leer_bases.php");

// Selected records by database, printed by the theme (views/print_selection.php)
render_template('views/print_selection.php', [
	'site_title' => $TituloPagina,
	'charset'    => $meta_encoding,
	'groups'     => opac_send_groups($_REQUEST["cookie"]),
	'url'        => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]",
	'date'       => date("d/m/Y H:i"),
]);
