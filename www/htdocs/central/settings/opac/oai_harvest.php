<?php
/*
* @file        oai_harvest.php
* @description OAI-PMH harvest into the replica base extsrc: repositories of
*              other institutions (address, metadata format, set, first
*              date), harvest now or continue a long harvest, harvest all
*              again, remove a repository with its records. Repositories in
*              bases/external_sources.json ("harvest"), state and records in
*              bases/extsrc (see central/common/external/harvest.php).
*              Scheduled harvests: common/external/tools/oai_harvest.php.
* CHANGE LOG:
* 2026-12-05 rogercgui Created (external sources, part 7: harvesting)
*/
// About the whole server, not only the OPAC of the databases folder: CENTRAL_ALL
$opac_cfg_rights = array("CENTRAL_ALL");
include("conf_opac_top.php");
require_once dirname(__DIR__, 2) . "/common/external/harvest.php";

$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/external-sources";
include "../../common/inc_div-helper.php";

// Seconds of harvest for each click (a longer harvest goes on with "Continue")
const OAI_PAGE_TIME = 40;

$e = function ($text) {
	return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
};
$t = function (string $key, array $values = []) use ($msgstr) {
	$text = $msgstr[$key] ?? $key;
	foreach ($values as $name => $value) $text = str_replace("{" . $name . "}", (string) $value, $text);
	return $text;
};

$messages = [];
$describe = null;
$opcion = $_POST["Opcion"] ?? "";
$list = abcd_ext_harvest_list($db_path);
$target = (string) ($_POST["harvest"] ?? "");
$continue_id = "";

if ($opcion === "Guardar") {
	foreach ($list as $id => $h) $list[$id]["enabled"] = !empty($_POST["enabled"][$id]);
	$messages[] = abcd_ext_harvest_save_list($list, $db_path) ? ["success", $t("oai_saved"), ""] : ["error", $t("ext_not_saved"), abcd_ext_local_file($db_path)];
} elseif ($opcion === "Crear") {
	$r = abcd_ext_replica_create($db_path);
	$messages[] = $r["ok"] ? ["success", $t("oai_base_created"), ""] : ["error", $t("oai_error"), $r["error"]];
} elseif (in_array($opcion, ["Coletar", "Recomecar"], true) && isset($list[$target])) {
	@set_time_limit(OAI_PAGE_TIME + 120);
	session_write_close();
	$r = abcd_ext_harvest_run($list[$target], $db_path, ["time_limit" => OAI_PAGE_TIME, "restart" => $opcion === "Recomecar"]);
	$line = $t("oai_result", ["name" => $list[$target]["name"], "pages" => $r["pages"], "added" => $r["added"], "updated" => $r["updated"], "deleted" => $r["deleted"], "time" => $r["time"]]);
	if (!$r["ok"]) {
		$messages[] = ["error", $t("oai_error") . ": " . $r["error"], ""];
		if ($r["pages"] > 1) $messages[] = ["info", $line, ""];
	} elseif ($r["complete"]) {
		$messages[] = ["success", $line . " " . $t("oai_result_done"), ""];
	} else {
		$messages[] = ["warning", $line . " " . $t("oai_result_more"), ""];
		$continue_id = $target;
	}
} elseif ($opcion === "Eliminar" && isset($list[$target])) {
	$removed = abcd_ext_replica_remove_harvest($target, $db_path);
	unset($list[$target]);
	$messages[] = abcd_ext_harvest_save_list($list, $db_path) ? ["success", $t("oai_removed", ["n" => $removed]), ""] : ["error", $t("ext_not_saved"), abcd_ext_local_file($db_path)];
} elseif ($opcion === "Consultar") {
	$url = trim((string) ($_POST["new_url"] ?? ""));
	$identify = abcd_ext_oai_identify($url);
	if (!$identify["ok"]) {
		$messages[] = ["error", $t("oai_error") . ": " . $identify["error"], $identify["url"]];
	} else {
		$describe = abcd_ext_oai_describe($url);
		$describe["identify"] = $identify;
		if (!$describe["ok"]) $messages[] = ["error", $t("oai_error") . ": " . $describe["error"], ""];
	}
} elseif ($opcion === "Agregar") {
	$new = [
		"id" => trim((string) ($_POST["new_id"] ?? "")),
		"name" => trim((string) ($_POST["new_name"] ?? "")),
		"url" => trim((string) ($_POST["new_url"] ?? "")),
		"prefix" => trim((string) ($_POST["new_prefix"] ?? "")),
		"set" => trim((string) ($_POST["new_set"] ?? "")),
		"from" => trim((string) ($_POST["new_from"] ?? "")),
		"marc_format" => ($_POST["new_marc_format"] ?? "") === "UNIMARC" ? "UNIMARC" : "MARC21",
		"enabled" => false,
	];
	if (!abcd_ext_harvest_valid($new)) {
		$messages[] = ["error", $t("oai_err_fields"), ""];
	} elseif (isset($list[$new["id"]])) {
		$messages[] = ["error", $t("oai_err_exists"), $new["id"]];
	} else {
		$list[$new["id"]] = $new;
		if (abcd_ext_harvest_save_list($list, $db_path)) {
			$messages[] = ["success", $t("oai_added"), ""];
			$opcion = "";
		} else {
			$messages[] = ["error", $t("ext_not_saved"), abcd_ext_local_file($db_path)];
		}
	}
}

