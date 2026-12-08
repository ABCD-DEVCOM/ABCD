<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/dataentry/sru.php
 *  Purpose:  Search form to import records by SRU, next to Z39.50
 *            (z3950.php). The results open in the same window as those of
 *            Z39.50 (sru_results.php) and are copied to the database by
 *            z3950_copy.php, with the conversion tables of the database
 *            (def/z3950.cnv, def/z3950_ignfld.cnv).
 *
 *            The sources are those turned on for the cataloguing in
 *            bases/external_sources.json (central/common/external/).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 2)
 * -------------------------------------------------------------------------
 */

session_start();
if (!isset($_SESSION["permiso"])) {
    header("Location: ../common/error_page.php");
    exit;
}
include("../common/get_post.php");
include("../config.php");
include("../lang/admin.php");
include("../lang/dbadmin.php");
require_once __DIR__ . "/../common/external/external.php";
require_once __DIR__ . "/inc_sru.php";

$base = sru_request_base();
$backtoscript = $arrHttp["backtoscript"] ?? "../dataentry/inicio_base.php";
$inframe = $arrHttp["inframe"] ?? 1;
$sources = abcd_ext_sources_enabled("catalog");
$h = function ($text) use ($charset) {
    return htmlspecialchars((string) $text, ENT_QUOTES, $charset);
};

include("../common/header.php");
?>
<body>
<?php if ($inframe != 1) include "../common/institutional_info.php"; ?>
<div class="sectionInfo">
    <div class="breadcrumb">
        <?php if (isset($arrHttp["test"])) echo $msgstr["test"] . ": "; ?>
        <?php echo $msgstr["sru_title"]; ?>
    </div>
    <div class="actions">
        <?php
        include "../common/inc_back.php";
        include "../common/inc_home.php";
        ?>
    </div>
    <div class="spacer">&#160;</div>
</div>
<?php include "../common/inc_div-helper.php"; ?>

