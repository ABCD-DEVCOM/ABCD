<?php
/*
 * Script:      common/inc_page_access.php
 * Description: Rights of the operator in the pages of dataentry/, dbadmin/,
 *              utilities/, settings/ and barcode/. The menus show only what the profile
 *              allows; here the same is checked for the address of the page.
 *              abcd_check_page_access()  Runs from config_extended.php: the right
 *                                        for the page and the databases of the request.
 *              abcd_has_right()          One of the rights, for all or for one database.
 *              abcd_can_use_base()       The operator may open this database.
 *
 * The names of the rights are in dbadmin/profiles.tab.
 *
 * CHANGE LOG:
 * 2026-12-25 rogercgui Created
 * 2026-12-26 rogercgui Import of text files
 * 2026-12-28 rogercgui Labels and barcodes
 */

/**
 * Rights of the pages that change something and had no check of their own.
 * One right of the list is enough, the same that show the page in the menus.
 * CENTRAL_ALL is always accepted.
 */
function abcd_page_rights(): array
{
	$create  = array("CENTRAL_CRDB");
	$define  = array("CENTRAL_MODIFYDEF");
	$formats = array("CENTRAL_EDPFT", "CENTRAL_MODIFYDEF", "CENTRAL_MODIFYDB", "CIRC_CIRCALL", "CIRC_CIRCFG", "CIRC_CIRCREPORTS");
	$lists   = array("CENTRAL_ACTPICKLIST", "CENTRAL_MODIFYDEF", "CENTRAL_CRDB");
	$z3950   = array("CENTRAL_Z3950CONF");
	$utils   = array("CENTRAL_DBUTILS");
	$import  = array("CENTRAL_IMPORT", "CENTRAL_IMPEXP", "CENTRAL_DBUTILS");
	$all     = array("CENTRAL_ALL");
	$labels  = array("CENTRAL_BARCODE");

	return array(
		// Operators
		"dbadmin/profile_save.php" => array("CENTRAL_USRADM"),

		// New databases
		"dbadmin/crearbd_ex_copy.php" => $create,
		"dbadmin/crearbd_new_create.php" => $create,
		"dbadmin/winisis_upload_fdt.php" => $create,
		"dbadmin/winisis_upload_fst.php" => $create,
		"dbadmin/winisis_upload_pft.php" => $create,

		// Definition of a database (fdt and fst also when it is created)
		"dbadmin/fdt_update.php" => array("CENTRAL_MODIFYDEF", "CENTRAL_CRDB"),
		"dbadmin/fst_update.php" => array("CENTRAL_MODIFYDEF", "CENTRAL_CRDB"),
		"dbadmin/advancedsearch_update.php" => $define,
		"dbadmin/database_tooltips_ex.php" => $define,
		"dbadmin/editpar_update.php" => $define,
		"dbadmin/fmt_delete.php" => $define,
		"dbadmin/fmt_saveas.php" => $define,
		"dbadmin/fmt_update.php" => $define,
		"dbadmin/recval_save.php" => $define,
		"dbadmin/tes_config.php" => $define,
		"dbadmin/typeofrecs_update.php" => $define,
		"dbadmin/pft_delete.php" => $formats,
		"dbadmin/pft_update.php" => $formats,
		"dbadmin/sortkey_update.php" => array_merge(array("CENTRAL_EDSORT"), $formats),
		"dbadmin/delete_file.php" => $lists,
		"dbadmin/picklist_save.php" => $lists,

		// Z39.50
		"dbadmin/z3950_conversion_delete.php" => $z3950,
		"dbadmin/z3950_conversion_update.php" => $z3950,
		"dbadmin/z3950_diacritics_update.php" => $z3950,

		// Maintenance of a database
		"dbadmin/eliminarbd.php" => $utils,
		"dbadmin/inicio_bd.php" => $utils,
		"dbadmin/assign_control_number_ex.php" => array("CENTRAL_DBUTILS", "CENTRAL_MODIFYDEF", "CENTRAL_RESETLCN"),
		"dbadmin/resetautoinc_update.php" => array("CENTRAL_DBUTILS", "CENTRAL_RESETLCN", "CENTRAL_RESETLIN"),
		"utilities/addcopiesdatabase.php" => $utils,
		"utilities/addloanobject.php" => $utils,
		"utilities/addloanobjectcopies.php" => $utils,
		"utilities/clean_db.php" => $utils,
		"utilities/cnv_csv_to_iso.php" => $utils,
		"utilities/cnv_iso_2_utf.php" => $utils,
		"utilities/conversor_prc.php" => $utils,
		"utilities/convert_txt.php" => $utils,
		"utilities/copiesdupreport.php" => $utils,
		"utilities/create_gizmo.php" => $utils,
		"utilities/db_convert_crunchmf.php" => $utils,
		"utilities/dcdspace.php" => $utils,
		"utilities/dcrest.php" => $utils,
		"utilities/docfiles_config.php" => $utils,
		"utilities/docfiles_repair.php" => $utils,
		"utilities/edittxtfile.php" => $utils,
		"utilities/export_gizmo.php" => $utils,
		"utilities/fullinv.php" => array("CENTRAL_DBUTILS", "CENTRAL_FULLINV", "CENTRAL_CRDB"),
		"utilities/manage_gizmo.php" => $utils,
		"utilities/match_iso_with_fdt.php" => $utils,
		"utilities/mx_dbread.php" => $utils,
		"utilities/sync_copies_to_loanobjects.php" => $utils,
		"utilities/unlock_db_retag.php" => $utils,
		"utilities/upload_wrkfile.php" => $import,
		"utilities/vmx_import_iso.php" => $import,

		// Import of text files; the conversion tables are also used to export
		"dataentry/carga_txt.php" => $import,
		"dataentry/carga_txt_ex.php" => $import,
		"dataentry/carga_txt_cnv.php" => array_merge(array("CENTRAL_EXPORT"), $import),
		"dataentry/carga_txt_guardar.php" => array_merge(array("CENTRAL_EXPORT"), $import),

		// Labels and barcodes
		"barcode/barcode_conf.php" => $labels,
		"barcode/barcode_conf_ex.php" => $labels,
		"barcode/barcode_font.php" => $labels,
		"barcode/barcode_font_ex.php" => $labels,
		"barcode/bcl_config_label_table.php" => $labels,
		"barcode/bcl_config_labels.php" => $labels,
		"barcode/bcl_labelshow.php" => $labels,
		"barcode/bcl_labelshow_ex.php" => $labels,
		"barcode/bcl_labelshow_result.php" => $labels,

		// Configuration of ABCD
		"settings/abcd_stats.php" => $all,
		"settings/admin_logs.php" => $all,
		"settings/api_manager.php" => $all,
		"settings/api_mapper.php" => array("CENTRAL_EXPORT", "CENTRAL_IMPEXP", "CENTRAL_DBUTILS"),
		"settings/databases_list.php" => $define,
		"settings/editararchivotxt.php" => array("CENTRAL_MODIFYDEF", "CENTRAL_DBUTILS", "CENTRAL_EXDBDIR"),
	);
}

