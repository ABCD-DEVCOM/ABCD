<?php
/*
* @file        diagnostico.php
* @author      Guilda Ascencio
* @author      Roger Craveiro Guilherme
* @date        2022-02-10
* @description Checks the installation of the OPAC, its languages and the
*              files of each database. Each line says what was checked, why it
*              matters and what to do.
*
* CHANGE LOG:
* 2022-02-10 (Roger Craveiro Guilherme): Initial version.
* 2025-08-23 rogercgui: Fixed bugs in lines 205, 221, and 223 related to the failure to locate the lang.tab file.
* 2025-11-01 rogercgui: Refactored layout for clarity (General vs. Per-Base config).
* 2025-11-01 rogercgui: Removed obsolete check for select_record.pft.
* 2025-11-01 rogercgui: Added check for record_toolbar.tab.
* 2025-11-02 rogercgui: Added actionable links (download/create) for missing files as requested.
* 2025-11-02 rogercgui: Added detailed WXIS script check and new file checks (facetas, colecciones, etc).
* 2026-12-03 rogercgui: Checks moved to inc_diagnostics.php (also used by the dashboard).
* 2026-12-03 rogercgui: Rewritten: summary at the top; one table per section with
*                       status (error, warning, optional, OK), explanation and
*                       action; levels follow what the OPAC really needs; WXIS
*                       program of each database; _colecciones.tab read from the
*                       folder of the database (where it is saved).
* 2026-12-31 rogercgui: State of cgi-bin (common/inc_cgi_check.php).
*/

$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/tools/diagnostics";
// About the whole server, not only the OPAC of the databases folder: CENTRAL_ALL
$opac_cfg_rights = array("CENTRAL_ALL");
include("conf_opac_top.php");
include "../../common/inc_div-helper.php";

// Checks: $sections, $count, $problems, $icons, $status_text (inc_diagnostics.php)
include("inc_diagnostics.php");

function dx_section_table(array $items): void
{
	global $icons, $status_text, $msgstr;
	echo "<table class=\"table striped dx-table\"><thead><tr><th style=\"width:110px\">" . dx_t("tit_status") . "</th><th>" . dx_t("dx_col_check") . "</th><th style=\"width:130px\"></th></tr></thead><tbody>\n";
	foreach ($items as $it) {
		echo "<tr class=\"dx-" . $it["status"] . "\"><td style=\"white-space:nowrap\">" . $icons[$it["status"]] . " " . $status_text[$it["status"]] . "</td><td>";
		echo "<strong>" . dx_h($it["label"]) . "</strong>";
		if ($it["note"] !== "") echo " &mdash; " . dx_h($it["note"]);
		echo "<br><small>" . dx_h($it["help"]) . "</small>";
		if ($it["path"] !== "") echo "<br><code style=\"font-size:11px\">" . htmlspecialchars($it["path"]) . "</code>";
		echo "</td><td>";
		if ($it["action"]) {
			$blank = !empty($it["action"]["blank"]) ? " target=\"_blank\" rel=\"noopener\"" : "";
			echo "<a class=\"bt bt-" . ($it["status"] == "ok" ? "gray" : "blue") . "\" href=\"" . htmlspecialchars($it["action"]["href"]) . "\"$blank>" . dx_h($it["action"]["label"]) . "</a>";
		}
		echo "</td></tr>\n";
	}
	echo "</tbody></table>\n";
}
?>

<script>
	var idPage = "general";

	// Creates dr_path.def of the database (Central page of the database parameters)
	function dxDrPath(base) {
		var form = document.createElement("form");
		form.method = "post";
		form.action = "../editar_abcd_def.php";
		[["Opcion", "dr_path"], ["base", base]].forEach(function (f) {
			var input = document.createElement("input");
			input.type = "hidden";
			input.name = f[0];
			input.value = f[1];
			form.appendChild(input);
		});
		document.body.appendChild(form);
		form.submit();
	}
</script>

