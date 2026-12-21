<?php
/**
 * @program:   ABCD - ABCD-Central - http://reddes.bvsaude.org/projects/abcd
 * @copyright:  Copyright (C) 2009 BIREME/PAHO/WHO - VLIR/UOS
 * @file:      reserve_mail.php
 * @desc:      Envía correos del sistema de reservas
 * @author:    Guilda Ascencio
 * @since:     20091203
 * @version:   1.0
 *
 * == BEGIN LICENSE ==
 *
 *    This program is free software: you can redistribute it and/or modify
 *    it under the terms of the GNU Lesser General Public License as
 *    published by the Free Software Foundation, either version 3 of the
 *    License, or (at your option) any later version.
 *
 *    This program is distributed in the hope that it will be useful,
 *    but WITHOUT ANY WARRANTY; without even the implied warranty of
 *    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *    GNU Lesser General Public License for more details.
 *
 *    You should have received a copy of the GNU Lesser General Public License
 *    along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 * == END LICENSE ==
*/
session_start();
include_once("inc_access.php");
circ_access(array(), true);
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ; exit;
}

$debug="";
if (!isset($_SESSION["login"])) die;
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
//foreach ($arrHttp as $var=>$value)  echo "$var=>$value<br>";  //die;
include("../config.php");
$lang=$_SESSION["lang"];
include("../lang/admin.php");
include("../lang/prestamo.php");

$msgstr["from"]="de";
$msgstr["to"]="a";
$msgstr["mail_error"]="Error al enviar el correo";
$msgstr["mail_sent"]="Su solicitud ha sido enviada";

include("inc_mail.php");
$ini=circ_mail_config($db_path);
include("../circulation/calendario_read.php");
include("../circulation/fecha_de_devolucion.php");
include("../circulation/locales_read.php");

function LlamarWxis($IsisScript,$query){global $db_path,$Wxis,$wxisUrl,$xWxis;
	include("../common/wxis_llamar.php");
	return $contenido;}

function MostrarRegistroCatalografico($dbname,$CN){
global $msgstr,$arrHttp,$db_path,$xWxis,$tagisis,$Wxis,$wxisUrl,$lang_db;
	$pref_cn="";
	$archivo=$db_path.$dbname."/loans/".$_SESSION["lang"]."/loans_conf.tab";
	if (!file_exists($archivo)) $archivo=$db_path.$dbname."/loans/".$lang_db."/loans_conf.tab";
	$fp=file_exists($archivo);
	if ($fp){
		$fp=file($archivo);
		foreach ($fp as $value){
			$t=explode(" ",trim($value));
			if ($t[0]=="NC")
				$pref_cn=$t[1];
		}
	}
	if ($pref_cn=="") $pref_cn="CN_";
	$Expresion=$pref_cn.$CN;
	$formato_obj=$db_path.$dbname."/loans/".$_SESSION["lang"]."/loans_display.pft";
	if (!file_exists($formato_obj)) $formato_obj=$db_path.$dbname."/loans/".$lang_db."/loans_display.pft";
	$arrHttp["count"]="";
	$Formato=$formato_obj;
	$IsisScript=$xWxis."buscar_ingreso.xis";
	$query = "&base=$dbname&cipar=" . abcd_par_path($dbname) . "&Expresion=".$Expresion."&Formato=$formato_obj";
	include("../common/wxis_llamar.php");
	$salida="";
	foreach ($contenido as $value){
		if (substr($value,0,8)!="[TOTAL:]" and substr($value,0,6)!="[MFN:]" and trim($value)!="")
			$salida.=$value;
	}

	return $salida;
}

function CircSendMail($to,$name,$body,$ini,$subject){
global $msgstr;
	echo "<p><font face=arial>".$msgstr["from"].": ".circ_h($ini["FROM"]??"").". ".circ_h($ini["FROMNAME"]??"");
	echo "<br>".$msgstr["to"].": ".circ_h($to);
	if (!empty($ini["CC"]))
		echo "<br>CC: ".circ_h($ini["CC"]);
	$result=circ_mail_send($ini,$to,$name,$body,$subject);
	if (!$result["ok"]) {
		echo "<BR> ".$msgstr["mail_error"].": ".circ_h($result["error"]);
		return "N";
	}
	echo "<br><STRONG> ".$msgstr["mail_sent"]."</strong>";
	return "Y";
}



