<?php
/*
* @file        themes.php
* @description Themes of the OPAC: one card per theme, from the ABCD package
*              (opac/templates/) or installed by the user (content/opac/themes/),
*              with its data, the databases that use it, checks, preview, and
*              buttons to enable, disable, use it as the theme of the OPAC or
*              remove it (themes of the user only). Themes of the user are
*              installed from a zip (inc_theme_package.php). Disabled themes are
*              saved in THEMES_DISABLED (opac.def).
* CHANGE LOG:
* 2026-12-03 rogercgui Created (theme manager)
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/appearance/themes";
include "../../common/inc_div-helper.php";

include_once($ABCD_scripts_path . $opac_path . "functions/theme.php");
include_once("inc_theme_package.php");

$templates_dir = $ABCD_scripts_path . $opac_path . "templates/";
$user_dir = opac_user_themes_dir();
$opac_def = $db_path . "opac_conf/opac.def";
$opac_url = trim($opac_gdef["OpacHttp"] ?? "");
if ($opac_url === "") $opac_url = "/" . $opac_path;

/** Text of opac.tab with {name} replaced */
function thm_t(string $key, array $vars = []): string
{
	global $msgstr;
	$text = $msgstr[$key] ?? $key;
	foreach ($vars as $name => $value) $text = str_replace("{" . $name . "}", $value, $text);
	return $text;
}

/** OPAC_THEME of <base>/opac/theme.def ("" = theme of the OPAC) */
function thm_base_theme(string $db_path, string $base): string
{
	$file = $db_path . $base . "/opac/theme.def";
	if (!is_file($file)) return "";
	foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
		$line = trim($line);
		if (strpos($line, "OPAC_THEME=") === 0) return strtolower(trim(substr($line, 11)));
	}
	return "";
}

/** Names of the formats of <base>_formatos.dat (folder of the language first) */
function thm_base_formats(string $db_path, string $base, string $lang): array
{
	$file = $db_path . $base . "/opac/" . $lang . "/" . $base . "_formatos.dat";
	if (!is_file($file)) $file = $db_path . $base . "/opac/" . $base . "_formatos.dat";
	if (!is_file($file)) return [];
	$names = [];
	foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
		$name = trim(explode("|", $line)[0]);
		if (substr($name, -4) == ".pft") $name = substr($name, 0, -4);
		if ($name !== "") $names[] = $name;
	}
	return $names;
}

/** Formats preferred by a theme (RECORD_FORMAT or RECORD_DETAIL_FORMAT), following PARENT */
function thm_theme_formats(array $themes, string $theme, string $key): array
{
	for ($i = 0; $i < 5 && isset($themes[$theme]); $i++) {
		$value = trim($themes[$theme][$key] ?? "");
		if ($value !== "") return array_values(array_filter(array_map("trim", explode(",", $value))));
		$theme = strtolower(trim($themes[$theme]["PARENT"] ?? ""));
	}
	return [];
}

$themes = opac_list_themes($templates_dir);
$disabled = opac_disabled_themes($opac_gdef);
$abcd_version = thm_pkg_abcd_version();
$can_install = class_exists("ZipArchive") && thm_pkg_prepare_dir($user_dir);
$site_theme = strtolower(trim($opac_gdef["OPAC_THEME"] ?? "")) ?: OPAC_DEFAULT_THEME;

// Databases of the OPAC (current language) and their themes
$databases = [];
$bases_dat = $db_path . "opac_conf/" . $lang . "/bases.dat";
if (is_file($bases_dat)) {
	foreach (file($bases_dat, FILE_IGNORE_NEW_LINES) as $line) {
		$b = explode("|", trim($line), 2);
		if ($b[0] === "" || !opac_cfg_valid_name($b[0])) continue;
		$databases[$b[0]] = [
			"name"    => trim($b[1] ?? $b[0]),
			"theme"   => thm_base_theme($db_path, $b[0]),
			"formats" => thm_base_formats($db_path, $b[0], $lang),
		];
	}
}

// Theme of every database folder (also databases not in bases.dat of this language)
$base_themes = [];
foreach (glob($db_path . "*/opac/theme.def") ?: [] as $file) {
	$id = basename(dirname(dirname($file)));
	$theme_of_base = thm_base_theme($db_path, $id);
	if ($theme_of_base !== "") $base_themes[$id] = $theme_of_base;
}