<div class="middle form">
<div class="formContent">
    <?php sru_protocol_switch("sru"); ?>
    <h4><?php if (isset($arrHttp["test"])) echo $msgstr["test"] . ": "; echo $msgstr["sru_title"]; ?></h4>

    <?php if ($base === "") { ?>
        <p class="sru-error"><?php echo $msgstr["sru_no_base"]; ?></p>
    <?php } elseif (!$sources) { ?>
        <div class="sru-note">
            <p><strong><?php echo $msgstr["sru_no_sources"]; ?></strong></p>
            <p><?php echo $msgstr["sru_no_sources_how"]; ?> <code><?php echo $h(abcd_ext_local_file()); ?></code></p>
        </div>
    <?php } else { ?>
    <form method="get" action="sru_results.php" name="sru" id="sru-form" target="z3950" class="sru-form">
        <input type="hidden" name="base" value="<?php echo $h($base); ?>">
        <input type="hidden" name="cipar" value="<?php echo $h($arrHttp["cipar"] ?? ""); ?>">
        <input type="hidden" name="Opcion" value="<?php echo $h($arrHttp["Opcion"] ?? ""); ?>">
        <?php if (isset($arrHttp["Mfn"])) { ?><input type="hidden" name="Mfn" value="<?php echo (int) $arrHttp["Mfn"]; ?>"><?php } ?>
        <?php if (isset($arrHttp["test"])) { ?><input type="hidden" name="test" value="Y"><?php } ?>

        <div class="sru-row">
            <label for="sru-source"><?php echo $msgstr["sru_source"]; ?></label>
            <select name="source" id="sru-source">
                <?php foreach ($sources as $id => $source) { ?>
                    <option value="<?php echo $h($id); ?>"><?php
                        echo $h(sru_text($source["name"]));
                        if ($source["marc_format"] === "UNIMARC") echo " (UNIMARC)";
                    ?></option>
                <?php } ?>
            </select>
        </div>

        <?php
        $tables = sru_def_tables($base, "z3950.cnv");
        if ($tables) { ?>
            <div class="sru-row">
                <label for="sru-cnvtab"><?php echo $msgstr["z3950_cnv_table"]; ?></label>
                <select name="cnvtab" id="sru-cnvtab">
                    <option value=""></option>
                    <?php $selected = " selected";
                    foreach ($tables as $file => $title) { ?>
                        <option value="<?php echo $h($file); ?>"<?php echo $selected; ?>><?php echo $h($title); ?></option>
                    <?php $selected = ""; } ?>
                </select>
            </div>
        <?php }
        $tables = sru_def_tables($base, "z3950_ignfld.cnv");
        if ($tables) { ?>
            <div class="sru-row">
                <label for="sru-igntab"><?php echo $msgstr["z3950_ign_table"]; ?></label>
                <select name="igntab" id="sru-igntab">
                    <option value=""></option>
                    <?php $selected = " selected";
                    foreach ($tables as $file => $title) { ?>
                        <option value="<?php echo $h($file); ?>"<?php echo $selected; ?>><?php echo $h($title); ?></option>
                    <?php $selected = ""; } ?>
                </select>
            </div>
        <?php } ?>

        <?php for ($i = 1; $i <= 2; $i++) { ?>
            <div class="sru-row">
                <label for="sru-term<?php echo $i; ?>"><?php echo $i === 1 ? $msgstr["z3950_search"] : $msgstr["z3950_and"]; ?></label>
                <input type="text" size="45" name="term<?php echo $i; ?>" id="sru-term<?php echo $i; ?>" value=""
                    placeholder="<?php echo $msgstr["z3970_srch_inwords"]; ?>">
                <?php echo $msgstr["z3950_in"]; ?>
                <select name="index<?php echo $i; ?>" aria-label="<?php echo $msgstr["z3950_in"]; ?>">
                    <?php foreach (sru_index_labels() as $key => $label) { ?>
                        <option value="<?php echo $key; ?>"<?php if (($i === 1 && $key === "title") || ($i === 2 && $key === "author")) echo " selected"; ?>><?php echo $label; ?></option>
                    <?php } ?>
                </select>
            </div>
        <?php } ?>

        <div class="sru-row">
            <label for="sru-max"><?php echo $msgstr["z3950_nrtoshow"]; ?></label>
            <select name="max" id="sru-max">
                <option value="10">10</option>
                <option value="20">20</option>
            </select>
            <button type="submit" class="bt bt-green"><i class="fas fa-search"></i> <?php echo $msgstr["busqueda"]; ?></button>
        </div>
    </form>
    <p class="sru-hint"><?php echo $msgstr["sru_hint"]; ?></p>
    <?php } ?>
</div>
</div>

<style>
    .sru-form { max-width: 900px; }
    .sru-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin: .5rem 0; }
    .sru-row label { flex: 0 0 12rem; font-weight: 600; }
    .sru-row input[type=text] { flex: 1 1 14rem; min-width: 10rem; width: auto; }
    .sru-row select { width: auto; }
    .sru-note, .sru-error { max-width: 760px; padding: .75rem 1rem; border-left: 4px solid #d97706; background: #fffbeb; }
    .sru-error { border-color: #dc2626; background: #fef2f2; }
    .sru-hint { color: #555; max-width: 760px; }
</style>
<script>
    document.getElementById('sru-form') && document.getElementById('sru-form').addEventListener('submit', function (e) {
        var empty = true;
        ['sru-term1', 'sru-term2'].forEach(function (id) {
            if (document.getElementById(id).value.trim() !== '') empty = false;
        });
        if (empty) {
            e.preventDefault();
            alert(<?php echo sru_js($msgstr["z3950_srch_empty"]); ?>);
            return;
        }
        // Results in their own window, as for Z39.50
        var win = window.open('', 'z3950', 'width=820,height=650,scrollbars=yes,resizable=yes');
        if (win) win.focus();
    });
</script>
<?php include("../common/footer.php"); ?>
