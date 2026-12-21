<?php
set_time_limit(0);
session_start();
include_once("inc_access.php");
circ_access(array(), true);
?>
<html>
    <title>Envío de Correos</title>
	<style>
		body{			font-family:arial;
			font-size:12px;		}
	</style>
    <head>

    </head>
<body>
<?php

//error_reporting(0);

include("../common/get_post.php");
include ("../config.php");
$lang=$_SESSION["lang"];
include("../lang/reports.php");
include("../lang/prestamo.php");
echo "<h3>".$msgstr["mail_sent_date"]."  ".date("d-m-y h:m")."</h3><p>";
include("inc_mail.php");


function LlamarWxis($query,$IsisScript){global $xWxis,$Wxis,$db_path,$wxisUrl;
	include("../common/wxis_llamar.php");
	return($contenido);}

function CircSendMail($to,$name,$body,$ini,$cuenta,$desde){
global $enviados,$msgstr;
	$body=$name."<p>".$body;
	echo "<p><font face=arial size=1>".$msgstr["from"].": ".circ_h($ini["FROM"]??"").". ".circ_h($ini["FROMNAME"]??"");
	echo "<br>".$msgstr["to"].": ".circ_h($to." ".$name);
	$secuencia=$cuenta+$desde;
	$result=circ_mail_send($ini,$to,$name,$body);
	if (!$result["ok"]) {
		echo "<BR>($secuencia) ".$msgstr["mail_error"].": ".circ_h($result["error"]);
	} else {
		echo "<br><STRONG>($secuencia) ".$msgstr["mail_sent"]."</strong>";
		$enviados=$enviados+1;
	}
}

//////////////////////////////////////////////////////////////////////////////////////////
$ini_file=isset($_REQUEST["ini"]) ? $_REQUEST["ini"] : "correo.ini";
$ini=circ_mail_config($db_path,$ini_file);
if (count($ini)==0){
	echo $msgstr["notfound"]."; ".circ_h($ini_file);
	die;
}
$subject_default=isset($ini["SUBJECT"]) ? $ini["SUBJECT"] : "";
$ex=explode('|',$_REQUEST["contactos"]);
$IsisScript=$xWxis."leer_mfnrange.xis";
$Expresion="";
$icuenta=0;
$desde=0;
$enviados=0;
if (!isset($_REQUEST["desde"]))  $_REQUEST["desde"]=1;
if (!isset($_REQUEST["count"]))  $_REQUEST["count"]=count($ex);
if (trim($_REQUEST["desde"])=="") $_REQUEST["desde"]=1;
if (trim($_REQUEST["count"])=="")  $_REQUEST["count"]=count($ex);
foreach ($ex as $Mfn){
	$Mfn=trim($Mfn);
	if ($Mfn!=""){		if (isset($_REQUEST["desde"])){			$desde=$desde+1;			if ($desde<$_REQUEST["desde"]) continue;
		}
		if (isset($_REQUEST["pft"])){			$Formato=$_REQUEST["pft"];		}else{			$Formato=$db_path."trans/pfts/".$_SESSION["lang"]."/mail_dev";		}		$icuenta=$icuenta+1;
		if ($icuenta>$_REQUEST["count"] and $_REQUEST["count"]!=0) break;
		if (isset($_REQUEST["base"])) {			$base=$_REQUEST["base"];		}else{			$base="trans";		}
        $query = "&base=$base&cipar=" . abcd_par_path($base) . "&from=$Mfn$&to=$Mfn&Formato=$Formato";
		$correo=LlamarWxis($query,$IsisScript);
		$correo=implode("\n",$correo);
		if (trim($correo)!=""){			$datos=explode('$$$',$correo);
			$c=explode('|',$datos[0]);

			if (isset($c[0])){				if (!empty($ini["TEST"])){
					$to=$ini["TEST"];
				}else{					$to=$c[0];				}

				$body=$datos[1];
				$name=$c[1];
				//echo "<hr>";
				//echo "$to<br>$name<br>$body";
				// HOOK (filter): plugins can change or take over the delivery of this notice
				// (HTML template, SMS/WhatsApp, queue...). A plugin that delivers the message
				// itself sets 'handled' => true (and 'sent' => true on success).
				$mail_data=array(
					'to'      => $to,
					'name'    => $name,
					'body'    => $body,
					'subject' => $subject_default,
					'mfn'     => $Mfn,
					'base'    => $base,
					'pft'     => $Formato,
					'handled' => false,
					'sent'    => false,
				);
				if (function_exists('abcd_run_hook')) $mail_data=abcd_run_hook('circulation_mail_send',$mail_data);
				if (!empty($mail_data['handled'])){
					if (!empty($mail_data['sent'])) $enviados=$enviados+1;
					echo "<p><font face=arial size=1>($icuenta) ".$msgstr["to"].": ".circ_h((string)$mail_data['to'])." (plugin)";
				}else{
				$to=$mail_data['to'];
				$name=$mail_data['name'];
				$body=$mail_data['body'];
				$ini["SUBJECT"]=$mail_data['subject'];
				CircSendMail($to,$name,$body,$ini,$icuenta,$_REQUEST["desde"]-1);
				}
				flush();
    			ob_flush();
			}
		}
	}}
echo "<P>";
$aenviar=count($ex);
$correos_enviados=$enviados;
echo $msgstr["mail_to_send"].": ".$aenviar."<br>";
echo $msgstr["mail_sent"].": ".$enviados."<p>";
$enviados=$_REQUEST["desde"]+$enviados;

/*
if ($enviados<$aenviar){	echo "<form name=continuar method=post action=correos.php>\n";
	echo "Continuar desde: <input type=text name=desde value=$enviados size=4>\n";
	echo " y enviar <input type=text name=count value=".$_REQUEST["count"]." size=5> correos más\n";
	echo "<input type=hidden name=contactos value=".$_REQUEST["contactos"].">\n";
	echo "&nbsp;<input type=submit value='continuar'>";
	echo "</form>";
}
*/
?>

</body>
</html>
<script>
alert("<?php echo $correos_enviados." ".$msgstr["mail_sent"]?>")
</script>