<style>
	.dx-summary { padding: 12px 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #ddd; background: #f9f9f9; }
	.dx-summary ul { margin: 8px 0 0 0; }
	.dx-table { width: 100%; }
	.dx-table td { vertical-align: top; }
	.dx-table tr.dx-error td:first-child { color: #dc3545; font-weight: bold; }
	.dx-table tr.dx-warn td:first-child { color: #8a6d00; font-weight: bold; }
	details.dx-db { border: 1px solid #ddd; border-radius: 5px; margin-bottom: 10px; padding: 5px 10px; }
	details.dx-db summary { cursor: pointer; font-weight: bold; padding: 5px 0; }
</style>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr['cfg_diagnosis']; ?></h3>
		<p><?php echo dx_t("dx_intro"); ?></p>
		<p>
			<?php foreach (["error", "warn", "info", "ok"] as $st) echo $icons[$st] . " <strong>" . $status_text[$st] . "</strong>: " . dx_t("dx_legend_" . $st) . "<br>"; ?>
		</p>

		<?php if (is_file(__DIR__ . "/../../common/inc_cgi_check.php")) { include_once __DIR__ . "/../../common/inc_cgi_check.php"; abcd_cgi_check(false); } ?>

		<div class="dx-summary">
			<?php if ($count["error"] == 0 and $count["warn"] == 0) { ?>
				<?php echo $icons["ok"]; ?> <strong><?php echo dx_t("dx_summary_ok"); ?></strong>
			<?php } else { ?>
				<strong><?php echo dx_t("dx_summary", ["errors" => $count["error"], "warnings" => $count["warn"]]); ?></strong>
				<ul>
					<?php foreach ($problems as $p) {
						echo "<li>" . $icons[$p[1]["status"]] . " <a href=\"#" . $p[0]["id"] . "\" onclick=\"var d=document.getElementById('" . $p[0]["id"] . "'); if (d && d.tagName=='DETAILS') d.open=true;\">" . dx_h($p[0]["title"]) . "</a>: " . dx_h($p[1]["label"]) . ($p[1]["note"] !== "" ? " &mdash; " . dx_h($p[1]["note"]) : "") . "</li>";
					} ?>
				</ul>
			<?php } ?>
		</div>

		<?php
		$db_title_done = false;
		foreach ($sections as $sec) {
			$errors = count(array_filter($sec["items"], function ($it) { return $it["status"] == "error"; }));
			$warns = count(array_filter($sec["items"], function ($it) { return $it["status"] == "warn"; }));
			if (empty($sec["base"])) {
				echo "<h4 id=\"" . $sec["id"] . "\" class=\"mt-3\">" . dx_h($sec["title"]) . "</h4>\n";
				dx_section_table($sec["items"]);
				continue;
			}
			if (!$db_title_done) {
				echo "<h4 class=\"mt-3\">" . dx_t("dx_sec_dbs", ["lang" => htmlspecialchars($lang)]) . "</h4>\n";
				echo "<p><small>" . dx_t("dx_dbs_lang_note") . "</small></p>\n";
				$db_title_done = true;
			}
			echo "<details class=\"dx-db\" id=\"" . $sec["id"] . "\"" . (($errors + $warns) > 0 ? " open" : "") . "><summary>";
			echo ($errors ? $icons["error"] : ($warns ? $icons["warn"] : $icons["ok"])) . " " . dx_h($sec["title"]);
			if ($errors + $warns > 0) echo " <small>(" . dx_t("dx_summary", ["errors" => $errors, "warnings" => $warns]) . ")</small>";
			echo "</summary>\n";
			dx_section_table($sec["items"]);
			echo "</details>\n";
		}
		if (!$db_title_done) {
			echo "<h4 class=\"mt-3\">" . dx_t("dx_sec_dbs", ["lang" => htmlspecialchars($lang)]) . "</h4><p>" . dx_t("dx_no_databases") . "</p>";
		}
		?>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
