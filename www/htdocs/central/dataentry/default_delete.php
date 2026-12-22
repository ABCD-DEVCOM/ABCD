<?php
/* modifications
20250806 fho4abcd Improved html code
20261222 rogercgui Shared login check
*/
//error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
require_once(__DIR__."/../common/inc_access_guard.php");
abcd_require_login();
include("../config.php");
include("../lang/admin.php");
include("../common/header.php");
// This script runs always inside a frame: no institutional info
unset ($_SESSION["valdef"]);
echo "<br><br><center><h4>".$msgstr["valdef"]." ".$msgstr["eliminados"];



?>