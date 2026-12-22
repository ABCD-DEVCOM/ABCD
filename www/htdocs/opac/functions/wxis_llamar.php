<?php
/*
20220128 fho4abcd Removed MULTIPLE_DB_FORMATS
20261222 rogercgui No answer from a database the address of the visitor may not use (VALID_IP)
*/
/*
function WxisLLamar() {
    global $ABCD_scripts_path;  //para asegurar que la variable está cuando se llama desde una función
    include($ABCD_scripts_path."central/common/wxis_llamar.php");
}*/

function wxisLlamar($base, $query, $IsisScript) {
	global $db_path, $Wxis, $xWxis, $ABCD_scripts_path;
	if (!opac_query_ip_allowed((string) $base, (string) $query)) return array();
	include($ABCD_scripts_path."central/common/wxis_llamar.php");
	return $contenido;
}

?>