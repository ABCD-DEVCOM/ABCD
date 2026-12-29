<?php
/*
20211215 fho4abcd Backbutton by & helper by included file
20220717 fho4abcd Use $actparfolder as location for .par files. Special for copies & loanobjects
20261228 rogercgui Rewritten: no PHP warnings, the waiting popup that never closed
                   is gone, required fields are checked, records that have loan
                   objects are not doubled, and the database is unlinked from
                   copies only when loan objects were created
*/
/**
 * @program:   ABCD - ABCD-Central-Utility - http://abcd.netcat.be/
 * @copyright: Copyright (C) 2015 BIREME/PAHO/WHO - VLIR/UOS
 * @desc:      Creates the loan objects from the inventory numbers of a catalogue
 *             that does not use the copies database
 * @author:    Marcos Mirabal - marcos.clary@gmail.com
 * @since:     20131203
 *
 * GNU Lesser General Public License, version 3 or later.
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
    <div class="breadcrumb"><?php echo lo_h($msgstr["addLOwithoCP_mx"]) . ": " . lo_h($base); ?></div>
    <div class="actions"><?php include "../common/inc_back.php"; ?></div>
    <div class="spacer">&#160;</div>
</div>
<?php
$ayuda = "menu_mantenimiento_addloanobjectcopies.html";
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
<p><?php echo $msgstr["addloanobjectcopies"]; ?></p>
<form method="post" action="" onsubmit="return loWait(this)">
<input type="hidden" name="base" value="<?php echo lo_h($base); ?>">
<?php if (isset($arrHttp["encabezado"])) echo "<input type='hidden' name='encabezado' value='s'>"; ?>
<table class="lo-form">
<tr><td>From</td><td><input type="number" min="1" name="from" value="<?php echo $value("from", "1"); ?>" required></td>
    <td>To</td><td><input type="number" min="1" name="to" value="<?php echo $value("to", (string) max(1, $max_mfn)); ?>" required>
    &nbsp; Last MFN = <?php echo $max_mfn; ?></td></tr>
<tr><td>Control Number Field</td><td><input type="text" name="cnf" value="<?php echo $value("cnf", "v1"); ?>" required></td>
    <td>SubField</td><td><input type="text" name="cnsf" value="<?php echo $value("cnsf"); ?>"></td></tr>
<tr><td>Inventory Number Field</td><td><input type="text" name="inf" value="<?php echo $value("inf"); ?>" required></td>
    <td>SubField</td><td><input type="text" name="insf" value="<?php echo $value("insf"); ?>"></td></tr>
<tr><td>Main Library Field (optional)</td><td><input type="text" name="mlf" value="<?php echo $value("mlf"); ?>"></td>
    <td>SubField</td><td><input type="text" name="mlsf" value="<?php echo $value("mlsf"); ?>"></td></tr>
<tr><td>Branch Library Field (optional)</td><td><input type="text" name="blf" value="<?php echo $value("blf"); ?>"></td>
    <td>SubField</td><td><input type="text" name="blsf" value="<?php echo $value("blsf"); ?>"></td></tr>
<tr><td>Tome Field (optional)</td><td><input type="text" name="tomef" value="<?php echo $value("tomef"); ?>"></td>
    <td>SubField</td><td><input type="text" name="tomesf" value="<?php echo $value("tomesf"); ?>"></td></tr>
<tr><td>Volume/Part Field (optional)</td><td><input type="text" name="volumef" value="<?php echo $value("volumef"); ?>"></td>
    <td>SubField</td><td><input type="text" name="volumesf" value="<?php echo $value("volumesf"); ?>"></td></tr>
<tr><td><label><input type="radio" name="typemode" value="system"<?php echo (($_POST["typemode"] ?? "system") == "system") ? " checked" : ""; ?>>
    Use the system types</label></td><td><select name="type">
<?php foreach ($types as $code => $name) {
    $sel = (($_POST["type"] ?? "") === (string) $code) ? " selected" : "";
    echo "<option value=\"" . lo_h($code) . "\"" . $sel . ">" . lo_h($name) . "</option>\n";
} ?>
</select>
</td><td></td><td></td></tr>
<tr><td><label><input type="radio" name="typemode" value="field"<?php echo (($_POST["typemode"] ?? "") == "field") ? " checked" : ""; ?>>
    Use a field-subfield combination</label></td><td><input type="text" name="typef" value="<?php echo $value("typef"); ?>"></td>
    <td>SubField</td><td><input type="text" name="typesf" value="<?php echo $value("typesf"); ?>"></td></tr>
</table>
<p><input type="submit" class="bt bt-green" name="send" value="<?php echo lo_h($msgstr["update"] ?? "Update"); ?>"></p>
</form>
<?php
echo lo_wait_layer();
if ($send) lo_from_inventory($base, $max_mfn);
?>
</div>
</div>
<?php
include("../common/footer.php");

/** One copy for each occurrence of the inventory number field */
function lo_from_inventory(string $base, int $max_mfn): void
{
    $from = max(1, (int) ($_POST["from"] ?? 1));
    $to = min($max_mfn, (int) ($_POST["to"] ?? 0));
    $cnf = lo_tag($_POST["cnf"] ?? "");
    $inf = lo_tag($_POST["inf"] ?? "");
    $typef = (($_POST["typemode"] ?? "") == "field") ? lo_tag($_POST["typef"] ?? "") : "";
    $errors = array();
    if ($from > $to) $errors[] = "Check the range: \"from\" must not be greater than \"to\" or than the last MFN (" . $max_mfn . ").";
    if ($cnf === "" || $inf === "") $errors[] = "Fill in the control number field and the inventory number field (field numbers, for example v1 and v949).";
    if (($_POST["typemode"] ?? "") == "field" && $typef === "") $errors[] = "Fill in the field of the type of object.";
    if ($errors) {
        foreach ($errors as $e) echo "<p class='color-red'><strong>" . lo_h($e) . "</strong></p>";
        return;
    }
    // 959 subfield => (field, subfield) of the catalogue
    $map = array("i" => array($inf, lo_sub($_POST["insf"] ?? "")));
    foreach (array("l" => "ml", "b" => "bl", "t" => "tome", "v" => "volume") as $code => $name) {
        $tag = lo_tag($_POST[$name . "f"] ?? "");
        if ($tag !== "") $map[$code] = array($tag, lo_sub($_POST[$name . "sf"] ?? ""));
    }
    if ($typef !== "") $map["o"] = array($typef, lo_sub($_POST["typesf"] ?? ""));

    // Fields of the inventory tag go occurrence by occurrence, the others have one value
    $same = $other = array();
    foreach ($map as $code => $f) {
        if ($f[0] === $inf) $same[$code] = lo_v($f[0], $f[1]);
        else $other[$code] = lo_v($f[0], $f[1]) . "[1]";
    }
    $pft = "mfn(1),'~|~',v" . $cnf . ",'~|~'";
    foreach ($other as $v) $pft .= "," . $v . ",'~|~'";
    // The literal makes each occurrence count, also when a subfield is empty
    $pft .= ",(if p(v" . $inf . ") then " . implode(",'~,~',", $same) . ",'~;~' fi)/";

    $lines = lo_mx($base, $pft, $from, $to);
    $existing = lo_existing($base);
    if ($lines === null || $existing === null) {
        echo "<p class='color-red'><strong>mx could not read the database. Check \$cgibin_path in config.php.</strong></p>";
        return;
    }
    $records = $total = 0;
    $skipped = array();
    foreach ($lines as $line) {
        $p = explode("~|~", $line);
        if (count($p) != count($other) + 3) continue;
        $mfn = (int) $p[0];
        $cn = trim($p[1]);
        if ($cn === "") { $skipped["without control number"][] = $mfn; continue; }
        if (isset($existing[$cn])) { $skipped["that already have loan objects"][] = $mfn; continue; }
        $fixed = array_combine(array_keys($other), array_slice($p, 2, count($other)));
        $copies = array();
        foreach (explode("~;~", $p[count($p) - 1]) as $occ) {
            if ($occ === "") continue;
            $values = array_combine(array_keys($same), array_pad(explode("~,~", $occ), count($same), "")) + $fixed;
            if (lo_clean($values["i"]) === "") continue;
            if ($typef === "") $values["o"] = $_POST["type"] ?? "";
            $copy = "";
            foreach (array("i", "l", "b", "o", "v", "t") as $code) {
                if (isset($values[$code]) && lo_clean($values[$code]) !== "") $copy .= "^" . $code . lo_clean($values[$code]);
            }
            $copies[] = $copy;
        }
        if (!$copies) { $skipped["without inventory number"][] = $mfn; continue; }
        if (lo_create($base, $cn, $copies)) {
            $records++;
            $total += count($copies);
            $existing[$cn] = true;
        } else {
            $skipped["that could not be written"][] = $mfn;
        }
    }
    lo_report($records, $total, $skipped);
    if ($records > 0 && lo_unlink_copies($base)) {
        echo "<p><strong>" . lo_h("The " . $base . " database was unlinked from the copies database.") . "</strong></p>";
    }
}

/** Removes the "uses copies" flag of the database in bases.dat */
function lo_unlink_copies(string $base): bool
{
    global $db_path;
    $lines = file($db_path . "bases.dat");
    if ($lines === false) return false;
    $changed = false;
    foreach ($lines as &$line) {
        $p = explode("|", trim($line));
        if ($p[0] === $base && isset($p[2])) {
            $line = $p[0] . "|" . $p[1] . (str_ends_with($line, "\r\n") ? "\r\n" : "\n");
            $changed = true;
        }
    }
    unset($line);
    return $changed && file_put_contents($db_path . "bases.dat", implode("", $lines), LOCK_EX) !== false;
}
