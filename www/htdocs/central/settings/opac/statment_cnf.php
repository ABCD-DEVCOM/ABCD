<?php
/*
* @file        statment_cnf.php
* @description Online statement of the user account (ONLINESTATMENT): checks
*              of what the OPAC needs to show it. Nothing is saved here; the
*              option is turned on in Parameters.
* CHANGE LOG:
* 2026-12-04 rogercgui Checks shown as a list; Web_Dir checked as a folder
*                      (it was always "Wrong folder"); help on the documentation site
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/circulation";
include "../../common/inc_div-helper.php";

$checks = [];
$online = (($opac_gdef['ONLINESTATMENT'] ?? "") == "Y");
$checks[] = opac_cfg_check($online ? "ok" : "info", $msgstr["cfg_ONLINESTATMENT"] . ": " . ($online ? $msgstr["is_set"] : $msgstr["is_not_set"]));
$web_dir = $Web_Dir ?? "";
$checks[] = opac_cfg_check(($web_dir !== "" and is_dir($web_dir)) ? "ok" : "error", $msgstr["cfg_Web_Dir"], $web_dir);
$checks[] = opac_cfg_check(is_dir($db_path . "circulation") ? "ok" : "error", "circulation", $db_path . "circulation");
foreach (["trans" => "trans_db", "suspml" => "suspml_db", "users" => "users_db"] as $db => $label) {
	$checks[] = opac_cfg_check(is_dir($db_path . $db) ? "ok" : "error", $msgstr[$label] . " (" . $db . ")", $db_path . $db);
	$checks[] = opac_cfg_check(file_exists(abcd_par_path($db)) ? "ok" : "error", $db . ".par", abcd_par_path($db));
}

// Databases of the OPAC configured in the loans system (<base>/loans/<lang>/)
$db_checks = [];
$bases_dat = $db_path . "opac_conf/" . $lang . "/bases.dat";
if (!is_file($bases_dat)) {
	$db_checks[] = opac_cfg_check("error", $msgstr["missing"], "opac_conf/" . $lang . "/bases.dat");
} else {
	foreach (file($bases_dat, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
		$key = trim(explode('|', $line)[0]);
		if ($key === "") continue;
		$dir = $db_path . $key . "/loans/" . $lang;
		$has_files = is_dir($dir) && count(array_filter(scandir($dir), function ($f) use ($dir) {
			return $f[0] != "." && is_file($dir . "/" . $f);
		})) > 0;
		$db_checks[] = opac_cfg_check($has_files ? "ok" : "warning", $key . ": " . ($has_files ? $msgstr["cf_loans"] : $msgstr["ncf_loans"]), $dir);
	}
}
?>

<script>
	var idPage = "loan_conf";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["cfg_ONLINESTATMENT"]; ?></h3>
		<p><?php echo $msgstr["onlinestatment_isset"]; ?></p>
		<?php echo opac_cfg_message("info", strip_tags($msgstr["parm_cnf_menu"])); ?>

		<ul class="opac-checks"><?php echo implode("\n", $checks); ?></ul>

		<h4><?php echo $msgstr["check_conf"]; ?></h4>
		<ul class="opac-checks"><?php echo implode("\n", $db_checks); ?></ul>

		<?php if (!empty($OpacHttp)) { ?>
			<p><?php echo $msgstr["chk_opachttp"]; ?> <a href="<?php echo opac_cfg_out($OpacHttp); ?>" target="_blank"><?php echo opac_cfg_out($OpacHttp); ?></a></p>
		<?php } ?>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
