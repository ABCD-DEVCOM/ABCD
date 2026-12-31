<?php
/**
 * @file:   circulation/adm_lists.php
 * @desc:   Columns of the circulation lists (browse.php): order, labels, columns
 *          shown and columns of the library. Saved in <base>/pfts/<lang>/circ_list.tab.
 *
 * Parameters: base (trans, suspml, reserve, users). POST: col[n][...] or reset=1.
 *
 * 2026-12-31 rogercgui Created.
 */
session_start();
include_once("inc_access.php");
include_once("inc_config_menu.php");
$is_post = ($_SERVER["REQUEST_METHOD"] ?? "") == "POST";
circ_access(array("CIRC_CIRCFG"), $is_post);
if (!isset($_SESSION["lang"])) $_SESSION["lang"] = "en";
include("../common/get_post.php");
include("../config.php");
$lang = $_SESSION["lang"];
include("../lang/admin.php");
include("../lang/prestamo.php");
include_once("inc_lists_config.php");

$base = is_string($_REQUEST["base"] ?? null) ? $_REQUEST["base"] : "trans";
if (!in_array($base, clist_bases(), true)) circ_access_forbidden("This list does not exist.");

$rows = null;
$errors = array();
if ($is_post) {
	if (isset($_POST["reset"])) {
		$failed = clist_config_reset($base);
	} else {
		list($rows, $errors) = clist_config_request($base, $_POST["col"] ?? null);
		$failed = count($errors) == 0 ? clist_config_save($base, $rows) : array();
	}
	foreach ($failed as $file) $errors[] = clist_t("clist_cfg_not_saved", array("name" => $file));
	if (count($errors) == 0) {
		header("Location: adm_lists.php?base=" . $base . "&msg=" . (isset($_POST["reset"]) ? "reset" : "saved"));
		exit;
	}
}
if ($rows === null) $rows = clist_config_rows($base);
$own = clist_defaults($base)["columns"];
$fields = clist_fields($base);
$kinds = array("text" => "clist_cfg_text", "list" => "clist_cfg_list", "date" => "clist_cfg_date", "number" => "clist_cfg_number");

/** One column of the form. */
function clist_config_row(string $n, array $r, array $own, array $fields, array $kinds): string
{
	$h = "clist_h";
	$name = 'name="col[' . $n . ']';
	$out = '<tr class="cc-row"><td class="cc-on"><input type="checkbox" ' . $name . '[on]" value="1"' . ($r["on"] ? ' checked' : '') . ' aria-label="' . $h(clist_t("clist_cfg_show")) . '">';
	$out .= '<input type="hidden" ' . $name . '[key]" value="' . $h($r["key"]) . '"></td>';
	$out .= '<td><input type="text" ' . $name . '[label]" value="' . $h($r["label"]) . '" maxlength="80" aria-label="' . $h(clist_t("clist_cfg_label")) . '"' . ($r["own"] ? ' placeholder="' . $h($own[$r["key"]][0]) . '"' : '') . '></td><td>';
	if ($r["own"]) {
		$out .= '<span class="cc-own"><i class="fas fa-lock"></i> ' . $h($own[$r["key"]][0]) . '</span></td><td>' . $h(clist_t($kinds[$own[$r["key"]][1]] ?? "clist_cfg_list"));
	} else {
		$out .= '<select class="cc-field" aria-label="' . $h(clist_t("clist_cfg_field")) . '"><option value="">' . $h(clist_t("clist_cfg_format")) . '</option>';
		foreach ($fields as $format => $f) $out .= '<option value="' . $h($format) . '" data-kind="' . $f[1] . '" data-name="' . $h(preg_replace('/^\S+ (.*: )?/', '', $f[0])) . '"' . ((string) $format === $r["format"] ? ' selected' : '') . '>' . $h($f[0]) . '</option>';
		$out .= '</select><input type="text" class="cc-format" ' . $name . '[format]" value="' . $h($r["format"]) . '" maxlength="1000" aria-label="' . $h(clist_t("clist_cfg_format")) . '" placeholder="v12"></td><td>';
		$out .= '<select ' . $name . '[kind]" class="cc-kind" aria-label="' . $h(clist_t("clist_cfg_kind")) . '">';
		foreach ($kinds as $kind => $text) $out .= '<option value="' . $kind . '"' . ($kind == $r["kind"] ? ' selected' : '') . '>' . $h(clist_t($text)) . '</option>';
		$out .= '</select>';
	}
	$out .= '</td><td class="cc-buttons"><button type="button" class="bt bt-gray" data-move="-1" title="' . $h(clist_t("clist_cfg_up")) . '" aria-label="' . $h(clist_t("clist_cfg_up")) . '"><i class="fas fa-arrow-up"></i></button> ';
	$out .= '<button type="button" class="bt bt-gray" data-move="1" title="' . $h(clist_t("clist_cfg_down")) . '" aria-label="' . $h(clist_t("clist_cfg_down")) . '"><i class="fas fa-arrow-down"></i></button> ';
	if (!$r["own"]) $out .= '<button type="button" class="bt bt-red" data-remove="1" title="' . $h(clist_t("eliminar")) . '" aria-label="' . $h(clist_t("eliminar")) . '"><i class="fas fa-trash-alt"></i></button>';
	return $out . "</td></tr>\n";
}

