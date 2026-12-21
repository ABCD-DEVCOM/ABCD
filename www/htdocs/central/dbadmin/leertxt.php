<?php
/*
** 2026-12-21 rogercgui Exit after the redirect to the error page; base and file names are checked
**                      (they were used in paths: any .pft could be read or written); the unused
**                      "guardar" branch (wrote to <base>/www/) is removed; values are escaped.
*/
session_start();
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ;
	exit;
}
include("../common/get_post.php");
include("../common/inc_check_referrer.php");
Check_Referrer();
// Database and file names only (no paths)
foreach (array("base","archivo") as $key) {
	if (isset($arrHttp[$key]) and $arrHttp[$key]!="") {
		$value=explode('|',$arrHttp[$key])[0];
		if (!preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,63}$/',$value) or strpos($value,"..")!==false) {
			echo "<p style='color:red'>*** Invalid ".$key."</p>";
			die;
		}
	}
}

include ("../config.php");
include ("../lang/admin.php");
include ("../lang/dbadmin.php");

include("../common/header.php");

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);


// ==================================================================================================
// INICIO DEL PROGRAMA
// ==================================================================================================

//

//foreach ($arrHttp as $var=>$value)  echo "$var=$value<br>";
//die;
echo "Script: leertxt.php";

$fp="";
if (isset($arrHttp["archivo"])) {
	$folder="pfts";
	$arch=explode('|',$arrHttp["archivo"]);  //[0]=NAME [1]=TYPE OF OUTPUT: CT=COLS.TABLE  CD=COLS.DELIMITED
	$arrHttp["archivo"]=$arch[0];
	if (!isset($arch[1])) $arch[1]="";
	echo "<script>type=".json_encode($arch[1])."</script>\n";
	$type="";
	if (isset($arrHttp["tipof"])) $type="|".$arrHttp["tipof"];
	unset($fp);
	$len=strpos($arrHttp["archivo"],'.pft');
	if ($len>0)
		$arrHttp["archivo"]=substr($arrHttp["archivo"],0,$len);
	$file=$db_path.$arrHttp["base"]."/$folder/".$_SESSION["lang"]."/" .$arrHttp["archivo"].".pft";
	if (file_exists($file)){
        $fp=file($file);
	}else{
		$file=$db_path.$arrHttp["base"]."/$folder/".$lang_db."/" .$arrHttp["archivo"].".pft";
		$fp=file($file);
	}

	if (!$fp){
		if ($arrHttp["desde"]!="recibos"){
  			echo $msgstr["misfile"]." ". $arrHttp["archivo"];
		}else{
			$file=$db_path.$arrHttp["base"]."/$folder/".$_SESSION["lang"]."/" .$arrHttp["archivo"].".pft";
			$fp=array();
		}
	}
}else{

}
?>
<html><head>
<meta http-equiv="content-type" content="text/html; charset=iso-8859-1">
<title>ABCD. Display format edit</title>
<meta http-equiv="content-language" content="en">
<meta name="robots" content="all">
<meta name="robots" content="index">
<meta name="robots" content="follow">
<meta http-equiv="expires" content="Mon, 01 Jan 1990 00:00:00 GMT">
<meta http-equiv="cache-control" content="no-cache">
<meta http-equiv="pragma" content="no-cache">
<meta name="revisit-after" content="1 day">
<meta http-equiv="content-script-type" content="text/javascript">
<script languaje=javascript>

function ActualizarFormato(){
	document.forma1.action="pft_update.php"
	document.forma1.submit()
}
function Enviar(){
	window.opener.document.forma1.pft.value=document.forma1.pftedit.value
	if (heading=="Y")
		window.opener.document.forma1.headings.value=document.forma1.headings.value
	window.opener.EsconderVentana('createformat')
	window.opener.toggleLayer('createformat')
//CHECK THE OPENER FORM WITH THE TYPE OF OUTPUT
	switch (type){
		case "CT":
			window.opener.document.forma1.tipof[2].checked =true
			break
		case "CD":
			window.opener.document.forma1.tipof[3].checked =true
			break
	}
	self.close()
}
</script>

