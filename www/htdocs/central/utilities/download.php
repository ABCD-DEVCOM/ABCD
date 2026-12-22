<?php
/*
20220309 fho4abcd Error message if file does not exist. (should normally never happen)
20261222 rogercgui Only files of the folder wrk and the fonts of ABCD
*/
require_once(__DIR__."/../common/inc_access_guard.php");
abcd_require_login();
include ("../config.php");
include ("../lang/dbadmin.php");
if (isset($_REQUEST["archivo_c"])) {
	$source=$_REQUEST["archivo_c"];
	$folder=$ABCD_scripts_path."assets"; // barcode fonts, see barcode/barcode_font.php
} else {
	$source=$db_path."wrk/".($_REQUEST["archivo"] ?? "");
	$folder=$db_path."wrk";
}
if (is_file($source) && abcd_path_inside($source, array($folder))) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'.basename($source).'"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($source));
    readfile($source);
} else {
    echo "<div style='color:red'>".$msgstr["copenfile"]." ".htmlspecialchars($source)."</div>";
}
?>
