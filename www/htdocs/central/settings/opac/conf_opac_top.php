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
*/

session_start();

// Only administrators of Central (same rule as settings/conf_abcd.php)
if (!isset($_SESSION["permiso"]["CENTRAL_ALL"])) {
	header("Location: ../../common/error_page.php");
	exit;
}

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

?>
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
			$backtoscript = "../conf_abcd.php";
			include "../../common/inc_back.php";
			?>

		</div>
		<div class="spacer">&#160;</div>
	</div>

	<?php if (isset($_REQUEST["conf_level"]) and $_REQUEST["conf_level"] == "advanced")
		echo "<input type=hidden name=conf_level value=advanced>\n";
	if (isset($_REQUEST["base"]) and $_REQUEST["base"] != "")
		echo "<input type=hidden name=base value=\"" . htmlspecialchars($_REQUEST["base"]) . "\">\n";
	?>