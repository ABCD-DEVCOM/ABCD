<?php
require_once(__DIR__."/../common/inc_access_guard.php");
abcd_require_login();
include("../common/get_post.php");

$_SESSION["FST"]=$arrHttp["ValorCapturado"];
header("Location:fst.php?Opcion=new&base=".$arrHttp["base"])
?>