<?php
/*
20220320 fho4abcd Created. Contains common used variables for the label/barcode functionality
20261228 rogercgui Check of the names used in the file paths
*/
/** Name of a label (tipo) or of a format file: no folders. It is part of a file path */
if (!function_exists("bcl_valid_name")) {
	function bcl_valid_name($name): bool
	{
		return is_string($name) && preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,63}$/D', $name) && strpos($name, "..") === false;
	}
}
if (isset($arrHttp["tipo"]) && !bcl_valid_name($arrHttp["tipo"])) {
	abcd_refuse_request(400, "Request refused: invalid value for \"tipo\".");
}
$labeltablename="listoflabels.tab";
$labeltable=$base."/def/".$lang."/".$labeltablename;// for display in messages
$labeltablefull=$db_path.$labeltable;
$labeltablearr=array();

// The config file name is <prefix><name><suffix>
$configfileprefix=$base."/pfts/".$lang."/";
$configfilesuffix=".conf";
// The pft filename is <prefix><name><suffix>
// The suffix is controlled in conf data
$pftfileprefix=$base."/pfts/".$lang."/";
