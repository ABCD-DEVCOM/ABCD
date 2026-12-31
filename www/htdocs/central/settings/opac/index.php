<?php
/*
* @file        index.php
* @description Start page of the OPAC settings: a dashboard with the state of
*              the OPAC (theme, databases, languages, services, e-mail), the
*              result of the diagnostics, shortcuts and the latest changed
*              configuration files.
* CHANGE LOG:
* 2026-12-03 rogercgui Dashboard in place of the README (whats_new.php)
* 2026-12-03 rogercgui Links to the theme manager (themes.php)
* 2026-12-27 rogercgui Diagnostics, e-mail and themes only with CENTRAL_ALL
*/
if (isset($_REQUEST["conf_level"])) unset($_REQUEST["conf_level"]);
include("conf_opac_top.php");

$n_wiki_help = "abcd-modules/opac-abcd/opac-admin";
include "../../common/inc_div-helper.php";

// Diagnostics: $sections, $count, $problems, $icons, $status_text, dx_t(), dx_h()
include("inc_diagnostics.php");

$opac_conf = $db_path . "opac_conf/";
$templates_dir = $ABCD_scripts_path . $opac_path . "templates/";

/** NAME of theme.def of a theme, or the name of its folder */
function dash_theme_name(string $templates_dir, string $theme): string
{
	$def = $templates_dir . $theme . "/theme.def";
	if (is_file($def)) {
		foreach (file($def, FILE_IGNORE_NEW_LINES) as $line) {
			if (strpos($line, "NAME=") === 0) return trim(substr($line, 5));
		}
	}
	return $theme;
}

// Theme of the OPAC
$theme = trim($opac_gdef['OPAC_THEME'] ?? "") ?: "default";

// Databases of the current language
$databases = [];
$bases_dat = $opac_conf . $lang . "/bases.dat";
if (is_file($bases_dat)) {
	foreach (file($bases_dat, FILE_IGNORE_NEW_LINES) as $line) {
		$line = trim($line);
		if ($line === "") continue;
		$b = explode("|", $line, 2);
		if (!opac_cfg_valid_name($b[0]) or !abcd_can_use_base($b[0])) continue;
		$base_theme = "";
		$theme_def = $db_path . $b[0] . "/opac/theme.def";
		if (is_file($theme_def)) {
			foreach (file($theme_def, FILE_IGNORE_NEW_LINES) as $l) {
				if (strpos(trim($l), "OPAC_THEME=") === 0) $base_theme = trim(substr(trim($l), 11));
			}
		}
		$problems_db = 0;
		foreach ($sections as $sec) {
			if ($sec["id"] === "dx_db_" . $b[0]) {
				foreach ($sec["items"] as $it) if ($it["status"] == "error" or $it["status"] == "warn") $problems_db++;
			}
		}
		$databases[] = [
			"id"       => $b[0],
			"name"     => $b[1] ?? $b[0],
			"theme"    => $base_theme,
			"home"     => is_file($db_path . $b[0] . "/opac/" . $lang . "/" . $b[0] . "_home.json") or is_file($opac_conf . $lang . "/" . $b[0] . "_home.info"),
			"problems" => $problems_db,
		];
	}
}

