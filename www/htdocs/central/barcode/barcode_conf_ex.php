<?php
/*
20220221 fho4abcd backbutton,div-helper
20261228 rogercgui Checks the name of the label and the keys; a value is always one line; message when not saved
*/
//error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
session_start();
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ;
	exit;
}
include("../common/get_post.php");
//foreach ($arrHttp as $var=>$value) echo "<pre>$var=$value</pre>"; die;
include ("../config.php");
$base=$arrHttp["base"] ?? "";
include ("inc_barcode_constants.php");
include ("../common/header.php");
include ("../lang/soporte.php");
include ("../lang/admin.php");
include ("../lang/reports.php");
include ("../lang/dbadmin.php");
?>
<body>
<script language="JavaScript" type="text/javascript" src=../dataentry/js/lr_trim.js></script>
<script>
function AbrirVentana(Url){
	msgwin=window.open(Url,"","width=400, height=400, resizable, scrollbars, menu=no, toolbar=no")
	msgwin.focus();
}
</script>
<?php
include("../common/institutional_info.php");
?>
<div class="sectionInfo">
	<div class="breadcrumb">
        <?php echo $msgstr["configure"]." " .$msgstr["barcode"].": ".$base?>
	</div>
	<div class="actions">
        <?php
            $backtoscript="../barcode/bcl_config_labels.php";
            include "../common/inc_back.php";
        ?>
	</div>
	<div class="spacer">&#160;</div>
</div>
<?php
$ayuda="barcode.html";
include "../common/inc_div-helper.php";
?>
<div class="middle form">
	<div class="formContent">
<?php
// Keys of the form barcode_conf.php
$conf_keys=array("copies","classification_number_pref","classification_number_format","inventory_number_pref",
	"inventory_number_format","inventory_number_pref_list","inventory_number_display","label_format",
	"label_format_txt","height","width","cols");
$tipo=$arrHttp["tipo"] ?? "";
$configfile=$configfileprefix.$tipo.$configfilesuffix;
$conf_text="";
foreach ($conf_keys as $key){
	if (!isset($arrHttp["tag_".$key])) continue;
	// One line for each key: the text areas may have line breaks
	$conf=trim(preg_replace('/\s*[\r\n]+\s*/',' ',$arrHttp["tag_".$key]));
	if ($key=="height" or $key=="width") $conf=str_replace(",",".",$conf);
	$conf_text.=$key."=".$conf."\n";
}
if ($base=="" or $tipo=="" or $conf_text=="" or !is_dir($db_path.$configfileprefix) or @file_put_contents($db_path.$configfile,$conf_text)===false){
	echo "<div style='color:red'>".$msgstr["cwritefile"].": ".$configfile."</div>";
}else{
	echo "<h3>".$msgstr["updatedfile"]." ".$configfile."</h3>";
	echo nl2br(htmlspecialchars($conf_text,ENT_QUOTES,"ISO-8859-1"));
}
?>
</div>
</div>
<?php
include("../common/footer.php");
?>