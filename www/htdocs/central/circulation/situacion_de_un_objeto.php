<?php
error_reporting(E_ALL);
session_start();
include_once("inc_access.php");
circ_access();
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ; exit;
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
include("../config.php");
$lang=$_SESSION["lang"];

include("../lang/prestamo.php");
include("../lang/admin.php");
include("../common/header.php");

function LeerPft($pft_name,$base){
global $arrHttp,$db_path,$lang_db;
	$pft="";
	$archivo=$db_path.$base."/loans/".$_SESSION["lang"]."/$pft_name";
	if (!file_exists($archivo)) $archivo=$db_path.$base."/loans/".$lang_db."/$pft_name";
	$fp=file_exists($archivo);
	if ($fp){
		$fp=file($archivo);
		foreach ($fp as $value){
			$pft.=$value;
		}

	}
    return $pft;
}

function LeerNumeroClasificacion($base){
global $db_path,$lang_db;
	$prefix_nc="";
	$prefix_in="";
	$archivo=$db_path.$base."/loans/".$_SESSION["lang"]."/loans_conf.tab";
	if (!file_exists($archivo)) $archivo=$db_path.$base."/loans/".$lang_db."/loans_conf.tab";
	$fp=file_exists($archivo);
	if ($fp){
		$fp=file($archivo);
		foreach ($fp as $value){
			$ix=strpos($value," ");
			$tag=trim(substr($value,0,$ix));
			switch($tag){
				case "IN": $prefix_in=trim(substr($value,$ix));
					break;
				case "NC":
					$prefix_nc=trim(substr($value,$ix));
					break;
			}
		}
	}
	$prefijos=array($prefix_in,$prefix_nc);
	return $prefijos;
}

function DibujarSelectBases($fp){
global $msgstr,$arrHttp,$copies;
?>

		<h4><?php echo $msgstr["basedatos"]?></h4>
		<select class="w-10" name="db" onChange="VerSiLoanObjects()">
			<option></option>
<?php
	$ixcount=0;
	foreach ($fp as $value){
		if (trim($value)!=""){
			$ixcount=$ixcount+1;
		}
	}
	foreach ($fp as $value){
		$value=trim($value);
		if ($value!=""){
			$v=explode('|',$value);
			$value=$v[0].'|'.$v[1];
//SE LEE EL PREFIJO PARA OBTENER EL NUMERO DE CLASIFICACION DE LA BASE DE DATOS

			$prefijo=LeerNumeroClasificacion($v[0]);
			$prefijo_in=$prefijo[0];
			$prefijo_nc=$prefijo[1];
			$pft_in=LeerPft("loans_inventorynumber.pft",$v[0]);
			$pft_nc=LeerPft("loans_cn.pft",$v[0]);
			$value.="|".$prefijo_in."|@autoridades.pft|$prefijo_nc|$pft_nc";
			$value.='|';
			if (isset($v[2])){
				$value.=$v[2];
			}
			echo "<option value='$value'";
			if ($ixcount==1 and $value!="") echo " selected";
			if (isset($arrHttp["base"]) and $arrHttp["base"]==$v[0]) echo " selected";
			echo ">".$v[1]."</option>\n";
		}
	}
?>
		</select>

<?php
}
?>
<script language="JavaScript" type="text/javascript" src=../dataentry/js/lr_trim.js></script>
<script>

base_selec=""
function EnviarForma(){
	if (Trim(document.inventorysearch.control.value)=="" && Trim(document.inventorysearch.inventory_sel.value)==""){
		alert("<?php echo $msgstr["falta"]." ".$msgstr["control_n"].' / '.$msgstr["inventory"]?>")
		return
	}
	if (Trim(document.inventorysearch.control.value)!="" && Trim(document.inventorysearch.inventory_sel.value)!=""){
		alert("<?php echo $msgstr["onlyone"]?>")
		return
	}
    if (base_selec=="Y"){
		 bd_sel=document.inventorysearch.db.selectedIndex
		if (bd_sel<=0){
			alert("<?php echo $msgstr["seldb"]?>")
			return
		}
	}
	if (base_selec=="Y")
		document.inventorysearch.action="situacion_de_un_objeto_db_ex.php"
	else
    	document.inventorysearch.action="situacion_de_un_objeto_ex.php";
   /* if (Trim(document.inventorysearch.inventory_sel.value)!=""){
    	INV=escape(document.inventorysearch.inventory_sel.value)
	<?php if (isset($inventory_numeric) and $inventory_numeric =="Y")
		echo "INV=parseInt(document.inventorysearch.inventory_sel.value,10)\n";
	?>

		document.inventorysearch.inventory_sel.value=INV
    } */
	document.inventorysearch.target="receiver"
	document.inventorysearch.submit()
}