// Languages of the OPAC
$languages = [];
$lang_tab = $opac_conf . $lang . "/lang.tab";
if (is_file($lang_tab)) {
	foreach (file($lang_tab, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
		$l = explode("=", $line, 2);
		if (trim($l[0]) !== "") $languages[] = trim($l[1] ?? $l[0]);
	}
}

// Online services and e-mail
$services = [
	$msgstr["cfg_ONLINESTATMENT"] ?? "Statement"   => ($opac_gdef["ONLINESTATMENT"] ?? "N") == "Y",
	$msgstr["cfg_WEBRENOVATION"] ?? "Renewal"      => ($opac_gdef["WEBRENOVATION"] ?? "N") == "Y",
	$msgstr["cfg_WEBRESERVATION"] ?? "Reservation" => ($opac_gdef["WEBRESERVATION"] ?? "N") == "Y",
];
$mail = [];
$correo = $opac_conf . "correo.ini";
if (is_file($correo)) {
	foreach (file($correo, FILE_IGNORE_NEW_LINES) as $line) {
		if (strpos($line, "=") !== false) {
			$x = explode("=", $line, 2);
			$mail[trim($x[0])] = trim($x[1]);
		}
	}
}

// Latest changed files of the configuration
$recent = [];
$scan = function ($dir, $depth) use (&$scan, &$recent) {
	if ($depth < 0 or !is_dir($dir)) return;
	foreach (scandir($dir) as $f) {
		if ($f[0] == "." or $f == "logs" or $f == "alpha") continue;
		$path = $dir . $f;
		if (is_dir($path)) {
			$scan($path . "/", $depth - 1);
		} elseif (preg_match('/\.(def|dat|tab|info|ix|json|pft|ini|lang|css)$/i', $f)) {
			$recent[$path] = filemtime($path);
		}
	}
};
$scan($opac_conf, 1);
foreach ($databases as $db) $scan($db_path . $db["id"] . "/opac/", 1);
arsort($recent);
$recent = array_slice($recent, 0, 8, true);

/** Link to a page of the settings */
function dash_go(string $page, string $base = ""): string
{
	return $base === "" ? "javascript:EnviarForma('/central/settings/opac/" . $page . "')" : "javascript:SeleccionarProceso('" . $page . "','" . $base . "')";
}

$opac_http = trim($opac_gdef['OpacHttp'] ?? "");
?>

<style>
	.dash-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 15px; margin-bottom: 20px; }
	.dash-card { border: 1px solid #ddd; border-radius: 6px; padding: 12px 15px; background: #fff; }
	.dash-card h5 { margin: 0 0 8px 0; font-size: 13px; color: #555; text-transform: uppercase; letter-spacing: .03em; }
	.dash-card .dash-value { font-size: 20px; font-weight: bold; margin-bottom: 6px; }
	.dash-card small { color: #666; }
	.dash-card a.dash-link { font-size: 13px; }
	.dash-ok { color: #198754; }
	.dash-warn { color: #b58900; }
	.dash-error { color: #dc3545; }
	.dash-shortcuts { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px; margin-bottom: 20px; }
	.dash-shortcuts a { display: block; border: 1px solid #ddd; border-radius: 6px; padding: 10px; text-decoration: none; background: #f9f9f9; }
	.dash-shortcuts a:hover { background: #eef4fb; }
	.dash-shortcuts i { width: 20px; color: #2c5a8a; }
	table.dash-table { width: 100%; }
</style>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3>
			<?php echo $msgstr["dash_title"]; ?>
			<?php if ($opac_http !== "") { ?>
				<a class="bt bt-blue" style="float:right" href="<?php echo htmlspecialchars($opac_http); ?>" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> <?php echo $msgstr["dash_open_opac"]; ?></a>
			<?php } ?>
		</h3>
		<p><?php echo $msgstr["dash_intro"]; ?></p>

		<?php if ($opac_cfg_server_pages && is_file(__DIR__ . "/../../common/inc_cgi_check.php")) { include_once __DIR__ . "/../../common/inc_cgi_check.php"; abcd_cgi_check(true); } ?>
		<div class="dash-grid">
			<?php if ($opac_cfg_server_pages) { ?>
			<div class="dash-card">
				<h5><i class="fas fa-stethoscope"></i> <?php echo $msgstr["cfg_diagnosis"]; ?></h5>
				<?php if ($count["error"] == 0 and $count["warn"] == 0) { ?>
					<div class="dash-value dash-ok"><i class="fas fa-check-circle"></i> <?php echo $msgstr["dash_all_ok"]; ?></div>
				<?php } else { ?>
					<div class="dash-value <?php echo $count["error"] ? "dash-error" : "dash-warn"; ?>"><?php echo dx_t("dx_summary", ["errors" => $count["error"], "warnings" => $count["warn"]]); ?></div>
					<small><?php echo dx_h($problems[0][0]["title"] . ": " . $problems[0][1]["label"]); ?><?php if (count($problems) > 1) echo " (+" . (count($problems) - 1) . ")"; ?></small><br>
				<?php } ?>
				<a class="dash-link" href="<?php echo dash_go("diagnostico.php"); ?>"><?php echo $msgstr["dash_see_details"]; ?></a>
			</div>
			<?php } ?>

			<div class="dash-card">
				<h5><i class="fas fa-palette"></i> <?php echo $msgstr["dash_theme"]; ?></h5>
				<div class="dash-value"><?php echo htmlspecialchars(dash_theme_name($templates_dir, $theme)); ?></div>
				<small><?php echo htmlspecialchars($theme); ?></small><br>
				<?php if ($opac_cfg_server_pages) { ?>
				<a class="dash-link" href="<?php echo dash_go("themes.php"); ?>"><?php echo $msgstr["thm_manage"]; ?></a>
				<?php } ?>
			</div>

			<div class="dash-card">
				<h5><i class="fas fa-database"></i> <?php echo $msgstr["databases"]; ?></h5>
				<div class="dash-value"><?php echo count($databases); ?></div>
				<small><?php echo dx_t("dash_in_lang", ["lang" => htmlspecialchars($lang)]); ?></small><br>
				<a class="dash-link" href="<?php echo dash_go("conf_databases.php"); ?>"><?php echo $msgstr["dx_edit"]; ?></a>
			</div>

			<div class="dash-card">
				<h5><i class="fas fa-language"></i> <?php echo $msgstr["available_languages"]; ?></h5>
				<div class="dash-value"><?php echo count($languages); ?></div>
				<small><?php echo htmlspecialchars(implode(", ", $languages)); ?></small><br>
				<a class="dash-link" href="<?php echo dash_go("lenguajes.php"); ?>"><?php echo $msgstr["dx_edit"]; ?></a>
			</div>

			<div class="dash-card">
				<h5><i class="fas fa-user-check"></i> <?php echo $msgstr["dash_services"]; ?></h5>
				<?php foreach ($services as $name => $on) { ?>
					<div><i class="fas <?php echo $on ? "fa-toggle-on dash-ok" : "fa-toggle-off"; ?>"></i> <?php echo $name; ?></div>
				<?php } ?>
				<?php if (($opac_gdef["RESTRICTED_OPAC"] ?? "N") == "Y") { ?>
					<div class="dash-warn"><i class="fas fa-lock"></i> <?php echo $msgstr["dash_restricted"]; ?></div>
				<?php } ?>
				<a class="dash-link" href="<?php echo dash_go("parametros.php"); ?>"><?php echo $msgstr["dx_edit"]; ?></a>
			</div>

			<?php if ($opac_cfg_server_pages) { ?>
			<div class="dash-card">
				<h5><i class="fas fa-envelope"></i> <?php echo $msgstr["cfg_email"]; ?></h5>
				<?php if (empty($mail)) { ?>
					<div class="dash-value dash-warn"><?php echo $msgstr["dash_mail_none"]; ?></div>
				<?php } elseif (trim($mail["TEST"] ?? "") !== "") { ?>
					<div class="dash-value dash-warn"><?php echo $msgstr["dash_mail_test"]; ?></div>
					<small><?php echo htmlspecialchars($mail["TEST"]); ?></small><br>
				<?php } else { ?>
					<div class="dash-value dash-ok"><?php echo ($mail["PHPMAILER"] ?? "") == "phpmailer" ? "SMTP" : "PHP mail()"; ?></div>
					<small><?php echo htmlspecialchars($mail["HOST"] ?? ""); ?></small><br>
				<?php } ?>
				<a class="dash-link" href="<?php echo dash_go("adm_email.php"); ?>"><?php echo $msgstr["dx_edit"]; ?></a>
			</div>
			<?php } ?>
		</div>

		<h4><?php echo $msgstr["dash_shortcuts"]; ?></h4>
		<div class="dash-shortcuts">
			<a href="<?php echo dash_go("parametros.php"); ?>"><i class="fas fa-cog"></i> <?php echo $msgstr["parametros"]; ?></a>
			<?php if ($opac_cfg_server_pages) { ?>
			<a href="<?php echo dash_go("themes.php"); ?>"><i class="fas fa-palette"></i> <?php echo $msgstr["thm_menu"]; ?></a>
			<?php } ?>
			<a href="<?php echo dash_go("presentacion.php"); ?>"><i class="fas fa-paint-brush"></i> <?php echo $msgstr["pagina_presentacion"]; ?></a>
			<a href="<?php echo dash_go("pagina_inicio.php"); ?>"><i class="fas fa-home"></i> <?php echo $msgstr["first_page"]; ?></a>
			<a href="<?php echo dash_go("horizontal_menu.php"); ?>"><i class="fas fa-bars"></i> <?php echo $msgstr["horizontal_menu"]; ?></a>
			<a href="<?php echo dash_go("footer_cfg.php"); ?>"><i class="fas fa-shoe-prints"></i> <?php echo $msgstr["cfg_footer"]; ?></a>
			<a href="<?php echo dash_go("conf_databases.php"); ?>"><i class="fas fa-database"></i> <?php echo $msgstr["databases"]; ?></a>
			<a href="<?php echo dash_go("view_search.php"); ?>"><i class="fas fa-chart-line"></i> <?php echo $msgstr["abcd_analytics"]; ?></a>
			<a href="https://abcd-devcom.github.io/docs/abcd-modules/opac-abcd/opac-admin" target="_blank" rel="noopener"><i class="fas fa-book"></i> <?php echo $msgstr["dash_docs"]; ?></a>
		</div>

		<?php if (!empty($databases)) { ?>
			<h4><?php echo dx_t("dx_sec_dbs", ["lang" => htmlspecialchars($lang)]); ?></h4>
			<table class="table striped dash-table">
				<thead>
					<tr>
						<th><?php echo $msgstr["db_name"]; ?></th>
						<th><?php echo $msgstr["dash_theme"]; ?></th>
						<th><?php echo $msgstr["base_home"]; ?></th>
						<th><?php echo $msgstr["cfg_diagnosis"]; ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($databases as $db) { ?>
						<tr>
							<td><strong><?php echo htmlspecialchars($db["name"]); ?></strong> <small>(<?php echo htmlspecialchars($db["id"]); ?>)</small></td>
							<td><?php echo $db["theme"] !== "" ? htmlspecialchars(dash_theme_name($templates_dir, $db["theme"])) : "<small>" . $msgstr["dash_theme_opac"] . "</small>"; ?></td>
							<td><?php echo $db["home"] ? $icons["ok"] : "<small>&ndash;</small>"; ?></td>
							<td><?php
								$db_state = $db["problems"] ? $icons["warn"] . " " . $db["problems"] : $icons["ok"];
								echo ($db["problems"] and $opac_cfg_server_pages) ? "<a href=\"" . dash_go("diagnostico.php") . "\">" . $db_state . "</a>" : $db_state;
								?></td>
							<td style="white-space:nowrap">
								<a class="bt bt-gray" href="<?php echo dash_go("procesos_base.php", $db["id"]); ?>"><?php echo $msgstr["dash_configure"]; ?></a>
								<?php if ($opac_http !== "") { ?>
									<a class="bt bt-light" href="<?php echo htmlspecialchars($opac_http . "?base=" . urlencode($db["id"]) . "&lang=" . urlencode($lang)); ?>" target="_blank" rel="noopener" title="<?php echo $msgstr["dash_open_opac"]; ?>"><i class="fas fa-external-link-alt"></i></a>
								<?php } ?>
							</td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		<?php } ?>

		<?php if (!empty($recent)) { ?>
			<h4><?php echo $msgstr["dash_recent"]; ?></h4>
			<table class="table striped dash-table">
				<tbody>
					<?php foreach ($recent as $path => $time) { ?>
						<tr>
							<td style="white-space:nowrap; width:160px"><?php echo date("Y-m-d H:i", $time); ?></td>
							<td><code style="font-size:12px"><?php echo htmlspecialchars(str_replace($db_path, "", $path)); ?></code></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		<?php } ?>
	</div>
</div>
<?php include("../../common/footer.php"); ?>

<form name=forma1 method=post>
	<input type="hidden" name="base">
	<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
</form>
