<?php
/*
* @file        footer_cfg.php
* @description Footer of the OPAC, in one page:
*                - description (first column) and copyright: footer.info
*                  ([HTML], [COPYRIGHT]);
*                - columns of links: side_bar.info ([SECCION]Title, then
*                  Label|URL|Y per link);
*                - social networks: footer.info ([NETWORK]name|URL), in the
*                  order of the table.
*              Files in opac_conf/<lang>/.
* CHANGE LOG:
* 2026-12-03 rogercgui The columns of links (former sidebar_menu.php) are edited
* 2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
*                      here; links and social networks in editable tables
*                      (order, copy, delete, add line); more networks.
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/appearance/cms-layout#3-footer-and-header";
include "../../common/inc_div-helper.php";

// Networks known by the OPAC (opac/functions/layout.php, opac_footer_data())
$social_networks_map = [
	'facebook'  => ['icon' => 'fab fa-facebook-f',  'label' => 'Facebook'],
	'instagram' => ['icon' => 'fab fa-instagram',   'label' => 'Instagram'],
	'twitter'   => ['icon' => 'fab fa-x-twitter',   'label' => 'X (Twitter)'],
	'linkedin'  => ['icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn'],
	'youtube'   => ['icon' => 'fab fa-youtube',     'label' => 'YouTube'],
	'whatsapp'  => ['icon' => 'fab fa-whatsapp',    'label' => 'WhatsApp'],
	'tiktok'    => ['icon' => 'fab fa-tiktok',      'label' => 'TikTok'],
	'threads'   => ['icon' => 'fab fa-threads',     'label' => 'Threads'],
	'bluesky'   => ['icon' => 'fab fa-bluesky',     'label' => 'Bluesky'],
	'mastodon'  => ['icon' => 'fab fa-mastodon',    'label' => 'Mastodon'],
	'telegram'  => ['icon' => 'fab fa-telegram',    'label' => 'Telegram'],
	'pinterest' => ['icon' => 'fab fa-pinterest',   'label' => 'Pinterest'],
	'flickr'    => ['icon' => 'fab fa-flickr',      'label' => 'Flickr'],
	'github'    => ['icon' => 'fab fa-github',      'label' => 'GitHub'],
];

$footer_file = $db_path . "opac_conf/" . $lang . "/footer.info";
$sidebar_file = $db_path . "opac_conf/" . $lang . "/side_bar.info";
$update_message = "";

// --- Save ---
if (isset($_REQUEST["Opcion"]) and $_REQUEST["Opcion"] == "Guardar") {
	// footer.info
	$out = "[HTML]" . str_replace(["\r", "\n"], " ", (string) ($_POST["html_description"] ?? "")) . "\n";
	$copyright = trim(str_replace(["\r", "\n"], " ", (string) ($_POST["copyright_text"] ?? "")));
	if ($copyright != "") $out .= "[COPYRIGHT]" . $copyright . "\n";
	$networks = [];
	foreach ($_POST as $var => $value) {
		if (is_string($value) and preg_match('/^net_(name|url)_(\d+)$/', $var, $m)) {
			$networks[(int) $m[2]][$m[1]] = opac_cfg_clean_value($value);
		}
	}
	ksort($networks);
	foreach ($networks as $n) {
		$name = $n["name"] ?? "";
		$url = $n["url"] ?? "";
		if (isset($social_networks_map[$name]) and $url != "") $out .= "[NETWORK]" . $name . "|" . $url . "\n";
	}
	$ok = file_put_contents($footer_file, $out) !== false;

	// side_bar.info
	$sections = [];
	foreach ($_POST as $var => $value) {
		if (!is_string($value)) continue;
		if (preg_match('/^sec_title_(\d+)$/', $var, $m)) {
			$sections[(int) $m[1]]["title"] = opac_cfg_clean_value($value);
		} elseif (preg_match('/^lk_(label|url|nw)_(\d+)_(\d+)$/', $var, $m)) {
			$sections[(int) $m[2]]["links"][(int) $m[3]][$m[1]] = opac_cfg_clean_value($value);
		}
	}
	ksort($sections);
	$out = "";
	foreach ($sections as $sec) {
		$lines = "";
		$links = $sec["links"] ?? [];
		ksort($links);
		foreach ($links as $l) {
			$label = $l["label"] ?? "";
			$url = $l["url"] ?? "";
			if ($label == "" or $url == "") continue;
			$lines .= $label . "|" . $url . "|" . ((($l["nw"] ?? "") == "Y") ? "Y" : "") . "\n";
		}
		$title = $sec["title"] ?? "";
		if ($title == "" and $lines == "") continue;
		$out .= "[SECCION]" . $title . "\n" . $lines;
	}
	$ok = (file_put_contents($sidebar_file, $out) !== false) && $ok;

	if ($ok) {
		$update_message = opac_cfg_message("success", $msgstr["updated"], "opac_conf/" . $lang . "/footer.info, side_bar.info");
	} else {
		$update_message = opac_cfg_message("error", $msgstr["cfg_not_saved"], $footer_file . " / " . $sidebar_file);
	}
}

// --- Read ---
$current_html = "";
$current_copyright = "&copy; " . date("Y") . " ABCD System.";
$current_networks = [];
$fp = file_get_contents_utf8($footer_file);
if ($fp) {
	foreach ($fp as $line) {
		$line = trim($line);
		if (strpos($line, '[HTML]') === 0) {
			$current_html = substr($line, 6);
		} elseif (strpos($line, '[COPYRIGHT]') === 0) {
			$current_copyright = substr($line, 11);
		} elseif (strpos($line, '[NETWORK]') === 0) {
			$parts = explode('|', substr($line, 9));
			if (count($parts) >= 2) $current_networks[] = [strtolower(trim($parts[0])), trim($parts[1])];
		}
	}
}

$current_sections = [];
$fp = file_get_contents_utf8($sidebar_file);
if ($fp) {
	foreach ($fp as $line) {
		$line = trim($line);
		if ($line == "") continue;
		if (strpos($line, '[SECCION]') === 0) {
			$current_sections[] = ["title" => substr($line, 9), "links" => []];
		} else {
			if (empty($current_sections)) $current_sections[] = ["title" => "", "links" => []];
			$parts = explode('|', $line);
			$current_sections[count($current_sections) - 1]["links"][] = [$parts[0], $parts[1] ?? "", (isset($parts[2]) and trim($parts[2]) == "Y")];
		}
	}
}

/** Row of a link of a column; $link null = empty row (template) */
function footer_link_row($link)
{
	echo "<tr>";
	echo "<td><input type=\"text\" class=\"col\" data-name=\"lk_label_{s}_{n}\" value=\"" . htmlspecialchars($link ? $link[0] : "") . "\"></td>";
	echo "<td><input type=\"text\" class=\"col\" data-name=\"lk_url_{s}_{n}\" value=\"" . htmlspecialchars($link ? $link[1] : "") . "\"></td>";
	echo "<td style=\"text-align:center\"><input type=\"checkbox\" data-name=\"lk_nw_{s}_{n}\" value=\"Y\"" . (($link and $link[2]) ? " checked" : "") . "></td>";
	echo "<td style=\"text-align:center; white-space:nowrap\">" . opac_cfg_row_buttons() . "</td>";
	echo "</tr>\n";
}

