<?php
/*
* @file        inc_diagnostics.php
* @description Checks of the OPAC configuration, used by diagnostico.php and by
*              the dashboard (index.php). Run in the scope of the page, after
*              conf_opac_top.php. Leaves:
*                $sections  [['id', 'title', 'items' => [[status, label, help,
*                           path, action, note]], 'base' => bool], ...]
*                $count     ['error' => n, 'warn' => n]
*                $problems  [[section, item], ...] errors and warnings
*                $icons, $status_text, dx_t(), dx_h()
*
* CHANGE LOG:
* 2026-12-03 rogercgui Moved from diagnostico.php (dashboard of the settings)
* 2026-12-03 rogercgui Warning when config.php still takes db_path from the request
*/

// ---------------------------------------------------------------------------
// Checks
// ---------------------------------------------------------------------------

/** Text of the lang file, with {name} replaced */
function dx_t(string $key, array $vars = []): string
{
	global $msgstr;
	$text = $msgstr[$key] ?? $key;
	foreach ($vars as $name => $value) $text = str_replace("{" . $name . "}", $value, $text);
	return $text;
}

/**
 * One line of a section.
 * @param string $status ok | error | warn | info
 * @param array  $action [label, href] or null
 */
function dx_item(array &$section, string $status, string $label, string $help, string $path = "", ?array $action = null, string $note = ""): void
{
	$section[] = compact('status', 'label', 'help', 'path', 'action', 'note');
}

/** JavaScript link to a page of the settings of a database */
function dx_page(string $page, string $base = "", string $conf = ""): string
{
	return "javascript:SeleccionarProceso('" . $page . "','" . $base . "'" . ($conf !== "" ? ",'" . $conf . "'" : "") . ")";
}

/** key=value lines of a file */
function dx_read_kv(string $file): array
{
	$kv = [];
	if (!is_file($file)) return $kv;
	foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
		$line = trim($line);
		if ($line === "" or strpos($line, "=") === false) continue;
		$p = explode("=", $line, 2);
		$kv[trim($p[0])] = trim($p[1]);
	}
	return $kv;
}

$opac_conf = $db_path . "opac_conf/";
$sections = [];

// 1. Installation
$s = [];
$cfg = dirname(__DIR__, 2) . "/config_opac.php";
dx_item($s, is_file($cfg) ? "ok" : "error", "config_opac.php", dx_t("dx_config_opac"), $cfg);
// config.php older than config.php.template of 2026-12 (db_path taken from the request unchecked)
if (!defined('ABCD_DB_PATH_CHECKED')) {
	dx_item($s, "warn", dx_t("dx_config_dbpath"), dx_t("dx_config_dbpath_help"), dirname(__DIR__, 2) . "/config.php");
}
dx_item($s, is_dir($opac_conf) ? "ok" : "error", "opac_conf", dx_t("dx_opac_conf"), $opac_conf);
$opac_def = $opac_conf . "opac.def";
dx_item($s, is_file($opac_def) ? "ok" : "error", "opac.def", dx_t("dx_opac_def"), $opac_def, ["label" => dx_t("dx_edit"), "href" => "javascript:EnviarForma('/central/settings/opac/parametros.php')"]);
$opac_http = trim($opac_gdef['OpacHttp'] ?? "");
dx_item(
	$s,
	$opac_http !== "" ? "ok" : "warn",
	dx_t("dx_opachttp"),
	dx_t("dx_opachttp_help"),
	$opac_http,
	$opac_http !== "" ? ["label" => dx_t("dx_open"), "href" => $opac_http, "blank" => true] : ["label" => dx_t("dx_edit"), "href" => "javascript:EnviarForma('/central/settings/opac/parametros.php')"]
);
$web_dir = $ABCD_scripts_path . $opac_path;
dx_item($s, is_dir($web_dir) ? "ok" : "error", dx_t("dx_opac_folder"), dx_t("dx_opac_folder_help"), $web_dir);
$xis_dir = $xWxis . "opac/";
$xis_missing = [];
foreach (['alfa.xis', 'alfabetico.xis', 'buscar.xis', 'export_txt.xis', 'facetas.xis', 'ifp.xis', 'imprime_sel.xis', 'json.xis', 'permalink.xis', 'unique.xis'] as $xis) {
	if (!is_file($xis_dir . $xis)) $xis_missing[] = $xis;
}
dx_item(
	$s,
	empty($xis_missing) ? "ok" : "error",
	dx_t("dx_xis"),
	dx_t("dx_xis_help"),
	$xis_dir,
	empty($xis_missing) ? null : ["label" => dx_t("cfg_download_rep"), "href" => "https://github.com/ABCD-DEVCOM/ABCD/tree/master/www/htdocs/central/dataentry/wxis/opac", "blank" => true],
	empty($xis_missing) ? "" : dx_t("dx_missing_files", ["files" => implode(", ", $xis_missing)])
);
$sections[] = ["id" => "dx_install", "title" => dx_t("dx_sec_install"), "items" => $s];

