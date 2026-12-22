<?php
/*
20211102 fho4abcd Check for array variables (will not be entered in $arrHttp)
20220620 fho4abcd removed (wrong) code for (non-existing) super_user
20261222 rogercgui Stop the page when it was already sent to error_page.php
*/
include_once(__DIR__."/inc_access_guard.php");
abcd_stop_if_denied();
$arrHttp=array();
//include("validar_request.php");
foreach ($_REQUEST as $var => $value) {
	if ( !is_array($value) AND trim($value)!="") $arrHttp[$var]=$value;
}
?>