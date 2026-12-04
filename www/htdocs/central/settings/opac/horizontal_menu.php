<?php
/*
* @file        horizontal_menu.php
* @description Links of the top menu of the OPAC (opac_conf/<lang>/menu.info).
*              One line per link: Label|URL|Y (Y = open in a new window).
* CHANGE LOG:
* 2026-12-03 rogercgui Editable table of the settings (order, copy, delete,
* 2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
*                      add line); the form stays open after saving.
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/appearance/cms-layout#3-footer-and-header";
include "../../common/inc_div-helper.php";

$file = "menu.info";
$path_file = $db_path . "opac_conf/" . $lang . "/" . $file;
$update_message = "";

if (isset($_REQUEST["Opcion"]) and $_REQUEST["Opcion"] == "Guardar") {
	$links = [];
	foreach ($_POST as $var => $value) {
		if (is_string($value) and preg_match('/^lk_(nombre|link|nw)_(\d+)$/', $var, $m)) {
			$links[(int) $m[2]][$m[1]] = opac_cfg_clean_value($value);
		}
	}
	ksort($links);
	$out = "";
	foreach ($links as $l) {
		$name = $l["nombre"] ?? "";
		$url = $l["link"] ?? "";
		if ($name == "" or $url == "") continue;
		$out .= $name . "|" . $url . "|" . ((($l["nw"] ?? "") == "Y") ? "Y" : "") . "\n";
	}
	if (file_put_contents($path_file, $out) !== false) {
		$update_message = opac_cfg_message("success", $msgstr["updated"], "opac_conf/" . $lang . "/" . $file);
	} else {
		$update_message = opac_cfg_message("error", $msgstr["cfg_not_saved"], $path_file);
	}
}

$rows = [];
$fp = file_get_contents_utf8($path_file);
if ($fp) {
	foreach ($fp as $value) {
		$value = trim($value);
		if ($value == "") continue;
		$x = explode('|', $value);
		$rows[] = [$x[0], $x[1] ?? "", (isset($x[2]) and trim($x[2]) == "Y")];
	}
}

/** One row of the table; $row null = empty row (template) */
function horizontal_menu_row($row)
{
	$name = $row ? $row[0] : "";
	$url = $row ? $row[1] : "";
	$nw = $row ? $row[2] : false;
	echo "<tr>";
	echo "<td><input type=\"text\" class=\"col\" data-name=\"lk_nombre_{n}\" value=\"" . htmlspecialchars($name) . "\"></td>";
	echo "<td><input type=\"text\" class=\"col\" data-name=\"lk_link_{n}\" value=\"" . htmlspecialchars($url) . "\"></td>";
	echo "<td style=\"text-align:center\"><input type=\"checkbox\" data-name=\"lk_nw_{n}\" value=\"Y\"" . ($nw ? " checked" : "") . "></td>";
	echo "<td style=\"text-align:center; white-space:nowrap\">" . opac_cfg_row_buttons() . "</td>";
	echo "</tr>\n";
}
?>

<script>
	var idPage = "apariencia";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["horizontal_menu"]; ?></h3>
		<code><?php echo htmlspecialchars($path_file); ?></code>
		<hr>
		<?php echo $update_message; ?>

		<form name="menuFrm" method="post">
			<input type="hidden" name="Opcion" value="Guardar">
			<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
			<?php if (isset($_REQUEST["conf_level"])) { ?>
				<input type="hidden" name="conf_level" value="<?php echo htmlspecialchars($_REQUEST["conf_level"]); ?>">
			<?php } ?>

			<table class="table striped">
				<thead>
					<tr>
						<th class="col-3"><?php echo $msgstr["nombre"]; ?></th>
						<th><?php echo $msgstr["link"]; ?></th>
						<th class="col-1" style="text-align:center"><?php echo $msgstr["new_w"]; ?></th>
						<th style="text-align:center; white-space:nowrap"><?php echo $msgstr["cfg_actions"]; ?></th>
					</tr>
				</thead>
				<tbody id="tbody_menu">
					<?php foreach ($rows as $row) horizontal_menu_row($row); ?>
					<template><?php horizontal_menu_row(null); ?></template>
				</tbody>
			</table>
			<div style="margin-top: 10px;"><?php echo opac_cfg_add_row_button("tbody_menu"); ?></div>
			<p><button type="submit" class="bt-green m-2"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button></p>
		</form>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