// 2. Languages
$s = [];
$lang_dirs = [];
if (is_dir($opac_conf)) {
	foreach (scandir($opac_conf) as $entry) {
		if ($entry[0] == "." or in_array($entry, ["alpha", "logs"], true) or !is_dir($opac_conf . $entry)) continue;
		if (!opac_cfg_valid_lang($entry)) continue;
		$lang_dirs[] = $entry;
	}
}
if (empty($lang_dirs)) {
	dx_item($s, "error", dx_t("dx_lang_none"), dx_t("dx_lang_folder_help"), $opac_conf);
}
foreach ($lang_dirs as $ld) {
	$lang_tab = $opac_conf . $ld . "/lang.tab";
	if (!is_file($lang_tab)) {
		dx_item($s, "error", $ld . ": lang.tab", dx_t("dx_lang_tab_help"), $lang_tab, ["label" => dx_t("cfg_create_now"), "href" => "javascript:EnviarForma('/central/settings/opac/lenguajes.php')"]);
	} else {
		$no_folder = [];
		foreach (file($lang_tab, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
			$code = trim(explode("=", $line, 2)[0]);
			if ($code !== "" and !is_dir($opac_conf . $code)) $no_folder[] = $code;
		}
		dx_item(
			$s,
			empty($no_folder) ? "ok" : "error",
			$ld . ": lang.tab",
			dx_t("dx_lang_tab_help"),
			$lang_tab,
			empty($no_folder) ? null : ["label" => dx_t("dx_edit"), "href" => "javascript:EnviarForma('/central/settings/opac/lenguajes.php')"],
			empty($no_folder) ? "" : dx_t("dx_lang_no_folder", ["codes" => implode(", ", $no_folder)])
		);
	}
	$bases_dat = $opac_conf . $ld . "/bases.dat";
	$enabled = is_file($bases_dat) ? count(array_filter(array_map('trim', file($bases_dat)))) : 0;
	dx_item(
		$s,
		!is_file($bases_dat) ? "error" : ($enabled == 0 ? "warn" : "ok"),
		$ld . ": bases.dat",
		dx_t("dx_bases_dat_help"),
		$bases_dat,
		$enabled > 0 ? null : ["label" => dx_t("dx_edit"), "href" => "javascript:EnviarForma('/central/settings/opac/conf_databases.php')"],
		is_file($bases_dat) ? dx_t("dx_bases_count", ["n" => $enabled]) : ""
	);
}
$sections[] = ["id" => "dx_langs", "title" => dx_t("dx_sec_langs"), "items" => $s];

// 3. Databases of the current language
$databases = [];
$bases_dat = $opac_conf . $lang . "/bases.dat";
if (is_file($bases_dat)) {
	foreach (file($bases_dat, FILE_IGNORE_NEW_LINES) as $line) {
		$line = trim($line);
		if ($line === "") continue;
		$b = explode("|", $line, 2);
		if (!opac_cfg_valid_name($b[0])) continue;
		$databases[$b[0]] = $b[1] ?? $b[0];
	}
}

foreach ($databases as $base => $base_name) {
	$s = [];
	$dir = $db_path . $base . "/";
	$opac_db = $dir . "opac/";
	$opac_lang = $opac_db . $lang . "/";

	if (!is_dir($dir)) {
		dx_item($s, "error", dx_t("dx_db_folder"), dx_t("dx_db_folder_help"), $dir);
		$sections[] = ["id" => "dx_db_" . $base, "title" => $base_name . " (" . $base . ")", "items" => $s, "base" => true];
		continue;
	}

	// .par
	$par_file = abcd_par_path($base);
	$par = dx_read_kv($par_file);
	dx_item($s, is_file($par_file) ? "ok" : "error", dx_t("dx_db_par"), dx_t("dx_db_par_help"), $par_file, is_file($par_file) ? null : ["label" => dx_t("cfg_create_now"), "href" => dx_page("dbn_par.php", $base)]);

	// dr_path.def and WXIS of the database
	$dr_file = $dir . "dr_path.def";
	$dr = dx_read_kv($dr_file);
	$utf8 = (($dr["UNICODE"] ?? "") == "1");
	$cisis = $dr["CISIS_VERSION"] ?? "";
	dx_item(
		$s,
		is_file($dr_file) ? "ok" : "warn",
		"dr_path.def",
		dx_t("dx_db_drpath_help"),
		$dr_file,
		is_file($dr_file) ? null : ["label" => dx_t("cfg_create_now"), "href" => "javascript:dxDrPath('" . $base . "')"],
		dx_t("dx_db_charset", ["charset" => $utf8 ? "UTF-8" : "ANSI (ISO-8859-1)", "cisis" => $cisis !== "" ? $cisis : "16-60"])
	);
	if (empty($postMethod) or $postMethod != "1") {
		$wxis = $cgibin_path . ($utf8 ? "utf8" : "ansi") . "/" . (($cisis !== "" and $cisis != "16-60") ? $cisis . "/" : "") . $wxis_exec;
		dx_item($s, is_file($wxis) ? "ok" : "error", dx_t("dx_db_wxis"), dx_t("dx_db_wxis_help"), $wxis);
	}

	// Display formats
	$formatos = $opac_lang . $base . "_formatos.dat";
	if (!is_file($formatos)) {
		dx_item($s, "error", dx_t("dx_db_formats"), dx_t("dx_db_formats_help"), $formatos, ["label" => dx_t("cfg_create_now"), "href" => dx_page("formatos_salida.php", $base)]);
	} else {
		dx_item($s, "ok", dx_t("dx_db_formats"), dx_t("dx_db_formats_help"), $formatos, ["label" => dx_t("dx_edit"), "href" => dx_page("formatos_salida.php", $base)]);
		foreach (file($formatos, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
			$f = explode("|", trim($line));
			$pft = trim($f[0]);
			if ($pft === "") continue;
			// The OPAC reads the format from pfts/<lang>/, else from pfts/ of the database
			$path = $dir . "pfts/" . $lang . "/" . $pft . ".pft";
			if (!is_file($path) and is_file($dir . "pfts/" . $pft . ".pft")) $path = $dir . "pfts/" . $pft . ".pft";
			dx_item($s, is_file($path) ? "ok" : "error", dx_t("dx_db_format", ["pft" => $pft . ".pft"]), dx_t("dx_db_format_help"), $path, null, is_file($path) ? "" : dx_t("dx_pft_missing"));
		}
	}

	// Search
	$f = $opac_lang . $base . "_libre.tab";
	dx_item($s, is_file($f) ? "ok" : "warn", dx_t("dx_db_libre"), dx_t("dx_db_libre_help"), $f, ["label" => dx_t(is_file($f) ? "dx_edit" : "cfg_create_now"), "href" => dx_page("edit_form-search.php", $base, "libre")]);
	$f = $opac_lang . $base . "_avanzada.tab";
	dx_item($s, is_file($f) ? "ok" : "warn", dx_t("dx_db_avanzada"), dx_t("dx_db_avanzada_help"), $f, ["label" => dx_t(is_file($f) ? "dx_edit" : "cfg_create_now"), "href" => dx_page("edit_form-search.php", $base, "avanzada")]);

	// Record toolbar: database, else general file
	$f = $opac_lang . "record_toolbar.tab";
	$general = $opac_conf . $lang . "/record_toolbar.tab";
	if (is_file($f)) {
		dx_item($s, "ok", dx_t("dx_db_toolbar"), dx_t("dx_db_toolbar_help"), $f, ["label" => dx_t("dx_edit"), "href" => dx_page("record_toolbar.php", $base)]);
	} else {
		dx_item($s, is_file($general) ? "ok" : "warn", dx_t("dx_db_toolbar"), dx_t("dx_db_toolbar_help"), is_file($general) ? $general : $f, ["label" => dx_t("cfg_create_now"), "href" => dx_page("record_toolbar.php", $base)], is_file($general) ? dx_t("dx_uses_general") : "");
	}

	// Optional files
	$optional = [
		[$opac_lang . $base . "_facetas.dat", "dx_db_facetas", dx_page("facetas_cnf.php", $base)],
		[$opac_lang . $base . ".ix", "dx_db_ix", dx_page("alpha_ix.php", $base)],
		[$opac_lang . $base . "_colecciones.tab", "dx_db_colecciones", dx_page("tipos_registro.php", $base)],
		[$opac_lang . $base . ".def", "dx_db_desc", dx_page("procesos_base.php", $base)],
		[$opac_lang . $base . "_home.json", "dx_db_home", dx_page("presentacion_base.php", $base)],
		[$opac_db . "relevance.def", "dx_db_relevance", dx_page("edit_relevance.php", $base)],
		[$opac_db . $base . ".dic", "dx_db_dic", "view_dic.php?base=" . urlencode($base) . "&lang=" . urlencode($lang)],
	];
	foreach ($optional as $o) {
		dx_item($s, is_file($o[0]) ? "ok" : "info", dx_t($o[1]), dx_t($o[1] . "_help"), $o[0], ["label" => dx_t(is_file($o[0]) ? "dx_edit" : "cfg_create_now"), "href" => $o[2]]);
	}
	$aut = isset($par["autoridades_opac.pft"]) ? str_replace(["%path_database%", "%lang%"], [$db_path, $lang], $par["autoridades_opac.pft"]) : $dir . "pfts/" . $lang . "/autoridades_opac.pft";
	dx_item($s, is_file($aut) ? "ok" : "info", "autoridades_opac.pft", dx_t("dx_db_aut_help"), $aut, ["label" => dx_t("dx_edit"), "href" => dx_page("autoridades.php", $base)]);
	$xml = [];
	foreach ([$base . "_dcxml.tab", "marcxml.pft", $base . "_sch.xml"] as $x) {
		if (is_file($opac_db . $x)) $xml[] = $x;
	}
	dx_item($s, empty($xml) ? "info" : "ok", dx_t("dx_db_oai"), dx_t("dx_db_oai_help"), $opac_db, ["label" => dx_t("dx_edit"), "href" => dx_page("xml_dc.php", $base)], empty($xml) ? "" : implode(", ", $xml));

	$sections[] = ["id" => "dx_db_" . $base, "title" => $base_name . " (" . $base . ")", "items" => $s, "base" => true];
}

// Summary
$count = ["error" => 0, "warn" => 0];
$problems = [];
foreach ($sections as $sec) {
	foreach ($sec["items"] as $it) {
		if (isset($count[$it["status"]])) {
			$count[$it["status"]]++;
			$problems[] = [$sec, $it];
		}
	}
}

$icons = [
	"ok"    => '<i class="fas fa-check-circle" style="color:#198754"></i>',
	"error" => '<i class="fas fa-times-circle" style="color:#dc3545"></i>',
	"warn"  => '<i class="fas fa-exclamation-triangle" style="color:#e0a800"></i>',
	"info"  => '<i class="fas fa-info-circle" style="color:#6c757d"></i>',
];
$status_text = ["ok" => dx_t("dx_ok"), "error" => dx_t("dx_error"), "warn" => dx_t("dx_warning"), "info" => dx_t("dx_optional")];

/** Escapes a text that may already have entities (texts of the lang files) */
function dx_h(string $text): string
{
	return htmlspecialchars($text, ENT_QUOTES, "UTF-8", false);
}
