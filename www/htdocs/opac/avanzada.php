<?php
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
// Para presentar el diccionario de terminos consolidado

include("../central/config_opac.php");
$indice_alfa="n";
$mostrar_libre="N";
include("head.php");



// Title of the advanced search, shown by the theme (views/advanced.php)
if (isset($_REQUEST["modo"]) and $_REQUEST["modo"]=="integrado")
	if (isset($_REQUEST["base"])) unset($_REQUEST["base"]);

$base = (isset($_REQUEST["base"]) and $_REQUEST["base"] != "") ? $_REQUEST["base"] : "";
if (isset($_REQUEST["coleccion"]) and $_REQUEST["coleccion"] != "") {
	$_REQUEST["coleccion"] = urldecode($_REQUEST["coleccion"]);
}

render_template('views/advanced.php', opac_advanced_title($base, $_REQUEST["coleccion"] ?? null));

include get_template_file("views/footer.php");
