<?php
/**************** Modifications ****************

2022-03-23 rogercgui change the folder /par to the variable $actparfolder
2026-12-01 rogercgui PresentarRegistrosSelected() and ShowSelection() moved to functions/selection.php
                    and templates/default/partials/selection/* (OPAC themes, part 5)


***********************************************/

function DeterminarReservasActivas($db_path,$base,$lang,$msgstr,$Ctrl){
global $arrHttp,$xWxis, $actparfolder;
	$data="";
	$Disp_format="rsvr.pft";
	$Pft=$db_path."reserve/pfts/".$lang."/".$Disp_format;
	if (!file_exists($Pft)){
		echo $msgerr= $Disp_format. " ** ".$msgstr["missing"];
		die;
	}
	$Pft=urlencode("v15`$$$`V20`$$$`V10, `$$$`V30,`$$$`V40,`$$$`V1".'`$$$`f(mfn,1,0)`$$$`,@'.$Pft);
//v15: Base de datos
//v20: Número de control
//v10: Código de usuario
//v30: Fecha de reserva
//v40: Esperar hasta
//v1:  Situacion
	$Expresion="(ST_0 or ST_3) and CN_".$base."_".$Ctrl;
	$ec="";
	$Sort="";
//$Sort="v30";

//if (isset($arrHttp["user"])) $Expresion.=" and CU_".$arrHttp["user"];
//echo $Expresion." ";
//echo "<a href=\"javascript:Eliminar('$Expresion')\">eliminar</a>";
	$Expresion=urlencode($Expresion);
	$query = "&base=reserve&cipar=".abcd_par_path("reserve")."&Expresion=$Expresion&Opcion=buscar&Formato=".$Pft;
	if ($Sort==""){
		$IsisScript=$xWxis."opac/buscar.xis";
	}else{
		$query.='&sortkey='.urlencode($Sort);
		$IsisScript=$xWxis."opac/sort.xis";
	}
	$contenido=wxisLlamar("reserve",$query,$IsisScript);
	//foreach ($contenido as $value) "echo $value<br>";
    return $contenido;
}

/**
 * One selected record (kept for compatibility, see opac_selection_record()).
 * Returns [HTML of the record, 'NO' when it cannot be reserved, control number].
 */
function PresentarRegistrosSelected($base,$db_path,$Lista_Mfn){
	$record=opac_selection_record($base,$db_path,$Lista_Mfn);
	$output=render_template('partials/selection/record.php',['content'=>$record['content'],'cannot_reserve'=>$record['cannot_reserve']],true);
	return array($output,$record['cannot_reserve']?'NO':'',$record['control_number']);
}

/**
 * Prints the selected records of the ABCD cookie ($_REQUEST["cookie"]).
 */
function ShowSelection() {
	render_template('partials/selection/records.php', opac_selection_data($_REQUEST["cookie"]));
}
?>
