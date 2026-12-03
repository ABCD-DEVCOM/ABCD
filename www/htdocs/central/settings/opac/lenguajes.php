<?php
/*
* @file        lenguajes.php
* @description Languages offered by the OPAC (opac_conf/<lang>/lang.tab), in
*              the order of the language selector. One line per language:
*              code=Name.
* CHANGE LOG:
* 2026-12-03 rogercgui Editable table of the settings (order, delete, add
*                      line); codes that are not language codes are not saved.
*/
include("conf_opac_top.php");
$wiki_help = "OPAC-ABCD_configuraci%C3%B3n#Idiomas_disponibles";
include "../../common/inc_div-helper.php";

$lang_tab = $db_path . "opac_conf/" . $lang . "/lang.tab";
$update_message = "";

if (isset($_REQUEST["Opcion"]) and $_REQUEST["Opcion"] == "Actualizar") {
	$languages = [];
	foreach ($_POST as $var => $value) {
		if (is_string($value) and preg_match('/^conf_(lc|ln)_(\d+)$/', $var, $m)) {
			$languages[(int) $m[2]][$m[1]] = trim(str_replace(["\r", "\n", "="], " ", $value));
		}
	}
	ksort($languages);
	$out = "";
	$invalid = [];
	foreach ($languages as $l) {
		$code = $l["lc"] ?? "";
		$name = $l["ln"] ?? "";
		if ($code == "" and $name == "") continue;
		if (!opac_cfg_valid_lang($code)) {
			$invalid[] = $code . "=" . $name;
			continue;
		}
		if ($name == "") $name = $code;
		$out .= $code . "=" . $name . "\n";
	}
	// lang.tab is UTF-8 (a page in ISO-8859-1 sends ISO-8859-1)
	if (!mb_check_encoding($out, "UTF-8")) $out = mb_convert_encoding($out, "UTF-8", "ISO-8859-1");
	if (file_put_contents($lang_tab, $out) !== false) {
		$update_message = "<div class=\"alert success\">opac_conf/" . htmlspecialchars($lang) . "/lang.tab " . $msgstr["updated"] . "</div>";
	} else {
		$update_message = "<div class=\"alert error\">" . htmlspecialchars($lang_tab) . "</div>";
	}
	if (!empty($invalid)) {
		$update_message .= "<div class=\"alert error\">" . $msgstr["cfg_lang_invalid_code"] . " " . htmlspecialchars(implode(", ", $invalid)) . "</div>";
	}
}

$rows = [];
$fp = file_get_contents_utf8($lang_tab);
if ($fp) {
	foreach ($fp as $value) {
		if (trim($value) == "") continue;
		$l = explode('=', $value, 2);
		$rows[] = [trim($l[0]), trim($l[1] ?? "")];
	}
}

/** One row of the table; $row null = empty row (template) */
function lenguajes_row($row)
{
	echo "<tr>";
	echo "<td><input type=\"text\" data-name=\"conf_lc_{n}\" size=\"6\" value=\"" . htmlspecialchars($row ? $row[0] : "") . "\" placeholder=\"pt, es_AR\"></td>";
	echo "<td><input type=\"text\" class=\"col\" data-name=\"conf_ln_{n}\" value=\"" . htmlspecialchars($row ? $row[1] : "") . "\"></td>";
	echo "<td style=\"text-align:center; white-space:nowrap\">" . opac_cfg_row_buttons(['up', 'down', 'delete']) . "</td>";
	echo "</tr>\n";
}
?>

<script>
	var idPage = "charset_cnf";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["available_languages"]; ?></h3>
		<code><?php echo htmlspecialchars($lang_tab); ?></code>
		<hr>
		<?php echo $update_message; ?>

		<form name="actualizar" method="post">
			<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
			<input type="hidden" name="Opcion" value="Actualizar">
			<table class="table striped" id="lang_table">
				<thead>
					<tr>
						<th class="col-2"><?php echo $msgstr["lang"]; ?></th>
						<th><?php echo $msgstr["lang_n"]; ?></th>
						<th style="text-align:center; white-space:nowrap"><?php echo $msgstr["cfg_actions"]; ?></th>
					</tr>
				</thead>
				<tbody id="tbody_lang">
					<?php foreach ($rows as $row) lenguajes_row($row); ?>
					<template><?php lenguajes_row(null); ?></template>
				</tbody>
			</table>
			<div style="margin-top: 10px;"><?php echo opac_cfg_add_row_button("tbody_lang"); ?></div>
			<p><button type="submit" class="bt-green m-2"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button></p>
		</form>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
