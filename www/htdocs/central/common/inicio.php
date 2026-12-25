<?php
/* Modifications
2021-01-05 guilda Removed login encryption
2021-01-05 LeerRegistro compares the password
2021-04-21 fho4abcd Show a an emergency user name if applicable
2021-04-30 fho4abcd Do not switch language if selection is empty
2021-06-14 fho4abcd Do not set password in $_SESSION + lineends
2021-08-12 fho4abcd Give message if profiles/adm is missing for emergency user
2022-01-19 fho4abcd Set default language if none supplied
2022-07-10 fho4abcd Prepare for .par file in database folder+ no password to llamar_wxis.php
2024-05-19 fho4abcd Added alternative return script. When the standard index.php is forbidden
2024-06-01 fho4abcd Check captcha
2025-02-04 fho4abcd Improve UTF-8 display if no databases is selected
2025-02-21 fho4abcd Make Change Password work, move some functions to inc_login_scripts.php, captcha error returns user
2025-10-14 fho4abcd Regenerate sessionid after login to reduce session fixation attacks
2025-10-15 fho4abcd Improve switch to error page in case of expired/lost session
2026-03-11 fho4abcd Added ip check
2026-03-12 fho4abcd Improved ip check
2026-03-17 fho4abcd IP check shows message (was in function)
2026-10-06 rogercgui Add check session status before starting a new session to avoid warnings in the log file. Fixes a bug where the script was trying to start a new session even if one was already active, causing a warning message to be logged.
2026-12-24 rogercgui Emergency login with LDAP: same check as without LDAP (EsLoginEmergencia); return page known in LoginNLDAP
2026-12-24 rogercgui The session is opened by abcd_session_establish() (inc_login_scripts.php); hooks for login providers and abcd_password_change
*/
global $Permiso, $arrHttp,$valortag,$nombre;
$arrHttp=Array();
if(session_status() === PHP_SESSION_NONE) session_start();
unset( $_SESSION["TOOLBAR_RECORD"]);
include("get_post.php");
//echo "arrHttp_dbpath=". $arrHttp["db_path"]."<BR>";
if (isset($arrHttp["db_path"]))
	$_SESSION["DATABASE_DIR"]=$arrHttp["db_path"];
require_once ("../config.php");
include ("../common/inc_login_scripts.php");

if ($use_ldap=="1") require_once ("ldap.php");


//foreach ($arrHttp as $var=>$value) echo "$var=$value<br>";die;
$valortag = Array();

function CambiarPassword($Mfn,$new_password){
global $xWxis,$Wxis,$db_path,$wxisUrl,$MD5,$actparfolder;
	if (isset($MD5) and $MD5==1 ){
		$new_password=md5($new_password);
	}
	$ValorCapturado="d30<30 0>".$new_password."</30>";
	$ValorCapturado=urlencode($ValorCapturado);
	$IsisScript=$xWxis."actualizar.xis";
  	$query = "&base=acces&cipar=" . abcd_par_path("acces") . "&login=".$_SESSION["login"]."&Mfn=".$Mfn."&Opcion=actualizar&ValorCapturado=".$ValorCapturado;
    include("wxis_llamar.php");
}
function VerificarCaptcha(){
Global $arrHttp,$msgstr,$retorno,$setcaptcha;
	$cap_code="";
	if (isset($_SESSION['6_letters_code']) && $_SESSION['6_letters_code']!=""){
		$cap_code=$_SESSION['6_letters_code'];
	}
	if ($setcaptcha=="N") return;
	// a faked case
	if ($setcaptcha=="Y" && $cap_code=="") {
		abcd_login_refuse("C","captcha");
	}
	$testcaptcha="";
	if ( isset($arrHttp["captcha"])) $testcaptcha=$arrHttp["captcha"];
	if ($testcaptcha=="" || $testcaptcha!=$cap_code){
		abcd_login_refuse("C","captcha");
	}
	return;
}


function LeerRegistroLDAP() {
// la variable $llave permite retornar alguna marca que esté en el formato de salida
// identificada entre $$LLAVE= .....$$

$llave_pft="";
global $llamada, $valortag,$maxmfn,$arrHttp,$OS,$Bases,$xWxis,$Wxis,$Mfn,$db_path,$wxisUrl,$MD5,$actparfolder;
    $ic=-1;
	$tag= "";
	$IsisScript=$xWxis."loginLDAP.xis";


	$query = "&base=acces&cipar=" . abcd_par_path("acces") . "&login=".$arrHttp["login"];
	include("wxis_llamar.php");


	 foreach ($contenido as $linea){

	 	if ($ic==-1){
	    	$ic=1;

	    	$pos=strpos($linea, '##LLAVE=');
	    	if (is_integer($pos)) {
	     		$llave_pft=substr($linea,$pos+8);
	     		$pos=strpos($llave_pft, '##');
	     		$llave_pft=substr($llave_pft,0,$pos);

			}

		}else{
			$linea=trim($linea);
			$pos=strpos($linea, " ");

			if (is_integer($pos)) {
				$tag=trim(substr($linea,0,$pos));
	//
	//El formato ALL envía un <br> al final de cada línea y hay que quitarselo
	//linea

				$linea=rtrim(substr($linea, $pos+2,strlen($linea)-($pos+2)-5));

				if (!isset($valortag[$tag])) $valortag[$tag]=$linea;
			}
		}

	}
	return $llave_pft;

}

