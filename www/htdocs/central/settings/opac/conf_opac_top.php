<?php
/*
* @file        conf_opac_top.php
* @description Top of every page of the OPAC settings: access check,
*              configuration, header.
*
* CHANGE LOG:
* 2026-12-03 rogercgui Access only for users with CENTRAL_ALL, checked before
*                      anything runs (the redirect had no exit, so the page went
*                      on without login). db_path no longer taken from the
*                      request here (config_opac.php checks it). Only language
*                      codes are accepted in lang.
* 2026-12-03 rogercgui Names used in file paths are checked and forms need the
*                      token of the session (inc_security.php).
* 2026-12-03 rogercgui Question of the delete button of the editable tables.
* 2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
* 2026-12-27 rogercgui Access also with the right CENTRAL_OPACCONF. Pages about the whole server
*                      set $opac_cfg_rights = array("CENTRAL_ALL") before including this file
*/

session_start();

// The right to configure the OPAC, or the one asked by the page (CENTRAL_ALL is always accepted)
include_once __DIR__ . "/../../common/inc_page_access.php";
if (!abcd_has_right($opac_cfg_rights ?? array("CENTRAL_OPACCONF"))) {
	header("Location: ../../common/error_page.php");
	exit;
}
// Shows the links to the pages about the whole server
$opac_cfg_server_pages = abcd_has_right(array("CENTRAL_ALL"));

$is_opac_admin = true;
include("../../config_opac.php");
$charset = $opac_charset_config;

// Language: a code such as pt, en, es_AR (it is part of file paths)
if (isset($_REQUEST["lang"]) and is_string($_REQUEST["lang"]) and preg_match('/^[a-z]{2,3}([_-][A-Za-z]{2,4})?$/', $_REQUEST["lang"])) {
	$_SESSION["lang"] = $_REQUEST["lang"];
}

if (!isset($_SESSION["lang"]) or !preg_match('/^[a-z]{2,3}([_-][A-Za-z]{2,4})?$/', $_SESSION["lang"])) {
	$_SESSION["lang"] = "en";
}

$lang = $_SESSION["lang"];
$_REQUEST["lang"] = $lang;

header('Content-Type: text/html; charset=' . $charset);

include("../../common/header.php");
include("opac_functions.php");

// The databases folder checked by config_opac.php
$_SESSION["db_path"] = $db_path;
$_REQUEST["db_path"] = $db_path;

// Names used in file paths, and the token of the forms (inc_security.php)
include_once("inc_security.php");
$opac_cfg_bad_names = opac_cfg_clean_request();
$opac_cfg_not_saved = opac_cfg_csrf_guard();

?>
<meta name="opac-csrf" content="<?php echo opac_cfg_csrf_token(); ?>">
<meta name="opac-confirm-delete" content="<?php echo htmlspecialchars($msgstr["cfg_confirm_delete"] ?? "Delete this line?"); ?>">
<link rel="stylesheet" type="text/css" href="assets/css/styles.css?v=<?php echo time(); ?>">
<script src="assets/js/opac_config.js?v=<?php echo time(); ?>"></script>

</head>

<body <?php if (isset($onload)) echo $onload ?>>

	<?php
	include("../../common/institutional_info.php");
	?>
	<div class="sectionInfo">
		<div class="breadcrumb">
			OPAC Config
		</div>
		<div class="actions">
			<?php
			$backtoscript = $opac_cfg_server_pages ? "../conf_abcd.php" : "../../common/inicio.php";
			include "../../common/inc_back.php";
			?>

		</div>
		<div class="spacer">&#160;</div>
	</div>

	<?php if ($opac_cfg_not_saved) {
		echo "<div style=\"margin:10px 20px\">" . opac_cfg_message("error", $msgstr["cfg_not_saved_token"] ?? "Not saved: the form did not come from this session. Open the page again and repeat the change.") . "</div>\n";
	}
	if (!empty($opac_cfg_bad_names)) {
		// A file or language name with characters not allowed: nothing is read or saved
		echo "<div style=\"margin:10px 20px\">" . opac_cfg_message("error", $msgstr["cfg_invalid_name"] ?? "Invalid file or language name.", implode(", ", $opac_cfg_bad_names)) . "</div>\n";
		include("../../common/footer.php");
		exit;
	}
	if (isset($_REQUEST["conf_level"]) and $_REQUEST["conf_level"] == "advanced")
		echo "<input type=hidden name=conf_level value=advanced>\n";
	if (isset($_REQUEST["base"]) and $_REQUEST["base"] != "")
		echo "<input type=hidden name=base value=\"" . htmlspecialchars($_REQUEST["base"]) . "\">\n";
	?>