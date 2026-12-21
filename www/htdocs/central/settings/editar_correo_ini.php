<?php
/* Modifications
2021-01-05 guilda Added $msgstr["regresar"]
2026-12-21 rogercgui Rewritten: CENTRAL_ALL, stops without session, form sent by
                     POST only from this server, only the known keys are
                     written, the password is not shown (empty field keeps it),
                     SECURE and CC. correo.ini of the databases folder is the
                     e-mail of the circulation (circulation/inc_mail.php).
2026-12-21 rogercgui RESERVE_NOTICE: e-mail the reader when a reserve is assigned.
*/
session_start();
include_once("../circulation/inc_access.php");
if (!isset($_SESSION["permiso"]["CENTRAL_ALL"])) {
	circ_access_denied();
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
include ("../config.php");
$lang=$_SESSION["lang"];
include("../lang/admin.php");
include("../lang/soporte.php");
include("../lang/dbadmin.php");
include("../lang/opac.php");

$ini_file=$db_path."correo.ini";
$ini_vars=array("HOST","PORT","SECURE","USERNAME","PASSWORD","FROM","FROMNAME","SUBJECT","TEST","CC","PHPMAILER","RESERVE_NOTICE");

function CorreoIniRead($file){
	$ini=array();
	if (!is_file($file)) return $ini;
	foreach (file($file, FILE_IGNORE_NEW_LINES) as $line){
		$line=trim($line);
		if ($line=="" or strpos($line,"=")===false) continue;
		$x=explode("=",$line,2);
		$ini[trim($x[0])]=trim($x[1]);
	}
	return $ini;
}

$ini=CorreoIniRead($ini_file);
$saved=false;
if (($_SERVER["REQUEST_METHOD"] ?? "")=="POST" and isset($_POST["Opcion"]) and $_POST["Opcion"]=="actualizar"){
	if (!circ_request_from_site()) circ_access_forbidden("Request refused: it did not come from an ABCD page.");
	$new=array();
	foreach ($ini_vars as $key){
		$value=trim(str_replace(array("\r","\n"),"",(string)($_POST["ini_".$key] ?? "")));
		if ($key=="PASSWORD"){
			// Empty field keeps the saved password, unless "remove" is checked
			if ($value=="" and empty($_POST["clear_password"])) $value=$ini["PASSWORD"] ?? "";
		}
		if ($key=="SECURE" and !in_array($value,array("ssl","tls","none"),true)) $value="ssl";
		if ($key=="PHPMAILER" and !in_array($value,array("phpmailer","php"),true)) $value="phpmailer";
		if ($key=="PORT" and $value!="" and !ctype_digit($value)) $value="";
		if ($key=="RESERVE_NOTICE" and $value!="N") $value="Y";
		$new[$key]=$value;
	}
	$out="";
	foreach ($new as $key=>$value) $out.=$key."=".$value."\n";
	$saved=file_put_contents($ini_file,$out)!==false;
	$ini=CorreoIniRead($ini_file);
}

function correo_h($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }

include("../common/header.php");
?>
<body>
<?php include("../common/institutional_info.php"); ?>

<div class="sectionInfo">
	<div class="breadcrumb"><?php echo $msgstr["set_mail"]." (correo.ini)"?></div>
	<div class="actions">
<?php
	$inc_backtourl="conf_abcd.php";
	include "../common/inc_back.php";
?>
	</div>
	<div class="spacer">&#160;</div>
</div>
<?php
$ayuda = "//abcdwiki.net";
include "../common/inc_div-helper.php";
?>
<div class="middle">
	<div class="formContent">
<?php
if ($saved) echo "<h4 class=\"alert\">".$msgstr["updated"]."</h4>";
if (!empty($ini["TEST"])) echo "<p class=\"alert\">".correo_h(str_replace("{email}",$ini["TEST"],$msgstr["cfg_mail_test_mode"] ?? "TEST: {email}"))."</p>";
?>
<form name="maintenance" method="post" action="editar_correo_ini.php" autocomplete="off">
<input type="hidden" name="Opcion" value="actualizar">
<table cellspacing="5" align="center">
<?php
foreach ($ini_vars as $key){
	$value=$ini[$key] ?? "";
	echo "<tr><td><label for=\"ini_$key\">$key</label></td><td>";
	switch ($key){
		case "PASSWORD":
			echo "<input type=\"password\" id=\"ini_$key\" name=\"ini_$key\" size=\"40\" value=\"\" autocomplete=\"new-password\">";
			if ($value!=""){
				echo " <small>".correo_h($msgstr["cfg_mail_password_kept"] ?? "")."</small>";
				echo "<br><label><input type=\"checkbox\" name=\"clear_password\" value=\"1\"> ".correo_h($msgstr["cfg_mail_password_clear"] ?? "")."</label>";
			}
			break;
		case "SECURE":
			if ($value=="") $value="ssl";
			echo "<select id=\"ini_$key\" name=\"ini_$key\">";
			foreach (array("ssl"=>"SSL/TLS","tls"=>"STARTTLS","none"=>($msgstr["cfg_mail_secure_none"] ?? "none")) as $opt=>$label){
				echo "<option value=\"$opt\"".($value==$opt ? " selected" : "").">".correo_h($label)."</option>";
			}
			echo "</select> <small>".correo_h($msgstr["cfg_mail_secure_help"] ?? "")."</small>";
			break;
		case "PHPMAILER":
			if ($value=="") $value="phpmailer";
			echo "<label><input type=\"radio\" name=\"ini_$key\" value=\"phpmailer\"".($value=="phpmailer" ? " checked" : "")."> SMTP (PHPMailer)</label> &nbsp; ";
			echo "<label><input type=\"radio\" name=\"ini_$key\" value=\"php\"".($value=="php" ? " checked" : "")."> mail() (PHP)</label>";
			break;
		case "RESERVE_NOTICE":
			// Notice e-mail when a reserve is assigned (circulation/inc_reserve.php circ_reserve_notice)
			if ($value=="") $value="Y";
			echo "<label><input type=\"radio\" name=\"ini_$key\" value=\"Y\"".($value=="Y" ? " checked" : "")."> Y</label> &nbsp; ";
			echo "<label><input type=\"radio\" name=\"ini_$key\" value=\"N\"".($value=="N" ? " checked" : "")."> N</label>";
			echo " <small>".correo_h($msgstr["cfg_mail_reserve_notice"] ?? "")."</small>";
			break;
		default:
			echo "<input type=\"text\" id=\"ini_$key\" name=\"ini_$key\" size=\"60\" value=\"".correo_h($value)."\">";
			if ($key=="USERNAME") echo " <small>".correo_h($msgstr["cfg_mail_username_help"] ?? "")."</small>";
	}
	echo "</td></tr>\n";
}
?>
<tr><td></td><td><input type="submit" class="bt bt-green" value="<?php echo correo_h($msgstr["update"])?>"></td></tr>
</table>
</form>
	</div>
</div>
<?php include("../common/footer.php");?>
