<?php
/**************** Modifications ****************
2022-03-23 rogercgui change the folder /par to the variable $actparfolder
2026-12-01 rogercgui HTML moved to the theme (views/export_word.php), records
                     read by functions/send.php (OPAC themes, part 6c)
***********************************************/

$mostrar_menu="N";
include("../../central/config_opac.php");

$desde=1;
$count="";

include $Web_Dir.'functions.php';

if (isset($_REQUEST["sendto"]) and trim($_REQUEST["sendto"])!="")
	$_REQUEST["cookie"]=$_REQUEST["sendto"] ;

include("../includes/leer_bases.php");

$filename="abcdOpac_word.doc";
header("Content-type: application/vnd.ms-word");
header("Content-Disposition: attachment;Filename=".rand().".doc");
header("Pragma: no-cache");
header("Expires: 0");

// Selected records by database, printed by the theme (views/export_word.php)
render_template('views/export_word.php', [
	'charset' => $meta_encoding,
	'groups'  => opac_send_groups($_REQUEST["cookie"]),
]);
