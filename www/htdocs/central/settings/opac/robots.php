<?php
/*
* @file        robots.php
* @description Robots and indexing of the OPAC: what search engines may index,
*              which crawlers are asked to stay out (robots.txt), the sitemap
*              of the records and the public address of the OPAC.
*              Settings in opac.def (see inc_robots.php), lines of the
*              institution in opac_conf/robots_extra.txt. robots.txt is
*              written at the root of the site when the server allows it;
*              otherwise the page shows the text to copy there.
* CHANGE LOG:
* 2026-12-17 rogercgui Created (protection against crawlers)
* 2026-12-17 rogercgui Crawler check of the OPAC (opac_conf/bot_guard.json) and the
*                      blocks of the day
* 2026-12-18 rogercgui Limits per address and pages at the same time
* 2026-12-18 rogercgui robots.txt in the opac folder when the OPAC is at the root of its domain
*/
// About the whole server, not only the OPAC of the databases folder: CENTRAL_ALL
$opac_cfg_rights = array("CENTRAL_ALL");
include("conf_opac_top.php");
include_once("inc_robots.php");

$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/robots";
include "../../common/inc_div-helper.php";

$opac_def = $db_path . "opac_conf/opac.def";
$extra_file = opac_cfg_robots_extra_file($db_path);
$messages = [];

$read_def = static function () use ($opac_def): array {
	return is_file($opac_def) ? (parse_ini_file($opac_def, false, INI_SCANNER_RAW) ?: []) : [];
};
// Folders for robots.txt: the opac folder first when the OPAC is at the root of its domain
$targets_for = static function () use ($read_def, $ABCD_scripts_path): array {
	return opac_cfg_robots_targets($ABCD_scripts_path, opac_cfg_robots_opac_at_root(opac_cfg_robots_settings($read_def())));
};
$targets = $targets_for();

if (($_POST["Opcion"] ?? "") === "Guardar") {
	$opac_url = trim((string) ($_POST["opac_url"] ?? ""));
	if ($opac_url !== "" && !opac_cfg_robots_valid_url($opac_url)) {
		$messages[] = opac_cfg_message("error", $msgstr["rbt_url_invalid"], $opac_url);
		$opac_url = "";
	}
	$mode = (string) ($_POST["mode"] ?? "recommended");
	$values = [
		"ROBOTS_INDEX"       => !empty($_POST["index"]) ? "Y" : "N",
		"SITEMAP"            => !empty($_POST["sitemap"]) ? "Y" : "N",
		"OPAC_URL"           => $opac_url,
		"ROBOTS_TXT"         => in_array($mode, ["recommended", "allow_all", "block_all"], true) ? $mode : "recommended",
		"ROBOTS_BLOCK_AI"    => !empty($_POST["block_ai"]) ? "Y" : "N",
		"ROBOTS_BLOCK_SEO"   => !empty($_POST["block_seo"]) ? "Y" : "N",
		"ROBOTS_CRAWL_DELAY" => (string) max(0, min(60, (int) ($_POST["crawl_delay"] ?? 0))),
	];
	$extra = substr(trim(str_replace("\r", "", (string) ($_POST["extra"] ?? ""))), 0, 20000);

	if (!opac_cfg_def_set($opac_def, $values)) {
		$messages[] = opac_cfg_message("error", $msgstr["cfg_not_saved"], $opac_def);
	} elseif (file_put_contents($extra_file, $extra === "" ? "" : $extra . "\n") === false) {
		$messages[] = opac_cfg_message("error", $msgstr["cfg_not_saved"], $extra_file);
	} else {
		$messages[] = opac_cfg_message("success", $msgstr["updated"], "opac_conf/opac.def");
		// The functions of the OPAC read opac.def from $opac_gdef
		$opac_gdef = array_merge($opac_gdef ?? [], $values);
		$GLOBALS["opac_gdef"] = $opac_gdef;

		$targets = $targets_for();
		$target = (string) ($_POST["target"] ?? "");
		if (isset($targets[$target])) {
			$text = opac_cfg_robots_text(opac_cfg_robots_settings($read_def()), $db_path, (string) ($opac_gdef["OpacHttp"] ?? ""));
			$file = $targets[$target];
			if ((is_file($file) ? is_writable($file) : is_writable(dirname($file))) && file_put_contents($file, $text) !== false) {
				$messages[] = opac_cfg_message("success", $msgstr["rbt_written"], $file);
			} else {
				$messages[] = opac_cfg_message("warning", $msgstr["rbt_not_written"], $file);
			}
		}
	}
}

