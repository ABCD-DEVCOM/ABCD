<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/settings/opac/edit_theme.php
 *  Purpose:  Theme of a database in the OPAC: writes OPAC_THEME in
 *            <base>/opac/theme.def. Without it the database uses the theme
 *            of the OPAC (OPAC_THEME in opac_conf/opac.def).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Created (OPAC themes, part 7b: theme per database)
 *  2026-12-03 rogercgui Disabled themes (THEMES_DISABLED) are not offered
 *  2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
 * -------------------------------------------------------------------------
 */

// About the whole server, not only the OPAC of the databases folder: CENTRAL_ALL
$opac_cfg_rights = array("CENTRAL_ALL");
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/databases/theme";
include "../../common/inc_div-helper.php";

include_once($ABCD_scripts_path . $opac_path . "functions/theme.php");
$opac_themes = opac_list_themes($ABCD_scripts_path . $opac_path . "templates/");
$disabled_themes = opac_disabled_themes($opac_gdef);

$base = isset($_REQUEST["base"]) ? basename(trim($_REQUEST["base"])) : "";
$lang = isset($_REQUEST["lang"]) ? $_REQUEST["lang"] : "en";
$theme_file = ($base != "") ? $db_path . $base . "/opac/theme.def" : "";
$update_message = "";

// Current theme of the database ("" = theme of the OPAC)
function edit_theme_read(string $file): string
{
    if ($file === "" || !is_file($file)) {
        return "";
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || $line[0] === ';' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        if (trim($key) === 'OPAC_THEME') {
            return strtolower(trim($value));
        }
    }
    return "";
}

if (isset($_REQUEST["action"]) && $_REQUEST["action"] == "save" && $base != "" && is_dir($db_path . $base)) {
    $theme = isset($_REQUEST["theme"]) ? strtolower(trim($_REQUEST["theme"])) : "";
    if ($theme !== "" && (!isset($opac_themes[$theme]) || in_array($theme, $disabled_themes, true))) {
        $update_message = opac_cfg_message("error", $msgstr["missing"], $theme);
    } else {
        if (!is_dir($db_path . $base . "/opac")) {
            @mkdir($db_path . $base . "/opac", 0775, true);
        }
        $content = "# Theme of the database in the OPAC (folder in opac/templates/).\n"
            . "# Empty: the theme of the OPAC (OPAC_THEME in opac_conf/opac.def).\n"
            . "OPAC_THEME=" . $theme . "\n";
        if (file_put_contents($theme_file, $content) === false) {
            $update_message = opac_cfg_message("error", $msgstr["cfg_not_saved"], $theme_file);
        } else {
            $update_message = opac_cfg_message("success", $msgstr["updated"], $base . "/opac/theme.def");
        }
    }
}

$current_theme = edit_theme_read($theme_file);
// Disabled themes (OPAC settings > Themes) are not offered, except the current one
foreach ($disabled_themes as $theme_off) {
    if ($theme_off !== $current_theme) unset($opac_themes[$theme_off]);
}
?>
<script>
    var idPage = "db_configuration";
</script>

<div class="middle form row m-0">
    <div class="formContent col-2 m-2 p-0">
        <?php include("conf_opac_menu.php"); ?>
    </div>
    <div class="formContent col-9 m-2">
        <?php include("menu_dbbar.php"); ?>
        <h3><?php echo $msgstr["cfg_base_theme"] ?? "Theme of the database"; ?>: <?php echo htmlspecialchars(strtoupper($base)); ?></h3>

        <?php if (!empty($update_message)) echo $update_message; ?>

        <?php if ($base == "") : ?>
            <?php echo opac_cfg_message("info", $msgstr["cfg_db_select_db_to_start"]); ?>
        <?php else : ?>
            <form name="edit_theme" method="post">
                <input type="hidden" name="base" value="<?php echo htmlspecialchars($base); ?>">
                <input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
                <input type="hidden" name="action" value="save">

                <div class="formRow">
                    <label><?php echo $msgstr["cfg_base_theme"] ?? "Theme of the database"; ?></label>
                    <select name="theme">
                        <option value="" <?php if ($current_theme === "") echo " selected"; ?>><?php echo $msgstr["cfg_base_theme_opac"] ?? "Same as the OPAC"; ?></option>
                        <?php foreach ($opac_themes as $theme_name => $theme_info) :
                            $theme_label = $theme_info['NAME'] ?? $theme_name;
                            if (!empty($theme_info['DESCRIPTION'])) $theme_label .= " - " . $theme_info['DESCRIPTION'];
                        ?>
                            <option value="<?php echo htmlspecialchars($theme_name); ?>" <?php if ($theme_name === $current_theme) echo " selected"; ?>><?php echo htmlspecialchars($theme_label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small><?php echo $msgstr["cfg_base_theme_help"] ?? "Pages of this database use this theme. In the search of all databases, the records of this database are shown with the templates and formats of this theme."; ?></small>
                </div>

                <br>
                <button type="submit" class="btn btn-primary"><?php echo $msgstr["save"]; ?></button>
                <a href="procesos_base.php?base=<?php echo htmlspecialchars($base); ?>&lang=<?php echo htmlspecialchars($lang); ?>" class="btn btn-secondary"><?php echo $msgstr["cancel"]; ?></a>
            </form>
        <?php endif; ?>
    </div>
</div>
</div>