switch ($arrHttp["code"]){
	case "assigned":		$Disp_format="reserve_assigned.pft";
		$Pft=$db_path."reserve/pfts/".$_SESSION["lang"]."/".$Disp_format;
		if (!file_exists($Pft)){
			$Pft=$db_path."reserve/pfts/".$lang_db."/".$Disp_format;
		}
		$fecha_inicio=date("Ymd");

		$config_date_format="DD/MM/YY";
        $fdev=FechaDevolucion(2,"D",$fecha_inicio);
        break;

}


if (!file_exists($Pft)){
	echo $Disp_format. " ** ".$msgstr["falta"];
	die;
}
$Pft="v15`$$$`V20`$$$`V10, `$$$`V30,`$$$`V40,`$$$`V1".'`$$$`f(mfn,1,0)`$$$`,@'.$Pft;
//v15: Base de datos
//v20: Número de control
//v30: Fecha de reserva
//v40: Esperar hasta
//v1:  Situacion
//Se calcula la fecha de vigencia de la reserva (2 días)
$ValorCapturado ="d1d60d40<1 0>3</1>";
$ValorCapturado.="<60 0>$fecha_inicio</60><40 0>$fdev</40>";
$ValorCapturado=urlencode($ValorCapturado);
$query="&base=reserve&cipar=" . abcd_par_path("reserve") . "&ValorCapturado=$ValorCapturado&Opcion=actualizar&Mfn=".$arrHttp["Mfn"]."&login=".$_SESSION["login"];
$IsisScript=$xWxis."actualizar.xis";
$contenido=LlamarWxis($IsisScript,$query);
//foreach($contenido as $value) echo "$value<br>";

$query = "&base=reserve&cipar=" . abcd_par_path("reserve") . "&from=".$arrHttp["Mfn"]."&to=".$arrHttp["Mfn"]."&Pft=".$Pft;
$IsisScript=$xWxis."leer_mfnrange.xis";
$contenido=LlamarWxis($IsisScript,$query);
//foreach($contenido as $value) echo "$value<br>";
$key_comp="";
$value=implode("\n",$contenido);
$v=explode('$$$',$value);
//SE LEEN LA BASE DE DATOS Y EL NÚMERO DE CONTROL PARA UBICAR EL TÍTULO Y DETERMINAR LOS EJEMPLARES DISPONIBLES
$bd=$v[0];
$Control_no=$v[1];
$Mfn=$v[6];
$body=$v[7];

$ix=strpos($body,"#TO:");
if ($ix===false){	echo $msgstr["mail_to"].": **".$msgstr["missing_dp"];
	die;}
$b1=substr($body,0,$ix);
$ix1=strpos($body,'#',$ix+1);
$mailto=substr($body,$ix,$ix1-$ix);
$body=$b1.substr($body,$ix1+1);
$ix1=strpos($mailto,":");
$mailto=substr($mailto,$ix1+1);

$ix=strpos($body,"#FROM:");
if ($ix===false){
	echo $msgstr["mail_from"].": ".$msgstr["missing_dp"];
	die;
}
$b1=substr($body,0,$ix);
$ix1=strpos($body,'#',$ix+1);
$mail_from=substr($body,$ix,$ix1-$ix);
$body=$b1.substr($body,$ix1+1);
$ix1=strpos($mail_from,":");
$mail_from=substr($mail_from,$ix1+1);

$ix=strpos($body,"#SUBJECT:");
if ($ix===false){
	echo $msgstr["mail_subject"].": ".$msgstr["missing_dp"];
	die;
}
$b1=substr($body,0,$ix);
$ix1=strpos($body,'#',$ix+1);
$emailSubject=substr($body,$ix,$ix1-$ix);
$body=$b1.substr($body,$ix1+1);
$ix1=strpos($emailSubject,":");
$emailSubject=substr($emailSubject,$ix1+1);
$Referencia=MostrarRegistroCatalografico($v[0],$v[1]);
$body=str_replace("#REFER#",$Referencia,$body);


if (!empty($ini["TEST"])){
	$to=$ini["TEST"];
}else{
	$to=$mailto;
}

echo "Para: ".circ_h($to)."<br>";
if (!empty($ini["CC"]))
	echo "cc:".circ_h($ini["CC"])."<p>";
echo "<br>".$body."<p>";

$name="Usuario Web";
// Subject of the format (#SUBJECT:...#); SUBJECT of correo.ini when empty
$subject=trim($emailSubject)!="" ? trim($emailSubject) : null;
$mail_sent=CircSendMail($to,$name,$body,$ini,$subject);
flush();
ob_flush();

?>

