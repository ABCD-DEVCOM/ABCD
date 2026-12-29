<?php
/*
20211215 fho4abcd Backbutton by & helper by included file
20261228 rogercgui Rewritten: one loan object per record with its copies, messages
                   for what is left out, no silent failure; see inc_loanobjects_gen.php
*/
session_start();
if (!isset($_SESSION["permiso"])) {
    header("Location: ../common/error_page.php");
    exit;
}
set_time_limit(0);
if (!isset($_SESSION["lang"])) $_SESSION["lang"] = "en";
include("../common/get_post.php");
include("../config.php");
$lang = $_SESSION["lang"];
include("../lang/admin.php");
include("../lang/dbadmin.php");
include("../lang/acquisitions.php");
include("../common/header.php");
include("inc_loanobjects_gen.php");
$base = $arrHttp["base"] ?? "";
if ($base === "" || !preg_match('/^[A-Za-z0-9_-]+$/', $base) || !is_dir($db_path . $base)) die;
$backtoscript = "../dbadmin/menu_mantenimiento.php";
$send = ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["send"]));
echo "<body>\n";
if (isset($arrHttp["encabezado"])) include("../common/institutional_info.php");
?>
<div class="sectionInfo">
    <div class="breadcrumb"><?php echo lo_h(lo_msg("addLOfromDB_mx", "Add to Loan Objects")) . ": " . lo_h($base); ?></div>
    <div class="actions"><?php include "../common/inc_back.php"; ?></div>
    <div class="spacer">&#160;</div>
</div>
<?php
$ayuda = "menu_mantenimiento_addloanobject.html";
include "../common/inc_div-helper.php";
$max_mfn = lo_max_mfn($base);
$types = lo_item_types();
$value = function (string $name, string $default = "") {
    return lo_h($_POST[$name] ?? $default);
};
?>
<div class="middle form">
<div class="formContent">
<style>
.lo-form td { padding: 4px 8px; vertical-align: middle; }
.lo-form input[type=text], .lo-form input[type=number] { width: 8em; }
.lo-result { margin-top: 1.5em; }
</style>

<form method="post" action="" onsubmit="return loWait(this)">
<input type="hidden" name="base" value="<?php echo lo_h($base); ?>">
<?php if (isset($arrHttp["encabezado"])) echo "<input type='hidden' name='encabezado' value='s'>"; ?>
<table class="lo-form">
<tr><td>From</td><td><input type="number" min="1" name="from" value="<?php echo $value("from", "1"); ?>" required></td>
    <td>To</td><td><input type="number" min="1" name="to" value="<?php echo $value("to", (string) max(1, $max_mfn)); ?>" required></td>
    <td colspan="2">last MFN = <?php echo $max_mfn; ?></td></tr>
<tr><td>Field for barcode</td><td><input type="text" name="field" value="<?php echo $value("field", "v82"); ?>" required></td>
    <td>Sub-field</td><td><input type="text" name="tag" value="<?php echo $value("tag", "a"); ?>"></td>
    <td>Control number field</td><td><input type="text" name="cnf" value="<?php echo $value("cnf", "v1"); ?>" required></td></tr>
<tr><td>Number of copies</td><td><input type="number" min="1" max="500" name="nc" value="<?php echo $value("nc", "1"); ?>"></td>
    <td>or take the number of copies from field</td><td><input type="text" name="fnc" value="<?php echo $value("fnc"); ?>"></td>
    <td>and sub-field</td><td><input type="text" name="ncsf" value="<?php echo $value("ncsf"); ?>"></td></tr>
<tr><td>Type of object</td><td><select name="type">
<?php foreach ($types as $code => $name) {
    $sel = (($_POST["type"] ?? "") === (string) $code) ? " selected" : "";
    echo "<option value=\"" . lo_h($code) . "\"" . $sel . ">" . lo_h($name) . "</option>\n";
} ?>
</select>
</td>
    <td>Main Library</td><td><input type="text" name="ml" value="<?php echo $value("ml"); ?>"></td>
    <td>Secondary Library</td><td><input type="text" name="sl" value="<?php echo $value("sl"); ?>"></td></tr>
