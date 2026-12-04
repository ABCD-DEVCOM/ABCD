<?php
/*
* @file        inc_xml_scheme.php
* @description Editor of the XML schema of the OPAC export (opac_conf/dc_sch.xml
*              or opac_conf/marc_sch.xml), used by dc_scheme.php and
*              marc_scheme.php. The page sets before including it:
*                $xs_file    name of the file in opac_conf/ (dc_sch.xml, marc_sch.xml)
*                $xs_default file of the package used while opac_conf has none
*                $xs_field   name of the textarea
*                $xs_title   title of the page
* CHANGE LOG:
* 2026-12-04 rogercgui Created from dc_scheme.php/marc_scheme.php: the page
*                      stays on the form after saving and shows the saved
*                      file (it always showed the file of the package)
*/
if (!isset($xs_file, $xs_default, $xs_field, $xs_title, $db_path)) exit;

$xs_path = $db_path . "opac_conf/" . $xs_file;
$xs_message = "";
if (isset($_POST["Opcion"]) and $_POST["Opcion"] == "Guardar") {
	$lines = [];
	foreach (preg_split('/\r\n|\n|\r/', (string) ($_POST[$xs_field] ?? "")) as $line) {
		if (trim($line) !== "") $lines[] = trim($line);
	}
	if (file_put_contents($xs_path, implode("\n", $lines) . "\n") !== false) {
		$xs_message = opac_cfg_message("success", $msgstr["updated"], "opac_conf/" . $xs_file);
	} else {
		$xs_message = opac_cfg_message("error", $msgstr["cfg_not_saved"], $xs_path);
	}
}
$xs_source = is_file($xs_path) ? $xs_path : __DIR__ . "/" . $xs_default;
$xs_text = "";
foreach (file($xs_source, FILE_IGNORE_NEW_LINES) as $line) {
	if (trim($line) === "") continue;
	$xs_text .= (strpos($line, "subfield") !== false ? "       " : "") . trim($line) . "\n";
}
?>

<script>
	var idPage = "meta_schema";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $xs_title; ?></h3>
		<p><?php echo $msgstr["xml_step1"]; ?></p>
		<code><?php echo opac_cfg_out($xs_path); ?></code>
		<?php
		if (!is_file($xs_path)) echo opac_cfg_message("info", $msgstr["missing"], "opac_conf/" . $xs_file);
		echo $xs_message;
		?>
		<form name="xml_scheme" method="post">
			<input type="hidden" name="lang" value="<?php echo opac_cfg_out($lang); ?>">
			<input type="hidden" name="Opcion" value="Guardar">
			<textarea class="col-12" name="<?php echo $xs_field; ?>" rows="20" cols="100"><?php echo opac_cfg_out($xs_text); ?></textarea>
			<p><button type="submit" class="bt-green"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button></p>
		</form>
	</div>
</div>

<?php include("../../common/footer.php"); ?>
