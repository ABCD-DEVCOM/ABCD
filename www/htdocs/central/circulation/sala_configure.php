<?php
/**
 * @program:   ABCD - ABCD-Central - https://abcd-community.org/
 * @copyright:  Copyright (C) 2009 BIREME/PAHO/WHO - VLIR/UOS
 * @file:      borrowers_configure.php
 * @desc:      Input the configuration of the borrowers (users) database
 * @author:    Guilda Ascencio
 * @since:     20091203
 * @version:   1.0
 *
 * == BEGIN LICENSE ==
 *
 *    This program is free software: you can redistribute it and/or modify
 *    it under the terms of the GNU Lesser General Public License as
 *    published by the Free Software Foundation, either version 3 of the
 *    License, or (at your option) any later version.
 *
 *    This program is distributed in the hope that it will be useful,
 *    but WITHOUT ANY WARRANTY; without even the implied warranty of
 *    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *    GNU Lesser General Public License for more details.
 *
 *    You should have received a copy of the GNU Lesser General Public License
 *    along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 * == END LICENSE ==
*/
session_start();
include_once("inc_access.php");
include_once("inc_config_menu.php");
circ_access(array("CIRC_CIRCFG"), true);
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ; exit;
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
include("../config.php");
$lang=$_SESSION["lang"];
include("../lang/dbadmin.php");
include("../lang/prestamo.php");

//foreach ($arrHttp as $var=>$value) echo "$var = $value<br>";

$archivo=$db_path."/circulation/def/".$_SESSION["lang"]."/sala.tab";
if (!file_exists($archivo)) $archivo=$db_path."/circulation/def/".$lang_db."/sala.tab";
$fp=file_exists($archivo);
$sala=array();
if ($fp){
	$fp=file($archivo);
	foreach ($fp as $value){
		$value=trim($value);
		if ($value!=""){
			$v=explode('=',$value);
			$sala[$v[0]]=$v[1];
		}
	}
}

include("../common/header.php");

function Actualizar(){
global $db_path,$arrHttp,$msgstr;
    $archivo=$db_path."/circulation/def/".$_SESSION["lang"]."/sala.tab";
    $fp=fopen($archivo,"w");
    fwrite($fp,"typeofuser=".trim($arrHttp["typeofuser"])."\n");
    fwrite($fp,"typeofloan=".trim($arrHttp["typeofloan"])."\n");
    fwrite($fp,"usercode=".trim($arrHttp["usercode"])."\n");
    fclose($fp);
    echo "<h2>sala.tab ".$msgstr["saved"];
}
?>
<script language="JavaScript" type="text/javascript" src=../dataentry/js/lr_trim.js></script>
<script>
function Guardar(){
	if (Trim(document.forma1.typeofuser.value)=="" || Trim(document.forma1.typeofloan.value)=="" || Trim(document.forma1.usercode.value)==""){
		alert("<?php echo $msgstr["missing_data"];?>")
		return
	}
	document.forma1.action="sala_configure.php"
	document.forma1.target="_self";
    document.forma1.submit()
}

</script>
<?php
$encabezado="";
include("../common/institutional_info.php");
?>
<div class="sectionInfo">
	<div class="breadcrumb">
    <?php echo $msgstr["sala"]." - ".$msgstr["configure"];?>
	</div>
	<div class="actions">
<?php
	$wiki_help="Pr%C3%A9stamo_en_sala";
    $backtocancelscript="configure_menu.php?encabezado=s";

	$savescript="javascript:Guardar()";

	include "../common/inc_cancel.php";

	if (!isset($arrHttp["actualizar"]))
		include "../common/inc_save.php";

    

?>
    </div>
    <div class="spacer">&#160;</div>
</div>
<?php
include "../common/inc_div-helper.php";
?>

		<?php echo circ_config_open(); ?>
		<form name="forma1" action="sala_configure.php" method="post">	

<?php
if (isset($arrHttp["actualizar"]) and $arrHttp["actualizar"]=="Y"){
	Actualizar();
}else{
	echo "<input type=hidden name=actualizar value=Y>\n";
	echo "
	<table>
	<tr><td valign=top>1. ".$msgstr["tit_tu"] ."</td><td valign=top><input type=text size=15 name=typeofuser value=\"";
	if (isset($sala["typeofuser"])) echo $sala["typeofuser"];
	echo "\"></td>
	<tr><td valign=top>2. ".$msgstr["typeofloans"] ."</td><td valign=top><input type=text size=15 name=typeofloan value=\"";
	if (isset($sala["typeofloan"])) echo $sala["typeofloan"];
	echo "\"></td>
	<tr><td valign=top>3. ".$msgstr["usercode"] ."</td><td valign=top><input type=text size=15 name=usercode value=\"";
	if (isset($sala["usercode"])) echo $sala["usercode"];
	echo "\"></td>
	</table>\n";
}
?>
	</form>
</div>
</div>
<?php include("../common/footer.php"); ?>