function Session($llave)
{
	$res=explode('|',$llave);
	//si el usuario no tiene pass pq es un usuario de ldap
	if(($res[2] ?? "") == ""){
		array_unshift($res,"clave");
	}
	abcd_login_from_acces($res);
}

function VerificarUsuarioLDAP(){
	Global $arrHttp;

	if (abcd_login_by_provider()) return;
	try {
		$login = false;
		$llave=LeerRegistro();
		if($llave != ""){
			Session($llave);
			$login = true;
		} else {
			if(Auth($arrHttp["login"], $arrHttp["password"],false)){
				$llave= LeerRegistroLDAP();
				if($llave != ""){
					Session($llave);
					$login = true;
				}
			}
		}
		if(!$login) abcd_login_emergency();
	} catch (Exception $e) {
		echo $e->getMessage();
		exit;
	}
}

/////
/////   INICIO DEL PROGRAMA
/////


$query="";



//foreach ($arrHttp as $var => $value) echo "$var = $value<br>";

if (isset($arrHttp["newindow"]))
	$_SESSION["newindow"]="Y";
else
	if (!isset($arrHttp["reinicio"])) unset($_SESSION["newindow"]);

if (isset($arrHttp["lang"]) and $arrHttp["lang"]!=""){
	$_SESSION["lang"]=$arrHttp["lang"];
	$lang=$arrHttp["lang"];

}else{
	if (!isset($_SESSION["lang"])) $_SESSION["lang"]=$lang;
}

if (!isset($arrHttp['base'])) {
    include("../common/inc_nodb_lang.php");
}
include("../lang/dbadmin.php");
include("../lang/admin.php");
include("../lang/prestamo.php");
include("../lang/lang.php");
include("../lang/acquisitions.php");

// Change password before other options
if (isset($arrHttp["Opcion"]) and $arrHttp["Opcion"]=="chgpsw" ){
	$user=$arrHttp["login"] ?? "";
	$had_session=isset($_SESSION["permiso"]);
	VerificarUsuario();
	if (!$had_session) abcd_login_complete();
	$new_password=(string)($arrHttp["new_password"] ?? "");
	// A login provider may change the password itself (handled); otherwise it is written in acces
	$change=array("handled"=>false, "ok"=>false, "message"=>"");
	if (function_exists('abcd_run_hook')) {
		$answer=abcd_run_hook('abcd_password_change', $change, $_SESSION["login"], (string)($arrHttp["password"] ?? ""), $new_password);
		if (is_array($answer)) $change=$answer+$change;
	}
	if (empty($change["handled"])) {
		$change["ok"]=isset($arrHttp["Mfn"]) && $new_password!=="";
		if ($change["ok"]) {
			CambiarPassword($arrHttp["Mfn"],$new_password);
		} else {
			$change["message"]=$new_password==="" ? $msgstr["pass_error"] : $msgstr["emergnochgpwd"];
		}
	}
	if (empty($change["ok"])) {
		$message=(string)$change["message"];
		if ($message==="") $message=$msgstr["pass_error"];
		if (!mb_check_encoding($message,"UTF-8")) $message=mb_convert_encoding($message,"UTF-8","ISO-8859-1");
		echo "<script>alert(".json_encode($message, JSON_HEX_TAG).");self.location.href=".json_encode($retorno).";</script>";
		die;
	}
	header("Location: $retorno?login=P&user=".urlencode($user));
	die;
}

if (!isset($_SESSION["Expresion"])) $_SESSION["Expresion"]="";

if (isset($arrHttp["login"])) {
	VerificarCaptcha();
	global $use_ldap;
	if ($use_ldap) {
		VerificarUsuarioLDAP();
	} else {
		VerificarUsuario();
	}

	// Refreshes only at the exact moment of a successful login
	abcd_login_complete();

	if (isset($arrHttp["lang"]) && $arrHttp["lang"] != "") {
		$_SESSION["lang"] = $arrHttp["lang"];
	} else {
		$_SESSION["lang"] = $lang;
	}

	// The operator works in another databases folder (filter abcd_db_path): open the page again there
	if (abcd_login_folder() !== $db_path) {
		header("Location: inicio.php");
		die;
	}
}

if (!isset($_SESSION["permiso"])){
	/* permiso is always set, except
	**  - when the session is expired or lost
	** Expiration of the user is caught earlier
	** The error page takes care of destroying this session
	*/
	include( "../common/error_page.php") ;
	die;
}
$Permiso=$_SESSION["permiso"];
if (isset($_SESSION["meta_encoding"])) $meta_encoding=$_SESSION["meta_encoding"];
/*
Check Client IP if a database is set
*/
if ( isset($arrHttp['base'])) {
	include_once ("inc_ip_check.php");
	$clientIP = getClientIP();
	if ( checkClientIP( $clientIP, $arrHttp['base'] ) === false ) {?>
		<div id="ip_not_allowed" style="width: 100%; background-color: #ffc107; text-align: center;">
		<?php
		echo $msgstr["clientip"]." (".$clientIP.") ".$msgstr["invalidfordb"]." ".$arrHttp['base'] ."<br>";
		?>	
		</div><?php
		unset( $arrHttp['base'] );
	}
}
include("homepage.php");
?>
