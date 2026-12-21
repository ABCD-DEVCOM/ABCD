<?php
/**
 * @program:   ABCD - ABCD-Central - https://abcd-community.org/
 * @file:      renovar_ex.php
 * @desc:      Renews a loan
 * @author:    Guilda Ascencio
 * @since:     20091203
 * @version:   2.2
 *
 * 2026-12-21 rogercgui The checks and the writing moved to inc_renew.php (circ_renew),
 *            shared with the OPAC. Fixed: a debug echo before the redirect left a
 *            blank page; every item of the list is renewed (the first error stopped it);
 *            the statement page (opac_statment_ex.php) gets the result back.
 * */
session_start();
// Renewals only from Central (the "web" mode of the old OPAC was removed:
// it renewed without login and took db_path/Web_Dir/OpacHttp from the request)
include_once("inc_access.php");
circ_access(array("CIRC_RENEW","CIRC_LOAN"), true);
include("../common/get_post.php");
include("../config.php");

if (isset($arrHttp["lang"])) $_SESSION["lang"]=$arrHttp["lang"];
$lang=$_SESSION["lang"];

include("../lang/admin.php");
include("../lang/prestamo.php");
require_once("../circulation/grabar_log.php");
include_once("inc_renew.php");

$error="";
$resultado="";
$cod_usuario=$arrHttp["usuario"] ?? "";
$opt=array("operator"=>$_SESSION["login"], "source"=>$arrHttp["vienede"] ?? "ABCD");
if (isset($arrHttp["lpn"])) $opt["days"]=$arrHttp["lpn"];
if (isset($ILL)) $opt["ill"]=$ILL;

// One inventory number per item ($$ separated); the loan is TR_P_<inventory> in trans
$items=explode('$$',$arrHttp["searchExpr"] ?? "");
foreach ($items as $num_inv){
	$num_inv=trim($num_inv);
	if ($num_inv=="") continue;
	$mfn=0;
	foreach (circ_search_run("trans", "TR_P_".circ_search_term($num_inv, "trans"), "f(mfn,1,0),'|',v20,'|'/", 1) as $line){
		$v=explode("|",$line);
		$mfn=(int)$v[0];
		if ($cod_usuario=="") $cod_usuario=trim($v[1]);
	}
	if ($mfn==0){
		$error=$msgstr["notloaned"];
		$resultado.=";".$num_inv." ".$msgstr["notloaned"];
		continue;
	}
	$r=circ_renew($mfn, $opt);
	$text=$msgstr[$r["code"]] ?? $r["code"];
	if ($r["detail"]!="") $text.=". ".$r["detail"];
	if (!$r["ok"]) $error=$text;
	$resultado.=";".$num_inv." ".$text;
}

$params="&usuario=".urlencode($cod_usuario)."&resultado=".urlencode($resultado);
if ($error!="") $params.="&error=".urlencode($error);
if (($arrHttp["vienede"] ?? "")=="ecta_web"){
	header("Location: opac_statment_ex.php?lang=".urlencode($lang)."&vienede=ecta_web".$params);
	exit;
}
$reserve=isset($arrHttp["reserve"]) ? "&reserve=S" : "";
header("Location: panel_loans.php?renovado=S&encabezado=s&rec_dev=".$params."&inventario=".urlencode($arrHttp["searchExpr"] ?? "").$reserve);
exit;