/**
 * True when the profile has one of the rights: for all databases (CENTRAL_CRDB)
 * or for one of them (<base>_CENTRAL_CRDB).
 */
function abcd_has_right(array $rights, string $base = ""): bool
{
	$profile = $_SESSION["permiso"] ?? array();
	if (!is_array($profile)) return false;
	$rights[] = "CENTRAL_ALL";
	foreach ($rights as $right) {
		if (isset($profile[$right]) || ($base !== "" && isset($profile[$base . "_" . $right]))) return true;
	}
	return false;
}

/** The profile has a right of a module: "CIRC" (circulation) or "ACQ" (acquisitions). */
function abcd_has_module(string $module): bool
{
	foreach (array_keys((array) ($_SESSION["permiso"] ?? array())) as $right) {
		if (strpos((string) $right, $module . "_") === 0) return true;
	}
	return false;
}

/**
 * May the operator open this database? With db_ALL, db_<base> or all the rights
 * of the database. The databases of a module are not in the list of the profile:
 * there the right of the module is enough.
 */
function abcd_can_use_base(string $base): bool
{
	$profile = (array) ($_SESSION["permiso"] ?? array());
	if (abcd_has_right(array("db_ALL"), $base)) return true;
	// PHP changes "." and " " of the name of a form field to "_" (profile_edit.php)
	if (isset($profile["db_" . $base]) || isset($profile["db_" . strtr($base, ". ", "__")])) return true;

	switch ($base) {
		case "acces":
			return abcd_has_right(array("CENTRAL_USRADM", "ADM_USRADM"));
		case "copies":
			return abcd_has_module("CIRC") || abcd_has_module("ACQ") || abcd_has_right(array("CENTRAL_ADDCOP", "CENTRAL_ADDLO"));
		case "loanobjects":
			return abcd_has_module("CIRC") || abcd_has_right(array("CENTRAL_ADDCOP", "CENTRAL_ADDLO"));
		case "users": case "trans": case "suspml": case "reserve": case "logtrans":
			return abcd_has_module("CIRC");
		case "suggestions": case "providers": case "purchaseorder":
			return abcd_has_module("ACQ");
	}
	return false;
}