if (($_POST["Opcion"] ?? "") === "GuardarGuard") {
	$saved = opac_cfg_bot_guard_save($db_path, $_POST);
	$messages[] = $saved["ok"]
		? opac_cfg_message("success", $msgstr["updated"], "opac_conf/bot_guard.json")
		: opac_cfg_message("error", $msgstr["cfg_not_saved"], $saved["file"]);
	if (!empty($saved["invalid"])) {
		$messages[] = opac_cfg_message("warning", $msgstr["bg_proxy_invalid"], implode(", ", $saved["invalid"]));
	}
}

$def = $read_def();
$set = opac_cfg_robots_settings($def);
$guard = opac_bot_guard_config($db_path);
$blocks = opac_bot_log_summary($db_path);
[$slots_taken, $slots_total] = opac_rate_slots_in_use($guard);
$opac_http = (string) ($def["OpacHttp"] ?? "");
$text = opac_cfg_robots_text($set, $db_path, $opac_http);
$extra = is_file($extra_file) ? (string) file_get_contents($extra_file) : "";
$public_url = opac_public_url();
$site_root = preg_replace('#^(https?://[^/]+).*$#i', '$1', $public_url);
$cache_dir = $ABCD_scripts_path . $opac_path . "cache/";
?>

<script>
	var idPage = "general";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["rbt_title"]; ?></h3>
		<p><?php echo $msgstr["rbt_intro"]; ?></p>
		<?php echo implode("", $messages); ?>

		<h4><?php echo $msgstr["rbt_status"]; ?></h4>
		<ul class="opac-checks">
			<?php
			foreach ($targets as $id => $file) {
				if (!is_file($file)) {
					echo opac_cfg_check("warning", $msgstr["rbt_file_missing"], $file);
				} elseif (opac_cfg_robots_same($file, $text)) {
					echo opac_cfg_check("ok", $msgstr["rbt_file_ok"], $file);
				} else {
					echo opac_cfg_check("info", $msgstr["rbt_file_differs"], $file);
				}
			}
			echo opac_cfg_check(is_dir($cache_dir) && is_writable($cache_dir) ? "ok" : "error", is_dir($cache_dir) && is_writable($cache_dir) ? $msgstr["rbt_cache_ok"] : $msgstr["rbt_cache_error"], $cache_dir);
			if ($set["opac_url"] === "") {
				echo opac_cfg_check("info", $msgstr["rbt_url_guess"], $public_url);
			}
			if (strtoupper(trim((string) ($def["RESTRICTED_OPAC"] ?? "N"))) === "Y") {
				echo opac_cfg_check("info", $msgstr["rbt_restricted_opac"]);
			}
			?>
		</ul>
		<p>
			<a href="<?php echo opac_cfg_out($site_root . "/robots.txt"); ?>" target="_blank" rel="noopener"><?php echo opac_cfg_out($site_root . "/robots.txt"); ?></a>
			<?php if ($set["sitemap"] && $set["index"]) { ?>
				&nbsp;|&nbsp; <a href="<?php echo opac_cfg_out($public_url . "sitemap.php"); ?>" target="_blank" rel="noopener"><?php echo opac_cfg_out($public_url . "sitemap.php"); ?></a>
			<?php } ?>
		</p>
		<hr>

		<form name="robots" method="post">
			<input type="hidden" name="lang" value="<?php echo opac_cfg_out($lang); ?>">
			<input type="hidden" name="Opcion" value="Guardar">

			<table class="table striped">
				<tr>
					<td><?php echo $msgstr["rbt_index"]; ?></td>
					<td>
						<label><input type="checkbox" name="index" value="Y" <?php if ($set["index"]) echo "checked"; ?>> <?php echo $msgstr["rbt_index_label"]; ?></label>
						<br><small><?php echo $msgstr["rbt_index_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["rbt_mode"]; ?></td>
					<td>
						<label><input type="radio" name="mode" value="recommended" <?php if ($set["mode"] === "recommended") echo "checked"; ?>> <?php echo $msgstr["rbt_mode_recommended"]; ?></label><br>
						<label class="ms-4"><input type="checkbox" name="block_ai" value="Y" <?php if ($set["block_ai"]) echo "checked"; ?>> <?php echo $msgstr["rbt_block_ai"]; ?></label><br>
						<label class="ms-4"><input type="checkbox" name="block_seo" value="Y" <?php if ($set["block_seo"]) echo "checked"; ?>> <?php echo $msgstr["rbt_block_seo"]; ?></label><br>
						<label class="ms-4"><?php echo $msgstr["rbt_crawl_delay"]; ?> <input type="number" name="crawl_delay" min="0" max="60" style="width:5em" value="<?php echo (int) $set["crawl_delay"]; ?>"></label><br>
						<label><input type="radio" name="mode" value="allow_all" <?php if ($set["mode"] === "allow_all") echo "checked"; ?>> <?php echo $msgstr["rbt_mode_allow_all"]; ?></label><br>
						<label><input type="radio" name="mode" value="block_all" <?php if ($set["mode"] === "block_all") echo "checked"; ?>> <?php echo $msgstr["rbt_mode_block_all"]; ?></label>
						<br><small><?php echo $msgstr["rbt_mode_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["rbt_extra"]; ?></td>
					<td>
						<textarea name="extra" rows="4" cols="70" spellcheck="false" placeholder="User-agent: ExampleBot&#10;Disallow: /"><?php echo opac_cfg_out($extra); ?></textarea>
						<br><small><?php echo $msgstr["rbt_extra_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["rbt_sitemap"]; ?></td>
					<td>
						<label><input type="checkbox" name="sitemap" value="Y" <?php if ($set["sitemap"]) echo "checked"; ?>> <?php echo $msgstr["rbt_sitemap_label"]; ?></label>
						<br><small><?php echo $msgstr["rbt_sitemap_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["rbt_opac_url"]; ?></td>
					<td>
						<input type="url" name="opac_url" size="60" value="<?php echo opac_cfg_out($set["opac_url"]); ?>" placeholder="https://library.example.org/opac/">
						<br><small><?php echo $msgstr["rbt_opac_url_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["rbt_target"]; ?></td>
					<td>
						<?php foreach ($targets as $id => $file) { ?>
							<label><input type="radio" name="target" value="<?php echo opac_cfg_out($id); ?>" <?php if ($id === array_key_first($targets)) echo "checked"; ?>> <code><?php echo opac_cfg_out($file); ?></code></label><br>
						<?php } ?>
						<label><input type="radio" name="target" value=""> <?php echo $msgstr["rbt_target_none"]; ?></label>
						<br><small><?php echo $msgstr["rbt_target_help"]; ?></small>
					</td>
				</tr>
			</table>
			<button type="submit" class="bt bt-green"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button>
		</form>

		<h4 class="mt-4" id="bot_guard"><?php echo $msgstr["bg_title"]; ?></h4>
		<p><?php echo $msgstr["bg_intro"]; ?></p>

		<h5><?php echo $msgstr["bg_today"]; ?>: <?php echo (int) $blocks["total"]; ?></h5>
		<?php if ($blocks["total"] > 0) { ?>
			<table class="table striped">
				<tr>
					<th><?php echo $msgstr["bg_reasons"]; ?></th>
					<th><?php echo $msgstr["bg_agents"]; ?></th>
					<th><?php echo $msgstr["bg_ips"]; ?></th>
				</tr>
				<tr>
					<?php foreach (["reasons", "agents", "ips"] as $col) { ?>
						<td style="vertical-align:top">
							<?php foreach ($blocks[$col] as $name => $count) { ?>
								<div><strong><?php echo (int) $count; ?></strong> <small><?php echo opac_cfg_out($col === "reasons" ? ($msgstr["bg_reason_" . $name] ?? $name) : ($name === "" ? "-" : $name)); ?></small></div>
							<?php } ?>
						</td>
					<?php } ?>
				</tr>
			</table>
			<p><small><?php echo $msgstr["bg_log_file"]; ?> <code><?php echo opac_cfg_out($db_path . "opac_conf/logs/bots_" . date("Y-m-d") . ".log"); ?></code></small></p>
		<?php } ?>

		<form name="bot_guard" method="post" action="#bot_guard">
			<input type="hidden" name="lang" value="<?php echo opac_cfg_out($lang); ?>">
			<input type="hidden" name="Opcion" value="GuardarGuard">
			<table class="table striped">
				<tr>
					<td><?php echo $msgstr["bg_block"]; ?></td>
					<td>
						<label><input type="checkbox" name="guard_enabled" value="1" <?php if ($guard["enabled"]) echo "checked"; ?>> <?php echo $msgstr["bg_enabled"]; ?></label><br>
						<label class="ms-4"><input type="checkbox" name="guard_block_ai" value="1" <?php if ($guard["block_ai"]) echo "checked"; ?>> <?php echo $msgstr["rbt_block_ai"]; ?></label><br>
						<label class="ms-4"><input type="checkbox" name="guard_block_seo" value="1" <?php if ($guard["block_seo"]) echo "checked"; ?>> <?php echo $msgstr["rbt_block_seo"]; ?></label><br>
						<label class="ms-4"><input type="checkbox" name="guard_block_tools" value="1" <?php if ($guard["block_tools"]) echo "checked"; ?>> <?php echo $msgstr["bg_block_tools"]; ?></label><br>
						<label class="ms-4"><input type="checkbox" name="guard_block_empty_ua" value="1" <?php if ($guard["block_empty_ua"]) echo "checked"; ?>> <?php echo $msgstr["bg_block_empty"]; ?></label><br>
						<label class="ms-4"><input type="checkbox" name="guard_impossible_browsers" value="1" <?php if ($guard["impossible_browsers"]) echo "checked"; ?>> <?php echo $msgstr["bg_impossible"]; ?></label><br>
						<label><input type="checkbox" name="guard_log" value="1" <?php if ($guard["log"]) echo "checked"; ?>> <?php echo $msgstr["bg_log"]; ?></label>
						<br><small><?php echo $msgstr["bg_block_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["bg_blocked"]; ?></td>
					<td>
						<textarea name="guard_blocked" rows="4" cols="60" spellcheck="false" placeholder="ExampleBot"><?php echo opac_cfg_out(implode("\n", $guard["blocked"])); ?></textarea>
						<br><small><?php echo $msgstr["bg_list_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["bg_allowed"]; ?></td>
					<td>
						<textarea name="guard_allowed" rows="3" cols="60" spellcheck="false" placeholder="MyMonitor"><?php echo opac_cfg_out(implode("\n", $guard["allowed"])); ?></textarea>
						<br><small><?php echo $msgstr["bg_allowed_help"]; ?> <?php echo opac_cfg_out(implode(", ", opac_bot_allowed_agents())); ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["bg_proxies"]; ?></td>
					<td>
						<textarea name="guard_trusted_proxies" rows="3" cols="60" spellcheck="false" placeholder="10.0.0.0/8"><?php echo opac_cfg_out(implode("\n", $guard["trusted_proxies"])); ?></textarea>
						<br><small><?php echo $msgstr["bg_proxies_help"]; ?> <code><?php echo opac_cfg_out((string) ($_SERVER["REMOTE_ADDR"] ?? "")); ?></code></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["bg_rate"]; ?></td>
					<td>
						<label><input type="checkbox" name="guard_rate_limit" value="1" <?php if ($guard["rate_limit"]) echo "checked"; ?>> <?php echo $msgstr["bg_rate_on"]; ?></label><br>
						<label class="ms-4"><?php echo $msgstr["bg_ip_minute"]; ?>
							<input type="number" name="guard_ip_per_minute" min="0" max="100000" style="width:7em" value="<?php echo (int) $guard["ip_per_minute"]; ?>"></label><br>
						<label class="ms-4"><?php echo $msgstr["bg_subnet_minute"]; ?>
							<input type="number" name="guard_subnet_per_minute" min="0" max="100000" style="width:7em" value="<?php echo (int) $guard["subnet_per_minute"]; ?>"></label>
						<br><small><?php echo $msgstr["bg_rate_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["bg_exempt"]; ?></td>
					<td>
						<textarea name="guard_rate_exempt" rows="3" cols="60" spellcheck="false" placeholder="192.168.0.0/16"><?php echo opac_cfg_out(implode("\n", $guard["rate_exempt"])); ?></textarea>
						<br><small><?php echo $msgstr["bg_exempt_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["bg_busy"]; ?></td>
					<td>
						<label><input type="checkbox" name="guard_busy_limit" value="1" <?php if ($guard["busy_limit"]) echo "checked"; ?>> <?php echo $msgstr["bg_busy_on"]; ?></label><br>
						<label class="ms-4"><?php echo $msgstr["bg_slots"]; ?>
							<input type="number" name="guard_slots" min="0" max="1000" style="width:7em" value="<?php echo (int) $guard["slots"]; ?>"></label>
						<small><?php echo str_replace(["{auto}", "{cpus}"], [(string) min(64, max(4, 4 * opac_rate_cpus())), (string) opac_rate_cpus()], $msgstr["bg_slots_auto"]); ?></small>
						<br><small><?php echo $msgstr["bg_busy_help"]; ?></small>
						<br><small><?php echo str_replace(["{taken}", "{total}"], [(string) $slots_taken, (string) $slots_total], $msgstr["bg_slots_now"]); ?></small>
					</td>
				</tr>
			</table>
			<button type="submit" class="bt bt-green"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button>
		</form>

		<h4 class="mt-4"><?php echo $msgstr["rbt_preview"]; ?></h4>
		<p><small><?php echo $msgstr["rbt_preview_help"]; ?></small></p>
		<textarea rows="16" cols="90" readonly spellcheck="false" onclick="this.select()"><?php echo opac_cfg_out($text); ?></textarea>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