include("../common/header.php");
include("../common/institutional_info.php");
?>
<link rel="stylesheet" href="lists.css">
<div class="sectionInfo">
	<div class="breadcrumb"><?php echo clist_h(clist_t("clist_cfg")); ?></div>
	<div class="actions">
		<?php
		$backtoscript = "configure_menu.php?encabezado=s";
		$savescript = "javascript:clistSave()";
		include("../common/inc_back.php");
		include("../common/inc_save.php");
		?>
	</div>
	<div class="spacer">&#160;</div>
</div>
<?php
$ayuda = "circulation/adm_lists.html";
include("../common/inc_div-helper.php");
echo circ_config_open();
?>
<div class="cl-tools">
	<div class="cl-views">
<?php foreach (clist_bases() as $b) echo '<a href="adm_lists.php?base=' . $b . '"' . ($b == $base ? ' class="on" aria-current="page"' : '') . '>' . clist_h(clist_defaults($b)["title"]) . '</a>'; ?>
	</div>
	<div class="cl-actions"><a class="bt bt-gray" href="browse.php?base=<?php echo $base; ?>" target="_blank"><i class="fas fa-external-link-alt"></i> <?php echo clist_h(clist_t("clist_cfg_open")); ?></a></div>
</div>
<?php
if (count($errors) > 0) echo '<div class="cl-error" role="alert">' . implode("<br>", array_map("clist_h", $errors)) . '</div>';
elseif (in_array($_GET["msg"] ?? "", array("saved", "reset"), true)) echo '<div class="cc-saved" role="status"><i class="fas fa-check-circle"></i> ' . clist_h(clist_t($_GET["msg"] == "reset" ? "clist_cfg_reset_done" : "clist_cfg_saved")) . '</div>';
?>
<p class="cc-help"><?php echo clist_h(clist_t("clist_cfg_help")); ?></p>
<form name="cc" id="cc-form" method="post" action="adm_lists.php">
	<input type="hidden" name="base" value="<?php echo $base; ?>">
	<div class="cl-scroll">
	<table class="listTable cl-table cc-table">
		<thead><tr>
<?php foreach (array("clist_cfg_show", "clist_cfg_label", "clist_cfg_content", "clist_cfg_kind") as $k) echo "<th scope=\"col\">" . clist_h(clist_t($k)) . "</th>"; ?>
			<th></th>
		</tr></thead>
		<tbody id="cc-rows">
<?php foreach ($rows as $n => $r) echo clist_config_row((string) $n, $r, $own, $fields, $kinds); ?>
		</tbody>
	</table>
	</div>
	<div class="cl-actions cc-foot">
		<button type="button" class="bt bt-blue" id="cc-add"><i class="fas fa-plus"></i> <?php echo clist_h(clist_t("clist_cfg_add")); ?></button>
		<button type="submit" class="bt bt-green"><i class="far fa-save"></i> <?php echo clist_h(clist_t("actualizar")); ?></button>
		<button type="submit" class="bt bt-gray" name="reset" value="1" formnovalidate data-sure="<?php echo clist_h(clist_t("clist_cfg_reset_sure")); ?>"><i class="fas fa-undo"></i> <?php echo clist_h(clist_t("clist_cfg_reset")); ?></button>
	</div>
</form>
<template id="cc-new"><?php echo clist_config_row("NEW", array("key" => "", "own" => false, "on" => true, "label" => "", "kind" => "text", "format" => ""), $own, $fields, $kinds); ?></template>
<script src="lists_config.js"></script>
	</div>
</div>
<?php include("../common/footer.php"); ?>
</body>
</html>
