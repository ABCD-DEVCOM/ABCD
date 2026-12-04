<?php
/*
* @file        pagina_inicio.php
* @description Home page of the OPAC (site): sections (text, opening hours,
*              records of a database, external page) in the order chosen
*              here, saved in opac_conf/<lang>/site_home.json, as the home
*              page of a database (presentacion_base.php). While there is no
*              site_home.json the OPAC shows the older site.info.
*
* CHANGE LOG:
* 2026-12-03 rogercgui Same sections editor as the home page of a database
*                      (inc_home_sections.php). site.info is read as one section.
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/appearance/cms-layout#1-the-home-page-home_1html";
include "../../common/inc_div-helper.php";
include_once($ABCD_scripts_path . $opac_path . "functions/base_home.php");
include("inc_home_sections.php");
?>
<script>
	var idPage = "apariencia";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
	<h3><?php echo $msgstr["first_page"]; ?></h3>

<?php
$lang = basename($_REQUEST["lang"] ?? $lang);

// Databases of the OPAC, for the records sections
$bases = [];
if (file_exists($db_path . "opac_conf/" . $lang . "/bases.dat")) {
	foreach (file($db_path . "opac_conf/" . $lang . "/bases.dat") as $value) {
		$x = explode('|', trim($value));
		if ($x[0] != "" and opac_base_home_valid_name($x[0])) {
			$bases[$x[0]] = $x[0] . " - " . bh_to_utf8($x[1] ?? $x[0]);
		}
	}
}

// Save: the form stays open
$saved = null;
if (isset($_POST["Opcion"]) and $_POST["Opcion"] == "Guardar") {
	$saved = opac_site_home_write($db_path, $lang, bh_posted_sections());
}

$config = opac_site_home_read($db_path, $lang);
$opac_url = rtrim($server_url, '/') . "/" . rtrim($opac_path, '/') . "/?lang=" . urlencode($lang);
?>

<p><?php echo bh_msg("sh_help", "The home page of the OPAC is made of the sections below, in this order. Sections that are not shown are kept for later."); ?>
	<a href="<?php echo htmlspecialchars($opac_url); ?>" target="_blank"><?php echo bh_msg("bh_view", "View in the OPAC"); ?> &#8599;</a></p>

<?php
if ($saved === true) echo '<div class="bh-msg ok">' . bh_msg("bh_saved", "Home page saved.") . ' <small>(opac_conf/' . $lang . '/site_home.json)</small></div>';
if ($saved === false) echo '<div class="bh-msg err">' . bh_msg("bh_not_saved", "The home page could not be saved. Check the permissions of the folder") . ' opac_conf/' . $lang . '</div>';
if (!empty($bh_upload_errors)) echo opac_cfg_message("warning", bh_msg("bh_slide_upload_error", "Image not accepted (JPG, PNG, GIF or WebP up to the upload limit of PHP)"), implode(", ", $bh_upload_errors));
if ($saved === null and $config["origin"] == "info") echo '<div class="bh-msg ok">' . bh_msg("sh_old_info", "The OPAC shows the older home page (site.info), loaded below as a section. When you save, the sections are used.") . '</div>';

bh_editor($config["sections"], "pagina_inicio.php", ["lang" => $lang], $bases, bh_msg("sh_empty", "No sections: the OPAC shows the older home page (site.info), if there is one."));
?>
	</div>
</div>
<?php include("../../common/footer.php"); ?>
