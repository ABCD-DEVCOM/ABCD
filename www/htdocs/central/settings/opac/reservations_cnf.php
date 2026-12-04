<?php

/* Modifications
2021-02-03 guilda execute in  opac/config  the option Statment, renovation and reserve -> Web renovation.
2021-02-03 guilda Check the url and paths are OK, $CentralHttp defined in central/config_opac.php specifies the url to be used to access the ABCD central/circulation module.
2021-02-03 guilda In this way the same scripts used in central are used in the opac
2026-12-04 rogercgui Checks shown as a list; help on the documentation site
*/

include ("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/circulation";
include "../../common/inc_div-helper.php";

?>

<script>
var idPage="loan_conf";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
			<?php include("conf_opac_menu.php");?>
	</div>
	<div class="formContent col-9 m-2">
	<h3><?php echo $msgstr["cfg_WEBRESERVATION"];?></h3>

<form name="reserva" method="post">
<input type="hidden" name="lang" value="<?php echo opac_cfg_out($lang);?>">

    <?php

/*
if (isset($_REQUEST["Opcion"]) and $_REQUEST["Opcion"]=="Guardar"){
	echo "<p><h4>".$msgstr["save"]." ".$msgstr["pft_res"]." ".$msgstr["in"]." ";
    echo $db_path."reserve/pfts/".$_REQUEST["lang"]."</h4>";
	echo "<p><strong>opac_reserve_h.txt</strong>";
	$fp=fopen($_REQUEST["db_path"]."reserve/pfts/".$_REQUEST["lang"]."/opac_reserve_h.txt","w");
	fwrite($fp,$msgstr["tit_nc"]."\n") ;
	fwrite($fp,$msgstr["tit_tit"]."\n");
	fwrite($fp,$msgstr["tit_rdate"]."\n");
	fwrite($fp,$msgstr["tit_wait"]."\n");
	fwrite($fp,$msgstr["tit_fcan"]."\n");
	fwrite($fp,$msgstr["tit_fpres"]."\n");
	fwrite($fp,$msgstr["tit_status"]."\n");
	fclose($fp);
	echo " ".$msgstr["updated"];
	echo "<p><strong>opac_reserve.pft</strong>";
	$fin=file("opac_reserve.pft");
	$fp=fopen($_REQUEST["db_path"]."reserve/pfts/".$_REQUEST["lang"]."/opac_reserve.pft","w");
	foreach ($fin as $value){
		fwrite($fp,$value);
	}
	fclose($fp);
	echo " ".$msgstr["updated"];
	die;
}
*/
$checks = [];
$online = (($opac_gdef['ONLINESTATMENT'] ?? "") == "Y");
$checks[] = opac_cfg_check($online ? "ok" : "warning", $msgstr["cfg_ONLINESTATMENT"] . ": " . ($online ? $msgstr["is_set"] : $msgstr["is_not_set"]));
$reserve = (($opac_gdef['WEBRESERVATION'] ?? "") == "Y");
$checks[] = opac_cfg_check($reserve ? "ok" : "info", $msgstr["cfg_WEBRESERVATION"] . ": " . ($reserve ? $msgstr["is_set"] : $msgstr["is_not_set"]));
$checks[] = opac_cfg_check(is_dir($db_path . "reserve") ? "ok" : "error", $msgstr["reserve_db"] . " (reserve)", $db_path . "reserve");
$checks[] = opac_cfg_check(file_exists(abcd_par_path("reserve")) ? "ok" : "error", "reserve.par", abcd_par_path("reserve"));
echo opac_cfg_message("info", strip_tags($msgstr["ols_required"]));
echo "<ul class=\"opac-checks\">" . implode("\n", $checks) . "</ul>";
/*echo "<p><h3>".$msgstr["pft_res"]." (reserve database)</h3>";
if (!is_dir($db_path."reserve/pfts/".$_REQUEST["lang"])){
	echo "<font color=red><strong>",$msgstr["miss_folder"]." ".$db_path."reserve/pfts/".$_REQUEST["lang"];
}

if (is_dir($db_path."reserve/pfts/".$_REQUEST["lang"])){
	echo "<strong>opac_reserve_h.txt</strong><p>";
	echo "<xmp>";
	echo $msgstr["tit_nc"]."\n";
	echo $msgstr["tit_tit"]."\n";
	echo $msgstr["tit_rdate"]."\n";
	echo $msgstr["tit_wait"]."\n";
	echo $msgstr["tit_fcan"]."\n";
	echo $msgstr["tit_fpres"]."\n";
	echo $msgstr["tit_status"]."\n";
	echo "</xmp>";
	echo "<hr>";
	echo "<strong>opac_reserve.pft</strong><p>";
	$fp=file("opac_reserve.pft");
	echo "<xmp>";
	foreach ($fp as $value){
		if ($charset=="UTF-8")
			echo mb_convert_encoding($value,'UTF-8', 'ISO-8859-1');;
		else
			echo $value;
	}
    echo "</xmp><p>";
    echo "<input type=hidden name=Opcion value=Guardar>\n";
    echo "<input type=submit name=formating value=\"".$msgstr["save"]." ".$msgstr["pft_res"]." ".$msgstr["in"]." ";
    echo $db_path."reserve/pfts/".$_REQUEST["lang"]."\">";
    echo "<form>\n";
	//if (!file_exists($db_path."reserve/pfts/".$_REQUEST["lang"]))
}
*/
?>

</form>



</div>
</div>
</div>

<?php include ("../../common/footer.php"); ?>