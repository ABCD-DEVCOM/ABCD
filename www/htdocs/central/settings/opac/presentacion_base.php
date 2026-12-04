<?php
/*
* @file        presentacion_base.php
* @description Home page of a database in the OPAC: sections (text, opening
*              hours, records, external page) in the order chosen here, saved
*              in <base>/opac/<lang>/<base>_home.json (see opac/functions/base_home.php).
*
* CHANGE LOG:
* 2026-12-03 rogercgui Sections editor (OPAC themes, part 9). Saving keeps the form open.
*                      The file name comes from the database, no longer from the request.
* 2026-12-03 rogercgui The editor moved to inc_home_sections.php (shared with pagina_inicio.php)
* 2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
*/
include ("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/databases/database-home";
include "../../common/inc_div-helper.php";
include_once($ABCD_scripts_path . $opac_path . "functions/base_home.php");
include ("inc_home_sections.php");
?>

<script>
	var idPage="db_configuration";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
			<?php include("conf_opac_menu.php");?>
	</div>
	<div class="formContent col-9 m-2">
	<?php include("menu_dbbar.php");  ?>
	<h3><?php echo $msgstr["base_home"];?></h3>

<?php
if (isset($_REQUEST["lang"])) $_SESSION["lang"]=$_REQUEST["lang"];

if (!isset($_SESSION["permiso"])){
	echo opac_cfg_message("error", $msgstr["invalidright"])."</div></div>";
	include ("../../common/footer.php");
	die;
}
$lang=basename($_REQUEST["lang"] ?? $lang);

// Database of the page (must be in bases.dat)
$base="";
$nombre_base="";
if (file_exists($db_path."opac_conf/".$lang."/bases.dat")){
	foreach (file($db_path."opac_conf/".$lang."/bases.dat") as $value){
		$x=explode('|',trim($value));
		if (isset($_REQUEST["base"]) and $x[0]!="" and $x[0]==$_REQUEST["base"]){
			$base=$x[0];
			$nombre_base=$x[1] ?? $x[0];
		}
	}
}else{
	echo opac_cfg_message("error", $msgstr["missing"], "opac_conf/".$lang."/bases.dat");
}
if ($base=="" or !opac_base_home_valid_name($base)){
	echo "</div></div>";
	include ("../../common/footer.php");
	die;
}

// Save: the form stays open
$saved=null;
if (isset($_POST["Opcion"]) and $_POST["Opcion"]=="Guardar"){
	$saved=opac_base_home_write($db_path,$base,$lang,bh_posted_sections());
}

$config=opac_base_home_read($db_path,$base,$lang);
$opac_url=rtrim($server_url,'/')."/".rtrim($opac_path,'/')."/?lang=".urlencode($lang)."&base=".urlencode($base);
?>

<h2><?php echo bh_out($base." - ".$nombre_base);?></h2>
<p><?php echo bh_msg("bh_help","The home page of the database in the OPAC is made of the sections below, in this order. Sections that are not shown are kept for later.");?>
	<a href="<?php echo htmlspecialchars($opac_url);?>" target="_blank"><?php echo bh_msg("bh_view","View in the OPAC");?> &#8599;</a></p>

<?php
if ($saved===true) echo '<div class="bh-msg ok">'.bh_msg("bh_saved","Home page saved.").' <small>('.$base.'/opac/'.$lang.'/'.$base.'_home.json)</small></div>';
if ($saved===false) echo '<div class="bh-msg err">'.bh_msg("bh_not_saved","The home page could not be saved. Check the permissions of the folder").' '.$base.'/opac/'.$lang.'</div>';
if (!empty($bh_upload_errors)) echo opac_cfg_message("warning", bh_msg("bh_slide_upload_error", "Image not accepted (JPG, PNG, GIF or WebP up to the upload limit of PHP)"), implode(", ", $bh_upload_errors));
if ($saved===null and $config["origin"]=="info") echo '<div class="bh-msg ok">'.bh_msg("bh_old_info","This database uses the older home page file (opac_conf/".$lang."/".$base."_home.info). When you save, it is kept in the new format.").'</div>';

$hidden=["base"=>$base,"lang"=>$lang];
if (isset($_REQUEST["conf_level"])) $hidden["conf_level"]=$_REQUEST["conf_level"];
bh_editor($config["sections"],"presentacion_base.php",$hidden,[],bh_msg("bh_empty","No sections: the OPAC shows the home page of the site."));
?>
</div>
</div>

<?php include ("../../common/footer.php"); ?>
