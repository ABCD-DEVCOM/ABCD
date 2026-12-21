<?php
/*
* @file        renovation_cnf.php
* @description Web renewal of loans (WEBRENOVATION): checks of what the OPAC
*              needs. Nothing is saved here; the option is turned on in
*              Parameters.
* CHANGE LOG:
* 2026-12-04 rogercgui Checks shown as a list; help on the documentation site
* 2026-12-21 rogercgui Renewal runs the code of Central directly: checks of
*                    opac_statment_call.php and of the Central URL removed.
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/circulation";
include "../../common/inc_div-helper.php";

$checks = [];
$checks[] = opac_cfg_check(is_dir($ABCD_scripts_path) ? "ok" : "error", '$ABCD_scripts_path', $ABCD_scripts_path);
$checks[] = opac_cfg_check((!empty($Web_Dir) and is_dir($Web_Dir)) ? "ok" : "error", $msgstr["cfg_Web_Dir"], $Web_Dir ?? "");
$checks[] = opac_cfg_check(is_dir($CentralPath . "circulation") ? "ok" : "error", '$CentralPath', $CentralPath . "circulation/");
// The OPAC renews with the code of Central (circ_renew()), included directly
$checks[] = opac_cfg_check(is_file($CentralPath . "circulation/inc_renew.php") ? "ok" : "error", "inc_renew.php", $CentralPath . "circulation/inc_renew.php");
$online = (($opac_gdef['ONLINESTATMENT'] ?? "") == "Y");
$checks[] = opac_cfg_check($online ? "ok" : "warning", $msgstr["cfg_ONLINESTATMENT"] . ": " . ($online ? $msgstr["is_set"] : $msgstr["is_not_set"]));
$renew = (($opac_gdef['WEBRENOVATION'] ?? "") == "Y");
$checks[] = opac_cfg_check($renew ? "ok" : "info", $msgstr["cfg_WEBRENOVATION"] . ": " . ($renew ? $msgstr["is_set"] : $msgstr["is_not_set"]));
?>

<script>
	var idPage = "loan_conf";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["cfg_WEBRENOVATION"]; ?></h3>
		<?php echo opac_cfg_message("info", strip_tags($msgstr["ols_required"]) . " " . strip_tags($msgstr["parm_cnf_menu"])); ?>
		<ul class="opac-checks"><?php echo implode("\n", $checks); ?></ul>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
