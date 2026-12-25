<?php
/* Modifications
2025-02-18 fho4abcd created by copy the functions from inicio.php
2025-02-18 fho4abcd formatted, return also user if validation fails
2025-11-24 fho4abcd return page set for architecture with OPAC
2026-12-24 rogercgui The emergency login needs $adm_login and $adm_password filled in config.php; login without user or password refused
2026-12-24 rogercgui abcd_session_establish(): one place that opens the session of an operator. Hooks for other login providers:
                     abcd_login_authenticate, abcd_login_succeeded, abcd_login_failed
*/
if (isset($_SESSION["HOME"])) {
	$retorno = $_SESSION["HOME"];
} elseif (isset($def['LOGIN_ERROR_PAGE'])) {
	$retorno=$def['LOGIN_ERROR_PAGE'];
} else {
	if (file_exists("../../login_abcd.php")){
		$retorno="../../login_abcd.php";
	} else if (file_exists("../../login.php")){
		$retorno="../../login.php";
	} else if (file_exists(__DIR__."/../../login.php")){
		// Called by a page outside central/, e.g. of a plugin
		$retorno="/login.php";
	} else {
		$retorno="../../index.php";
	}
}

function LeerRegistro() {
// la variable $llave permite retornar alguna marca que esté en el formato de salida
// identificada entre $$LLAVE= .....$$
	$llave_pft="";
	global $llamada, $valortag,$maxmfn,$arrHttp,$OS,$Bases,$xWxis,$Wxis,$Mfn,$db_path,$wxisUrl,$MD5,$actparfolder;
	$ic=-1;
	//foreach ($arrHttp as $var=>$value) echo "$var = $value<br>";
	$tag= "";
	$IsisScript=$xWxis."login.xis";
	if (!isset($arrHttp["login"]) or !isset($arrHttp["password"])) return "";
	$pass=$arrHttp["password"];
	if (!isset($MD5) or  $MD5!=0){
		$pass=md5($pass);
	}
	$query = "&base=acces&cipar=" . abcd_par_path("acces") . "&login=".$arrHttp["login"];
	include("wxis_llamar.php");
	$llave_ret="";
	foreach ($contenido as $linea){
	 	if ($ic==-1){
			$ic=1;
	 		$pos=strpos($linea, '##LLAVE=');
			if (is_integer($pos)) {
				$llave_pft=substr($linea,$pos+8);
				$ll=explode('|',$llave_pft);
				if ($ll[0]==$pass){
					$llave_ret=$llave_pft;
					$valortag=array();
				} 
			}
		}else{
			$linea=trim($linea);
			$pos=strpos($linea, " ");
			if (is_integer($pos)) {
				$tag=trim(substr($linea,0,$pos));
				//
				//El formato ALL envía un <br> al final de cada línea y hay que quitarselo
				//
				$linea=rtrim(substr($linea, $pos+2,strlen($linea)-($pos+2)-5));
				if (!isset($valortag[$tag])) $valortag[$tag]=$linea;
			}
		}
	}
	return $llave_ret;

}
/*
** Is it the emergency user of config.php? Not when one of the two is empty in
** config.php (the default) or in the request.
*/
function EsLoginEmergencia(){
	global $arrHttp,$adm_login,$adm_password;
	$login=(string)($arrHttp["login"] ?? "");
	$password=(string)($arrHttp["password"] ?? "");
	if ($login==="" or $password==="") return false;
	return $login===(string)$adm_login and $password===(string)$adm_password;
}
/*
** Ends a login that was not accepted: event abcd_login_failed and back to the login form.
** $code   N = user or password, C = captcha (see login.php)
** $reason password, expired, captcha or provider
** $detail reason given by the login provider
*/
function abcd_login_refuse(string $code, string $reason, string $detail=""): void {
	global $arrHttp,$retorno;
	$user=(string)($arrHttp["login"] ?? "");
	if (function_exists('abcd_do_action')) {
		abcd_do_action('abcd_login_failed', array("login"=>$user, "ip"=>abcd_login_ip(), "reason"=>$reason, "detail"=>$detail));
	}
	$url=$retorno."?login=".$code;
	if ($user!=="") $url.="&user=".urlencode($user);
	abcd_login_goto($url);
}
// Some pages have already sent the head of the page when the user is checked
function abcd_login_goto(string $url): void {
	if (!headers_sent()) {
		header("Location: ".$url);
	} else {
		echo "<script>self.location.href=".json_encode($url, JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE).";</script>\n";
	}
	die;
}
function abcd_login_ip(): string {
	include_once(__DIR__."/inc_ip_check.php");
	return getClientIP();
}
/*
** Databases folder of the operator: a plugin may choose another one once the user is known
** (filter abcd_db_path)
*/
function abcd_login_folder(): string {
	global $db_path;
	return function_exists('abcd_db_path_filter') ? abcd_db_path_filter($db_path, null) : $db_path;
}
/*
** Opens the session of an operator whose password was already checked.
** $identity:
**   login    login of the operator
**   name     name to show
**   profile  name of the file in par/profiles/
**   mfn      record in the database acces (optional)
**   library  library of the operator (optional)
**   expires  last day of the account, YYYYMMDD (optional)
**   source   acces, emergency or provider (default)
** Does not return when the account is expired or the profile does not exist.
*/
function abcd_session_establish(array $identity): void {
	global $arrHttp,$nombre;
	$login=trim((string)($identity["login"] ?? ""));
	$perfil=trim((string)($identity["profile"] ?? ""));
	$expires=trim((string)($identity["expires"] ?? ""));
	$mfn=trim((string)($identity["mfn"] ?? ""));
	$library=trim((string)($identity["library"] ?? ""));

	unset($_SESSION["profile"], $_SESSION["permiso"], $_SESSION["login"], $_SESSION["mfn_admin"], $_SESSION["login_source"]);
	// Mfn of the request: never use it for another operator
	unset($arrHttp["Mfn"]);
	if ($login==="") abcd_login_refuse("N","password");
	if ($expires!=="" && date("Ymd")>$expires) abcd_login_refuse("N","expired");
	$file=abcd_login_folder()."par/profiles/".$perfil;
	if ($perfil==="" || $perfil!==basename(str_replace("\\","/",$perfil)) || !is_file($file)) {
		echo "missing ".htmlspecialchars($file);
		die;
	}
	$permiso=array();
	foreach (file($file) as $value){
		$value=trim($value);
		if ($value!=""){
			$key=explode("=",$value);
			$permiso[$key[0]]=$key[1] ?? "";
		}
	}
	$nombre=(string)($identity["name"] ?? $login);
	$_SESSION["permiso"]=$permiso;
	$_SESSION["profile"]=$perfil;
	$_SESSION["login"]=$login;
	$_SESSION["nombre"]=$nombre;
	$_SESSION["login_source"]=(string)($identity["source"] ?? "provider");
	$arrHttp["login"]=$login;
	if ($mfn!=="") {
		$_SESSION["mfn_admin"]=$mfn;
		$arrHttp["Mfn"]=$mfn;
	}
	if ($library!=="") {
		$_SESSION["library"]=$library;
	} else {
		unset($_SESSION["library"]);
	}
}
/*
** Last step of a login: new session id (against session fixation) and event abcd_login_succeeded.
** A plugin with a second step (see "challenge") calls it after abcd_session_establish().
*/
function abcd_login_complete(): void {
	if (!headers_sent()) session_regenerate_id(true);
	if (function_exists('abcd_do_action')) {
		abcd_do_action('abcd_login_succeeded', array(
			"login"   => $_SESSION["login"] ?? "",
			"profile" => $_SESSION["profile"] ?? "",
			"ip"      => abcd_login_ip(),
			"db_path" => abcd_login_folder(),
		));
	}
}
/*
** Filter abcd_login_authenticate: another login provider may check the user.
** Returns true when the provider opened the session and false when no provider answered (null):
** then the core checks the user as always. Any other answer ends the login.
** $purpose login or password_change (the current password is checked before it is changed)
*/
function abcd_login_by_provider(): bool {
	global $arrHttp;
	if (!function_exists('abcd_run_hook')) return false;
	$purpose=(($arrHttp["Opcion"] ?? "")==="chgpsw") ? "password_change" : "login";
	$result=abcd_run_hook('abcd_login_authenticate', null, (string)($arrHttp["login"] ?? ""), (string)($arrHttp["password"] ?? ""), abcd_login_ip(), $purpose);
	if ($result===null) return false;
	$status=is_array($result) ? ($result["status"] ?? "") : "";
	if ($status==="ok" && is_array($result["identity"] ?? null)) {
		abcd_session_establish(array("source"=>"provider") + $result["identity"] + array("login"=>$arrHttp["login"] ?? ""));
		return true;
	}
	unset($_SESSION["profile"], $_SESSION["permiso"], $_SESSION["login"], $_SESSION["mfn_admin"], $_SESSION["login_source"]);
	if ($status==="challenge" && is_string($result["url"] ?? null) && $result["url"]!=="") {
		abcd_login_goto($result["url"]);
	}
	if ($status!=="denied") error_log("ABCD: invalid answer of the hook abcd_login_authenticate, login refused");
	abcd_login_refuse("N","provider",is_array($result) ? (string)($result["reason"] ?? "") : "");
	return false;
}
/*
** Session of an operator found in the database acces.
** $res: fields given by login.xis (password, mfn, name)
*/
function abcd_login_from_acces(array $res): void {
	global $valortag;
	// v40 = ^a<profile>^b<description>
	$perfil="";
	if (preg_match('/\^.([^^]*)/', $valortag[40] ?? "", $match)) $perfil=$match[1];
	abcd_session_establish(array(
		"login"   => $GLOBALS["arrHttp"]["login"] ?? "",
		"name"    => $res[2] ?? "",
		"profile" => $perfil,
		"mfn"     => $res[1] ?? "",
		"library" => $valortag[70] ?? "",
		"expires" => $valortag[60] ?? "",
		"source"  => "acces",
	));
}
// Emergency user of config.php, or back to the login form
function abcd_login_emergency(): void {
	if (!EsLoginEmergencia()) abcd_login_refuse("N","password");
	abcd_session_establish(array(
		"login"   => $GLOBALS["arrHttp"]["login"],
		"name"    => "!!Emergency/Emergencia!!", // The displayed name of the emergency user
		"profile" => "adm",
		"source"  => "emergency",
	));
}
function VerificarUsuario(){
	if (abcd_login_by_provider()) return;
	$llave=LeerRegistro();
	if ($llave!=""){
		abcd_login_from_acces(explode('|',$llave));
	}else{
		abcd_login_emergency();
	}
}
?>