<?php
/**************** Modifications ****************

2022-03-23 rogercgui change the folder /par to the variable $actparfolder
2026-12-04 rogercgui Selection read with opac_selection_items(): only OPAC databases and records the visitor may see


***********************************************/

$mostrar_menu="N";
include("../../central/config_opac.php");

//foreach ($_REQUEST as $key=>$value) echo "$key=$value<br>";//die;

session_start(); 
$desde=1;
$count="";

include $Web_Dir.'functions.php';

if (isset($_REQUEST["sendto"]) and trim($_REQUEST["sendto"])!="")
	$_REQUEST["cookie"]=$_REQUEST["sendto"] ;
$list=explode("|",$_REQUEST["cookie"]);
$seleccion=array();
$primeravez="S";


$filename="abcdOpac.iso";
header('Content-Type: text/text; charset=".$meta_encoding."');
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("content-disposition: attachment;filename=$filename");
$ix=0;
$contador=0;
$control_entrada=0;
// Only databases of the OPAC and records the visitor may see (functions/selection.php)
$seleccion = opac_selection_items((string) $_REQUEST["cookie"]);

foreach ($seleccion as $base=>$value){
	
	$base = basename($base);
	$lista_mfn="";
	foreach ($value as $mfn){
		if ($lista_mfn=="")
			$lista_mfn="'$mfn'";
		else
			$lista_mfn.="/,'$mfn'";
	}
	//$lista_mfn.="/,";
	$query = "&base=".$base."&cipar=".abcd_par_path($base)."&Seleccionados=$lista_mfn&Opcion=seleccionados&lang=".$lang;
	//echo $query;//die;
	$resultado=wxisLlamar($base,$query,$xWxis."opac/export_txt.xis");

	foreach($resultado as $value)  {
		$value=trim($value);
		echo str_replace('&','&amp;',$value."\n");
	}
	//echo "</record>\n";
}

?>