$info = abcd_ext_replica_info($db_path);
$state = abcd_ext_harvest_state($db_path);
$records = $info["exists"] ? abcd_ext_replica_count($db_path) : 0;
$keep_form = in_array($opcion, ["Consultar", "Agregar"], true);
$val = function (string $name, string $default = "") use ($e, $keep_form) {
	return $e($keep_form ? ($_POST[$name] ?? $default) : $default);
};
$hidden = '<input type="hidden" name="lang" value="' . $e($lang) . '">';
$known = array_diff_key(abcd_ext_known_repositories(), $list);
// Known repositories by country name, then by name
$known_by_country = [];
foreach ($known as $r) $known_by_country[abcd_ext_country_name($r["country"], (string) $lang)][] = $r;
$sort_text = function (string $a, string $b): int {
	return class_exists("Collator") ? (new Collator("root"))->compare($a, $b) : strcasecmp($a, $b);
};
uksort($known_by_country, $sort_text);
foreach ($known_by_country as &$repositories) usort($repositories, function ($a, $b) use ($sort_text) { return $sort_text($a["name"], $b["name"]); });
unset($repositories);
$cli = "php " . str_replace("\\", "/", dirname(__DIR__, 2)) . "/common/external/tools/oai_harvest.php";
?>

<script>
	var idPage = "general";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $t("oai_title"); ?></h3>
		<p><?php echo $t("oai_intro"); ?></p>
		<?php foreach ($messages as [$type, $text, $detail]) echo opac_cfg_message($type, $text, $detail); ?>

		<section class="oai-box">
			<h4><?php echo $t("oai_base"); ?>: extsrc</h4>
			<?php if (!$info["structure"]) {
				echo opac_cfg_message("error", $t("oai_base_missing"), $info["dir"]);
			} elseif (!$info["exists"]) { ?>
				<form method="post" class="oai-inline">
					<?php echo $hidden; ?>
					<input type="hidden" name="Opcion" value="Crear">
					<span><?php echo $t("oai_base_none"); ?></span>
					<button type="submit" class="bt bt-green"><i class="fas fa-database"></i> <?php echo $t("oai_base_create"); ?></button>
				</form>
			<?php } else { ?>
				<p><?php echo $t("oai_base_records"); ?>: <strong><?php echo number_format($records, 0, ",", "."); ?></strong>
					<br><code><?php echo $e($info["db"]); ?></code></p>
			<?php } ?>
			<p><small><?php echo $t("oai_base_opac"); ?></small></p>
		</section>

		<h4><?php echo $t("oai_repos"); ?></h4>
		<?php if (!$list) { ?>
			<p><?php echo $t("oai_none"); ?></p>
		<?php } else { ?>
		<form method="post">
			<?php echo $hidden; ?>
			<input type="hidden" name="Opcion" value="Guardar">
			<div class="oai-table-wrap">
			<table class="table striped oai-table">
				<thead>
					<tr>
						<th scope="col"><?php echo $t("oai_col_on"); ?></th>
						<th scope="col"><?php echo $t("oai_col_name"); ?></th>
						<th scope="col"><?php echo $t("oai_col_state"); ?></th>
						<th scope="col"></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($list as $id => $h) {
					$s = $state[$id] ?? [];
					$unfinished = ($s["token"] ?? "") !== ""; ?>
					<tr<?php if ($id === $continue_id) echo ' class="oai-current"'; ?>>
						<td><input type="checkbox" name="enabled[<?php echo $e($id); ?>]" value="1" id="on-<?php echo $e($id); ?>" <?php if (!empty($h["enabled"])) echo "checked"; ?>></td>
						<td>
							<label for="on-<?php echo $e($id); ?>"><strong><?php echo $e($h["name"]); ?></strong></label> <small>(<?php echo $e($id); ?>)</small>
							<br><small class="oai-url"><?php echo $e($h["url"]); ?></small>
							<br><small><?php echo $e($h["prefix"]); ?><?php if ($h["set"] !== "") echo " &middot; set " . $e($h["set"]); ?><?php if ($h["from"] !== "") echo " &middot; " . $t("oai_from") . " " . $e($h["from"]); ?></small>
						</td>
						<td>
							<?php if (empty($s["last_run"])) { ?>
								<small><?php echo $t("oai_never"); ?></small>
							<?php } else { ?>
								<small><?php echo $t("oai_last_run"); ?>: <?php echo $e($s["last_run"]); ?>
								<?php if (($s["last_complete"] ?? "") !== "") echo "<br>" . $t("oai_until") . " " . $e($s["last_complete"]); ?>
								<?php if (!empty($s["last_counts"])) { $c = $s["last_counts"]; echo "<br>+" . (int) $c["added"] . " / ~" . (int) $c["updated"] . " / &minus;" . (int) $c["deleted"]; } ?></small>
								<?php if ($unfinished) echo '<br><small class="oai-warn">' . $t("oai_unfinished") . '</small>'; ?>
								<?php if (($s["last_error"] ?? "") !== "") echo '<br><small class="oai-err">' . $e($s["last_error"]) . '</small>'; ?>
							<?php } ?>
						</td>
						<td class="oai-actions">
							<button type="submit" class="bt <?php echo $unfinished ? "bt-green" : "bt-blue"; ?>" form="oai-action" name="harvest" value="<?php echo $e($id); ?>" onclick="document.getElementById('oai-opcion').value='Coletar'; oaiBusy(this)">
								<i class="fas fa-cloud-download-alt"></i> <?php echo $unfinished ? $t("oai_continue") : $t("oai_run"); ?></button>
							<button type="submit" class="bt bt-gray" form="oai-action" name="harvest" value="<?php echo $e($id); ?>" title="<?php echo $t("oai_restart"); ?>" aria-label="<?php echo $t("oai_restart"); ?>" onclick="document.getElementById('oai-opcion').value='Recomecar'; oaiBusy(this)"><i class="fas fa-redo"></i></button>
							<button type="submit" class="bt bt-red" form="oai-action" name="harvest" value="<?php echo $e($id); ?>" aria-label="<?php echo $t("oai_remove"); ?>" title="<?php echo $t("oai_remove"); ?>" onclick="if (!confirm(<?php echo $e(json_encode($t("oai_remove_confirm"))); ?>)) return false; document.getElementById('oai-opcion').value='Eliminar'"><i class="fas fa-trash"></i></button>
						</td>
					</tr>
				<?php } ?>
				</tbody>
			</table>
			</div>
			<p><button type="submit" class="bt bt-green"><i class="fas fa-save"></i> <?php echo $t("oai_save"); ?></button>
				<small><?php echo $t("oai_time_note", ["n" => OAI_PAGE_TIME]); ?></small></p>
		</form>
		<form id="oai-action" method="post">
			<?php echo $hidden; ?>
			<input type="hidden" name="Opcion" id="oai-opcion" value="Coletar">
		</form>
		<p><small><?php echo $t("oai_cron"); ?></small><br><code><?php echo $e($cli); ?></code></p>
		<?php } ?>

		<hr>
		<details <?php if ($keep_form) echo "open"; ?>>
			<summary><h4 class="oai-summary"><?php echo $t("oai_add"); ?></h4></summary>
			<form method="post" class="oai-add">
				<?php echo $hidden; ?>
				<input type="hidden" name="Opcion" id="oai-add-opcion" value="Agregar">
				<table class="table">
					<?php if ($known) { ?>
					<tr><td><label for="oai-known"><?php echo $t("oai_known"); ?></label></td>
						<td><select id="oai-known" onchange="oaiKnown(this)">
								<option value=""><?php echo $t("oai_known_choose"); ?></option>
								<?php foreach ($known_by_country as $country => $repositories) { ?>
								<optgroup label="<?php echo $e($country); ?>">
									<?php foreach ($repositories as $r) echo '<option value="' . $e($r["id"]) . '">' . $e($r["name"]) . ($r["checked"] === "" ? " &mdash; " . $t("oai_known_untested_short") : "") . '</option>'; ?>
								</optgroup>
								<?php } ?>
							</select>
							<br><small id="oai-known-notes"></small></td></tr>
					<?php } ?>
					<tr><td><label for="new_url"><?php echo $t("oai_url"); ?></label></td>
						<td><input type="url" id="new_url" name="new_url" size="60" required placeholder="https://repository.example.org/oai" value="<?php echo $val("new_url"); ?>">
							<button type="submit" class="bt bt-blue" formnovalidate onclick="document.getElementById('oai-add-opcion').value='Consultar'"><i class="fas fa-search"></i> <?php echo $t("oai_describe"); ?></button></td></tr>
					<?php if ($describe !== null && $describe["ok"]) { $id_info = $describe["identify"]; ?>
						<tr><td></td><td class="oai-describe">
							<strong><?php echo $e($id_info["name"]); ?></strong>
							<?php if ($id_info["earliest"] !== "") echo "<br><small>" . $t("oai_earliest") . " " . $e(substr($id_info["earliest"], 0, 10)) . "</small>"; ?>
							<br><small><?php echo $t("oai_formats"); ?>: <?php echo $e(implode(", ", $describe["formats"])); ?></small>
							<?php if ($describe["sets"]) echo "<br><small>" . $t("oai_sets") . ": " . count($describe["sets"]) . "</small>"; ?>
						</td></tr>
					<?php } ?>
					<tr><td><label for="new_id"><?php echo $t("oai_id"); ?></label></td>
						<td><input type="text" id="new_id" name="new_id" size="20" pattern="[a-z0-9][a-z0-9_\-]{0,39}" required value="<?php echo $val("new_id"); ?>"> <small><?php echo $t("oai_id_help"); ?></small></td></tr>
					<tr><td><label for="new_name"><?php echo $t("oai_name"); ?></label></td>
						<td><input type="text" id="new_name" name="new_name" size="50" required value="<?php echo $describe !== null && ($_POST["new_name"] ?? "") === "" ? $e($describe["identify"]["name"] ?? "") : $val("new_name"); ?>"></td></tr>
					<tr><td><label for="new_prefix"><?php echo $t("oai_prefix"); ?></label></td>
						<td><input type="text" id="new_prefix" name="new_prefix" size="20" required list="oai-formats" value="<?php echo $val("new_prefix", "oai_dc"); ?>">
							<select name="new_marc_format" aria-label="<?php echo $t("oai_marc"); ?>"><option value="MARC21">MARC 21</option><option value="UNIMARC" <?php if ($val("new_marc_format") === "UNIMARC") echo "selected"; ?>>UNIMARC</option></select>
							<br><small><?php echo $t("oai_prefix_help"); ?></small>
							<datalist id="oai-formats"><?php if ($describe !== null) foreach ($describe["formats"] as $f) echo '<option value="' . $e($f) . '">'; ?></datalist></td></tr>
					<tr><td><label for="new_set"><?php echo $t("oai_set"); ?></label></td>
						<td><input type="text" id="new_set" name="new_set" size="30" list="oai-sets" value="<?php echo $val("new_set"); ?>">
							<datalist id="oai-sets"><?php if ($describe !== null) foreach ($describe["sets"] as $spec => $name) echo '<option value="' . $e($spec) . '">' . $e($name) . '</option>'; ?></datalist>
							<small><?php echo $t("oai_set_help"); ?></small></td></tr>
					<tr><td><label for="new_from"><?php echo $t("oai_from"); ?></label></td>
						<td><input type="date" id="new_from" name="new_from" value="<?php echo $val("new_from"); ?>"> <small><?php echo $t("oai_from_help"); ?></small></td></tr>
				</table>
				<p><button type="submit" class="bt bt-green"><i class="fas fa-plus"></i> <?php echo $t("oai_add"); ?></button></p>
			</form>
		</details>
	</div>