</table>
<p><input type="submit" class="bt bt-green" name="send" value="<?php echo lo_h($msgstr["update"] ?? "Update"); ?>"></p>
</form>
<?php
echo lo_wait_layer();
if ($send) lo_from_form($base, $max_mfn);
?>
</div>
</div>
<?php
include("../common/footer.php");

/** One copy for each number: inventory = barcode value + "-" + number */
function lo_from_form(string $base, int $max_mfn): void
{
    $from = max(1, (int) ($_POST["from"] ?? 1));
    $to = min($max_mfn, (int) ($_POST["to"] ?? 0));
    $field = lo_tag($_POST["field"] ?? "");
    $cnf = lo_tag($_POST["cnf"] ?? "");
    $fnc = lo_tag($_POST["fnc"] ?? "");
    $nc = min(500, (int) ($_POST["nc"] ?? 0));
    $errors = array();
    if ($from > $to) $errors[] = "Check the range: \"from\" must not be greater than \"to\" or than the last MFN (" . $max_mfn . ").";
    if ($field === "" || $cnf === "") $errors[] = "Fill in the barcode field and the control number field (field numbers, for example v82 and v1).";
    if ($fnc === "" && $nc < 1) $errors[] = "Give the number of copies, or the field it is taken from.";
    if ($errors) {
        foreach ($errors as $e) echo "<p class='color-red'><strong>" . lo_h($e) . "</strong></p>";
        return;
    }
    $count = ($fnc === "") ? "''" : "(" . lo_v($fnc, lo_sub($_POST["ncsf"] ?? "")) . "|~;~|)";
    $lines = lo_mx($base, "mfn(1),'~|~',v" . $cnf . ",'~|~'," . lo_v($field, lo_sub($_POST["tag"] ?? "")) . "[1],'~|~'," . $count . "/", $from, $to);
    $existing = lo_existing($base);
    if ($lines === null || $existing === null) {
        echo "<p class='color-red'><strong>mx could not read the database. Check \$cgibin_path in config.php.</strong></p>";
        return;
    }
    $library = "^l" . lo_clean($_POST["ml"] ?? "") . "^b" . lo_clean($_POST["sl"] ?? "") . "^o" . lo_clean($_POST["type"] ?? "");
    $records = $total = 0;
    $skipped = array();
    foreach ($lines as $line) {
        $p = explode("~|~", $line);
        if (count($p) != 4) continue;
        list($mfn, $cn, $barcode, $from_field) = $p;
        $mfn = (int) $mfn;
        $cn = trim($cn);
        $barcode = lo_clean($barcode);
        if ($cn === "") { $skipped["without control number"][] = $mfn; continue; }
        if ($barcode === "") { $skipped["with the barcode field empty"][] = $mfn; continue; }
        if (isset($existing[$cn])) { $skipped["that already have loan objects"][] = $mfn; continue; }
        $n = $nc;
        if ($fnc !== "") {
            // A number in the field is the number of copies; if not, each occurrence is a copy
            $occ = array_values(array_filter(array_map("trim", explode("~;~", $from_field)), "strlen"));
            $n = (count($occ) == 1 && ctype_digit($occ[0])) ? (int) $occ[0] : count($occ);
            $n = min(500, $n);
        }
        if ($n < 1) { $skipped["without copies in the copies field"][] = $mfn; continue; }
        $copies = array();
        for ($j = 1; $j <= $n; $j++) $copies[] = "^i" . $barcode . "-" . $j . $library;
        if (lo_create($base, $cn, $copies)) {
            $records++;
            $total += $n;
            $existing[$cn] = true;
        } else {
            $skipped["that could not be written"][] = $mfn;
        }
    }
    lo_report($records, $total, $skipped);
}
