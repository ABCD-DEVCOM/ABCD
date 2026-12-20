<?php
session_start();
include_once("inc_access.php");
circ_access(array("CIRC_LOAN"));
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ; exit;
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
include("../config.php");
$lang=$_SESSION["lang"];

include("../lang/prestamo.php");
//foreach ($arrHttp as $var=>$value) echo "$var=$value<br>";
// se leen los prestamos pendientes para obtener el número del usuario
	$formato_obj=$db_path."trans/pfts/".$_SESSION["lang"]."/loans_display.pft";
    if (!isset($formato_obj)) $formato_obj=$db_path."trans/pfts/".$lang_db."/loans_display.pft";
   	$query = "&Expresion=TR_P_".$arrHttp["inventory"]."&base=trans&cipar=" . abcd_par_path("trans") . "&Pft=v20";
	$IsisScript=$xWxis."cipres_usuario.xis";
	include("../common/wxis_llamar.php");
	$prestamos=array();
	$inicio="S";
	$usuario="";
	foreach ($contenido as $linea){

		if ($inicio=="S"){
			$usuario=trim($linea);
			$inicio="N";
			break;
		}
	}
	if ($usuario!=""){
		header("Location: panel_loans.php?base=users&usuario=".$usuario."&inventory_out=".$arrHttp["inventory"]);
	}else{
		header("Location: loan_return_reserve.php?base=users&error=S&inventory=".$arrHttp["inventory"]);
	}
?>