</div>

<script>
	// Fill the form with a known repository
	var oaiRepositories = <?php echo json_encode($known, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
	function oaiKnown(select) {
		var r = oaiRepositories[select.value], notes = document.getElementById('oai-known-notes');
		if (!r) { notes.textContent = ''; return; }
		['url', 'id', 'name', 'prefix', 'set'].forEach(function (k) { document.getElementById('new_' + k).value = r[k] || ''; });
		document.querySelector('[name=new_marc_format]').value = r.marc_format || 'MARC21';
		notes.textContent = (r.checked ? <?php echo json_encode($t("oai_known_tested")); ?> + ' ' + r.checked + '. ' : <?php echo json_encode($t("oai_known_untested")); ?> + ' ') + (r.notes || '');
	}

	// The harvest takes up to a minute: show that the page is working
	function oaiBusy(button) {
		setTimeout(function () {
			document.querySelectorAll('.oai-actions button').forEach(function (b) { b.disabled = true; });
			button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + button.textContent;
		}, 0);
	}
</script>
<style>
	.oai-box { margin: 0 0 1rem; padding: .5rem 1rem; border: 1px solid #d1d5db; border-radius: .4rem; }
	.oai-inline { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
	.oai-table-wrap { overflow-x: auto; }
	.oai-table td { vertical-align: top; }
	.oai-actions { white-space: nowrap; }
	.oai-url { word-break: break-all; color: #555; }
	.oai-warn { color: #92400e; }
	.oai-err { color: #b91c1c; }
	.oai-current { outline: 2px solid #f59e0b; }
	.oai-summary { display: inline; cursor: pointer; }
	.oai-describe { background: #f3f4f6; }
</style>

<?php include("../../common/footer.php"); ?>
