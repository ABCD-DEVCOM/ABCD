<?php
/*
* @file        external_sources.php
* @description External sources searched by the OPAC ("Other sources" block
*              of the results): turn each source on or off for the OPAC,
*              give the key of a contract, add the institution's own SRU
*              servers and test any of them with a real search. The sources
*              of the cataloguing are chosen in Central > Z39.50 > SRU
*              (dbadmin/sru_conf.php), by the people in charge of it.
*              Saved in bases/external_sources.json (see
*              central/common/external/sources.php and admin.php).
* CHANGE LOG:
* 2026-12-04 rogercgui Created (external sources, part 3)
* 2026-12-04 rogercgui "Other sources" block of the OPAC (EXTERNAL_SOURCES in
*                      opac.def) and search page of custom sources (part 4)
* 2026-12-05 rogercgui Only the OPAC use; table and actions shared with the
*                      cataloguing page (common/external/admin.php, part 6)
*/
// About the whole server, not only the OPAC of the databases folder: CENTRAL_ALL
$opac_cfg_rights = array("CENTRAL_ALL");
include("conf_opac_top.php");
require_once dirname(__DIR__, 2) . "/common/external/admin.php";

$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/external-sources";
include "../../common/inc_div-helper.php";

$file = abcd_ext_local_file($db_path);
$opac_def = $db_path . "opac_conf/opac.def";

$state = abcd_ext_admin_handle("opac", $db_path, $msgstr);
// The "Other sources" block of the results is saved with the table
if ($state["opcion"] === "Guardar" && !opac_cfg_def_set($opac_def, ["EXTERNAL_SOURCES" => !empty($_POST["opac_block"]) ? "Y" : "N"])) {
	$state["messages"][] = ["error", $msgstr["ext_not_saved"], $opac_def];
}

$opac_def_values = is_file($opac_def) ? (parse_ini_file($opac_def, false, INI_SCANNER_RAW) ?: []) : [];
$opac_block = strtoupper(trim((string) ($opac_def_values["EXTERNAL_SOURCES"] ?? "N"))) === "Y";
$form_extra = '<fieldset class="ext-opac"><legend>' . $msgstr["ext_opac_title"] . '</legend>'
	. '<label><input type="checkbox" name="opac_block" value="Y"' . ($opac_block ? ' checked' : '') . '> ' . $msgstr["ext_opac_show"] . '</label>'
	. '<br><small>' . $msgstr["ext_opac_help"] . '</small></fieldset>';
?>

<script>
	var idPage = "general";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["ext_title"]; ?></h3>
		<p><?php echo $msgstr["ext_intro_opac"]; ?></p>
		<code><?php echo htmlspecialchars($file, ENT_QUOTES, "UTF-8"); ?></code>
		<hr>
		<?php abcd_ext_admin_render("opac", $state, $msgstr, [
			"hidden" => ["lang" => $lang],
			"message" => "opac_cfg_message",
			"form_extra" => $form_extra,
			"other_page" => $msgstr["ext_other_catalog"],
		]); ?>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