/** Databases (id => name) whose theme.def chooses $theme */
function thm_used_by(array $base_themes, array $databases, string $theme): array
{
	$list = [];
	foreach ($base_themes as $id => $chosen) if ($chosen === $theme) $list[$id] = $databases[$id]["name"] ?? $id;
	return $list;
}

/** Installed themes based on $theme (PARENT) */
function thm_children(array $themes, string $theme): array
{
	$list = [];
	foreach ($themes as $name => $info) if (strtolower(trim($info["PARENT"] ?? "")) === $theme) $list[] = $name;
	return $list;
}

// Install or update a theme of the user from a zip
$message = "";
$action = $_POST["action"] ?? "";
if ($action === "install") {
	$upload = $_FILES["theme_zip"] ?? null;
	if (!is_array($upload) || ($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload["tmp_name"])) {
		$result = ["ok" => false, "msg" => "thm_err_upload", "vars" => []];
	} else {
		$result = thm_pkg_install($upload["tmp_name"], (string) $upload["name"], $themes, $user_dir);
	}
	if ($result["ok"] && !$result["update"]) {
		// A new theme starts disabled: preview it, then enable it
		$disabled[] = $result["name"];
		opac_cfg_def_set($opac_def, ["THEMES_DISABLED" => implode(",", array_unique($disabled))]);
		$opac_gdef["THEMES_DISABLED"] = implode(",", array_unique($disabled));
	}
	$message = "<div class='alert " . ($result["ok"] ? "alert-success" : "alert-danger") . "'>" . htmlspecialchars(thm_t($result["msg"], $result["vars"])) . "</div>";
	$themes = opac_list_themes($templates_dir);
	$action = "";
}

// Actions: enable, disable, use as the theme of the OPAC, remove
$target = strtolower(trim((string) ($_POST["theme"] ?? "")));
if ($action === "remove" && isset($themes[$target])) {
	$error = "";
	if (($themes[$target]["_source"] ?? "") !== "user") {
		$error = thm_t("thm_cant_remove_core");
	} elseif (!in_array($target, $disabled, true) || $target === $site_theme) {
		$error = thm_t("thm_cant_remove_enabled");
	} elseif (!empty($used = thm_used_by($base_themes, $databases, $target))) {
		$error = thm_t("thm_cant_bases", ["list" => implode(", ", array_keys($used))]);
	} elseif (!empty($children = thm_children($themes, $target))) {
		$error = thm_t("thm_cant_parent", ["list" => implode(", ", $children)]);
	} elseif (!thm_pkg_remove($target, $user_dir)) {
		$error = thm_t("thm_err_write", ["dir" => $user_dir]);
	}
	if ($error === "") {
		$disabled = array_values(array_diff($disabled, [$target]));
		opac_cfg_def_set($opac_def, ["THEMES_DISABLED" => implode(",", $disabled)]);
		$opac_gdef["THEMES_DISABLED"] = implode(",", $disabled);
		$message = "<div class='alert alert-success'>" . htmlspecialchars(thm_t("thm_removed", ["name" => $target])) . "</div>";
		$themes = opac_list_themes($templates_dir);
	} else {
		$message = "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>";
	}
	$action = "";
}
if ($action !== "" && isset($themes[$target])) {
	$error = "";
	$values = [];
	if ($action === "disable") {
		if ($target === OPAC_DEFAULT_THEME) {
			$error = thm_t("thm_cant_default");
		} elseif ($target === $site_theme) {
			$error = thm_t("thm_cant_opac");
		} elseif (!empty($used = thm_used_by($base_themes, $databases, $target))) {
			$error = thm_t("thm_cant_bases", ["list" => implode(", ", array_keys($used))]);
		} else {
			$disabled[] = $target;
			$values["THEMES_DISABLED"] = implode(",", array_unique($disabled));
		}
	} elseif ($action === "enable") {
		$disabled = array_values(array_diff($disabled, [$target]));
		$values["THEMES_DISABLED"] = implode(",", $disabled);
	} elseif ($action === "set_opac") {
		if (in_array($target, $disabled, true)) {
			$error = thm_t("thm_cant_disabled");
		} else {
			$values["OPAC_THEME"] = $target;
		}
	}
	if ($error !== "") {
		$message = "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>";
	} elseif (!empty($values)) {
		if (opac_cfg_def_set($opac_def, $values)) {
			$message = "<div class='alert alert-success'>" . htmlspecialchars(thm_t("thm_saved")) . "</div>";
			if (isset($values["OPAC_THEME"])) {
				$site_theme = $values["OPAC_THEME"];
				$opac_gdef["OPAC_THEME"] = $site_theme;
			}
			if (isset($values["THEMES_DISABLED"])) $opac_gdef["THEMES_DISABLED"] = $values["THEMES_DISABLED"];
			$disabled = opac_disabled_themes($opac_gdef);
		} else {
			$message = "<div class='alert alert-danger'>" . htmlspecialchars(thm_t("thm_save_error", ["file" => $opac_def])) . "</div>";
		}
	}
}