/** A column of links; $section null = empty column (template) */
function footer_section($section)
{
	global $msgstr;
	echo "<div class=\"footer-section\" data-section>\n";
	echo "<div class=\"footer-section-head\">";
	echo "<label>" . $msgstr["title_sec"] . " <input type=\"text\" data-name=\"sec_title_{s}\" size=\"30\" value=\"" . htmlspecialchars($section ? $section["title"] : "") . "\"></label>";
	echo "<span>" . opac_cfg_row_buttons(['up', 'down', 'delete']) . "</span>";
	echo "</div>\n";
	echo "<table class=\"table striped\"><thead><tr>";
	echo "<th class=\"col-3\">" . $msgstr["nombre"] . "</th><th>" . $msgstr["link"] . "</th>";
	echo "<th class=\"col-1\" style=\"text-align:center\">" . $msgstr["new_w"] . "</th>";
	echo "<th style=\"text-align:center; white-space:nowrap\">" . $msgstr["cfg_actions"] . "</th></tr></thead>\n<tbody>\n";
	if ($section) {
		foreach ($section["links"] as $link) footer_link_row($link);
	} else {
		footer_link_row(null);
	}
	echo "<template>";
	footer_link_row(null);
	echo "</template>\n</tbody></table>\n";
	echo "<button type=\"button\" class=\"bt bt-gray\" onclick=\"addRowFromTemplate(this.closest('[data-section]').querySelector('tbody'))\"><i class=\"fas fa-plus\"></i> " . $msgstr["cfg_add_line"] . "</button>\n";
	echo "</div>\n";
}