/** Pages that only read and are also opened for another database than the one in use. */
function abcd_base_is_only_read(string $page, string $base): bool
{
	// Data about persons is never shown this way
	if (in_array($base, array("acces", "users", "trans", "suspml", "reserve", "logtrans"), true)) return false;
	// Index of an authority list or thesaurus linked to a field
	if ($page === "dataentry/capturaclaves.php") return true;
	if ($page === "dataentry/show.php" && ($base === "copies" || $base === "loanobjects")) return true;
	// Circulation and acquisitions show records and definitions of the catalogues
	$pages = array("dataentry/show.php", "dbadmin/fdt_leer.php", "dbadmin/fst_leer.php");
	return in_array($page, $pages, true) && (abcd_has_module("CIRC") || abcd_has_module("ACQ"));
}

/**
 * Stops the page when the profile of the operator does not allow it.
 * Without a session the page itself sends the visitor to the login.
 */
function abcd_check_page_access(string $db_path): void
{
	if (PHP_SAPI === "cli" || !isset($_SESSION["permiso"])) return;
	$script = realpath($_SERVER["SCRIPT_FILENAME"] ?? "");
	if ($script === false) return;
	$central = rtrim(str_replace("\\", "/", dirname(__DIR__)), "/") . "/";
	$script = str_replace("\\", "/", $script);
	if (stripos($script, $central) !== 0) return; // OPAC and others
	$page = substr($script, strlen($central));
	if (!preg_match('#^(dataentry|dbadmin|utilities|settings|barcode)/#', $page)) return;

	$bases = array();
	foreach (array("base", "base_sel", "baseactiva", "db", "basecap") as $key) {
		if (!isset($_REQUEST[$key]) || !is_string($_REQUEST[$key])) continue;
		$name = trim(explode("|", $_REQUEST[$key])[0]);
		if ($name !== "") $bases[$key] = $name;
	}

	$rights = abcd_page_rights()[$page] ?? array();
	if (count($rights) > 0 && !abcd_has_right($rights, $bases["base"] ?? "")) {
		abcd_refuse_request(403, "Your profile does not allow this page.");
	}
	foreach ($bases as $key => $base) {
		// A database that is being created has no folder yet
		if (!is_dir($db_path . $base) || abcd_can_use_base($base) || abcd_base_is_only_read($page, $base)) continue;
		// The copy of a database takes its definition, not its records
		if ($key === "base_sel" && $page === "dbadmin/crearbd_ex_copy.php" && $base !== "acces") continue;
		abcd_refuse_request(403, "Your profile does not allow the database \"" . $base . "\".");
	}
}

/** The operator that creates a database can use it until the end of the session. */
function abcd_allow_new_base(string $base): void
{
	if (isset($_SESSION["permiso"]) && is_array($_SESSION["permiso"]) && !abcd_can_use_base($base)) {
		$_SESSION["permiso"]["db_" . $base] = $base;
	}
}