$switch_on = strtoupper(trim($opac_gdef["THEME_SWITCH"] ?? "N")) === "Y";
$switch_list = array_filter(array_map("trim", explode(",", strtolower($opac_gdef["THEME_SWITCH_LIST"] ?? ""))));

// Data and checks of each theme
$cards = [];
foreach ($themes as $name => $info) {
	$is_disabled = in_array($name, $disabled, true);
	$used = thm_used_by($base_themes, $databases, $name);
	$is_user = ($info["_source"] ?? "") === "user";
	$children = thm_children($themes, $name);
	$parent = strtolower(trim($info["PARENT"] ?? ""));
	$list_formats = thm_theme_formats($themes, $name, "RECORD_FORMAT");
	$detail_formats = thm_theme_formats($themes, $name, "RECORD_DETAIL_FORMAT");
	$wanted = array_unique(array_merge($list_formats, $detail_formats));
	$fits = [];
	if (!empty($wanted)) {
		foreach ($databases as $id => $db) {
			if (count(array_intersect($wanted, $db["formats"])) > 0) $fits[$id] = $db["name"];
		}
	}

	$checks = [];
	if ($parent !== "" && !isset($themes[$parent])) {
		$checks[] = ["error", thm_t("thm_err_parent", ["parent" => $parent])];
	}
	if (trim($info["NAME"] ?? "") === "") {
		$checks[] = ["warn", thm_t("thm_warn_noname")];
	}
	$requires = preg_replace('/[^0-9.]/', '', $info["REQUIRES_ABCD"] ?? "");
	if ($requires !== "" && $abcd_version !== "" && version_compare($abcd_version, $requires, "<")) {
		$checks[] = ["error", thm_t("thm_err_requires", ["version" => $requires, "abcd" => $abcd_version])];
	}
	if (!empty($wanted) && empty($fits)) {
		$checks[] = ["warn", thm_t("thm_warn_nofit", ["formats" => implode(", ", $wanted)])];
	}
	if ($is_disabled && ($name === $site_theme || !empty($used))) {
		$who = array_keys($used);
		if ($name === $site_theme) array_unshift($who, "OPAC");
		$checks[] = ["warn", thm_t("thm_warn_disabled_used", ["list" => implode(", ", $who)])];
	}

	// Why it cannot be disabled
	$lock = "";
	if ($name === OPAC_DEFAULT_THEME) $lock = thm_t("thm_cant_default");
	elseif ($name === $site_theme) $lock = thm_t("thm_cant_opac");
	elseif (!empty($used)) $lock = thm_t("thm_cant_bases", ["list" => implode(", ", array_keys($used))]);

	// Removal: themes of the user, disabled, not used, not the parent of another theme
	$can_remove = $is_user && $is_disabled && $name !== $site_theme && empty($used) && empty($children);

	$shot = "";
	foreach (["png", "jpg", "webp"] as $ext) {
		if (is_file($info["_dir"] . "/screenshot." . $ext)) {
			$shot = opac_theme_url($name, $opac_url) . "screenshot." . $ext . "?v=" . filemtime($info["_dir"] . "/screenshot." . $ext);
			break;
		}
	}

	$cards[$name] = [
		"info"     => $info,
		"disabled" => $is_disabled,
		"used"     => $used,
		"parent"   => $parent,
		"list"     => $list_formats,
		"detail"   => $detail_formats,
		"fits"     => $fits,
		"checks"   => $checks,
		"lock"     => $lock,
		"shot"     => $shot,
		"user"     => $is_user,
		"remove"   => $can_remove,
		"children" => $children,
		"visitor"  => $switch_on && !$is_disabled && ($name === $site_theme || empty($switch_list) || in_array($name, $switch_list, true)),
	];
}
// The theme of the OPAC first, then enabled, then disabled
uksort($cards, function ($a, $b) use ($cards, $site_theme) {
	$ka = ($a === $site_theme ? 0 : ($cards[$a]["disabled"] ? 2 : 1));
	$kb = ($b === $site_theme ? 0 : ($cards[$b]["disabled"] ? 2 : 1));
	return $ka <=> $kb ?: strcmp($a, $b);
});