function VerSiLoanObjects(){
	bd_sel=document.inventorysearch.db.selectedIndex
	if (bd_sel<=0){
		alert("<?php echo $msgstr["seldb"]?>")
		return
	}
	bd_a=document.inventorysearch.db.options[bd_sel].value
	b=bd_a.split('|')
	bd=b[0]
	if (bd=="loanobjects"){
		self.location.href="situacion_de_un_objeto.php?base=loanobjects"
		return
	}
}
</script>
<?php
$encabezado="";
echo "<body onLoad=javascript:document.getElementById('situation_search').focus()>\n";
include("../common/institutional_info.php");
$link_u="";
if (isset($arrHttp["usuario"]) and $arrHttp["usuario"]!="") $link_u="&usuario=".$arrHttp["usuario"];
?>

<div class="sectionInfo">
	<div class="breadcrumb">
		<?php echo $msgstr["ecobj"]?>
	</div>
	<div class="actions">
	</div>
	<?php include("submenu_prestamo.php");?>
</div>


<?php
$ayuda="object_statment.html";
include "../common/inc_div-helper.php";
?> 	

<div class="middle form row m-0">
	<div class="formContent col-2 m-2">

		<form name="inventorysearch"  method="post" onsubmit="javascript:return false">
		<input type="hidden" name="encabezado" value="n">
<?php
//READ BASES.DAT TO FIND THOSE DATABASES IF NOT WORKING WITH COPIES DATABASES
$sel_base="";
$copies="";
$fp=array();
if (file_exists($db_path."loans.dat")){
	$fp=file($db_path."loans.dat");
	$sel_base="Y";
	$copies="N";
}else{
	$file=file($db_path."bases.dat");
	foreach ($file as $val){
		$val=trim($val);
		if ($val!=""){
			$ff=explode('|',$val);
			if (isset($ff[2])){
				if ($ff[2]=="Y"){
					$sel_base="N";
					$copies="Y";
				}
			}
			if (file_exists($db_path.trim($ff[0])."/loans/".$_SESSION["lang"]."/loans_display.pft")){
				$fp[]=$val;
			}
		}
	}
}
?>

<script>
<?php 
echo 'base_selec="'.$sel_base.'";'; 
echo 'copies="'.$copies.'"'?>
</script>
		
<?php if ($copies=="N")	DibujarSelectBases($fp);?>

		<h4><?php echo $msgstr["situation_search"] ?? $msgstr["search"]?></h4>
		<div class="loan-search w-10">
			<i class="fas fa-search loan-search-icon"></i><input type="search" id="situation_search" class="w-10" autocomplete="off" placeholder="<?php echo htmlspecialchars($msgstr["reserve_search_ph"] ?? "", ENT_QUOTES, $content_charset ?? "UTF-8")?>">
			<ul id="situation_search_list" class="loan-search-list" role="listbox" hidden></ul>
		</div>

	<input type="hidden" name="inventory">
		<h4><?php echo $msgstr["inventory"]?></h4>
		<textarea name="inventory_sel" id="inventory_sel" value="" class="w-10" rows=5 /></textarea>
		<input type="submit" name="buscar" value="<?php echo $msgstr["search"]?>" class="bt-green" onclick="javascript:EnviarForma()"/>

		<h4><?php echo $msgstr["controlnum"]?></h4>
		<input type="text" name="control" id="control" value="" class="w-10" onfocus="this.className = 'textEntry';"  onblur="this.className = 'textEntry';" />
		<input type="submit" name="ok" value="<?php echo $msgstr["search"]?>" class="bt-green" onClick=EnviarForma() />
		</td></table>

	</form>


	
	</div>
	<div class="formContent col-9 m-2">
		<iframe class="iframe w-10" height="600px" name="receiver" id="receiver" frameborder="0"></iframe>
	</div>
	</div>
</div>



<form name="EnviarFrm" method="post" target="receiver">
	<input type="hidden" name="base" value="<?php if (isset($arrHttp["base"])) echo $arrHttp["base"]?>">
	<input type="hidden" name="usuario" value="">
	<input type="hidden" name="desde" value="1">
</form>




<?php
// Search of titles of the loan source (item_search.php), instead of the pop-up indexes
include_once("inc_reserve_box.php");
echo CircSearchAssets();
$situation_texts = CircSearchTexts(array("none" => "search_noresults", "copies" => "reserve_copies", "loaned" => "reserve_onloan", "queue" => "reserve_queue"));
?>
<script>
SituationSearchInit({
	texts: <?php echo json_encode($situation_texts)?>,
	submit: function (item) {
		var f = document.inventorysearch;
		f.inventory_sel.value = "";
		if (f.db && f.db.tagName === "SELECT") {
			// loans.dat: the database is chosen and the control number searched in it
			for (var i = 0; i < f.db.options.length; i++) {
				if (f.db.options[i].value.split("|")[0].toLowerCase() === item.db) f.db.selectedIndex = i;
			}
			f.control.value = item.cn;
		} else {
			// copies: CN_<database>_<control number>
			f.control.value = item.db.toUpperCase() + "_" + item.cn;
		}
		EnviarForma();
	}
});
</script>
<?php include("../common/footer.php");?>