/** Row of a social network; $net null = empty row (template) */
function footer_network_row($net)
{
	global $social_networks_map;
	echo "<tr><td><select data-name=\"net_name_{n}\">";
	foreach ($social_networks_map as $key => $data) {
		echo "<option value=\"" . $key . "\"" . (($net and $net[0] == $key) ? " selected" : "") . ">" . htmlspecialchars($data["label"]) . "</option>";
	}
	echo "</select></td>";
	echo "<td><input type=\"text\" class=\"col\" data-name=\"net_url_{n}\" placeholder=\"https://\" value=\"" . htmlspecialchars($net ? $net[1] : "") . "\"></td>";
	echo "<td style=\"text-align:center; white-space:nowrap\">" . opac_cfg_row_buttons(['up', 'down', 'delete']) . "</td>";
	echo "</tr>\n";
}
?>

<script>
	var idPage = "apariencia";
</script>

<style>
	.admin-card { background: #fff; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); }
	.admin-card-header { background: #f5f5f5; padding: 10px 15px; border-bottom: 1px solid #ddd; font-weight: bold; color: #333; font-size: 14px; }
	.admin-card-body { padding: 15px; }
	.admin-card-note { font-size: 12px; color: #666; margin-bottom: 10px; display: block; }
	.footer-section { border: 1px solid #ddd; border-radius: 4px; padding: 10px; margin-bottom: 15px; background: #fafafa; }
	.footer-section-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
</style>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["cfg_footer"]; ?></h3>
		<code><?php echo htmlspecialchars($footer_file); ?></code><br>
		<code><?php echo htmlspecialchars($sidebar_file); ?></code>
		<hr>
		<?php echo $update_message; ?>

		<form name="footerFrm" method="post" action="footer_cfg.php">
			<input type="hidden" name="Opcion" value="Guardar">
			<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">

			<div class="admin-card">
				<div class="admin-card-header"><?php echo $msgstr["cfg_footer_desc1"]; ?></div>
				<div class="admin-card-body">
					<span class="admin-card-note"><?php echo $msgstr["cfg_footer_desc1_label"]; ?></span>
					<script src="<?php echo $server_url . "/" . $app_path . "/ckeditor/ckeditor.js"; ?>"></script>
					<textarea cols="80" id="html_description" name="html_description" rows="5"><?php echo htmlspecialchars($current_html); ?></textarea>
					<script>
						CKEDITOR.replace('html_description', {
							height: 320,
							toolbar: 'Basic',
							removeButtons: 'Anchor,Subscript,Superscript,Strike,Styles,SpecialChar'
						});
					</script>
				</div>
			</div>

			<div class="admin-card">
				<div class="admin-card-header"><?php echo $msgstr["cfg_footer_links"]; ?></div>
				<div class="admin-card-body">
					<span class="admin-card-note"><?php echo $msgstr["cfg_footer_links_desc"]; ?></span>
					<div id="footer_sections">
						<?php foreach ($current_sections as $section) footer_section($section); ?>
						<template id="tpl_section"><?php footer_section(null); ?></template>
					</div>
					<button type="button" class="bt bt-gray" onclick="addRowFromTemplate('footer_sections', 'tpl_section')"><i class="fas fa-plus"></i> <?php echo $msgstr["cfg_add_column"]; ?></button>
				</div>
			</div>

			<div class="admin-card">
				<div class="admin-card-header"><?php echo $msgstr["cfg_footer_network"]; ?></div>
				<div class="admin-card-body">
					<span class="admin-card-note"><?php echo $msgstr["cfg_footer_network_desc"]; ?></span>
					<table class="table striped">
						<thead>
							<tr>
								<th class="col-3"><?php echo $msgstr["cfg_network"]; ?></th>
								<th>URL</th>
								<th style="text-align:center; white-space:nowrap"><?php echo $msgstr["cfg_actions"]; ?></th>
							</tr>
						</thead>
						<tbody id="tbody_networks">
							<?php foreach ($current_networks as $net) footer_network_row($net); ?>
							<template><?php footer_network_row(null); ?></template>
						</tbody>
					</table>
					<?php echo opac_cfg_add_row_button("tbody_networks"); ?>
				</div>
			</div>

			<div class="admin-card">
				<div class="admin-card-header"><?php echo $msgstr["cfg_footer_copyright"]; ?></div>
				<div class="admin-card-body">
					<label style="font-weight:bold; margin-bottom:5px; display:block;"><?php echo $msgstr["cfg_footer_copyright_desc"]; ?></label>
					<input type="text" class="textEntry" style="width:100%; padding:8px;" name="copyright_text" value="<?php echo htmlspecialchars($current_copyright); ?>">
				</div>
			</div>

			<p><button type="submit" class="bt-green m-2"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button></p>
		</form>
	</div>
</div>
<?php include("../../common/footer.php"); ?>