/** URL of the OPAC with the preview of a theme */
function thm_preview_url(string $opac_url, string $theme, string $lang, string $base = ""): string
{
	$params = ["lang" => $lang];
	if ($base !== "") $params["base"] = $base;
	$params["preview_theme"] = $theme;
	return $opac_url . "?" . http_build_query($params);
}
?>
<script>
	var idPage = "apariencia";
</script>

<style>
	.thm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 18px; margin: 15px 0; }
	.thm-card { border: 1px solid #ddd; border-radius: 8px; background: #fff; overflow: hidden; display: flex; flex-direction: column; }
	.thm-card.thm-off { opacity: .75; background: #f7f7f7; }
	.thm-card.thm-site { border: 2px solid #2c5a8a; }
	.thm-shot { height: 180px; background: #eef1f4; display: flex; align-items: center; justify-content: center; overflow: hidden; border-bottom: 1px solid #ddd; }
	.thm-shot img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
	.thm-shot .thm-noshot { color: #8a96a3; text-align: center; font-size: 12px; padding: 10px; }
	.thm-shot .thm-noshot i { font-size: 40px; display: block; margin-bottom: 6px; }
	.thm-body { padding: 12px 15px; flex: 1; }
	.thm-body h4 { margin: 0 0 4px 0; font-size: 18px; }
	.thm-body p { margin: 0 0 8px 0; color: #555; }
	.thm-badges span { display: inline-block; font-size: 11px; border-radius: 10px; padding: 2px 8px; margin: 0 4px 4px 0; }
	.thm-b-site { background: #2c5a8a; color: #fff; }
	.thm-b-on { background: #d1e7dd; color: #0f5132; }
	.thm-b-off { background: #e2e3e5; color: #41464b; }
	.thm-b-visitor { background: #cff4fc; color: #055160; }
	.thm-b-core { background: #f0f0f0; color: #555; border: 1px solid #ddd; }
	.thm-b-user { background: #fff3cd; color: #664d03; border: 1px solid #ffe69c; }
	.thm-install { border: 1px dashed #bbb; border-radius: 8px; padding: 12px 15px; margin: 10px 0 5px 0; background: #fafafa; }
	.thm-install input[type=file] { display: inline-block; width: auto; margin-right: 10px; }
	.thm-meta { font-size: 12px; color: #444; margin: 6px 0; }
	.thm-meta dt { float: left; clear: left; width: 105px; color: #777; font-weight: normal; }
	.thm-meta dd { margin: 0 0 3px 110px; }
	.thm-checks { list-style: none; padding: 0; margin: 8px 0 0 0; font-size: 12px; }
	.thm-checks li { margin-bottom: 3px; }
	.thm-error { color: #dc3545; }
	.thm-warn { color: #9a7400; }
	.thm-ok { color: #198754; }
	.thm-actions { padding: 10px 15px; border-top: 1px solid #eee; background: #fafafa; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
	.thm-actions form { margin: 0; display: inline; }
	.thm-actions small { color: #777; flex-basis: 100%; }
	.thm-more a { font-size: 12px; margin-right: 8px; }
</style>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["thm_title"] ?? "Themes"; ?></h3>
		<?php echo $message; ?>
		<p><?php echo thm_t("thm_intro"); ?></p>
		<p><small>
			<?php echo thm_t("thm_count", ["n" => count($themes), "d" => count(array_intersect($disabled, array_keys($themes)))]); ?>.
			<?php echo thm_t("thm_preview_help"); ?>
		</small></p>

		<div class="thm-install">
			<strong><i class="fas fa-upload"></i> <?php echo thm_t("thm_install"); ?></strong>
			<p><small><?php echo htmlspecialchars(thm_t("thm_install_help")); ?></small></p>
			<?php if ($can_install) { ?>
				<form method="post" enctype="multipart/form-data">
					<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
					<input type="hidden" name="action" value="install">
					<input type="file" name="theme_zip" accept=".zip,application/zip" required>
					<button type="submit" class="bt bt-blue"><i class="fas fa-upload"></i> <?php echo thm_t("thm_install_button"); ?></button>
				</form>
			<?php } else { ?>
				<div class="alert alert-warning"><?php echo htmlspecialchars(class_exists("ZipArchive") ? thm_t("thm_err_write", ["dir" => $user_dir]) : thm_t("thm_err_nozip")); ?> <?php echo htmlspecialchars(thm_t("thm_install_manual", ["dir" => $user_dir])); ?></div>
			<?php } ?>
		</div>

		<div class="thm-grid">
			<?php foreach ($cards as $name => $c) {
				$info = $c["info"];
				$label = trim($info["NAME"] ?? "") ?: $name;
				$css = "thm-card" . ($c["disabled"] ? " thm-off" : "") . ($name === $site_theme ? " thm-site" : "");
			?>
				<div class="<?php echo $css; ?>" id="theme-<?php echo htmlspecialchars($name); ?>">
					<div class="thm-shot">
						<?php if ($c["shot"] !== "") { ?>
							<img src="<?php echo htmlspecialchars($c["shot"]); ?>" alt="<?php echo htmlspecialchars($label); ?>" loading="lazy">
						<?php } else { ?>
							<div class="thm-noshot"><i class="fas fa-palette"></i><?php echo thm_t("thm_no_shot"); ?></div>
						<?php } ?>
					</div>
					<div class="thm-body">
						<h4><?php echo htmlspecialchars($label); ?></h4>
						<div class="thm-badges">
							<?php if ($name === $site_theme) { ?><span class="thm-b-site"><?php echo thm_t("thm_opac_theme"); ?></span><?php } ?>
							<?php if ($c["disabled"]) { ?>
								<span class="thm-b-off"><?php echo thm_t("thm_disabled"); ?></span>
							<?php } else { ?>
								<span class="thm-b-on"><?php echo thm_t("thm_enabled"); ?></span>
							<?php } ?>
							<?php if ($c["visitor"]) { ?><span class="thm-b-visitor"><?php echo thm_t("thm_visitor"); ?></span><?php } ?>
							<span class="<?php echo $c["user"] ? "thm-b-user" : "thm-b-core"; ?>"><?php echo thm_t($c["user"] ? "thm_src_user" : "thm_src_core"); ?></span>
						</div>
						<?php if (trim($info["DESCRIPTION"] ?? "") !== "") { ?><p><?php echo htmlspecialchars($info["DESCRIPTION"]); ?></p><?php } ?>
						<dl class="thm-meta">
							<dt><?php echo thm_t("thm_folder"); ?></dt>
							<dd><code><?php echo $c["user"] ? "content/opac/themes/" : "opac/templates/"; ?><?php echo htmlspecialchars($name); ?>/</code></dd>
							<?php if (trim($info["VERSION"] ?? "") !== "") { ?>
								<dt><?php echo thm_t("thm_version"); ?></dt>
								<dd><?php echo htmlspecialchars($info["VERSION"]); ?></dd>
							<?php } ?>
							<?php if (trim($info["AUTHOR"] ?? "") !== "") { ?>
								<dt><?php echo thm_t("thm_author"); ?></dt>
								<dd><?php echo htmlspecialchars($info["AUTHOR"]); ?></dd>
							<?php } ?>
							<?php if (trim($info["LICENSE"] ?? "") !== "") { ?>
								<dt><?php echo thm_t("thm_license"); ?></dt>
								<dd><?php echo htmlspecialchars($info["LICENSE"]); ?></dd>
							<?php } ?>
							<?php if (preg_match('#^https?://#i', trim($info["URL"] ?? ""))) { ?>
								<dt><?php echo thm_t("thm_site"); ?></dt>
								<dd><a href="<?php echo htmlspecialchars(trim($info["URL"])); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars(trim($info["URL"])); ?></a></dd>
							<?php } ?>
							<?php if (trim($info["REQUIRES_ABCD"] ?? "") !== "") { ?>
								<dt><?php echo thm_t("thm_requires"); ?></dt>
								<dd><?php echo htmlspecialchars($info["REQUIRES_ABCD"]); ?></dd>
							<?php } ?>
							<?php if ($c["parent"] !== "") { ?>
								<dt><?php echo thm_t("thm_parent"); ?></dt>
								<dd><?php echo htmlspecialchars($c["parent"]); ?></dd>
							<?php } ?>
							<dt><?php echo thm_t("thm_formats"); ?></dt>
							<dd>
								<?php if (empty($c["list"]) && empty($c["detail"])) {
									echo thm_t("thm_formats_base");
								} else {
									if (!empty($c["list"])) echo thm_t("thm_list") . ": <code>" . htmlspecialchars(implode(", ", $c["list"])) . "</code> ";
									if (!empty($c["detail"])) echo thm_t("thm_detail") . ": <code>" . htmlspecialchars(implode(", ", $c["detail"])) . "</code>";
								} ?>
							</dd>
							<?php if (!empty($c["fits"])) { ?>
								<dt><?php echo thm_t("thm_fits"); ?></dt>
								<dd><?php echo htmlspecialchars(implode(", ", array_keys($c["fits"]))); ?></dd>
							<?php } ?>
							<dt><?php echo thm_t("thm_used_by"); ?></dt>
							<dd><?php echo empty($c["used"]) ? "-" : htmlspecialchars(implode(", ", array_keys($c["used"]))); ?></dd>
						</dl>
						<ul class="thm-checks">
							<?php if (empty($c["checks"])) { ?>
								<li class="thm-ok"><i class="fas fa-check-circle"></i> <?php echo thm_t("thm_ok"); ?></li>
							<?php } ?>
							<?php foreach ($c["checks"] as $check) { ?>
								<li class="thm-<?php echo $check[0]; ?>"><i class="fas <?php echo $check[0] == "error" ? "fa-times-circle" : "fa-exclamation-triangle"; ?>"></i> <?php echo htmlspecialchars($check[1]); ?></li>
							<?php } ?>
						</ul>
					</div>
					<div class="thm-actions">
						<a class="bt bt-blue" href="<?php echo htmlspecialchars(thm_preview_url($opac_url, $name, $lang)); ?>" target="_blank" rel="noopener"><i class="fas fa-eye"></i> <?php echo thm_t("thm_preview"); ?></a>
						<?php if (!$c["disabled"] && $name !== $site_theme) { ?>
							<form method="post">
								<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
								<input type="hidden" name="action" value="set_opac">
								<input type="hidden" name="theme" value="<?php echo htmlspecialchars($name); ?>">
								<button type="submit" class="bt bt-green"><i class="fas fa-check"></i> <?php echo thm_t("thm_set_opac"); ?></button>
							</form>
						<?php } ?>
						<?php if ($c["disabled"]) { ?>
							<form method="post">
								<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
								<input type="hidden" name="action" value="enable">
								<input type="hidden" name="theme" value="<?php echo htmlspecialchars($name); ?>">
								<button type="submit" class="bt bt-gray"><i class="fas fa-toggle-on"></i> <?php echo thm_t("thm_enable"); ?></button>
							</form>
							<?php if ($c["remove"]) { ?>
								<form method="post" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode(thm_t("thm_remove_confirm", ["name" => $name])), ENT_QUOTES); ?>)">
									<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
									<input type="hidden" name="action" value="remove">
									<input type="hidden" name="theme" value="<?php echo htmlspecialchars($name); ?>">
									<button type="submit" class="bt bt-red"><i class="fas fa-trash-alt"></i> <?php echo thm_t("thm_remove"); ?></button>
								</form>
							<?php } elseif ($c["user"] && !empty($c["children"])) { ?>
								<small><i class="fas fa-lock"></i> <?php echo htmlspecialchars(thm_t("thm_cant_parent", ["list" => implode(", ", $c["children"])])); ?></small>
							<?php } ?>
						<?php } elseif ($c["lock"] === "") { ?>
							<form method="post">
								<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
								<input type="hidden" name="action" value="disable">
								<input type="hidden" name="theme" value="<?php echo htmlspecialchars($name); ?>">
								<button type="submit" class="bt bt-gray"><i class="fas fa-toggle-off"></i> <?php echo thm_t("thm_disable"); ?></button>
							</form>
						<?php } else { ?>
							<small><i class="fas fa-lock"></i> <?php echo htmlspecialchars($c["lock"]); ?></small>
						<?php } ?>
						<?php if (!empty($c["fits"])) { ?>
							<small class="thm-more"><?php echo thm_t("thm_preview_with"); ?>
								<?php foreach ($c["fits"] as $id => $db_name) { ?>
									<a href="<?php echo htmlspecialchars(thm_preview_url($opac_url, $name, $lang, $id)); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($db_name); ?></a>
								<?php } ?>
							</small>
						<?php } ?>
					</div>
				</div>
			<?php } ?>
		</div>
	</div>
</div>
<?php include("../../common/footer.php"); ?>