<body>

<form name="forma1" action="leertxt.php" method="post">
	<?php
	if (isset($arrHttp["base"]))
		echo "<input type=hidden name=base value=\"".htmlspecialchars((string) $arrHttp["base"], ENT_QUOTES, "ISO-8859-1")."\">\n";
	if (isset($arrHttp["desde"]))
		echo "<input type=hidden name=desde value=\"".htmlspecialchars((string) $arrHttp["desde"], ENT_QUOTES, "ISO-8859-1")."\">\n";
	if (isset($arrHttp["archivo"]))
		echo "<input type=hidden name=nombre value=\"".htmlspecialchars((string) $arrHttp["archivo"], ENT_QUOTES, "ISO-8859-1")."\">\n";
	if (isset($arrHttp["descripcion"]))
		echo "<input type=hidden name=descripcion value=\"".htmlspecialchars((string) $arrHttp["descripcion"], ENT_QUOTES, "ISO-8859-1")."\">\n";

	echo $msgstr["edit"]." ".$msgstr["pft"].": ".htmlspecialchars((string) ($arrHttp["archivo"] ?? ""), ENT_QUOTES, "ISO-8859-1");
	if (isset($arrHttp["archivo"])) {
	//    echo   " Al terminar de clic sobre </font> <b>enviar</b> <font color=black> para almacenar los cambios</span>  <br>";
	}else{
		echo "<br><font color=red>".$msgstr["pftwd1"]." <a href=javascript:Enviar()><strong>".$msgstr["send"]."</strong></a> ".$msgstr["pftwd2"]."</span>";
	}
	?>

<input type="hidden" name="Opcion">
<input type="hidden" name="base" value="<?php echo htmlspecialchars((string) ($arrHttp["base"] ?? ""), ENT_QUOTES, "ISO-8859-1")?>">
<input type="hidden" name="descripcion" value="<?php echo htmlspecialchars((string) ($arrHttp["descripcion"] ?? ""), ENT_QUOTES, "ISO-8859-1")?>">

<textarea name="pftedit" rows="30" style="width:99%" nowrap>
<?php
	foreach ($fp as $linea){
  		echo htmlspecialchars($linea, ENT_NOQUOTES, 'ISO-8859-1');
	}

?>
</textarea>

<?php
// READ HEADINGS (IF ANY)

$fp=array($fp);
reset($fp);

$file=str_replace($arrHttp["archivo"].".pft",$arrHttp["archivo"]."_h.txt",$file);
$head="";
$cols="";
if (file_exists($file)){
	$fp=file($file);
	$cols="Y";
	foreach ($fp as $lin){
		if (trim($lin)!="")	$head.=$lin;
	}
}
if ($cols=="Y")
	echo $msgstr["r_heading"].":<br> <textarea name=headings rows=10 cols=30  nowrap>$head</textarea>";
echo "\n<script>
heading=\"".$cols."\"
</script>\n";
if (isset($arrHttp["desde"]) and ($arrHttp["desde"]=="dataentry" or $arrHttp["desde"]=="recibos")){
?>
<br>
<a class="bt bt-green" href=javascript:ActualizarFormato()><?php echo $msgstr["update"]?></a>
<?php
}else{
?>
<br>
<a class="bt bt-green" href=javascript:Enviar()><?php echo $msgstr["send"]?></a>
<?php } ?>
</form>
<br>

<h3>Fields defined in the FDT <a class="bt bt-default" href="fdt_leer.php?base=<?php echo urlencode((string) ($arrHttp["base"] ?? ""))?>" target=_blank>Full window</a></h3>

<iframe height=60% width=60%  scrolling=yes src="fdt_leer.php?base=<?php echo urlencode((string) ($arrHttp["base"] ?? ""))?>"></iframe>
</body>
</html>